import { useForm } from '@inertiajs/react';
import { FileText, ImageIcon, Plus, Trash2, X } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import LineItemSuggestions from '@/components/line-item-suggestions';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney, invoiceTotalsCents, lineTotalCents } from '@/lib/invoice';
import type { Appendix, InvoiceFormData, InvoiceFormItem } from '@/types';

export const APPENDIX_ACCEPT =
    '.pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg';

type InvoiceFormValues = InvoiceFormData & { appendices: File[] };

type Props = {
    initialValues: InvoiceFormData;
    submitUrl: string;
    method: 'post' | 'put';
    submitLabel: string;
    /** Let the user pick appendix files to upload together with the invoice. */
    withAppendixUpload?: boolean;
    /** The saved invoice's appendices, whose OCR suggestions can be added as line items. */
    suggestionSource?: { invoiceId: number; appendices: Appendix[] };
    cancel?: ReactNode;
};

const emptyItem: InvoiceFormItem = {
    description: '',
    quantity: '1',
    unit_price: '',
};

export default function InvoiceForm({
    initialValues,
    submitUrl,
    method,
    submitLabel,
    withAppendixUpload = false,
    suggestionSource,
    cancel,
}: Props) {
    const form = useForm<InvoiceFormValues>({
        ...initialValues,
        items:
            initialValues.items.length > 0 ? initialValues.items : [emptyItem],
        appendices: [],
        added_suggestions: [],
    });
    const errors = form.errors as Record<string, string | undefined>;
    const totals = invoiceTotalsCents(form.data.items, form.data.tax_rate);
    const currency = /^[A-Z]{3}$/.test(form.data.currency)
        ? form.data.currency
        : 'MYR';

    function updateItem(index: number, changes: Partial<InvoiceFormItem>) {
        form.setData(
            'items',
            form.data.items.map((item, itemIndex) =>
                itemIndex === index ? { ...item, ...changes } : item,
            ),
        );
    }

    function removeItem(index: number) {
        form.setData(
            'items',
            form.data.items.filter((_, itemIndex) => itemIndex !== index),
        );
    }

    function addSuggestion(
        description: string,
        amount: string,
        appendixId: number,
    ) {
        const item = { description, quantity: '1', unit_price: amount };
        const onlyBlankLine =
            form.data.items.length === 1 &&
            form.data.items[0].description === '' &&
            form.data.items[0].unit_price === '';

        form.setData((data) => ({
            ...data,
            items: onlyBlankLine ? [item] : [...data.items, item],
            added_suggestions: [...(data.added_suggestions ?? []), appendixId],
        }));
    }

    function addAppendices(files: FileList | null) {
        if (!files) {
            return;
        }

        form.setData('appendices', [...form.data.appendices, ...files]);
    }

    function removeAppendix(index: number) {
        form.setData(
            'appendices',
            form.data.appendices.filter((_, fileIndex) => fileIndex !== index),
        );
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        form.transform((data) =>
            withAppendixUpload ? data : { ...data, appendices: undefined },
        );
        form.submit(method, submitUrl, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="space-y-6">
            <Card>
                <CardHeader>
                    <CardTitle>Invoice details</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <Field
                        id="number"
                        label="Invoice number"
                        error={errors.number}
                    >
                        <Input
                            id="number"
                            value={form.data.number}
                            onChange={(e) =>
                                form.setData('number', e.target.value)
                            }
                            required
                        />
                    </Field>
                    <Field
                        id="issue_date"
                        label="Issue date"
                        error={errors.issue_date}
                    >
                        <Input
                            id="issue_date"
                            type="date"
                            value={form.data.issue_date}
                            onChange={(e) =>
                                form.setData('issue_date', e.target.value)
                            }
                            required
                        />
                    </Field>
                    <Field
                        id="due_date"
                        label="Due date"
                        error={errors.due_date}
                    >
                        <Input
                            id="due_date"
                            type="date"
                            value={form.data.due_date}
                            onChange={(e) =>
                                form.setData('due_date', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        id="currency"
                        label="Currency"
                        error={errors.currency}
                    >
                        <Input
                            id="currency"
                            value={form.data.currency}
                            onChange={(e) =>
                                form.setData(
                                    'currency',
                                    e.target.value.toUpperCase(),
                                )
                            }
                            maxLength={3}
                            placeholder="MYR"
                            className="uppercase"
                            required
                        />
                    </Field>
                    <Field
                        id="tax_rate"
                        label="Tax rate (%)"
                        error={errors.tax_rate}
                    >
                        <Input
                            id="tax_rate"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            value={form.data.tax_rate}
                            onChange={(e) =>
                                form.setData('tax_rate', e.target.value)
                            }
                            required
                        />
                    </Field>
                </CardContent>
            </Card>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>From</CardTitle>
                        <CardDescription>
                            Your details, as printed on the invoice.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <Field
                            id="from_name"
                            label="Name"
                            error={errors.from_name}
                        >
                            <Input
                                id="from_name"
                                value={form.data.from_name}
                                onChange={(e) =>
                                    form.setData('from_name', e.target.value)
                                }
                                required
                            />
                        </Field>
                        <Field
                            id="from_details"
                            label="Address and contact details"
                            error={errors.from_details}
                        >
                            <Textarea
                                id="from_details"
                                rows={4}
                                value={form.data.from_details}
                                onChange={(e) =>
                                    form.setData('from_details', e.target.value)
                                }
                            />
                        </Field>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Bill to</CardTitle>
                        <CardDescription>
                            The customer receiving this invoice.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <Field
                            id="bill_to_name"
                            label="Name"
                            error={errors.bill_to_name}
                        >
                            <Input
                                id="bill_to_name"
                                value={form.data.bill_to_name}
                                onChange={(e) =>
                                    form.setData('bill_to_name', e.target.value)
                                }
                                required
                            />
                        </Field>
                        <Field
                            id="bill_to_details"
                            label="Address and contact details"
                            error={errors.bill_to_details}
                        >
                            <Textarea
                                id="bill_to_details"
                                rows={4}
                                value={form.data.bill_to_details}
                                onChange={(e) =>
                                    form.setData(
                                        'bill_to_details',
                                        e.target.value,
                                    )
                                }
                            />
                        </Field>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Line items</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    <div className="hidden grid-cols-[1fr_6rem_8rem_8rem_2.25rem] gap-3 text-xs font-medium text-muted-foreground md:grid">
                        <span>Description</span>
                        <span>Qty</span>
                        <span>Unit price</span>
                        <span className="text-right">Amount</span>
                        <span />
                    </div>

                    {form.data.items.map((item, index) => (
                        <div
                            key={index}
                            className="grid grid-cols-2 gap-3 border-b pb-3 last:border-b-0 md:grid-cols-[1fr_6rem_8rem_8rem_2.25rem] md:border-b-0 md:pb-0"
                        >
                            <div className="col-span-2 md:col-span-1">
                                <Input
                                    aria-label={`Line ${index + 1} description`}
                                    placeholder="Description"
                                    value={item.description}
                                    onChange={(e) =>
                                        updateItem(index, {
                                            description: e.target.value,
                                        })
                                    }
                                    required
                                />
                                <InputError
                                    className="mt-1"
                                    message={
                                        errors[`items.${index}.description`]
                                    }
                                />
                            </div>
                            <div>
                                <Input
                                    aria-label={`Line ${index + 1} quantity`}
                                    type="number"
                                    min="0.01"
                                    step="0.01"
                                    value={item.quantity}
                                    onChange={(e) =>
                                        updateItem(index, {
                                            quantity: e.target.value,
                                        })
                                    }
                                    required
                                />
                                <InputError
                                    className="mt-1"
                                    message={errors[`items.${index}.quantity`]}
                                />
                            </div>
                            <div>
                                <Input
                                    aria-label={`Line ${index + 1} unit price`}
                                    type="number"
                                    step="0.01"
                                    placeholder="0.00"
                                    value={item.unit_price}
                                    onChange={(e) =>
                                        updateItem(index, {
                                            unit_price: e.target.value,
                                        })
                                    }
                                    required
                                />
                                <InputError
                                    className="mt-1"
                                    message={
                                        errors[`items.${index}.unit_price`]
                                    }
                                />
                            </div>
                            <div className="flex h-9 items-center text-sm tabular-nums md:justify-end">
                                {formatMoney(lineTotalCents(item), currency)}
                            </div>
                            <div className="flex justify-end">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Remove line ${index + 1}`}
                                    disabled={form.data.items.length === 1}
                                    onClick={() => removeItem(index)}
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </div>
                    ))}

                    <InputError message={errors.items} />

                    {suggestionSource && (
                        <LineItemSuggestions
                            invoiceId={suggestionSource.invoiceId}
                            appendices={suggestionSource.appendices}
                            currency={currency}
                            addedIds={form.data.added_suggestions ?? []}
                            onAdd={(appendix) =>
                                addSuggestion(
                                    appendix.line_item_suggestion.description ??
                                        appendix.file_name,
                                    appendix.line_item_suggestion.amount,
                                    appendix.id,
                                )
                            }
                        />
                    )}

                    <div className="flex flex-col gap-4 pt-2 sm:flex-row sm:items-start sm:justify-between">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                form.setData('items', [
                                    ...form.data.items,
                                    emptyItem,
                                ])
                            }
                        >
                            <Plus />
                            Add line
                        </Button>

                        <dl className="grid w-full max-w-xs grid-cols-2 gap-y-1 text-sm sm:ml-auto">
                            <dt className="text-muted-foreground">Subtotal</dt>
                            <dd className="text-right tabular-nums">
                                {formatMoney(totals.subtotal, currency)}
                            </dd>
                            <dt className="text-muted-foreground">Tax</dt>
                            <dd className="text-right tabular-nums">
                                {formatMoney(totals.tax, currency)}
                            </dd>
                            <dt className="border-t pt-1 font-semibold">
                                Total
                            </dt>
                            <dd className="border-t pt-1 text-right font-semibold tabular-nums">
                                {formatMoney(totals.total, currency)}
                            </dd>
                        </dl>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Notes</CardTitle>
                    <CardDescription>
                        Payment instructions, bank details or a thank-you note.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Textarea
                        id="notes"
                        aria-label="Notes"
                        rows={4}
                        value={form.data.notes}
                        onChange={(e) => form.setData('notes', e.target.value)}
                    />
                    <InputError className="mt-2" message={errors.notes} />
                </CardContent>
            </Card>

            {withAppendixUpload && (
                <Card>
                    <CardHeader>
                        <CardTitle>Appendices</CardTitle>
                        <CardDescription>
                            Invoices from other services, as PDF, PNG or JPEG.
                            They are printed two per landscape page after the
                            invoice.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {form.data.appendices.length > 0 && (
                            <ul className="divide-y rounded-md border">
                                {form.data.appendices.map((file, index) => (
                                    <li
                                        key={`${file.name}-${index}`}
                                        className="flex items-center gap-3 px-3 py-2 text-sm"
                                    >
                                        {file.type === 'application/pdf' ? (
                                            <FileText className="size-4 shrink-0 text-muted-foreground" />
                                        ) : (
                                            <ImageIcon className="size-4 shrink-0 text-muted-foreground" />
                                        )}
                                        <span className="min-w-0 flex-1 truncate">
                                            {file.name}
                                        </span>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon-sm"
                                            aria-label={`Remove ${file.name}`}
                                            onClick={() =>
                                                removeAppendix(index)
                                            }
                                        >
                                            <X />
                                        </Button>
                                        <InputError
                                            message={
                                                errors[`appendices.${index}`]
                                            }
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                        <Input
                            type="file"
                            aria-label="Add appendices"
                            multiple
                            accept={APPENDIX_ACCEPT}
                            onChange={(e) => {
                                addAppendices(e.target.files);
                                e.target.value = '';
                            }}
                        />
                        <InputError message={errors.appendices} />
                    </CardContent>
                </Card>
            )}

            <div className="flex items-center gap-3">
                <Button type="submit" disabled={form.processing}>
                    {form.processing && <Spinner />}
                    {submitLabel}
                </Button>
                {cancel}
                {form.progress && (
                    <span className="text-sm text-muted-foreground">
                        Uploading… {form.progress.percentage}%
                    </span>
                )}
            </div>
        </form>
    );
}

function Field({
    id,
    label,
    error,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid content-start gap-2">
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
