import { Search } from 'lucide-react';
import type { SelectOption } from '@/types';

interface SearchBoxProps {
    label: string;
    value: string;
    onChange: (value: string) => void;
}

export function SearchBox({ label, value, onChange }: SearchBoxProps) {
    return (
        <label className="relative flex-1">
            <span className="sr-only">{label}</span>
            <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
            <input
                type="search"
                value={value}
                maxLength={100}
                onChange={(event) => onChange(event.target.value)}
                placeholder={`${label}…`}
                className="h-11 w-full rounded-xl border border-slate-300 bg-white pr-3 pl-10 text-sm text-slate-900 transition-[border-color,box-shadow] duration-200 placeholder:text-slate-400 hover:border-slate-400 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 focus:outline-none"
            />
        </label>
    );
}

interface FilterSelectProps {
    label: string;
    allLabel: string;
    value: string;
    options: SelectOption[];
    onChange: (value: string) => void;
}

export function FilterSelect({ label, allLabel, value, options, onChange }: FilterSelectProps) {
    return (
        <select
            aria-label={label}
            value={value}
            onChange={(event) => onChange(event.target.value)}
            className="h-11 min-w-0 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-400 lg:max-w-48"
        >
            <option value="">{allLabel}</option>
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}

export const activeOptions: SelectOption[] = [
    { value: '1', label: 'Active' },
    { value: '0', label: 'Inactive' },
];
