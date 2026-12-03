import { usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import type { Appendix } from '@/types';

/**
 * Reload the invoice every few seconds while any appendix is still being read for a line item suggestion.
 */
export function usePollWhileReadingAppendices(appendices: Appendix[]): void {
    const isReading = appendices.some(
        (appendix) => appendix.line_item_suggestion?.status === 'pending',
    );
    const { start, stop } = usePoll(
        3000,
        { only: ['invoice'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (isReading) {
            start();
        } else {
            stop();
        }
    }, [isReading, start, stop]);
}
