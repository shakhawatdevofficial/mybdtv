import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { FlashMessage } from '@/components/ui/flash-message';

interface AuthLayoutProps {
    title: string;
    description: string;
    footer?: ReactNode;
    children: ReactNode;
}

export function AuthLayout({ title, description, footer, children }: AuthLayoutProps) {
    return (
        <div className="grid min-h-screen bg-white lg:grid-cols-2">
            <Head title={title} />
            <div
                className="relative hidden bg-footer bg-cover bg-center lg:block"
                style={{ backgroundImage: "url('/images/home/why.webp')" }}
            >
                <div className="absolute inset-0 bg-linear-to-t from-footer via-footer/60 to-footer/30" />
                <p className="absolute inset-x-12 bottom-14 max-w-md text-3xl leading-10 font-bold tracking-tight text-white">
                    Live TV for the whole family, on every screen.
                </p>
            </div>
            <main className="flex flex-col items-center justify-center px-4 py-12 sm:px-8">
                <div className="w-full max-w-md animate-fade-up">
                    <Link href="/" aria-label="MyBDTV home" className="inline-block">
                        <img src="/images/logo.svg" alt="MyBDTV" width={168} height={45} />
                    </Link>
                    <h1 className="mt-8 text-2xl font-bold tracking-tight text-slate-900">{title}</h1>
                    <p className="mt-1.5 mb-7 text-sm leading-6 text-slate-500">{description}</p>
                    <FlashMessage />
                    {children}
                    {footer && <p className="mt-7 text-center text-sm text-slate-600">{footer}</p>}
                </div>
            </main>
        </div>
    );
}

export const authLinkClass = 'font-semibold text-accent-700 hover:underline';
