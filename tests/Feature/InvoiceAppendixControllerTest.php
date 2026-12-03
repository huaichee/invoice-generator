<?php

use App\Jobs\ReadAppendixLineItem;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake(config('invoices.appendix_disk'));
    Queue::fake();
});

function attachAppendix(Invoice $invoice, string $fileName = 'receipt.png'): Media
{
    return $invoice->addMedia(UploadedFile::fake()->image($fileName))->toMediaCollection(Invoice::APPENDIX_COLLECTION);
}

describe('store', function () {
    it('appends the uploaded files after the existing appendices', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();
        attachAppendix($invoice, 'first.png');

        $this->actingAs($user)
            ->post(route('invoices.appendices.store', $invoice), [
                'files' => [
                    UploadedFile::fake()->createWithContent('bill.pdf', file_get_contents(base_path('tests/Fixtures/two-page.pdf'))),
                    UploadedFile::fake()->image('photo.jpg'),
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        expect($invoice->appendices()->pluck('file_name')->all())->toBe(['first.png', 'bill.pdf', 'photo.jpg']);
    });

    it('queues reading each uploaded file for a line item suggestion', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();

        $this->actingAs($user)->post(route('invoices.appendices.store', $invoice), [
            'files' => [UploadedFile::fake()->image('water.png')],
        ]);

        $appendix = $invoice->appendices()->sole();

        expect($appendix->getCustomProperty(ReadAppendixLineItem::PROPERTY))->toBe(['status' => 'pending']);
        Queue::assertPushed(ReadAppendixLineItem::class, fn (ReadAppendixLineItem $job) => $job->appendix->is($appendix));
    });

    it('rejects files that are not PDF, PNG or JPEG', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('invoices.appendices.store', $invoice), [
                'files' => [UploadedFile::fake()->createWithContent('payload.html', '<html></html>')],
            ])
            ->assertSessionHasErrors(['files.0' => 'Appendices must be PDF, PNG or JPEG files.']);
    });

    it('rejects files larger than the configured limit', function () {
        config(['invoices.appendix_max_kilobytes' => 100]);
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('invoices.appendices.store', $invoice), [
                'files' => [UploadedFile::fake()->image('huge.png')->size(101)],
            ])
            ->assertSessionHasErrors('files.0');
    });

    it('responds 404 when uploading to another user\'s invoice', function () {
        $invoice = Invoice::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('invoices.appendices.store', $invoice), [
                'files' => [UploadedFile::fake()->image('receipt.png')],
            ])
            ->assertNotFound();

        expect($invoice->appendices()->count())->toBe(0);
    });
});

describe('show', function () {
    it('serves the file inline to the invoice owner', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();
        $appendix = attachAppendix($invoice);

        $this->actingAs($user)
            ->get(route('invoices.appendices.show', [$invoice, $appendix]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', 'inline; filename="receipt.png"');
    });

    it('responds 404 for an appendix that belongs to a different invoice', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();
        $otherAppendix = attachAppendix(Invoice::factory()->create());

        $this->actingAs($user)
            ->get(route('invoices.appendices.show', [$invoice, $otherAppendix]))
            ->assertNotFound();
    });
});

describe('destroy', function () {
    it('removes the appendix and its file', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();
        $appendix = attachAppendix($invoice);

        $this->actingAs($user)
            ->delete(route('invoices.appendices.destroy', [$invoice, $appendix]))
            ->assertRedirect();

        expect($invoice->appendices()->count())->toBe(0);
        Storage::disk(config('invoices.appendix_disk'))->assertMissing($appendix->getPathRelativeToRoot());
    });

    it('responds 404 when removing an appendix of another user\'s invoice', function () {
        $invoice = Invoice::factory()->create();
        $appendix = attachAppendix($invoice);

        $this->actingAs(User::factory()->create())
            ->delete(route('invoices.appendices.destroy', [$invoice, $appendix]))
            ->assertNotFound();

        expect($invoice->appendices()->count())->toBe(1);
    });
});

describe('order', function () {
    it('changes the order the appendices are printed in', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();
        $first = attachAppendix($invoice, 'first.png');
        $second = attachAppendix($invoice, 'second.png');

        $this->actingAs($user)
            ->put(route('invoices.appendices.order', $invoice), ['order' => [$second->id, $first->id]])
            ->assertSessionHasNoErrors();

        expect($invoice->appendices()->pluck('file_name')->all())->toBe(['second.png', 'first.png']);
    });

    it('rejects an order that includes another invoice\'s appendix', function () {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();
        $own = attachAppendix($invoice);
        $foreign = attachAppendix(Invoice::factory()->create());

        $this->actingAs($user)
            ->put(route('invoices.appendices.order', $invoice), ['order' => [$foreign->id]])
            ->assertSessionHasErrors('order.0');

        expect($own->fresh()->order_column)->toBe(1)
            ->and($foreign->fresh()->order_column)->toBe(1);
    });
});
