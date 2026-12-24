import { Head, Link } from '@inertiajs/react';
import { buttonClass } from '@/components/ui/button';

const messages: Record<number, { title: string; description: string }> = {
    403: { title: 'You cannot open this page', description: 'Your account does not have access to it, or this link is no longer valid.' },
    404: { title: 'Page not found', description: 'The address may be wrong, or the page may have moved.' },
    419: { title: 'The page expired', description: 'Go back, refresh the page and try again.' },
    429: { title: 'Too many requests', description: 'Please wait a minute and try again.' },
};

export default function ErrorPage({ status }: { status: number }) {
    const { title, description } = messages[status] ?? messages[404];

    return (
        <main className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 text-center">
            <Head title={title} />
            <img src="/images/logo.svg" alt="MyBDTV" width={168} height={45} />
            <h1 className="mt-10 animate-fade-up text-3xl font-bold tracking-tight text-slate-900">{title}</h1>
            <p className="mt-2 text-slate-500">{description}</p>
            <Link href="/" className={`mt-7 ${buttonClass()}`}>
                Go to home page
            </Link>
        </main>
    );
}
