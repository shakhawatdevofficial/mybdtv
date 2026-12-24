import { Link, useForm } from '@inertiajs/react';
import { Download, FileSpreadsheet } from 'lucide-react';
import type { SyntheticEvent } from 'react';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';

interface CsvImportProps {
    /** The list's own address, such as /admin/channels. */
    url: string;
    title: string;
    description: string;
    notes: string[];
}

export function CsvImport({ url, title, description, notes }: CsvImportProps) {
    const { data, setData, post, processing, errors, clearErrors } = useForm({ file: null as File | null });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        post(`${url}/import`);
    };

    return (
        <PanelLayout
            title={title}
            description={description}
            action={
                <a href={`${url}/import/sample`} className={buttonClass('secondary')}>
                    <Download className="size-4" />
                    Sample file
                </a>
            }
        >
            <Card className="max-w-3xl">
                <form onSubmit={submit} className="p-5 sm:p-6">
                    <label className="flex cursor-pointer flex-col items-center rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center transition-colors duration-200 hover:border-accent-500 hover:bg-slate-50 has-focus-visible:border-accent-500 has-focus-visible:ring-2 has-focus-visible:ring-accent-500/20">
                        <FileSpreadsheet className="size-7 text-accent-600" />
                        <span className="mt-2 max-w-full truncate text-sm font-semibold text-slate-900">{data.file?.name ?? 'Choose a CSV file'}</span>
                        <span className="mt-0.5 text-sm text-slate-500">Up to 5,000 rows and 5 MB</span>
                        <input
                            type="file"
                            accept=".csv,text/csv"
                            className="sr-only"
                            aria-describedby={errors.file ? 'import-error' : undefined}
                            onChange={(event) => {
                                const file = event.target.files?.[0];
                                event.target.value = '';

                                if (file) {
                                    clearErrors();
                                    setData('file', file);
                                }
                            }}
                        />
                    </label>

                    {errors.file && (
                        <p
                            id="import-error"
                            role="alert"
                            className="mt-4 animate-fade-up rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm leading-6 break-words whitespace-pre-line text-red-800"
                        >
                            {errors.file}
                        </p>
                    )}

                    <ul className="mt-5 list-disc space-y-1 pl-5 text-sm text-slate-600">
                        {notes.map((note) => (
                            <li key={note}>{note}</li>
                        ))}
                    </ul>

                    <div className="mt-6 flex gap-3">
                        <Button disabled={processing || !data.file}>{processing ? 'Importing…' : 'Import'}</Button>
                        <Link href={url} className={buttonClass('secondary')}>
                            Cancel
                        </Link>
                    </div>
                </form>
            </Card>
        </PanelLayout>
    );
}
