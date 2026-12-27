import { Carousel } from '@/components/home/carousel';
import { partners } from '@/data/home';

export function PartnersSection() {
    return (
        <section id="partners" className="border-t border-slate-100 bg-slate-50">
            <div className="mx-auto max-w-[1366px] px-4 pt-[74px] pb-[91.75px] text-center lg:px-8">
                <p className="inline-flex h-[26px] items-center rounded-full bg-red-100 px-4 text-[11px] font-bold tracking-widest text-brand-red uppercase">
                    Trusted Partners
                </p>
                <h2 className="mt-3.5 text-4xl leading-10 font-extrabold tracking-tight text-slate-900">Our Trusted Partners</h2>
                <p className="mt-2.5 leading-6 text-slate-500">Trusted by businesses across Bangladesh.</p>
                <div className="mt-[45px]">
                    <Carousel
                        items={partners}
                        itemLabel="partner"
                        autoPlayMs={2000}
                        className="auto-cols-[50%] py-6 sm:auto-cols-[calc(100%/3)] lg:auto-cols-[20%]"
                        getKey={(partner) => partner.name}
                        renderItem={(partner) => (
                            <div className="mx-auto flex size-[140px] sm:size-[158px] items-center justify-center rounded-full border border-slate-200/70 bg-white shadow-[0_10px_24px_-8px_rgba(15,23,42,0.1)]">
                                <img src={partner.logo} alt={partner.name} className="size-[87px] object-contain" />
                            </div>
                        )}
                    />
                </div>
            </div>
        </section>
    );
}
