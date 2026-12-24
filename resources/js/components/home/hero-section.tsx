export function HeroSection() {
    return (
        <section
            className="relative flex min-h-[640px] items-end bg-slate-950 bg-cover bg-[62%_center] text-white lg:bg-center"
            style={{ backgroundImage: "url('/images/home/hero.webp')" }}
        >
            <div className="absolute inset-0 bg-linear-to-r from-[#050f1c]/56 via-[#050f1c]/32 to-[#050f1c]/20" />
            <div className="absolute inset-0 bg-slate-950/45 lg:hidden" />
            <div className="relative mx-auto w-full max-w-[1216px] px-4 pt-32 pb-[121px]">
                <p className="inline-flex h-[26px] items-center rounded-full border border-emerald-500/40 bg-emerald-950/80 px-3 text-xs font-semibold text-emerald-300 uppercase">
                    Live Sports
                </p>
                <h1 className="mt-3 max-w-[560px] text-4xl font-extrabold tracking-tight drop-shadow-md sm:text-[52px] sm:leading-[65px]">
                    Live Sports. Global Action.
                </h1>
                <p className="mt-2 text-lg leading-7 font-medium text-emerald-300">Experience Every Match, Every Moment.</p>
                <p className="mt-3 max-w-[640px] leading-[26px] text-slate-300">
                    Catch the excitement of international cricket, football, basketball and more. Enjoy thrilling live sports action with
                    MyBDTV, anytime and across your favourite devices.
                </p>
                <div className="mt-6 flex flex-wrap gap-3 text-sm font-semibold">
                    <a href="#sports" className="flex h-[42px] items-center rounded-full bg-[#00bd7d] px-6 transition hover:bg-emerald-600">
                        Watch Live Sports
                    </a>
                    <a
                        href="#packages"
                        className="flex h-[42px] items-center rounded-full border border-white/30 bg-white/15 px-6 backdrop-blur-sm transition hover:bg-white/25"
                    >
                        Explore Packages
                    </a>
                </div>
            </div>
        </section>
    );
}
