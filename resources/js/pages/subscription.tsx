import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

interface SubscriptionProps {
    action: 'confirm' | 'unsubscribe';
    email: string;
    isDone: boolean;
    url: string;
}

const texts = {
    confirm: {
        title: 'Confirm your subscription',
        description: 'We will send news and offers from MyBDTV to',
        button: 'Confirm subscription',
        doneTitle: 'You are subscribed',
        doneDescription: 'News and offers from MyBDTV will be sent to',
    },
    unsubscribe: {
        title: 'Unsubscribe from news and offers',
        description: 'We will stop sending promotional email to',
        button: 'Unsubscribe',
        doneTitle: 'You are unsubscribed',
        doneDescription: 'We will not send any more promotional email to',
    },
};

export default function Subscription({ action, email, isDone, url }: SubscriptionProps) {
    const text = texts[action];

    return (
        <main className="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-12">
            <Head title={isDone ? text.doneTitle : text.title} />
            <Link href="/" aria-label="MyBDTV home">
                <img src="/images/logo.svg" alt="MyBDTV" width={168} height={45} />
            </Link>
            <div className="mt-8 w-full max-w-md animate-fade-up rounded-xl border border-slate-200 bg-white p-6 text-center sm:p-8">
                <h1 className="text-xl font-semibold tracking-tight text-slate-900">{isDone ? text.doneTitle : text.title}</h1>
                <p className="mt-2 text-sm leading-6 text-slate-600">
                    {isDone ? text.doneDescription : text.description} <strong className="break-all text-slate-900">{email}</strong>.
                </p>
                {action === 'unsubscribe' && (
                    <p className="mt-2 text-sm leading-6 text-slate-500">Emails about your account, such as password resets, still arrive.</p>
                )}
                {isDone ? (
                    <Link href="/" className="mt-6 inline-block text-sm font-semibold text-emerald-700 hover:underline">
                        Go to MyBDTV
                    </Link>
                ) : (
                    <Form action={url} method="post" className="mt-6">
                        {({ processing }) => (
                            <Button className="w-full" disabled={processing}>
                                {processing ? 'Please wait…' : text.button}
                            </Button>
                        )}
                    </Form>
                )}
            </div>
        </main>
    );
}
