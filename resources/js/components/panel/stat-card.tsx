import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

interface StatCardProps {
    label: string;
    value: number;
    newThisWeek: number;
    icon: LucideIcon;
    href: string;
}

export function StatCard({ label, value, newThisWeek, icon: Icon, href }: StatCardProps) {
    return (
        <Link
            href={href}
            className="group bg-white p-4 transition-colors duration-200 hover:bg-slate-50 sm:p-5"
        >
            <div className="flex items-start justify-between gap-2">
                <p className="text-sm font-medium text-slate-500">{label}</p>
                <Icon className="size-4 shrink-0 text-slate-400 transition-colors duration-200 group-hover:text-accent-600" />
            </div>
            <p className="mt-1 text-2xl font-semibold tracking-tight text-slate-900">{value.toLocaleString('en-US')}</p>
            <p className="mt-1 text-sm text-slate-500">
                {newThisWeek > 0 ? (
                    <>
                        <span className="font-semibold text-accent-700">+{newThisWeek.toLocaleString('en-US')}</span> in 7 days
                    </>
                ) : (
                    'No new in 7 days'
                )}
            </p>
        </Link>
    );
}
