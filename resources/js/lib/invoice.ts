import type { InvoiceFormItem } from '@/types';

function toHundredths(value: string): number {
    const parsed = Number.parseFloat(value);

    return Number.isFinite(parsed) ? Math.round(parsed * 100) : 0;
}

/**
 * Divide and round half away from zero, matching the server's cent rounding.
 */
function roundedDivide(value: number, divisor: number): number {
    return Math.sign(value) * Math.round(Math.abs(value) / divisor);
}

export function lineTotalCents(item: InvoiceFormItem): number {
    return roundedDivide(
        toHundredths(item.quantity) * toHundredths(item.unit_price),
        100,
    );
}

export function invoiceTotalsCents(
    items: InvoiceFormItem[],
    taxRate: string,
): { subtotal: number; tax: number; total: number } {
    const subtotal = items.reduce((sum, item) => sum + lineTotalCents(item), 0);
    const tax = roundedDivide(subtotal * toHundredths(taxRate), 10000);

    return { subtotal, tax, total: subtotal + tax };
}

export function formatMoney(cents: number, currency: string): string {
    const amount = cents / 100;

    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency,
            currencyDisplay: 'code',
        }).format(amount);
    } catch {
        return `${currency} ${amount.toFixed(2)}`;
    }
}

export function formatQuantity(value: string): string {
    return String(Number.parseFloat(value));
}

export function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(`${value}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
