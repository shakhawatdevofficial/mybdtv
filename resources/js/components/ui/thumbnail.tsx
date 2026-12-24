import { ImageIcon } from 'lucide-react';

/** A small logo or picture, shown whole, with an icon when there is none. */
export function Thumbnail({ url, className = 'size-9' }: { url: string | null; className?: string }) {
    return (
        <span className={`flex shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50 ${className}`}>
            {url ? <img src={url} alt="" loading="lazy" className="size-full object-contain" /> : <ImageIcon className="size-4 text-slate-400" />}
        </span>
    );
}
