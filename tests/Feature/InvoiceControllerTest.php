<?php

use App\Enums\LineItemSuggestionStatus;
use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake(config('invoices.appendix_disk'));
    Queue::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function invoicePayload(array $overrides = []): array
{
    return [
        'issue_date' => '2026-12-01',
        'due_date' => '2026-12-31',
        'currency' => 'myr',
        'from_name' => 'Acme Studio',
        'from_details' => "1 Jalan Ampang\nKuala Lumpur",
        'bill_to_name' => 'Globex Sdn Bhd',
        'bill_to_details' => null,
        'tax_rate' => '6',
        'notes' => 'Thank you.',
        'items' => [
            ['description' => 'Design work', 'quantity' => '2', 'unit_price' => '150.50'],
            ['description' => 'Hosting', 'quantity' => '1', 'unit_price' => '20'],
        ],
        ...$overrides,
    ];
}

describe('index', function () {
    it('lists the invoices with their totals', function () {
        $invoice = Invoice::factory()->withItems(1)->create();

        $this
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/index')
                ->has('invoices.data', 1)
                ->where('invoices.data.0.id', $invoice->id)
                ->where('invoices.data.0.total_cents', $invoice->totalInCents())
                ->where('invoices.data.0.appendices_count', 0),
            );
    });
});

describe('create', function () {
    it('suggests the next number, leaves the due date empty and carries over the sender details of the latest invoice', function () {
        Invoice::factory()->create([
            'number' => 'INV-2026-009',
            'currency' => 'MYR',
            'from_name' => 'Acme Studio',
            'tax_rate' => '8',
        ]);

        $this
            ->get(route('invoices.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/create')
                ->where('defaults.number', 'INV-2026-010')
                ->where('defaults.due_date', null)
                ->where('defaults.currency', 'MYR')
                ->where('defaults.from_name', 'Acme Studio')
                ->where('defaults.tax_rate', '8.00'),
            );
    });

    it('falls back to the configured currency and an empty sender for a first invoice', function () {
        config(['invoices.default_currency' => 'SGD']);

        $this
            ->get(route('invoices.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('defaults.number', 'INV-0001')
                ->where('defaults.currency', 'SGD')
                ->where('defaults.from_name', ''),
            );
    });
});

describe('store', function () {
    it('creates the invoice with its line items and appendices', function () {
        $response = $this->post(route('invoices.store'), invoicePayload([
            'appendices' => [
                UploadedFile::fake()->createWithContent('electricity.pdf', file_get_contents(base_path('tests/Fixtures/two-page.pdf'))),
                UploadedFile::fake()->image('water.png', 300, 400),
            ],
        ]));

        $invoice = Invoice::query()->sole();

        $response->assertSessionHasNoErrors()->assertRedirect(route('invoices.show', $invoice));
        expect($invoice->currency)->toBe('MYR')
            ->and($invoice->items->pluck('description')->all())->toBe(['Design work', 'Hosting'])
            ->and($invoice->subtotalInCents())->toBe(32100)
            ->and($invoice->taxInCents())->toBe(1926)
            ->and($invoice->appendices->pluck('file_name')->all())->toBe(['electricity.pdf', 'water.png']);
        Queue::assertPushed(ReadAppendixLineItem::class, 2);
    });

    it('creates an invoice without a due date', function () {
        $this
            ->post(route('invoices.store'), invoicePayload(['due_date' => '']))
            ->assertSessionHasNoErrors();

        expect(Invoice::query()->sole()->due_date)->toBeNull();
    });

    it('rejects an empty submission', function () {
        $this
            ->post(route('invoices.store'), [])
            ->assertSessionHasErrors(['issue_date', 'currency', 'from_name', 'bill_to_name', 'tax_rate', 'items' => 'Add at least one line item.']);
    });

    it('numbers the invoice automatically, ignoring a submitted number', function () {
        Invoice::factory()->create(['number' => 'INV-0041']);

        $this
            ->post(route('invoices.store'), invoicePayload(['number' => 'HACKED-1']))
            ->assertSessionHasNoErrors();

        expect(Invoice::query()->latest('id')->first()->number)->toBe('INV-0042');
    });

    it('rejects a due date before the issue date', function () {
        $this
            ->post(route('invoices.store'), invoicePayload(['due_date' => '2026-11-30']))
            ->assertSessionHasErrors('due_date');
    });

    it('rejects an invalid currency code', function () {
        $this
            ->post(route('invoices.store'), invoicePayload(['currency' => 'RM']))
            ->assertSessionHasErrors(['currency' => 'The currency must be a 3-letter code, such as MYR.']);
    });

    it('rejects a line item with a quantity of zero', function () {
        $this
            ->post(route('invoices.store'), invoicePayload([
                'items' => [['description' => 'Design work', 'quantity' => '0', 'unit_price' => '10']],
            ]))
            ->assertSessionHasErrors(['items.0.quantity' => 'The quantity must be greater than 0.']);
    });

    it('rejects appendices that are not PDF, PNG or JPEG files', function () {

        $this
            ->post(route('invoices.store'), invoicePayload([
                'appendices' => [UploadedFile::fake()->createWithContent('notes.txt', 'plain text')],
            ]))
            ->assertSessionHasErrors(['appendices.0' => 'Appendices must be PDF, PNG or JPEG files.']);

        expect(Invoice::query()->exists())->toBeFalse();
    });
});

describe('update', function () {
    it('updates the invoice and replaces its line items', function () {
        $invoice = Invoice::factory()->withItems(3)->create(['number' => 'INV-0100']);

        $this
            ->put(route('invoices.update', $invoice), invoicePayload([
                'bill_to_name' => 'Initech',
                'items' => [['description' => 'Retainer', 'quantity' => '1', 'unit_price' => '999.99']],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();

        expect($invoice->bill_to_name)->toBe('Initech')
            ->and($invoice->items)->toHaveCount(1)
            ->and($invoice->items->first()->description)->toBe('Retainer');
    });

    it('keeps the invoice number when a different one is submitted', function () {
        $invoice = Invoice::factory()->withItems(1)->create(['number' => 'INV-0100']);

        $this
            ->put(route('invoices.update', $invoice), invoicePayload(['number' => 'INV-9999']))
            ->assertSessionHasNoErrors();

        expect($invoice->refresh()->number)->toBe('INV-0100');
    });
});

describe('update suggestions', function () {
    it('marks the suggestions added to the line items as added', function () {
        $invoice = Invoice::factory()->create(['number' => 'INV-0100']);
        $added = $invoice->addMedia(UploadedFile::fake()->image('water.png'))
            ->withCustomProperties([ReadAppendixLineItem::PROPERTY => ['status' => 'ready', 'description' => 'Water', 'amount' => '42.40']])
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);
        $untouched = $invoice->addMedia(UploadedFile::fake()->image('power.png'))
            ->withCustomProperties([ReadAppendixLineItem::PROPERTY => ['status' => 'ready', 'description' => 'Power', 'amount' => '80.00']])
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

        $this
            ->put(route('invoices.update', $invoice), invoicePayload(['added_suggestions' => [$added->id]]))
            ->assertSessionHasNoErrors();

        expect($added->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
            'status' => LineItemSuggestionStatus::Added->value,
            'description' => 'Water',
            'amount' => '42.40',
        ])->and($untouched->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY)['status'])->toBe('ready');
    });

    it('rejects suggestions from another invoice\'s appendices', function () {
        $invoice = Invoice::factory()->create(['number' => 'INV-0100']);
        $foreign = Invoice::factory()->create()
            ->addMedia(UploadedFile::fake()->image('water.png'))
            ->withCustomProperties([ReadAppendixLineItem::PROPERTY => ['status' => 'ready']])
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

        $this
            ->put(route('invoices.update', $invoice), invoicePayload(['added_suggestions' => [$foreign->id]]))
            ->assertSessionHasErrors('added_suggestions.0');

        expect($foreign->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY)['status'])->toBe('ready');
    });
});

describe('destroy', function () {
    it('deletes the invoice together with its appendix files', function () {
        $invoice = Invoice::factory()->create();
        $appendix = $invoice->addMedia(UploadedFile::fake()->image('receipt.png'))->toMediaCollection(Invoice::APPENDIX_COLLECTION);

        $this
            ->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.index'));

        expect(Invoice::query()->find($invoice->id))->toBeNull();
        Storage::disk(config('invoices.appendix_disk'))->assertMissing($appendix->getPathRelativeToRoot());
    });
});

it('renders the invoice page', function (string $routeName, string $component) {
    $invoice = Invoice::factory()->withItems(2)->create();

    $this
        ->get(route($routeName, $invoice))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('invoice.number', $invoice->number)
            ->has('invoice.items', 2)
            ->where('invoice.appendices', []),
        );
})->with([
    'show' => ['invoices.show', 'invoices/show'],
    'edit' => ['invoices.edit', 'invoices/edit'],
]);
