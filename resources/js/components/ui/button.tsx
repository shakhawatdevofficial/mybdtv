import type { ButtonHTMLAttributes } from 'react';

const variants = {
    primary: 'bg-accent-600 text-white hover:bg-accent-700',
    secondary: 'border border-slate-300 bg-white text-slate-700 hover:border-slate-400 hover:bg-slate-50',
    danger: 'bg-red-600 text-white hover:bg-red-700',
};

export function buttonClass(variant: keyof typeof variants = 'primary') {
    return `inline-flex h-11 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold transition duration-200 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]}`;
}

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: keyof typeof variants;
}

export function Button({ variant = 'primary', type = 'submit', className = '', ...props }: ButtonProps) {
    return <button type={type} className={`${buttonClass(variant)} ${className}`} {...props} />;
}
