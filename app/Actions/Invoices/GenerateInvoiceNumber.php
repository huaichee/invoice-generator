<?php

namespace App\Actions\Invoices;

use App\Models\User;

class GenerateInvoiceNumber
{
    /**
     * Suggest the next unused invoice number for the user.
     *
     * The user's most recent number is incremented while keeping its prefix and
     * zero padding, e.g. "INV-2026-009" becomes "INV-2026-010".
     */
    public function handle(User $user): string
    {
        $latestNumber = $user->invoices()->latest('id')->value('number');

        $candidate = is_string($latestNumber)
            ? $this->increment($latestNumber)
            : 'INV-0001';

        while ($user->invoices()->where('number', $candidate)->exists()) {
            $candidate = $this->increment($candidate);
        }

        return $candidate;
    }

    private function increment(string $number): string
    {
        if (preg_match('/^(.*?)(\d+)$/', $number, $matches) !== 1) {
            return $number.'-2';
        }

        [, $prefix, $digits] = $matches;

        return $prefix.str_pad((string) ((int) $digits + 1), strlen($digits), '0', STR_PAD_LEFT);
    }
}
