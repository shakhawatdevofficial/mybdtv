import type { ChangeEvent } from 'react';

const PHONE_LENGTH = 11;

/** Turn typed or pasted text such as +880 1712-345678 into at most 11 local digits. */
export function toLocalPhone(value: string) {
    return value
        .replace(/\D/g, '')
        .replace(/^(00)?88(?=0)/, '')
        .slice(0, PHONE_LENGTH);
}

/** Attributes for every input that takes a Bangladeshi mobile number. */
export const phoneInputProps = {
    type: 'tel',
    inputMode: 'numeric',
    autoComplete: 'tel-national',
    pattern: '01[3-9][0-9]{8}',
    title: 'Enter an 11-digit Bangladeshi mobile number, for example 01712345678',
    placeholder: '01712345678',
    onChange: (event: ChangeEvent<HTMLInputElement>) => {
        const phone = toLocalPhone(event.target.value);

        if (phone !== event.target.value) {
            event.target.value = phone;
        }
    },
} as const;
