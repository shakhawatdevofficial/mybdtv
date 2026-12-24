import type { ButtonHTMLAttributes } from 'react';

const variants = {
    primary: 'bg-emerald-600 text-white hover:bg-emerald-700',
    secondary: 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
};

export function buttonClass(variant: keyof typeof variants = 'primary') {
    return `inline-flex h-11 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]}`;
}

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: keyof typeof variants;
}

export function Button({ variant = 'primary', type = 'submit', className = '', ...props }: ButtonProps) {
    return <button type={type} className={`${buttonClass(variant)} ${className}`} {...props} />;
}
