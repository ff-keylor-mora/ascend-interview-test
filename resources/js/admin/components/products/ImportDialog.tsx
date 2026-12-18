import { router, useForm } from '@inertiajs/react';
import { FileSpreadsheet, Upload } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import type { ImportPreview } from '../../types';
import { Button } from '../ui/button';
import { Dialog, DialogClose, DialogContent, DialogTrigger } from '../ui/dialog';

export function ImportDialog() {
    const [open, setOpen] = useState(false);
    const [preview, setPreview] = useState<ImportPreview | null>(null);
    const [saving, setSaving] = useState(false);
    const upload = useForm<{ file: File | null }>({ file: null });

    function reset() {
        setPreview(null);
        upload.reset();
        upload.clearErrors();
    }

    function submitFile(event: FormEvent) {
        event.preventDefault();
        // The server answers with flash data containing the preview (nothing is saved yet).
        upload.post('/admin/products/import/preview', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: (page) => setPreview(page.flash.importPreview ?? null),
        });
    }

    function confirmImport() {
        if (!preview) return;
        setSaving(true);
        router.post(
            '/admin/products/import',
            { token: preview.token },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    reset();
                },
                onFinish: () => setSaving(false),
            },
        );
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(value) => {
                setOpen(value);
                if (!value) reset();
            }}
        >
            <DialogTrigger asChild>
                <Button variant="secondary">
                    <FileSpreadsheet /> Import
                </Button>
            </DialogTrigger>
            <DialogContent
                title={preview ? 'Check the import' : 'Import from a spreadsheet'}
                description={
                    preview
                        ? `We read ${preview.total} ${preview.total === 1 ? 'row' : 'rows'} from your file.`
                        : 'Use an Excel (.xlsx) or CSV file with one product name per row in the first column (column A). A header row like “Product” is skipped.'
                }
            >
                {!preview ? (
                    <form onSubmit={submitFile} className="space-y-4">
                        <div>
                            <label htmlFor="import-file" className="mb-1.5 block text-sm font-semibold">
                                Spreadsheet file
                            </label>
                            <input
                                id="import-file"
                                type="file"
                                accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                onChange={(e) => upload.setData('file', e.target.files?.[0] ?? null)}
                                aria-invalid={upload.errors.file ? true : undefined}
                                aria-describedby={upload.errors.file ? 'import-file-error' : undefined}
                                className="block w-full rounded-lg border border-dashed border-stone-300 bg-stone-50 p-4 text-base file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-md file:border-0 file:bg-brand-700 file:px-3 file:font-semibold file:text-white"
                            />
                            {upload.errors.file && (
                                <p
                                    id="import-file-error"
                                    role="alert"
                                    className="mt-1.5 text-sm font-medium text-stop-700"
                                >
                                    {upload.errors.file}
                                </p>
                            )}
                        </div>
                        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <DialogClose asChild>
                                <Button variant="secondary">Cancel</Button>
                            </DialogClose>
                            <Button type="submit" disabled={!upload.data.file || upload.processing}>
                                <Upload /> {upload.processing ? 'Reading…' : 'Preview'}
                            </Button>
                        </div>
                    </form>
                ) : (
                    <div className="space-y-4">
                        <PreviewGroup
                            title={`${preview.new.length} new ${preview.new.length === 1 ? 'product' : 'products'} will be added`}
                            items={preview.new}
                            tone="new"
                        />
                        {preview.duplicates.length > 0 && (
                            <PreviewGroup
                                title={`${preview.duplicates.length} skipped — already in the list`}
                                items={preview.duplicates}
                                tone="skip"
                            />
                        )}
                        {preview.invalid.length > 0 && (
                            <PreviewGroup
                                title={`${preview.invalid.length} skipped — name too long`}
                                items={preview.invalid}
                                tone="skip"
                            />
                        )}
                        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <Button variant="secondary" onClick={reset}>
                                Choose another file
                            </Button>
                            <Button onClick={confirmImport} disabled={preview.new.length === 0 || saving}>
                                {preview.new.length === 0
                                    ? 'Nothing new to add'
                                    : `Add ${preview.new.length} ${preview.new.length === 1 ? 'product' : 'products'}`}
                            </Button>
                        </div>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}

function PreviewGroup({ title, items, tone }: { title: string; items: string[]; tone: 'new' | 'skip' }) {
    return (
        <details open={tone === 'new'} className="rounded-lg border border-line">
            <summary className="flex min-h-11 cursor-pointer items-center px-3 font-semibold">
                <span aria-hidden className="mr-2">
                    {tone === 'new' ? '➕' : '⏭️'}
                </span>
                {title}
            </summary>
            {items.length > 0 && (
                <ul className="max-h-48 overflow-y-auto border-t border-line px-3 py-2 text-sm">
                    {items.map((name, i) => (
                        <li key={`${name}-${i}`} className="py-0.5 break-words">
                            {name}
                        </li>
                    ))}
                </ul>
            )}
        </details>
    );
}
