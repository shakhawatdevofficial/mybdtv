export interface PackageOption {
    id: number;
    name: string;
}

interface PackageCheckboxesProps {
    packages: PackageOption[];
    chosen: number[];
    onChange: (chosen: number[]) => void;
    hint?: string;
    error?: string;
}

export function PackageCheckboxes({ packages, chosen, onChange, hint, error }: PackageCheckboxesProps) {
    return (
        <fieldset>
            <legend className="mb-1.5 text-sm font-medium text-slate-700">Packages</legend>
            <div className="flex flex-wrap gap-2">
                {packages.map((item) => (
                    <label
                        key={item.id}
                        className="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm transition-colors hover:border-slate-400 has-checked:border-accent-600 has-checked:bg-accent-50"
                    >
                        <input
                            type="checkbox"
                            checked={chosen.includes(item.id)}
                            onChange={(event) => onChange(event.target.checked ? [...chosen, item.id] : chosen.filter((id) => id !== item.id))}
                            className="size-4 accent-accent-600"
                        />
                        {item.name}
                    </label>
                ))}
            </div>
            {error ? (
                <p role="alert" className="mt-1.5 animate-fade-up text-sm text-red-600">
                    {error}
                </p>
            ) : (
                hint && <p className="mt-1.5 text-sm text-slate-500">{hint}</p>
            )}
        </fieldset>
    );
}
