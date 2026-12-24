import { Link } from '@inertiajs/react';
import { Download, Plus, Upload } from 'lucide-react';
import { buttonClass } from '@/components/ui/button';

/** Export, import and add buttons above a list. Export is a plain link because it downloads a file. */
export function ListActions({ url, addLabel }: { url: string; addLabel: string }) {
    return (
        <div className="flex flex-wrap gap-2">
            <a href={`${url}/export`} className={buttonClass('secondary')}>
                <Download className="size-4" />
                Export
            </a>
            <Link href={`${url}/import`} className={buttonClass('secondary')}>
                <Upload className="size-4" />
                Import
            </Link>
            <Link href={`${url}/create`} className={buttonClass()}>
                <Plus className="size-4" />
                {addLabel}
            </Link>
        </div>
    );
}
