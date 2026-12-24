import { Pagination } from '@/components/ui/pagination';
import type { Paginated } from '@/types';

export function ListFooter({ meta }: { meta: Paginated<unknown>['meta'] }) {
    if (meta.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-4 text-sm text-slate-500 sm:px-6">
            <p>
                Showing {meta.from}–{meta.to} of {meta.total.toLocaleString('en-US')}
            </p>
            <Pagination meta={meta} />
        </div>
    );
}
