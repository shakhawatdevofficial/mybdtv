import { Smartphone } from 'lucide-react';
import { AppleIcon, GooglePlayIcon } from '@/components/brand-icons';
import { PLAY_STORE_URL } from '@/data/home';

const storeClass = 'flex h-[53px] items-center gap-3 rounded-xl bg-slate-950 px-4 text-white shadow-md transition hover:bg-slate-800';

export function AppSection() {
    return (
        <section
            id="app"
            className="border-t border-emerald-100 bg-white bg-[radial-gradient(circle_at_0%_50%,#cff4e5_0%,transparent_42%),radial-gradient(circle_at_100%_45%,#d9f6e8_0%,transparent_34%)]"
        >
            <div className="mx-auto grid max-w-[1280px] items-center gap-8 px-4 pt-[49px] pb-[50px] md:grid-cols-[200px_1fr_149px] lg:grid-cols-[357px_1fr_149px] lg:px-8">
                <img
                    src="/images/home/app-phone.webp"
                    alt="MyBDTV app on a phone"
                    width={128}
                    height={209}
                    loading="lazy"
                    className="mx-auto drop-shadow-xl lg:mr-0 my-[6px] lg:ml-[84px]"
                />
                <div className="lg:-mt-[3px]">
                    <h2 className="text-3xl leading-9 font-extrabold tracking-tight text-slate-900">
                        My<span className="text-green-700">BD</span>
                        <span className="text-[#dc2626]">tv</span> App &amp; Self-Care
                    </h2>
                    <p className="mt-2.5 max-w-[560px] leading-[26px] text-slate-600">
                        Watch anywhere, manage your account and recharge easily from the MyBDtv app.
                    </p>
                    <div className="mt-5 flex flex-wrap gap-3">
                        <a href={PLAY_STORE_URL} target="_blank" rel="noreferrer" className={storeClass}>
                            <GooglePlayIcon className="size-[22px]" />
                            <span className="text-sm leading-4 font-bold tracking-tight">
                                <span className="block text-[10px] leading-[14px] font-medium tracking-normal">GET IT ON</span>
                                Google Play
                            </span>
                        </a>
                        <a href="#" className={storeClass}>
                            <AppleIcon className="size-[22px]" />
                            <span className="text-sm leading-4 font-bold tracking-tight">
                                <span className="block text-[10px] leading-[14px] font-medium tracking-normal">Download on the</span>
                                App Store
                            </span>
                        </a>
                    </div>
                </div>
                <div className="mx-auto">
                    <div className="rounded-2xl border border-emerald-100 bg-white p-2.5 shadow-md">
                        <img src="/images/home/app-qr.png" alt="QR code for the MyBDTV app on Google Play" width={127} height={127} />
                    </div>
                    <p className="mt-2.5 flex items-center justify-center gap-1.5 text-xs font-semibold whitespace-nowrap text-slate-700">
                        <Smartphone className="size-3.5 text-emerald-600" />
                        Scan QR to Download
                    </p>
                </div>
            </div>
        </section>
    );
}
