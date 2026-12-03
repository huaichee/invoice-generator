import { Head, Link, router } from '@inertiajs/react';
import {
    Copy,
    Download,
    FileText,
    MoreHorizontal,
    Paperclip,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import DeleteInvoiceDialog from '@/components/delete-invoice-dialog';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate, formatMoney } from '@/lib/invoice';
import { create, duplicate, edit, index, pdf, show } from '@/routes/invoices';
import type { Invoice, Paginated } from '@/types';

type Props = {
    invoices: Paginated<Invoice>;
};

export default function InvoicesIndex({ invoices }: Props) {
    const [invoiceToDelete, setInvoiceToDelete] = useState<Invoice | null>(
        null,
    );

    return (
        <>
            <Head title="Invoices" />

            <div className="space-y-6 p-4 md:p-6">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Invoices"
                        description="Create, clone and export your invoices."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus />
                            New invoice
                        </Link>
                    </Button>
                </div>

                {invoices.data.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <FileText />
                            </EmptyMedia>
                            <EmptyTitle>No invoices yet</EmptyTitle>
                            <EmptyDescription>
                                Create your first invoice and attach other
                                services' invoices as appendices.
                            </EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus />
                                    New invoice
                                </Link>
                            </Button>
                        </EmptyContent>
                    </Empty>
                ) : (
                    <div className="rounded-lg border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Number</TableHead>
                                    <TableHead>Bill to</TableHead>
                                    <TableHead>Issued</TableHead>
                                    <TableHead>Due</TableHead>
                                    <TableHead className="text-right">
                                        Total
                                    </TableHead>
                                    <TableHead className="w-12" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {invoices.data.map((invoice) => (
                                    <TableRow
                                        key={invoice.id}
                                        className="cursor-pointer"
                                        onClick={() =>
                                            router.visit(show(invoice.id))
                                        }
                                    >
                                        <TableCell className="font-medium">
                                            <Link
                                                href={show(invoice.id)}
                                                className="hover:underline"
                                                onClick={(e) =>
                                                    e.stopPropagation()
                                                }
                                            >
                                                {invoice.number}
                                            </Link>
                                            {(invoice.appendices_count ?? 0) >
                                                0 && (
                                                <span
                                                    className="ml-2 inline-flex items-center gap-0.5 text-xs text-muted-foreground"
                                                    title="Appendices"
                                                >
                                                    <Paperclip className="size-3" />
                                                    {invoice.appendices_count}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {invoice.bill_to_name}
                                        </TableCell>
                                        <TableCell>
                                            {formatDate(invoice.issue_date)}
                                        </TableCell>
                                        <TableCell>
                                            {formatDate(invoice.due_date)}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatMoney(
                                                invoice.total_cents,
                                                invoice.currency,
                                            )}
                                        </TableCell>
                                        <TableCell
                                            onClick={(e) => e.stopPropagation()}
                                        >
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        aria-label={`Actions for ${invoice.number}`}
                                                    >
                                                        <MoreHorizontal />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuItem asChild>
                                                        <Link
                                                            href={edit(
                                                                invoice.id,
                                                            )}
                                                        >
                                                            <Pencil />
                                                            Edit
                                                        </Link>
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            router.post(
                                                                duplicate.url(
                                                                    invoice.id,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <Copy />
                                                        Clone
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem asChild>
                                                        <a
                                                            href={pdf.url(
                                                                invoice.id,
                                                                {
                                                                    query: {
                                                                        download: 1,
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            <Download />
                                                            Download PDF
                                                        </a>
                                                    </DropdownMenuItem>
                                                    <DropdownMenuSeparator />
                                                    <DropdownMenuItem
                                                        variant="destructive"
                                                        onSelect={() =>
                                                            setInvoiceToDelete(
                                                                invoice,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 />
                                                        Delete
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                {invoices.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm text-muted-foreground">
                        <span>
                            Showing {invoices.from}–{invoices.to} of{' '}
                            {invoices.total}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!invoices.prev_page_url}
                                asChild={!!invoices.prev_page_url}
                            >
                                {invoices.prev_page_url ? (
                                    <Link href={invoices.prev_page_url}>
                                        Previous
                                    </Link>
                                ) : (
                                    'Previous'
                                )}
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!invoices.next_page_url}
                                asChild={!!invoices.next_page_url}
                            >
                                {invoices.next_page_url ? (
                                    <Link href={invoices.next_page_url}>
                                        Next
                                    </Link>
                                ) : (
                                    'Next'
                                )}
                            </Button>
                        </div>
                    </div>
                )}
            </div>

            <DeleteInvoiceDialog
                invoice={invoiceToDelete}
                onOpenChange={(open) => !open && setInvoiceToDelete(null)}
            />
        </>
    );
}

InvoicesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Invoices',
            href: index(),
        },
    ],
};
