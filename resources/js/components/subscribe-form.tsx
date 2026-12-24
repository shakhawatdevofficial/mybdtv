import { useForm, usePage } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';

export function SubscribeForm() {
    const { flash } = usePage().props;
    const { data, setData, post, processing, errors, reset, wasSuccessful } = useForm({ email: '' });
    const message = errors.email ?? (wasSuccessful ? (flash.error ?? flash.success) : null);
    const isError = Boolean(errors.email || flash.error);

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        post('/subscribe', { preserveScroll: true, preserveState: true, onSuccess: () => reset() });
    };

    return (
        <section aria-labelledby="subscribe-title" className="border-t border-[#1d3a35]">
            <div className="mx-auto flex max-w-[1366px] flex-col gap-5 px-6 py-7 lg:flex-row lg:items-center lg:justify-between lg:px-10">
                <div>
                    <h2 id="subscribe-title" className="text-base font-bold">
                        Get news and offers by email
                    </h2>
                    <p className="mt-1 text-slate-300">Match schedules, new channels and package offers. Unsubscribe at any time.</p>
                </div>
                <div className="w-full lg:max-w-md">
                    <form onSubmit={submit} className="flex flex-col gap-2.5 sm:flex-row">
                        <input
                            type="email"
                            required
                            maxLength={255}
                            autoComplete="email"
                            aria-label="Your email address"
                            placeholder="Your email address"
                            value={data.email}
                            onChange={(event) => setData('email', event.target.value)}
                            className="h-11 min-w-0 flex-1 rounded-lg border border-white/20 bg-white/10 px-3.5 text-white transition-colors placeholder:text-slate-400 focus:border-emerald-500"
                        />
                        <button
                            type="submit"
                            disabled={processing}
                            className="h-11 rounded-lg bg-emerald-600 px-6 font-semibold text-white transition-colors hover:bg-emerald-700 disabled:opacity-60"
                        >
                            {processing ? 'Please wait…' : 'Subscribe'}
                        </button>
                    </form>
                    {message && (
                        <p role={isError ? 'alert' : 'status'} className={`mt-2.5 animate-fade-up ${isError ? 'text-red-300' : 'text-emerald-300'}`}>
                            {message}
                        </p>
                    )}
                </div>
            </div>
        </section>
    );
}
