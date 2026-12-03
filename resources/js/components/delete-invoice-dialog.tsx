import { router } from '@inertiajs/react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { destroy } from '@/routes/invoices';

type Props = {
    invoice: { id: number; number: string } | null;
    onOpenChange: (open: boolean) => void;
};

export default function DeleteInvoiceDialog({ invoice, onOpenChange }: Props) {
    return (
        <AlertDialog open={invoice !== null} onOpenChange={onOpenChange}>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>
                        Delete invoice {invoice?.number}?
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        The invoice and all of its appendices will be deleted
                        permanently.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        variant="destructive"
                        onClick={() =>
                            invoice && router.delete(destroy.url(invoice.id))
                        }
                    >
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
