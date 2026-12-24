import type { ReactNode } from 'react';

interface PageHeadingProps {
    heading: string;
    description?: string;
    action?: ReactNode;
    isOnDark?: boolean;
}

export function PageHeading({ heading, description, action, isOnDark = false }: PageHeadingProps) {
    return (
        <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div className="min-w-0">
                <h1 className="text-2xl font-semibold tracking-tight break-words">{heading}</h1>
                {description && (
                    <p className={`mt-1 text-sm break-words ${isOnDark ? 'text-slate-300' : 'text-slate-500'}`}>{description}</p>
                )}
            </div>
            {action}
        </div>
    );
}
