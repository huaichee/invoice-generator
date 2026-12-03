import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    Copy,
    Download,
    ExternalLink,
    FileText,
    ImageIcon,
    Pencil,
    Printer,
    ScanText,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import DeleteInvoiceDialog from '@/components/delete-invoice-dialog';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { usePollWhileReadingAppendices } from '@/hooks/use-poll-while-reading-appendices';
import { formatDate, formatMoney, formatQuantity } from '@/lib/invoice';
import { duplicate, edit, index, pdf, show } from '@/routes/invoices';
import type { BreadcrumbItem, Invoice } from '@/types';

type Props = {
    invoice: Invoice;
};

export default function ShowInvoice({ invoice }: Props) {
    const [confirmingDeletion, setConfirmingDeletion] = useState(false);
    const appendices = invoice.appendices ?? [];
    usePollWhileReadingAppendices(appendices);
    const suggestionCount = appendices.filter(
        (appendix) => appendix.line_item_suggestion?.status === 'ready',
    ).length;
    const money = (cents: number) => formatMoney(cents, invoice.currency);

    setLayoutProps<{ breadcrumbs: BreadcrumbItem[] }>({
        breadcrumbs: [
            { title: 'Invoices', href: index() },
            { title: invoice.number, href: show(invoice.id) },
        ],
    });

    return (
        <>
            <Head title={`Invoice ${invoice.number}`} />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h1 className="text-xl font-semibold tracking-tight">
                            Invoice {invoice.number}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {invoice.bill_to_name} ·{' '}
                            {money(invoice.total_cents)}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild>
                            <a
                                href={pdf.url(invoice.id)}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Printer />
                                Open PDF
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <a
                                href={pdf.url(invoice.id, {
                                    query: { download: 1 },
                                })}
                            >
                                <Download />
                                Download
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <Link href={edit(invoice.id)}>
                                <Pencil />
                                Edit
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(duplicate.url(invoice.id))
                            }
                        >
                            <Copy />
                            Clone
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Delete invoice"
                            onClick={() => setConfirmingDeletion(true)}
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </div>

                {suggestionCount > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-dashed px-4 py-3 text-sm">
                        <span className="flex items-center gap-2">
                            <ScanText className="size-4 text-muted-foreground" />
                            {suggestionCount === 1
                                ? '1 line item was read from the appendices.'
                                : `${suggestionCount} line items were read from the appendices.`}
                        </span>
                        <Button variant="outline" size="sm" asChild>
                            <Link href={edit(invoice.id)}>Review</Link>
                        </Button>
                    </div>
                )}

                <Card>
                    <CardContent className="space-y-8">
                        <div className="grid gap-6 sm:grid-cols-3">
                            <Party
                                label="From"
                                name={invoice.from_name}
                                details={invoice.from_details}
                            />
                            <Party
                                label="Bill to"
                                name={invoice.bill_to_name}
                                details={invoice.bill_to_details}
                            />
                            <dl className="grid grid-cols-2 content-start gap-y-1 text-sm">
                                <dt className="text-muted-foreground">
                                    Issue date
                                </dt>
                                <dd className="text-right">
                                    {formatDate(invoice.issue_date)}
                                </dd>
                                <dt className="text-muted-foreground">
                                    Due date
                                </dt>
                                <dd className="text-right">
                                    {formatDate(invoice.due_date)}
                                </dd>
                            </dl>
                        </div>

                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Description</TableHead>
                                    <TableHead className="text-right">
                                        Qty
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Unit price
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Amount
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {invoice.items.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell className="whitespace-normal">
                                            {item.description}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatQuantity(item.quantity)}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {Number(item.unit_price).toFixed(2)}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {money(item.line_total_cents)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>

                        <dl className="ml-auto grid max-w-xs grid-cols-2 gap-y-1 text-sm">
                            <dt className="text-muted-foreground">Subtotal</dt>
                            <dd className="text-right tabular-nums">
                                {money(invoice.subtotal_cents)}
                            </dd>
                            <dt className="text-muted-foreground">
                                Tax ({formatQuantity(invoice.tax_rate)}%)
                            </dt>
                            <dd className="text-right tabular-nums">
                                {money(invoice.tax_cents)}
                            </dd>
                            <dt className="border-t pt-1 font-semibold">
                                Total
                            </dt>
                            <dd className="border-t pt-1 text-right font-semibold tabular-nums">
                                {money(invoice.total_cents)}
                            </dd>
                        </dl>

                        {invoice.notes && (
                            <div className="space-y-1 text-sm">
                                <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                    Notes
                                </p>
                                <p className="whitespace-pre-line">
                                    {invoice.notes}
                                </p>
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Appendices</CardTitle>
                        <CardDescription>
                            Included in the PDF after the invoice, two per
                            landscape page.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {appendices.length > 0 ? (
                            <ol className="divide-y rounded-md border">
                                {appendices.map((appendix, position) => (
                                    <li
                                        key={appendix.id}
                                        className="flex items-center gap-3 px-3 py-2 text-sm"
                                    >
                                        <span className="w-5 text-right text-muted-foreground tabular-nums">
                                            {position + 1}
                                        </span>
                                        {appendix.mime_type ===
                                        'application/pdf' ? (
                                            <FileText className="size-4 shrink-0 text-muted-foreground" />
                                        ) : (
                                            <ImageIcon className="size-4 shrink-0 text-muted-foreground" />
                                        )}
                                        <a
                                            href={appendix.url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="min-w-0 flex-1 truncate hover:underline"
                                        >
                                            {appendix.file_name}
                                            <ExternalLink className="ml-1 inline size-3 text-muted-foreground" />
                                        </a>
                                        <span className="text-xs text-muted-foreground">
                                            {appendix.size}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                No appendices attached.{' '}
                                <Link
                                    href={edit(invoice.id)}
                                    className="underline underline-offset-4"
                                >
                                    Add some
                                </Link>
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>

            <DeleteInvoiceDialog
                invoice={confirmingDeletion ? invoice : null}
                onOpenChange={setConfirmingDeletion}
            />
        </>
    );
}

function Party({
    label,
    name,
    details,
}: {
    label: string;
    name: string;
    details: string | null;
}) {
    return (
        <div className="space-y-1 text-sm">
            <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </p>
            <p className="font-medium">{name}</p>
            {details && (
                <p className="whitespace-pre-line text-muted-foreground">
                    {details}
                </p>
            )}
        </div>
    );
}
