import { Link } from '@inertiajs/react';
import { ArrowRight, Check, Crown, Smartphone, Tv, Users } from 'lucide-react';
import { formatMonths } from '@/lib/format-months';
import type { PublicPackage } from '@/types';

function PackageCard({ item }: { item: PublicPackage }) {
    const Icon = item.device_count > 1 ? Users : Tv;

    return (
        <article
            className={`relative flex w-full flex-col rounded-3xl border p-5 ${
                item.is_featured
                    ? 'border-green-500 bg-linear-to-b from-[#e6fbee] to-white shadow-[0_20px_40px_-12px_rgba(21,128,61,0.22)]'
                    : 'border-slate-200 bg-white shadow-[0_16px_32px_-14px_rgba(15,23,42,0.12)]'
            }`}
        >
            {item.is_featured && (
                <p className="absolute -top-4 right-5 flex h-7 items-center gap-1.5 rounded-full bg-[#0d6b2d] px-4 text-xs font-bold text-white shadow-md">
                    <Crown className="size-3.5 fill-amber-400 text-amber-400" />
                    Most Popular
                </p>
            )}
            <span className="flex size-11 items-center justify-center rounded-full bg-green-100 text-green-700">
                <Icon className="size-5" />
            </span>
            <h3 className="mt-2 text-lg leading-7 font-extrabold tracking-tight text-slate-900">{item.name}</h3>
            <p className="mt-0.5 text-xs leading-[17px] text-slate-600">{item.description}</p>
            <p className="mt-2.5 flex items-baseline gap-1.5 border-t border-slate-200/60 pt-2 text-xs font-medium text-slate-500">
                <span className="text-[28px] leading-9 font-extrabold tracking-tight text-slate-900">৳{item.price.toLocaleString('en-US')}</span>/ {formatMonths(item.months)}
            </p>
            <ul className="mt-2 mb-4 flex flex-wrap gap-2 text-xs font-semibold text-slate-800">
                <li className="flex h-[26px] items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5">
                    <Tv className="size-3.5 text-green-700" />
                    {item.channel_count}+ Channels
                </li>
                <li className="flex h-[26px] items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5">
                    <Smartphone className="size-3.5 text-green-700" />
                    {item.device_count} {item.device_count === 1 ? 'Device' : 'Devices'}
                </li>
            </ul>
            {item.features.length > 0 && (
                <ul className="mb-5 space-y-2 text-[13px] leading-5 text-slate-700">
                    {item.features.map((feature) => (
                        <li key={feature} className="flex gap-2">
                            <Check className="mt-0.5 size-4 shrink-0 text-green-700" strokeWidth={2.5} />
                            <span className="min-w-0 break-words">{feature}</span>
                        </li>
                    ))}
                </ul>
            )}
            <Link
                href={`/checkout/${item.slug}`}
                className={`mt-auto flex items-center justify-center gap-2 rounded-full text-sm font-semibold transition ${
                    item.is_featured
                        ? 'h-10 bg-[#0d6b2d] text-white shadow-md hover:bg-green-800'
                        : 'h-[42px] border border-green-700 bg-white text-green-700 hover:bg-green-50'
                }`}
            >
                Buy Now
                <ArrowRight className="size-3.5" />
            </Link>
        </article>
    );
}

export function PackagesSection({ packages }: { packages: PublicPackage[] }) {
    return (
        <section
            id="packages"
            className="bg-white bg-[radial-gradient(circle_at_6%_10%,#dafbea_0%,transparent_20%),radial-gradient(circle_at_96%_16%,#d6faea_0%,transparent_20%)]"
        >
            <div className="mx-auto max-w-[1366px] px-4 pt-12 pb-[47.5px] lg:px-8">
                <div className="text-center">
                    <p className="inline-flex h-[25px] items-center gap-1.5 rounded-full bg-emerald-50 px-4 text-[11px] font-bold tracking-widest text-green-700 uppercase">
                        <Tv className="size-3.5" />
                        Flexible Subscription Plans
                    </p>
                    <h2 className="mt-3 text-4xl leading-[44px] font-extrabold tracking-tight text-slate-900">
                        Choose Your <span className="text-green-700">Subscription Package</span>
                    </h2>
                    <p className="mt-1.5 leading-6 text-slate-500">More entertainment, better value — choose the plan that works for you.</p>
                </div>
                {packages.length === 0 ? (
                    <p className="mt-10 text-center text-slate-500">New packages are coming soon.</p>
                ) : (
                    <ul className="mt-10 flex flex-wrap justify-center gap-x-5 gap-y-8">
                        {packages.map((item) => (
                            <li key={item.id} className="flex w-full max-w-[400px] md:w-[calc(50%-10px)] lg:w-[calc((100%-40px)/3)]">
                                <PackageCard item={item} />
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </section>
    );
}
