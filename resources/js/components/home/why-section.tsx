import { Play } from 'lucide-react';
import { benefits } from '@/data/home';

export function WhySection() {
    return (
        <section
            id="why"
            className="relative bg-[#0a1f12] bg-cover bg-[60%_center] py-28 text-center text-white lg:bg-center"
            style={{ backgroundImage: "url('/images/home/why.webp')" }}
        >
            <div className="absolute inset-0 bg-[radial-gradient(ellipse_55%_50%_at_50%_100%,rgb(19_120_55/0.45)_35%,transparent),linear-gradient(to_bottom,rgb(2_9_5/0.67),rgb(2_9_5/0.42)_41%,rgb(2_9_5/0.4)_53%,rgb(4_34_16/0.74)_92%)]" />
            <div className="relative mx-auto max-w-[1280px] px-4 lg:px-8">
                <p className="inline-flex h-[26px] items-center gap-2 rounded-full border border-emerald-600/60 bg-emerald-950/90 px-4 text-xs font-bold">
                    <span className="flex size-4 items-center justify-center rounded-full bg-green-500 text-emerald-950">
                        <Play className="size-2 fill-current" />
                    </span>
                    Why MyBDTV
                </p>
                <h2 className="mt-2.5 text-4xl font-extrabold tracking-tight drop-shadow-md sm:text-5xl sm:leading-[60px]">
                    Why Choose{' '}
                    <em>
                        <span className="text-green-500">MyBD</span>
                        <span className="text-brand-red">TV</span>
                    </em>
                    ?
                </h2>
                <p className="mt-[7px] leading-6 text-slate-200">
                    Enjoy a smarter, richer and more convenient TV experience for your whole family.
                </p>
                <span className="mx-auto mt-[17px] block h-1 w-14 rounded-full bg-green-500" />
                <ul className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    {benefits.map(({ title, description, icon: Icon }) => (
                        <li
                            key={title}
                            className="relative min-h-[215px] overflow-hidden rounded-[20px] border border-green-500/25 bg-[#0c1e12]/68 px-[18px] pt-[34px] pb-6 backdrop-blur-sm"
                        >
                            <Icon className="mx-auto size-9 text-green-500" strokeWidth={1.8} />
                            <h3 className="mt-[23px] leading-[22px] font-extrabold tracking-tight">{title}</h3>
                            <p className="mt-2 text-[13.2px] leading-[21px] text-slate-300">{description}</p>
                            <span className="absolute inset-x-[38px] bottom-0 h-[3px] rounded-full bg-green-600 shadow-[0_0_14px_3px_rgba(34,197,94,0.35)]" />
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}
