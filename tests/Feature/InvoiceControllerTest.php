<?php

use App\Enums\LineItemSuggestionStatus;
use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use App\Models\User;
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
        'number' => 'INV-0100',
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

test('guests are redirected to the login page', function () {
    $this->get(route('invoices.index'))->assertRedirect(route('login'));
});

describe('index', function () {
    it('lists only the signed-in user\'s invoices with their totals', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->withItems(1)->create();
        Invoice::factory()->withItems(1)->create();

        $this->actingAs($user)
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
    it('suggests the next number and carries over the sender details of the latest invoice', function () {
        $user = User::factory()->create();
        Invoice::factory()->for($user)->create([
            'number' => 'INV-2026-009',
            'currency' => 'MYR',
            'from_name' => 'Acme Studio',
            'tax_rate' => '8',
        ]);

        $this->actingAs($user)
            ->get(route('invoices.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('invoices/create')
                ->where('defaults.number', 'INV-2026-010')
                ->where('defaults.currency', 'MYR')
                ->where('defaults.from_name', 'Acme Studio')
                ->where('defaults.tax_rate', '8.00'),
            );
    });

    it('falls back to the configured currency and the user\'s name for a first invoice', function () {
        config(['invoices.default_currency' => 'SGD']);
        $user = User::factory()->create(['name' => 'Jane Doe']);

        $this->actingAs($user)
            ->get(route('invoices.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('defaults.number', 'INV-0001')
                ->where('defaults.currency', 'SGD')
                ->where('defaults.from_name', 'Jane Doe'),
            );
    });
});

describe('store', function () {
    it('creates the invoice with its line items and appendices', function () {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('invoices.store'), invoicePayload([
            'appendices' => [
                UploadedFile::fake()->createWithContent('electricity.pdf', file_get_contents(base_path('tests/Fixtures/two-page.pdf'))),
                UploadedFile::fake()->image('water.png', 300, 400),
            ],
        ]));

        $invoice = $user->invoices()->sole();

        $response->assertSessionHasNoErrors()->assertRedirect(route('invoices.show', $invoice));
        expect($invoice->currency)->toBe('MYR')
            ->and($invoice->items->pluck('description')->all())->toBe(['Design work', 'Hosting'])
            ->and($invoice->subtotalInCents())->toBe(32100)
            ->and($invoice->taxInCents())->toBe(1926)
            ->and($invoice->appendices->pluck('file_name')->all())->toBe(['electricity.pdf', 'water.png']);
        Queue::assertPushed(ReadAppendixLineItem::class, 2);
    });

    it('rejects an empty submission', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('invoices.store'), [])
            ->assertSessionHasErrors(['number', 'issue_date', 'currency', 'from_name', 'bill_to_name', 'tax_rate', 'items' => 'Add at least one line item.']);
    });

    it('rejects a number the user already used', function () {
        $user = User::factory()->create();
        Invoice::factory()->for($user)->create(['number' => 'INV-0100']);

        $this->actingAs($user)
            ->post(route('invoices.store'), invoicePayload())
            ->assertSessionHasErrors(['number' => 'The number has already been taken.']);
    });

    it('allows a number another user already used', function () {
        Invoice::factory()->create(['number' => 'INV-0100']);

        $this->actingAs(User::factory()->create())
            ->post(route('invoices.store'), invoicePayload())
            ->assertSessionHasNoErrors();
    });

    it('rejects a due date before the issue date', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('invoices.store'), invoicePayload(['due_date' => '2026-11-30']))
            ->assertSessionHasErrors('due_date');
    });

    it('rejects an invalid currency code', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('invoices.store'), invoicePayload(['currency' => 'RM']))
            ->assertSessionHasErrors(['currency' => 'The currency must be a 3-letter code, such as USD.']);
    });

    it('rejects a line item with a quantity of zero', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('invoices.store'), invoicePayload([
                'items' => [['description' => 'Design work', 'quantity' => '0', 'unit_price' => '10']],
            ]))
            ->assertSessionHasErrors(['items.0.quantity' => 'The quantity must be greater than 0.']);
    });

    it('rejects appendices that are not PDF, PNG or JPEG files', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('invoices.store'), invoicePayload([
                'appendices' => [UploadedFile::fake()->createWithContent('notes.txt', 'plain text')],
            ]))
            ->assertSessionHasErrors(['appendices.0' => 'Appendices must be PDF, PNG or JPEG files.']);

        expect($user->invoices()->exists())->toBeFalse();
    });
});

describe('update', function () {
    it('updates the invoice and replaces its line items', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->withItems(3)->create(['number' => 'INV-0100']);

        $this->actingAs($user)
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
});

describe('update suggestions', function () {
    it('marks the suggestions the user added to the line items as added', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create(['number' => 'INV-0100']);
        $added = $invoice->addMedia(UploadedFile::fake()->image('water.png'))
            ->withCustomProperties([ReadAppendixLineItem::PROPERTY => ['status' => 'ready', 'description' => 'Water', 'amount' => '42.40']])
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);
        $untouched = $invoice->addMedia(UploadedFile::fake()->image('power.png'))
            ->withCustomProperties([ReadAppendixLineItem::PROPERTY => ['status' => 'ready', 'description' => 'Power', 'amount' => '80.00']])
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), invoicePayload(['added_suggestions' => [$added->id]]))
            ->assertSessionHasNoErrors();

        expect($added->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe([
            'status' => LineItemSuggestionStatus::Added->value,
            'description' => 'Water',
            'amount' => '42.40',
        ])->and($untouched->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY)['status'])->toBe('ready');
    });

    it('rejects suggestions from another invoice\'s appendices', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create(['number' => 'INV-0100']);
        $foreign = Invoice::factory()->create()
            ->addMedia(UploadedFile::fake()->image('water.png'))
            ->withCustomProperties([ReadAppendixLineItem::PROPERTY => ['status' => 'ready']])
            ->toMediaCollection(Invoice::APPENDIX_COLLECTION);

        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), invoicePayload(['added_suggestions' => [$foreign->id]]))
            ->assertSessionHasErrors('added_suggestions.0');

        expect($foreign->fresh()->getCustomProperty(ReadAppendixLineItem::PROPERTY)['status'])->toBe('ready');
    });
});

describe('destroy', function () {
    it('deletes the invoice together with its appendix files', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();
        $appendix = $invoice->addMedia(UploadedFile::fake()->image('receipt.png'))->toMediaCollection(Invoice::APPENDIX_COLLECTION);

        $this->actingAs($user)
            ->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.index'));

        expect(Invoice::query()->find($invoice->id))->toBeNull();
        Storage::disk(config('invoices.appendix_disk'))->assertMissing($appendix->getPathRelativeToRoot());
    });
});

it('responds 404 when the user accesses another user\'s invoice', function (string $method, string $routeName) {
    $invoice = Invoice::factory()->withItems(1)->create();

    $this->actingAs(User::factory()->create())
        ->call($method, route($routeName, $invoice), $method === 'PUT' ? invoicePayload() : [])
        ->assertNotFound();

    expect($invoice->fresh())->not->toBeNull();
})->with([
    'show' => ['GET', 'invoices.show'],
    'edit' => ['GET', 'invoices.edit'],
    'update' => ['PUT', 'invoices.update'],
    'destroy' => ['DELETE', 'invoices.destroy'],
    'duplicate' => ['POST', 'invoices.duplicate'],
    'pdf' => ['GET', 'invoices.pdf'],
]);
