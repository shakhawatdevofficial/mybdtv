import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const SEARCH_DELAY_MS = 350;

/** Keeps the filters of a list and loads the matching rows shortly after one changes. */
export function useListFilters<Filters extends Record<string, string>>(url: string, filters: Filters, only: string[]) {
    const [values, setValues] = useState(filters);
    const [isLoading, setIsLoading] = useState(false);

    useEffect(() => {
        if (Object.keys(filters).every((name) => values[name] === filters[name])) {
            return;
        }

        const timer = setTimeout(() => {
            router.get(url, Object.fromEntries(Object.entries(values).filter(([, value]) => value !== '')), {
                only: [...only, 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setIsLoading(true),
                onFinish: () => setIsLoading(false),
            });
        }, SEARCH_DELAY_MS);

        return () => clearTimeout(timer);
    }, [values]);

    const setFilter = (name: keyof Filters, value: string) => setValues((current) => ({ ...current, [name]: value }));

    return { values, setFilter, isLoading };
}
