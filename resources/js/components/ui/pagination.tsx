import { Link } from '@inertiajs/react';
import type { Paginated } from '@/types';

/** Laravel labels the outer links with HTML entities, so those two get their own text. */
function linkLabel(label: string, index: number, total: number) {
    if (index === 0) {
        return 'Previous';
    }

    return index === total - 1 ? 'Next' : label;
}

export function Pagination({ meta }: { meta: Paginated<unknown>['meta'] }) {
    if (meta.last_page <= 1) {
        return null;
    }

    return (
        <nav aria-label="Pagination" className="flex flex-wrap gap-1.5">
            {meta.links.map((link, index) => {
                const label = linkLabel(link.label, index, meta.links.length);
                const className = `flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-sm font-medium ${
                    link.active ? 'bg-emerald-600 text-white' : 'text-slate-600'
                }`;

                return link.url ? (
                    <Link
                        key={index}
                        href={link.url}
                        preserveScroll
                        aria-current={link.active ? 'page' : undefined}
                        className={`${className} ${link.active ? '' : 'hover:bg-slate-100'}`}
                    >
                        {label}
                    </Link>
                ) : (
                    <span key={index} className={`${className} opacity-40`}>
                        {label}
                    </span>
                );
            })}
        </nav>
    );
}
