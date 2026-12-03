import { router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ExternalLink,
    FileText,
    ImageIcon,
    Trash2,
    Upload,
} from 'lucide-react';
import { useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { APPENDIX_ACCEPT } from '@/components/invoice-form';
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
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import {
    destroy as destroyAppendix,
    order as orderAppendices,
    store as storeAppendices,
} from '@/routes/invoices/appendices';
import type { Appendix } from '@/types';

type Props = {
    invoiceId: number;
    appendices: Appendix[];
};

export default function InvoiceAppendices({ invoiceId, appendices }: Props) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [uploading, setUploading] = useState(false);
    const [uploadProgress, setUploadProgress] = useState<number | null>(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [pendingRemoval, setPendingRemoval] = useState<Appendix | null>(null);

    function upload(files: FileList | null) {
        if (!files || files.length === 0) {
            return;
        }

        router.post(
            storeAppendices.url(invoiceId),
            { files: [...files] },
            {
                preserveScroll: true,
                forceFormData: true,
                onStart: () => {
                    setErrors({});
                    setUploading(true);
                },
                onProgress: (progress) =>
                    setUploadProgress(progress?.percentage ?? null),
                onError: (validationErrors) => setErrors(validationErrors),
                onFinish: () => {
                    setUploading(false);
                    setUploadProgress(null);

                    if (fileInput.current) {
                        fileInput.current.value = '';
                    }
                },
            },
        );
    }

    function move(index: number, offset: -1 | 1) {
        const ids = appendices.map((appendix) => appendix.id);
        const target = index + offset;

        [ids[index], ids[target]] = [ids[target], ids[index]];

        router.put(
            orderAppendices.url(invoiceId),
            { order: ids },
            { preserveScroll: true },
        );
    }

    function remove(appendix: Appendix) {
        router.delete(
            destroyAppendix.url({ invoice: invoiceId, appendix: appendix.id }),
            {
                preserveScroll: true,
                onFinish: () => setPendingRemoval(null),
            },
        );
    }

    const uploadErrors = Object.entries(errors)
        .filter(([key]) => key === 'files' || key.startsWith('files.'))
        .map(([, message]) => message);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Appendices</CardTitle>
                <CardDescription>
                    Invoices from other services, as PDF, PNG or JPEG. They are
                    printed in this order, two per landscape page, after the
                    invoice. Changes here are saved straight away.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3">
                {appendices.length > 0 ? (
                    <ol className="divide-y rounded-md border">
                        {appendices.map((appendix, index) => (
                            <li
                                key={appendix.id}
                                className="flex items-center gap-3 px-3 py-2 text-sm"
                            >
                                <span className="w-5 text-right text-muted-foreground tabular-nums">
                                    {index + 1}
                                </span>
                                {appendix.mime_type === 'application/pdf' ? (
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
                                <span className="hidden text-xs text-muted-foreground sm:inline">
                                    {appendix.size}
                                </span>
                                <div className="flex">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={`Move ${appendix.file_name} up`}
                                        disabled={index === 0}
                                        onClick={() => move(index, -1)}
                                    >
                                        <ArrowUp />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={`Move ${appendix.file_name} down`}
                                        disabled={
                                            index === appendices.length - 1
                                        }
                                        onClick={() => move(index, 1)}
                                    >
                                        <ArrowDown />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label={`Remove ${appendix.file_name}`}
                                        onClick={() =>
                                            setPendingRemoval(appendix)
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ol>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        No appendices attached.
                    </p>
                )}

                <input
                    ref={fileInput}
                    type="file"
                    className="hidden"
                    multiple
                    accept={APPENDIX_ACCEPT}
                    onChange={(e) => upload(e.target.files)}
                />
                <div className="flex items-center gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={uploading}
                        onClick={() => fileInput.current?.click()}
                    >
                        {uploading ? <Spinner /> : <Upload />}
                        Add files
                    </Button>
                    {uploadProgress !== null && (
                        <span className="text-sm text-muted-foreground">
                            Uploading… {uploadProgress}%
                        </span>
                    )}
                </div>
                {uploadErrors.map((message) => (
                    <InputError key={message} message={message} />
                ))}
            </CardContent>

            <AlertDialog
                open={pendingRemoval !== null}
                onOpenChange={(open) => !open && setPendingRemoval(null)}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Remove appendix?</AlertDialogTitle>
                        <AlertDialogDescription>
                            {pendingRemoval?.file_name} will be deleted from
                            this invoice.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        <AlertDialogAction
                            variant="destructive"
                            onClick={() =>
                                pendingRemoval && remove(pendingRemoval)
                            }
                        >
                            Remove
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </Card>
    );
}
