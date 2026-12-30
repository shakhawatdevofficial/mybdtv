import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, Check, Lock, Smartphone, Tag, TriangleAlert, Tv, X } from 'lucide-react';
import { type SyntheticEvent, useState } from 'react';
import { SiteHeader } from '@/components/site-header';
import { Button } from '@/components/ui/button';
import { FlashMessage } from '@/components/ui/flash-message';
import { formatMonths } from '@/lib/format-months';
import { taka } from '@/lib/taka';
import type { PackageData } from '@/types';

interface CheckoutProps {
    package: Pick<PackageData, 'name' | 'slug' | 'description' | 'price' | 'months' | 'channel_count' | 'device_count' | 'features'>;
    coupon: { code: string; discount: number } | null;
    couponProblem: string | null;
    total: number;
    gateways: { value: string; label: string }[];
    plan: { starts_at: string; ends_at: string; is_renewal: boolean; replaced_package: string | null; lost_days: number };
}

const cardClass = 'rounded-2xl border border-slate-200 bg-white';

export default function Checkout({ package: item, coupon, couponProblem, total, gateways, plan }: CheckoutProps) {
    const url = `/checkout/${item.slug}`;
    const [code, setCode] = useState('');
    const [isApplying, setIsApplying] = useState(false);
    const { post, processing, errors, transform } = useForm<{ coupon: string | null; total: number; gateway: string | null }>({ coupon: null, total: 0, gateway: null });
    const [chosen, setChosen] = useState(gateways[0]?.value);
    const gateway = gateways.find(({ value }) => value === chosen) ?? gateways[0];
    const couponError = errors.coupon ?? couponProblem;

    const showPrice = (couponCode?: string) =>
        router.get(url, couponCode ? { coupon: couponCode } : {}, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onStart: () => setIsApplying(true),
            onFinish: () => setIsApplying(false),
        });

    const applyCoupon = (event: SyntheticEvent) => {
        event.preventDefault();

        if (code.trim() !== '') {
            showPrice(code.trim());
        }
    };

    const pay = () => {
        transform(() => ({ coupon: coupon?.code ?? null, total, gateway: gateway?.value ?? null }));
        post(url, { preserveScroll: true });
    };

    return (
        <>
            <Head title={`Checkout: ${item.name}`} />
            <SiteHeader />
            <main className="min-h-dvh bg-slate-50 bg-linear-to-b from-footer from-[260px] to-slate-50 to-[260px] px-4 pt-28 pb-16">
                <div className="mx-auto max-w-5xl">
                    <a href="/#packages" className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-300 transition-colors hover:text-white">
                        <ArrowLeft className="size-4" />
                        All packages
                    </a>
                    <h1 className="mt-2 mb-6 text-3xl font-extrabold tracking-tight text-white">Checkout</h1>
                    <FlashMessage />

                    <div className="grid animate-fade-up items-start gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
                        <div className="space-y-5">
                            <section className={`${cardClass} p-5 sm:p-6`}>
                                <div className="flex items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <h2 className="text-xl font-bold break-words">{item.name}</h2>
                                        <p className="mt-0.5 text-sm text-slate-500">{item.description}</p>
                                    </div>
                                    <p className="shrink-0 text-right">
                                        <span className="block text-xl font-bold tabular-nums">{taka(item.price)}</span>
                                        <span className="text-sm text-slate-500">{formatMonths(item.months)}</span>
                                    </p>
                                </div>
                                <ul className="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-700">
                                    <li className="flex items-center gap-2">
                                        <Tv className="size-4 text-emerald-700" />
                                        {item.channel_count}+ channels
                                    </li>
                                    <li className="flex items-center gap-2">
                                        <Smartphone className="size-4 text-emerald-700" />
                                        {item.device_count} {item.device_count === 1 ? 'device' : 'devices'}
                                    </li>
                                    <li className="flex items-center gap-2">
                                        <CalendarDays className="size-4 text-emerald-700" />
                                        {plan.starts_at} – {plan.ends_at}
                                    </li>
                                </ul>
                                {item.features.length > 0 && (
                                    <ul className="mt-4 grid gap-x-6 gap-y-2 border-t border-slate-100 pt-4 text-sm text-slate-700 sm:grid-cols-2">
                                        {item.features.map((feature) => (
                                            <li key={feature} className="flex gap-2">
                                                <Check className="mt-0.5 size-4 shrink-0 text-emerald-700" strokeWidth={2.5} />
                                                <span className="min-w-0 break-words">{feature}</span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                                {plan.is_renewal && (
                                    <p className="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                                        You already have this package. The new period starts when the current one ends, so you lose no days.
                                    </p>
                                )}
                            </section>

                            {plan.replaced_package && (
                                <section role="note" className="flex gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-950">
                                    <TriangleAlert className="size-5 shrink-0 text-amber-600" />
                                    <p>
                                        <span className="block font-semibold">This replaces your {plan.replaced_package} package</span>
                                        {item.name} starts right after the payment. The {plan.lost_days === 1 ? 'last day' : `${plan.lost_days} days`} left
                                        of {plan.replaced_package} will be cancelled.
                                    </p>
                                </section>
                            )}

                            <section className={`${cardClass} p-5 sm:p-6`}>
                                <h2 className="flex items-center gap-2 font-semibold">
                                    <Tag className="size-4 text-emerald-700" />
                                    Coupon
                                </h2>
                                {coupon ? (
                                    <div className="mt-3 flex animate-fade-up items-center justify-between gap-3 rounded-xl border border-dashed border-emerald-400 bg-emerald-50 py-2 pr-2 pl-4">
                                        <p className="min-w-0 text-sm text-emerald-900">
                                            <span className="font-bold break-all">{coupon.code}</span> saves you {taka(coupon.discount)}
                                        </p>
                                        <button
                                            type="button"
                                            aria-label="Remove coupon"
                                            disabled={isApplying}
                                            onClick={() => {
                                                setCode('');
                                                showPrice();
                                            }}
                                            className="flex size-9 shrink-0 items-center justify-center rounded-lg text-emerald-900 transition-colors hover:bg-emerald-100"
                                        >
                                            <X className="size-4" />
                                        </button>
                                    </div>
                                ) : (
                                    <form onSubmit={applyCoupon} className="mt-3 flex gap-2">
                                        <input
                                            value={code}
                                            maxLength={30}
                                            autoComplete="off"
                                            aria-label="Coupon code"
                                            aria-invalid={Boolean(couponError)}
                                            aria-describedby={couponError ? 'coupon-error' : undefined}
                                            placeholder="Enter a coupon code"
                                            onChange={(event) => setCode(event.target.value.toUpperCase())}
                                            className={`h-11 min-w-0 flex-1 rounded-xl border bg-white px-3.5 text-sm font-medium placeholder:font-normal placeholder:text-slate-400 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 focus:outline-none ${couponError ? 'border-red-400' : 'border-slate-300'}`}
                                        />
                                        <Button variant="secondary" disabled={isApplying || code.trim() === ''}>
                                            {isApplying ? 'Checking…' : 'Apply'}
                                        </Button>
                                    </form>
                                )}
                                {couponError && !coupon && (
                                    <p id="coupon-error" role="alert" className="mt-2 animate-fade-up text-sm text-red-600">
                                        {couponError}
                                    </p>
                                )}
                            </section>
                        </div>

                        <section className={`${cardClass} p-5 shadow-lg shadow-slate-900/5 sm:p-6 lg:sticky lg:top-24`}>
                            <h2 className="font-semibold">Order summary</h2>
                            <dl className={`mt-4 space-y-3 text-sm transition-opacity duration-200 ${isApplying ? 'opacity-50' : ''}`}>
                                <div className="flex justify-between gap-4">
                                    <dt className="text-slate-600">
                                        {item.name}, {formatMonths(item.months)}
                                    </dt>
                                    <dd className="font-medium tabular-nums">{taka(item.price)}</dd>
                                </div>
                                {coupon && (
                                    <div className="flex animate-fade-up justify-between gap-4 text-emerald-700">
                                        <dt>Coupon discount</dt>
                                        <dd className="font-medium tabular-nums">−{taka(coupon.discount)}</dd>
                                    </div>
                                )}
                                <div className="flex items-baseline justify-between gap-4 border-t border-slate-100 pt-4">
                                    <dt className="font-semibold">Total</dt>
                                    <dd className="text-2xl font-extrabold tracking-tight tabular-nums">{taka(total)}</dd>
                                </div>
                            </dl>
                            {total > 0 && gateways.length > 0 && (
                                <fieldset className="mt-5 border-t border-slate-100 pt-4">
                                    <legend className="float-left mb-2.5 w-full text-sm font-semibold">Pay with</legend>
                                    <div className="clear-both space-y-2">
                                        {gateways.map(({ value, label }) => (
                                            <label
                                                key={value}
                                                className="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium transition-colors duration-200 hover:border-slate-300 has-checked:border-accent-600 has-checked:bg-accent-50"
                                            >
                                                <input
                                                    type="radio"
                                                    name="gateway"
                                                    value={value}
                                                    checked={value === gateway?.value}
                                                    onChange={() => setChosen(value)}
                                                    className="size-4 accent-accent-600"
                                                />
                                                {label}
                                            </label>
                                        ))}
                                    </div>
                                </fieldset>
                            )}
                            {total > 0 && gateways.length === 0 && (
                                <p role="note" className="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-950">
                                    Online payment is not available right now. Please try again later.
                                </p>
                            )}
                            {errors.gateway && (
                                <p role="alert" className="mt-3 text-sm text-red-600">
                                    {errors.gateway}
                                </p>
                            )}
                            {errors.total && (
                                <p role="alert" className="mt-3 text-sm text-red-600">
                                    {errors.total}
                                </p>
                            )}
                            <Button type="button" disabled={processing || isApplying || (total > 0 && !gateway)} onClick={pay} className="mt-5 w-full">
                                {processing ? 'Please wait…' : total === 0 ? 'Start for free' : 'Proceed to Payment'}
                            </Button>
                            {processing && total > 0 && (
                                <p role="status" className="mt-3 animate-fade-up text-center text-sm text-slate-600">
                                    Opening the payment page. This can take up to a minute, so please keep this page open.
                                </p>
                            )}
                            {total > 0 && gateway && (
                                <p className="mt-3 flex items-center justify-center gap-1.5 text-xs text-slate-500">
                                    <Lock className="size-3.5" />
                                    You pay on the secure page of {gateway.label}.
                                </p>
                            )}
                            <p className="mt-4 border-t border-slate-100 pt-4 text-center text-sm text-slate-500">
                                Need help?{' '}
                                <Link href="/support/create" className="font-semibold text-accent-700 hover:underline">
                                    Contact support
                                </Link>
                            </p>
                        </section>
                    </div>
                </div>
            </main>
        </>
    );
}
