import type { ReactNode } from 'react';

interface CardProps {
    title?: string;
    description?: string;
    action?: ReactNode;
    className?: string;
    children: ReactNode;
}

export function Card({ title, description, action, className = '', children }: CardProps) {
    return (
        <section className={`rounded-2xl border border-slate-200/80 bg-white ${className}`}>
            {title && (
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 className="font-semibold text-slate-900">{title}</h2>
                        {description && <p className="mt-0.5 text-sm text-slate-500">{description}</p>}
                    </div>
                    {action}
                </header>
            )}
            {children}
        </section>
    );
}
