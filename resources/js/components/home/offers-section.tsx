import { ArrowRight, Gift } from 'lucide-react';
import { offers } from '@/data/home';

function FilmStrip() {
    return (
        <svg
            viewBox="0 0 200 140"
            fill="none"
            aria-hidden="true"
            className="pointer-events-none absolute top-6 right-6 hidden h-36 w-48 -rotate-12 text-emerald-400/8 lg:block"
        >
            <rect x="10" y="15" width="180" height="110" rx="14" stroke="currentColor" strokeWidth="6" />
            {[28, 60, 92, 124, 156].map((x) => (
                <g key={x} fill="currentColor">
                    <rect x={x} y="30" width="18" height="14" rx="2" />
                    <rect x={x} y="96" width="18" height="14" rx="2" />
                </g>
            ))}
            <polygon points="88,54 88,86 118,70" fill="currentColor" />
        </svg>
    );
}

export function OffersSection() {
    return (
        <section
            id="offers"
            className="relative overflow-hidden bg-[#00211a] bg-[radial-gradient(circle_at_0%_0%,#003928_0%,transparent_22%),radial-gradient(ellipse_at_50%_35%,#003726_0%,transparent_45%),linear-gradient(110deg,#002018,#00261b_60%,#001913)] text-white"
        >
            <FilmStrip />
            <div className="relative mx-auto max-w-[1280px] px-4 pt-[76px] pb-[89px] lg:px-8">
                <div className="text-center">
                    <p className="inline-flex h-7 items-center gap-1.5 rounded-full border border-emerald-500/40 bg-emerald-900/50 px-4 text-[11px] font-bold tracking-widest text-emerald-300 uppercase">
                        <Gift className="size-3.5" />
                        Latest Offers
                    </p>
                    <h2 className="mt-[13px] text-4xl leading-[44px] font-extrabold tracking-tight">
                        Latest Offers &amp; <span className="text-[#00d38f]">Promotions</span>
                    </h2>
                    <p className="mt-2 leading-6 text-slate-300/90">
                        Unlock exclusive deals on TV subscriptions and enjoy more entertainment for less.
                    </p>
                </div>
                <ul className="mt-[52px] grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    {offers.map((offer) => (
                        <li key={offer.title} className={`relative h-[289px] overflow-hidden rounded-3xl border p-6 pt-7 ${offer.cardClass}`}>
                            <p
                                className={`flex h-5 w-fit items-center rounded-full px-3 text-[10.5px] font-extrabold tracking-wide uppercase ${offer.badgeClass}`}
                            >
                                {offer.badge}
                            </p>
                            <h3 className="mt-3 text-xl leading-7 font-extrabold tracking-tight">{offer.title}</h3>
                            <p className="mt-[9px] text-sm leading-5 font-medium text-slate-200">{offer.lead}</p>
                            <p className="text-4xl leading-10 font-extrabold tracking-tight text-[#fdd02b]">{offer.amount}</p>
                            <p className="mt-2.5 max-w-[180px] sm:max-w-[215px] text-xs leading-[19px] text-slate-300">{offer.description}</p>
                            <img src={offer.image} alt="" loading="lazy" className={`absolute drop-shadow-lg max-[380px]:hidden ${offer.imageClass}`} />
                            <a
                                href={offer.href}
                                className="absolute bottom-6 left-6 flex h-8 items-center gap-1.5 rounded-full bg-emerald-600 px-5 text-xs font-bold transition hover:bg-emerald-500"
                            >
                                {offer.action}
                                <ArrowRight className="size-3.5" />
                            </a>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}
