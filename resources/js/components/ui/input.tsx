import { Eye, EyeOff } from 'lucide-react';
import { type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes, type TextareaHTMLAttributes, useId, useState } from 'react';
import { phoneInputProps } from '@/lib/phone';

const controlClass =
    'h-11 w-full rounded-xl border bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 transition-[border-color,box-shadow] duration-200 hover:border-slate-400 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 focus:outline-none disabled:bg-slate-100';

function borderClass(error?: string) {
    return error ? 'border-red-400' : 'border-slate-300';
}

interface FieldProps {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    children: ReactNode;
}

function Field({ id, label, error, hint, children }: FieldProps) {
    return (
        <div>
            <label htmlFor={id} className="mb-1.5 block text-sm font-medium text-slate-700">
                {label}
            </label>
            {children}
            {error ? (
                <p id={`${id}-note`} role="alert" className="mt-1.5 animate-fade-up text-sm text-red-600">
                    {error}
                </p>
            ) : (
                hint && (
                    <p id={`${id}-note`} className="mt-1.5 text-sm text-slate-500">
                        {hint}
                    </p>
                )
            )}
        </div>
    );
}

interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
    label: string;
    error?: string;
    hint?: string;
}

export function Input({ label, error, hint, type = 'text', ...props }: InputProps) {
    const id = useId();
    const [isRevealed, setIsRevealed] = useState(false);
    const isPassword = type === 'password';

    return (
        <Field id={id} label={label} error={error} hint={hint}>
            <div className="relative">
                <input
                    id={id}
                    type={isPassword && isRevealed ? 'text' : type}
                    aria-invalid={Boolean(error)}
                    aria-describedby={error || hint ? `${id}-note` : undefined}
                    className={`${controlClass} ${borderClass(error)} ${isPassword ? 'pr-11' : ''}`}
                    {...props}
                />
                {isPassword && (
                    <button
                        type="button"
                        aria-label={isRevealed ? 'Hide password' : 'Show password'}
                        onClick={() => setIsRevealed(!isRevealed)}
                        className="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-slate-600"
                    >
                        {isRevealed ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                    </button>
                )}
            </div>
        </Field>
    );
}

/** Accepts only an 11-digit Bangladeshi mobile number. The server checks it again. */
export function PhoneInput({ onChange, ...props }: InputProps) {
    return (
        <Input
            {...phoneInputProps}
            {...props}
            onChange={(event) => {
                phoneInputProps.onChange(event);
                onChange?.(event);
            }}
        />
    );
}

interface SelectProps extends SelectHTMLAttributes<HTMLSelectElement> {
    label: string;
    error?: string;
    options: { value: string; label: string }[];
}

export function Select({ label, error, options, ...props }: SelectProps) {
    const id = useId();

    return (
        <Field id={id} label={label} error={error}>
            <select id={id} aria-invalid={Boolean(error)} className={`${controlClass} ${borderClass(error)}`} {...props}>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </Field>
    );
}

interface TextareaProps extends TextareaHTMLAttributes<HTMLTextAreaElement> {
    label: string;
    error?: string;
}

export function Textarea({ label, error, ...props }: TextareaProps) {
    const id = useId();

    return (
        <Field id={id} label={label} error={error}>
            <textarea
                id={id}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? `${id}-note` : undefined}
                className={`${controlClass} h-auto py-2.5 ${borderClass(error)}`}
                {...props}
            />
        </Field>
    );
}
