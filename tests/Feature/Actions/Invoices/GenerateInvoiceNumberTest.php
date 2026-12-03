<?php

use App\Actions\Invoices\GenerateInvoiceNumber;
use App\Models\Invoice;

it('starts at INV-0001 when there are no invoices', function () {
    expect(app(GenerateInvoiceNumber::class)->handle())->toBe('INV-0001');
});

it('increments the latest number while keeping its prefix and padding', function (string $latest, string $expected) {
    Invoice::factory()->create(['number' => $latest]);

    expect(app(GenerateInvoiceNumber::class)->handle())->toBe($expected);
})->with([
    'padded' => ['INV-0009', 'INV-0010'],
    'year prefix' => ['2026/12-099', '2026/12-100'],
    'padding overflow' => ['A99', 'A100'],
    'no trailing digits' => ['ACME', 'ACME-2'],
]);

it('skips numbers that are already used', function () {
    Invoice::factory()->create(['number' => 'INV-0002']);
    Invoice::factory()->create(['number' => 'INV-0001']);

    expect(app(GenerateInvoiceNumber::class)->handle())->toBe('INV-0003');
});
