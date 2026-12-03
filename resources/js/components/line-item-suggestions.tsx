import { router } from '@inertiajs/react';
import { Plus, ScanText, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatMoney } from '@/lib/invoice';
import { destroy as dismissSuggestion } from '@/routes/invoices/appendices/suggestion';
import type { Appendix } from '@/types';

type Props = {
    invoiceId: number;
    appendices: Appendix[];
    currency: string;
    /** Appendices whose suggestion was already added to the form in this session. */
    addedIds: number[];
    onAdd: (
        appendix: Appendix & { line_item_suggestion: { amount: string } },
    ) => void;
};

/**
 * Line items read from the appendices with OCR, for the user to add to the invoice or dismiss.
 */
export default function LineItemSuggestions({
    invoiceId,
    appendices,
    currency,
    addedIds,
    onAdd,
}: Props) {
    const visible = appendices.filter((appendix) => {
        const status = appendix.line_item_suggestion?.status;

        return (
            (status === 'pending' ||
                status === 'ready' ||
                status === 'no_match' ||
                status === 'failed') &&
            !addedIds.includes(appendix.id)
        );
    });

    if (visible.length === 0) {
        return null;
    }

    function dismiss(appendix: Appendix) {
        router.delete(
            dismissSuggestion.url({
                invoice: invoiceId,
                appendix: appendix.id,
            }),
            { preserveScroll: true, only: ['invoice'] },
        );
    }

    return (
        <div className="space-y-2 rounded-md border border-dashed p-3">
            <p className="flex items-center gap-2 text-sm font-medium">
                <ScanText className="size-4 text-muted-foreground" />
                Suggested from appendices
            </p>
            <ul className="divide-y text-sm">
                {visible.map((appendix) => {
                    const suggestion = appendix.line_item_suggestion!;
                    const amount = suggestion.amount;

                    return (
                        <li
                            key={appendix.id}
                            className="flex flex-wrap items-center gap-x-3 gap-y-1 py-2"
                        >
                            <span className="min-w-0 flex-1">
                                {suggestion.status === 'pending' ? (
                                    <span className="flex items-center gap-2 text-muted-foreground">
                                        <Spinner />
                                        Reading {appendix.file_name}…
                                    </span>
                                ) : (
                                    <>
                                        <span className="font-medium">
                                            {suggestion.description ??
                                                appendix.file_name}
                                        </span>
                                        <span className="block truncate text-xs text-muted-foreground">
                                            {suggestion.status === 'ready' &&
                                                `from ${appendix.file_name}`}
                                            {suggestion.status === 'no_match' &&
                                                `No total found in ${appendix.file_name}`}
                                            {suggestion.status === 'failed' &&
                                                `${appendix.file_name} could not be read`}
                                        </span>
                                    </>
                                )}
                            </span>
                            {suggestion.status === 'ready' && amount && (
                                <span className="tabular-nums">
                                    {formatMoney(
                                        Math.round(Number(amount) * 100),
                                        currency,
                                    )}
                                </span>
                            )}
                            {suggestion.status !== 'pending' && (
                                <div className="flex gap-1">
                                    {suggestion.status === 'ready' &&
                                        amount && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    onAdd({
                                                        ...appendix,
                                                        line_item_suggestion: {
                                                            ...suggestion,
                                                            amount,
                                                        },
                                                    })
                                                }
                                            >
                                                <Plus />
                                                Add
                                            </Button>
                                        )}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={`Dismiss suggestion from ${appendix.file_name}`}
                                        onClick={() => dismiss(appendix)}
                                    >
                                        <X />
                                    </Button>
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
