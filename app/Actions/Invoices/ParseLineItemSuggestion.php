<?php

namespace App\Actions\Invoices;

/**
 * Guesses a line item from a bill's text: the vendor from the first heading-like
 * line, and the total from the amount next to the strongest "total" label.
 */
class ParseLineItemSuggestion
{
    /**
     * Total labels, strongest first. Malay labels are included because local bills are often bilingual.
     *
     * @var list<string>
     */
    private const array TOTAL_LABELS = [
        '/\b(?:total\s+amount\s+(?:due|payable)|amount\s+(?:due|payable)|total\s+(?:due|payable)|balance\s+due|grand\s+total|jumlah\s+(?:perlu\s+)?(?:dibayar|bayaran|perlu\s+bayar))\b/i',
        '/\b(?:total|jumlah)\b/i',
    ];

    /**
     * Lines with these labels hold partial sums, not the amount to pay.
     */
    private const string PARTIAL_TOTAL = '/\bsub[\s-]*total\b|\btotal\s+(?:tax|sst|gst|discount|qty|quantity|items?|units?|kwh)\b/i';

    /**
     * Amounts with exactly two decimals, so account numbers, phone numbers and dotted dates are not mistaken for money.
     */
    private const string AMOUNT = '/(?<![\d.,])-?(?:\d{1,3}(?:,\d{3})+|\d+)\.\d{2}(?!\d|\.\d)/';

    /**
     * Heading lines that name the document rather than the vendor.
     *
     * @var list<string>
     */
    private const array DOCUMENT_TITLES = [
        'invoice', 'tax invoice', 'e invoice', 'einvoice', 'receipt', 'official receipt',
        'bill', 'statement', 'statement of account', 'bil', 'resit', 'penyata', 'original', 'copy',
    ];

    private const int VENDOR_SEARCH_LINES = 15;

    /**
     * @return array{description: string|null, amount: string|null}
     */
    public function handle(string $text): array
    {
        $lines = array_values(array_filter(
            array_map(fn (string $line): string => trim((string) preg_replace('/\s+/', ' ', $line)), preg_split('/\R/', $text) ?: []),
            fn (string $line): bool => $line !== '',
        ));

        return [
            'description' => $this->vendor($lines),
            'amount' => $this->total($lines),
        ];
    }

    /**
     * @param  list<string>  $lines
     */
    private function total(array $lines): ?string
    {
        foreach (self::TOTAL_LABELS as $label) {
            $amount = null;

            foreach ($lines as $index => $line) {
                if (preg_match($label, $line) !== 1 || preg_match(self::PARTIAL_TOTAL, $line) === 1) {
                    continue;
                }

                $amountsOnLine = $this->amounts($line);
                $amountsOnNextLine = $this->amounts($lines[$index + 1] ?? '');

                // A bill can repeat its total (summary box and payment slip); the last one wins.
                $amount = end($amountsOnLine) ?: ($amountsOnNextLine[0] ?? $amount);
            }

            if ($amount !== null) {
                return $amount;
            }
        }

        $allAmounts = $this->amounts(implode("\n", $lines));

        if ($allAmounts === []) {
            return null;
        }

        usort($allAmounts, fn (string $a, string $b): int => (float) $b <=> (float) $a);

        return $allAmounts[0];
    }

    /**
     * @return list<string> Amounts as plain decimals, e.g. "1234.50".
     */
    private function amounts(string $text): array
    {
        preg_match_all(self::AMOUNT, $text, $matches);

        return array_map(fn (string $amount): string => str_replace(',', '', $amount), $matches[0]);
    }

    /**
     * @param  list<string>  $lines
     */
    private function vendor(array $lines): ?string
    {
        foreach (array_slice($lines, 0, self::VENDOR_SEARCH_LINES) as $line) {
            $letters = preg_match_all('/\pL/u', $line);
            $digits = preg_match_all('/\d/', $line);
            $length = mb_strlen($line);
            $normalized = trim((string) preg_replace('/[^a-z]+/', ' ', mb_strtolower($line)));

            if ($letters < 3 || $letters / $length < 0.5 || $digits / $length > 0.2) {
                continue;
            }

            if (in_array($normalized, self::DOCUMENT_TITLES, true) || str_contains($line, ':')) {
                continue;
            }

            $vendor = mb_substr($line, 0, 80);

            return mb_strtoupper($vendor) === $vendor ? mb_convert_case(mb_strtolower($vendor), MB_CASE_TITLE) : $vendor;
        }

        return null;
    }
}
