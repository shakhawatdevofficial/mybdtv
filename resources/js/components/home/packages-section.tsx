import { ArrowRight, Banknote, Crown, Smartphone, Tv, User, Zap } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { type Plan, plans } from '@/data/home';
import { phoneInputProps } from '@/lib/phone';

function PlanCard({ plan }: { plan: Plan }) {
    const { icon: Icon, isPopular } = plan;

    return (
        <article
            className={`relative flex flex-col rounded-3xl border p-5 ${
                isPopular
                    ? 'border-green-500 bg-linear-to-b from-[#e6fbee] to-white shadow-[0_20px_40px_-12px_rgba(21,128,61,0.22)]'
                    : 'border-slate-200 bg-white shadow-[0_16px_32px_-14px_rgba(15,23,42,0.12)]'
            }`}
        >
            {isPopular && (
                <p className="absolute -top-4 right-5 flex h-7 items-center gap-1.5 rounded-full bg-[#0d6b2d] px-4 text-xs font-bold text-white shadow-md">
                    <Crown className="size-3.5 fill-amber-400 text-amber-400" />
                    Most Popular
                </p>
            )}
            <span className="flex size-11 items-center justify-center rounded-full bg-green-100 text-green-700">
                <Icon className="size-5" />
            </span>
            <h3 className="mt-2 text-lg leading-7 font-extrabold tracking-tight text-slate-900">{plan.name}</h3>
            <p className="mt-0.5 text-xs leading-[17px] text-slate-600">{plan.description}</p>
            <p className="mt-2.5 flex items-baseline gap-1.5 border-t border-slate-200/60 pt-2 text-xs font-medium text-slate-500">
                <span className="text-[28px] leading-9 font-extrabold tracking-tight text-slate-900">৳{plan.price}</span>/ {plan.period}
            </p>
            <ul className="mt-2 mb-4 flex flex-wrap gap-2 text-xs font-semibold text-slate-800">
                <li className="flex h-[26px] items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5">
                    <Tv className="size-3.5 text-green-700" />
                    {plan.channels}
                </li>
                <li className="flex h-[26px] items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5">
                    <Smartphone className="size-3.5 text-green-700" />
                    {plan.devices}
                </li>
            </ul>
            <a
                href="#support"
                className={`mt-auto flex items-center justify-center gap-2 rounded-full text-sm font-semibold transition ${
                    isPopular
                        ? 'h-10 bg-[#0d6b2d] text-white shadow-md hover:bg-green-800'
                        : 'h-[42px] border border-green-700 bg-white text-green-700 hover:bg-green-50'
                }`}
            >
                View Details
                <ArrowRight className="size-3.5" />
            </a>
        </article>
    );
}

const rechargeFields = [
    { name: 'subscriber_id', label: 'Subscriber ID (e.g. MBP123456)', icon: User, type: 'text' },
    { name: 'amount', label: 'Amount', icon: Banknote, type: 'number' },
    { name: 'mobile', label: 'Mobile Number', icon: Smartphone, type: 'tel' },
] as const;

function QuickRecharge() {
    const [isNoticeVisible, setIsNoticeVisible] = useState(false);

    // TODO: Post to the recharge endpoint once the payment backend exists.
    const submit = (event: FormEvent) => {
        event.preventDefault();
        setIsNoticeVisible(true);
    };

    return (
        <aside id="recharge" className="border-slate-200 lg:border-l lg:pt-[18px] lg:pr-4 lg:pb-4 lg:pl-7">
            <div className="flex gap-2.5">
                <Zap className="mt-0.5 size-6 shrink-0 text-green-700" />
                <div>
                    <h3 className="text-lg leading-6 font-extrabold tracking-tight text-slate-900">Quick Recharge</h3>
                    <p className="mt-0.5 text-xs leading-4 text-slate-500">Recharge your MyBDTV account instantly.</p>
                </div>
            </div>
            <form onSubmit={submit} className="mt-5 space-y-3">
                {rechargeFields.map(({ name, label, icon: Icon, type }) => (
                    <label key={name} className="relative block">
                        <span className="sr-only">{label}</span>
                        <Icon className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                        <input
                            name={name}
                            type={type}
                            min={type === 'number' ? 1 : undefined}
                            required
                            {...(type === 'tel' && phoneInputProps)}
                            placeholder={label}
                            className="h-[38px] w-full rounded-xl border border-slate-200 bg-slate-50 pr-3 pl-9 text-xs text-slate-900 placeholder:text-slate-500"
                        />
                    </label>
                ))}
                <button
                    type="submit"
                    className="flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-[#107a3c] text-sm font-bold text-white transition hover:bg-green-800"
                >
                    Recharge Now
                    <ArrowRight className="size-3.5" />
                </button>
                {isNoticeVisible && (
                    <p role="status" className="text-xs text-slate-600">
                        Online recharge is not available yet. Please call our hotline.
                    </p>
                )}
            </form>
        </aside>
    );
}

export function PackagesSection() {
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
                <div className="mt-8 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_310px] lg:gap-[21px]">
                    <div className="grid gap-5 md:grid-cols-2 lg:min-h-[287px] xl:grid-cols-3">
                        {plans.map((plan) => (
                            <PlanCard key={plan.name} plan={plan} />
                        ))}
                    </div>
                    <QuickRecharge />
                </div>
            </div>
        </section>
    );
}
