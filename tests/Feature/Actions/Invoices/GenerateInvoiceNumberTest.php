<?php

use App\Actions\Invoices\GenerateInvoiceNumber;
use App\Models\Invoice;
use App\Models\User;

it('starts at INV-0001 for a user without invoices', function () {
    expect(app(GenerateInvoiceNumber::class)->handle(User::factory()->create()))->toBe('INV-0001');
});

it('increments the latest number while keeping its prefix and padding', function (string $latest, string $expected) {
    $user = User::factory()->create();
    Invoice::factory()->for($user)->create(['number' => $latest]);

    expect(app(GenerateInvoiceNumber::class)->handle($user))->toBe($expected);
})->with([
    'padded' => ['INV-0009', 'INV-0010'],
    'year prefix' => ['2026/12-099', '2026/12-100'],
    'padding overflow' => ['A99', 'A100'],
    'no trailing digits' => ['ACME', 'ACME-2'],
]);

it('skips numbers the user has already used', function () {
    $user = User::factory()->create();
    Invoice::factory()->for($user)->create(['number' => 'INV-0002']);
    Invoice::factory()->for($user)->create(['number' => 'INV-0001']);

    expect(app(GenerateInvoiceNumber::class)->handle($user))->toBe('INV-0003');
});

it('ignores other users\' invoices', function () {
    Invoice::factory()->create(['number' => 'INV-0500']);

    expect(app(GenerateInvoiceNumber::class)->handle(User::factory()->create()))->toBe('INV-0001');
});
