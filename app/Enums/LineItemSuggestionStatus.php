<?php

namespace App\Enums;

/**
 * Where an appendix stands in suggesting a line item from its text.
 */
enum LineItemSuggestionStatus: string
{
    /** The appendix is waiting to be read. */
    case Pending = 'pending';

    /** A total was found and is waiting for the user to add or dismiss it. */
    case Ready = 'ready';

    /** The text was read but no total could be found in it. */
    case NoMatch = 'no_match';

    /** The appendix could not be read. */
    case Failed = 'failed';

    /** The user added the suggestion to the invoice. */
    case Added = 'added';

    /** The user dismissed the suggestion. */
    case Dismissed = 'dismissed';
}
