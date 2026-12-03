<?php

use App\Models\Invoice;
use App\Models\InvoiceItem;

it('rounds each line total half away from zero to whole cents', function (string $quantity, string $unitPrice, int $expectedCents) {
    $item = new InvoiceItem(['quantity' => $quantity, 'unit_price' => $unitPrice]);

    expect($item->lineTotalInCents())->toBe($expectedCents);
})->with([
    'whole' => ['2', '150.50', 30100],
    'fractional quantity' => ['0.33', '10.01', 330],
    'rounds half up' => ['0.5', '0.01', 1],
    'negative discount' => ['1', '-0.05', -5],
    'negative rounds away from zero' => ['0.5', '-0.01', -1],
]);

it('adds tax on the subtotal rounded to whole cents', function () {
    $invoice = new Invoice(['tax_rate' => '6.5']);
    $invoice->setRelation('items', collect([
        new InvoiceItem(['quantity' => '1', 'unit_price' => '10.10']),
        new InvoiceItem(['quantity' => '3', 'unit_price' => '3.33']),
    ]));

    expect($invoice->subtotalInCents())->toBe(2009)
        ->and($invoice->taxInCents())->toBe(131)
        ->and($invoice->totalInCents())->toBe(2140);
});
