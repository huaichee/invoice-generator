<?php

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('invoices.appendix_disk'));
});

it('clones the invoice with its line items and appendices as a new invoice dated today', function () {
    $this->travelTo('2026-12-03');
    $user = User::factory()->create();
    $original = Invoice::factory()->for($user)->withItems(2)->create([
        'number' => 'INV-0007',
        'issue_date' => '2026-11-01',
        'due_date' => '2026-11-15',
    ]);
    $original->addMedia(UploadedFile::fake()->image('receipt.png'))->toMediaCollection(Invoice::APPENDIX_COLLECTION);

    $response = $this->actingAs($user)->post(route('invoices.duplicate', $original));

    $copy = $user->invoices()->whereKeyNot($original->id)->sole();

    $response->assertRedirect(route('invoices.edit', $copy));
    expect($copy->number)->toBe('INV-0008')
        ->and($copy->issue_date->toDateString())->toBe('2026-12-03')
        ->and($copy->due_date?->toDateString())->toBe('2026-12-17')
        ->and($copy->bill_to_name)->toBe($original->bill_to_name)
        ->and($copy->items->map->only(['description', 'quantity', 'unit_price'])->all())
        ->toBe($original->items->map->only(['description', 'quantity', 'unit_price'])->all())
        ->and($copy->appendices->pluck('file_name')->all())->toBe(['receipt.png'])
        ->and($copy->appendices->first()->id)->not->toBe($original->appendices->first()->id)
        ->and($original->fresh()->appendices)->toHaveCount(1);
});

it('leaves the due date empty when the original has none', function () {
    $user = User::factory()->create();
    $original = Invoice::factory()->for($user)->withItems(1)->create(['due_date' => null]);

    $this->actingAs($user)->post(route('invoices.duplicate', $original));

    expect($user->invoices()->whereKeyNot($original->id)->sole()->due_date)->toBeNull();
});
