import type { Role } from '@/types';

const colors: Record<Role, string> = {
    admin: 'bg-red-50 text-red-700',
    reseller: 'bg-amber-50 text-amber-800',
    isp: 'bg-sky-50 text-sky-700',
    user: 'bg-emerald-50 text-emerald-700',
};

export function RoleBadge({ role, label }: { role: Role; label: string }) {
    return <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${colors[role]}`}>{label}</span>;
}
