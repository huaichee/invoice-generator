export type LineItemSuggestionStatus =
    | 'pending'
    | 'ready'
    | 'no_match'
    | 'failed'
    | 'added'
    | 'dismissed';

export type LineItemSuggestion = {
    status: LineItemSuggestionStatus;
    description?: string | null;
    amount?: string | null;
};

export type Appendix = {
    id: number;
    file_name: string;
    mime_type: string;
    size: string;
    url: string;
    line_item_suggestion: LineItemSuggestion | null;
};

export type InvoiceItem = {
    id: number;
    description: string;
    quantity: string;
    unit_price: string;
    line_total_cents: number;
};

export type Invoice = {
    id: number;
    number: string;
    issue_date: string;
    due_date: string | null;
    currency: string;
    from_name: string;
    from_details: string | null;
    bill_to_name: string;
    bill_to_details: string | null;
    tax_rate: string;
    notes: string | null;
    items: InvoiceItem[];
    subtotal_cents: number;
    tax_cents: number;
    total_cents: number;
    appendices?: Appendix[];
    appendices_count?: number;
};

export type InvoiceFormItem = {
    description: string;
    quantity: string;
    unit_price: string;
};

export type InvoiceFormData = {
    number: string;
    issue_date: string;
    due_date: string;
    currency: string;
    from_name: string;
    from_details: string;
    bill_to_name: string;
    bill_to_details: string;
    tax_rate: string;
    notes: string;
    items: InvoiceFormItem[];
    added_suggestions?: number[];
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
