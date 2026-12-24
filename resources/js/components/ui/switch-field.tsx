import { Switch } from '@/components/ui/switch';

interface SwitchFieldProps {
    label: string;
    description: string;
    isOn: boolean;
    onChange: (isOn: boolean) => void;
}

export function SwitchField({ label, description, isOn, onChange }: SwitchFieldProps) {
    return (
        <div className="flex items-center justify-between gap-4 rounded-xl border border-slate-200 px-3.5 py-3">
            <div>
                <p className="text-sm font-medium text-slate-700">{label}</p>
                <p className="text-sm text-slate-500">{description}</p>
            </div>
            <Switch isOn={isOn} label={label} onChange={onChange} />
        </div>
    );
}
