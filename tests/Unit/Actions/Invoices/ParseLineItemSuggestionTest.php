<?php

use App\Actions\Invoices\ParseLineItemSuggestion;

it('takes the vendor from the first heading and the amount due as the total', function () {
    $text = <<<'TEXT'
        AIR SELANGOR

        BILL

        Account No: 1234-5678
        Bill Date: 01/11/2026

        Current charges 40.00
        SST 6% 2.40

        Total Amount Due RM 42.40
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text))->toBe([
        'description' => 'Air Selangor',
        'amount' => '42.40',
    ]);
});

it('prefers an amount due label over a plain total', function () {
    $text = <<<'TEXT'
        Tenaga Nasional Berhad
        Total 180.00
        Previous balance 20.00
        Amount Due 200.00
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text)['amount'])->toBe('200.00');
});

it('ignores subtotals and tax totals', function () {
    $text = <<<'TEXT'
        Maxis Broadband
        Subtotal 139.00
        Sub-Total 139.00
        Total Tax 8.34
        Total 147.34
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text)['amount'])->toBe('147.34');
});

it('reads the amount from the next line when the label stands alone', function () {
    $text = <<<'TEXT'
        Indah Water
        Jumlah Perlu Dibayar
        RM 1,234.50
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text)['amount'])->toBe('1234.50');
});

it('uses the last total when a bill repeats it', function () {
    $text = <<<'TEXT'
        Unifi
        Total 99.00
        Usage details
        Total 129.00
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text)['amount'])->toBe('129.00');
});

it('falls back to the largest amount when no total is labelled', function () {
    $text = <<<'TEXT'
        Cafe Receipt
        Latte 12.50
        Croissant 8.90
        Paid 21.40
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text)['amount'])->toBe('21.40');
});

it('does not treat account numbers or dates as amounts', function () {
    $text = <<<'TEXT'
        Some Vendor
        Account 12345678
        Date 01.11.2026
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text)['amount'])->toBeNull();
});

it('skips document titles and label lines when finding the vendor', function () {
    $text = <<<'TEXT'
        TAX INVOICE
        Invoice No: INV-2026-0042
        Digital Ocean LLC
        Total 24.00
        TEXT;

    expect((new ParseLineItemSuggestion)->handle($text)['description'])->toBe('Digital Ocean LLC');
});

it('returns no description when the text has no heading', function () {
    expect((new ParseLineItemSuggestion)->handle("12/11/2026\nTotal 5.00")['description'])->toBeNull();
});
