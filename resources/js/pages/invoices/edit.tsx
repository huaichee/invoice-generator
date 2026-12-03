import { Head, Link, setLayoutProps } from '@inertiajs/react';
import Heading from '@/components/heading';
import InvoiceAppendices from '@/components/invoice-appendices';
import InvoiceForm from '@/components/invoice-form';
import { Button } from '@/components/ui/button';
import { usePollWhileReadingAppendices } from '@/hooks/use-poll-while-reading-appendices';
import { edit, index, show, update } from '@/routes/invoices';
import type { BreadcrumbItem, Invoice } from '@/types';

type Props = {
    invoice: Invoice;
};

export default function EditInvoice({ invoice }: Props) {
    const appendices = invoice.appendices ?? [];
    usePollWhileReadingAppendices(appendices);

    setLayoutProps<{ breadcrumbs: BreadcrumbItem[] }>({
        breadcrumbs: [
            { title: 'Invoices', href: index() },
            { title: invoice.number, href: show(invoice.id) },
            { title: 'Edit', href: edit(invoice.id) },
        ],
    });

    return (
        <>
            <Head title={`Edit ${invoice.number}`} />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <Heading title={`Edit invoice ${invoice.number}`} />

                <InvoiceForm
                    key={invoice.id}
                    initialValues={{
                        number: invoice.number,
                        issue_date: invoice.issue_date,
                        due_date: invoice.due_date ?? '',
                        currency: invoice.currency,
                        from_name: invoice.from_name,
                        from_details: invoice.from_details ?? '',
                        bill_to_name: invoice.bill_to_name,
                        bill_to_details: invoice.bill_to_details ?? '',
                        tax_rate: invoice.tax_rate,
                        notes: invoice.notes ?? '',
                        items: invoice.items.map((item) => ({
                            description: item.description,
                            quantity: item.quantity,
                            unit_price: item.unit_price,
                        })),
                    }}
                    submitUrl={update.url(invoice.id)}
                    method="put"
                    submitLabel="Save invoice"
                    suggestionSource={{ invoiceId: invoice.id, appendices }}
                    cancel={
                        <Button variant="ghost" asChild>
                            <Link href={show(invoice.id)}>Cancel</Link>
                        </Button>
                    }
                />

                <InvoiceAppendices
                    invoiceId={invoice.id}
                    appendices={appendices}
                />
            </div>
        </>
    );
}
