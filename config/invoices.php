<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    |
    | The ISO 4217 currency code suggested for a user's first invoice. Later
    | invoices default to the currency of the user's most recent invoice.
    |
    */

    'default_currency' => env('INVOICE_DEFAULT_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Appendix Storage
    |--------------------------------------------------------------------------
    |
    | Appendices are other parties' invoices, so they are kept on a private
    | disk and only served to the invoice owner through the application.
    |
    */

    'appendix_disk' => env('INVOICE_APPENDIX_DISK', 'local'),

    'appendix_max_kilobytes' => (int) env('INVOICE_APPENDIX_MAX_KILOBYTES', 10240),

    /*
    |--------------------------------------------------------------------------
    | Ghostscript
    |--------------------------------------------------------------------------
    |
    | PDFs saved with compressed cross-reference streams (PDF 1.5+) cannot be
    | read by the free FPDI parser. Such appendices are first rewritten as
    | PDF 1.4 with Ghostscript. Set the binary path if "gs" is not on PATH.
    |
    */

    'ghostscript_binary' => env('GHOSTSCRIPT_BINARY', 'gs'),

];
