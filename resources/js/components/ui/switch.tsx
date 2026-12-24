interface SwitchProps {
    isOn: boolean;
    label: string;
    disabled?: boolean;
    onChange: (isOn: boolean) => void;
}

export function Switch({ isOn, label, disabled = false, onChange }: SwitchProps) {
    return (
        <button
            type="button"
            role="switch"
            aria-checked={isOn}
            aria-label={label}
            disabled={disabled}
            onClick={() => onChange(!isOn)}
            className={`relative inline-flex h-[20px] w-[36px] shrink-0 items-center rounded-full transition-colors duration-200 disabled:cursor-not-allowed disabled:opacity-50 ${isOn ? 'bg-accent-600' : 'bg-slate-300'}`}
        >
            <span
                className={`size-[16px] rounded-full bg-white shadow-sm transition-transform duration-200 ${isOn ? 'translate-x-[18px]' : 'translate-x-[2px]'}`}
            />
        </button>
    );
}
