import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InvoiceForm from '@/components/invoice-form';
import { Button } from '@/components/ui/button';
import { create, index, store } from '@/routes/invoices';
import type { InvoiceFormData } from '@/types';

type Props = {
    defaults: Pick<
        InvoiceFormData,
        | 'number'
        | 'issue_date'
        | 'currency'
        | 'from_name'
        | 'from_details'
        | 'tax_rate'
    > & { due_date: string | null };
};

export default function CreateInvoice({ defaults }: Props) {
    return (
        <>
            <Head title="New invoice" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <Heading
                    title="New invoice"
                    description="Fill in the invoice and attach any appendices."
                />

                <InvoiceForm
                    initialValues={{
                        ...defaults,
                        due_date: defaults.due_date ?? '',
                        bill_to_name: '',
                        bill_to_details: '',
                        notes: '',
                        items: [],
                    }}
                    submitUrl={store.url()}
                    method="post"
                    submitLabel="Create invoice"
                    withAppendixUpload
                    cancel={
                        <Button variant="ghost" asChild>
                            <Link href={index()}>Cancel</Link>
                        </Button>
                    }
                />
            </div>
        </>
    );
}

CreateInvoice.layout = {
    breadcrumbs: [
        { title: 'Invoices', href: index() },
        { title: 'New invoice', href: create() },
    ],
};
