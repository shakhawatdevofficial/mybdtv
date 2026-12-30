import { ArrowUp, Mail, MapPin, Phone } from 'lucide-react';
import { AppleIcon, FacebookIcon, GooglePlayIcon, InstagramIcon, LinkedinIcon, XIcon, YoutubeIcon } from '@/components/brand-icons';
import { SubscribeForm } from '@/components/subscribe-form';
import { PLAY_STORE_URL } from '@/data/home';

const supportLinks = [
    { label: 'Help Center', href: '/#support' },
    { label: 'FAQs', href: '#' },
    { label: 'How to Recharge', href: '/#packages' },
    { label: 'Connection Guide', href: '#' },
    { label: 'Contact Support', href: '/#support' },
];

const legalLinks = ['Terms & Conditions', 'Privacy Policy', 'Refund & Cancellation', 'Cookie Policy'];

const socialLinks = [
    { label: 'Facebook', icon: FacebookIcon },
    { label: 'YouTube', icon: YoutubeIcon },
    { label: 'Instagram', icon: InstagramIcon },
    { label: 'X', icon: XIcon },
    { label: 'LinkedIn', icon: LinkedinIcon },
];

const headingClass = 'text-sm leading-5 font-bold tracking-[0.01em] text-[#0bd08c]';
const linkClass = 'transition hover:text-emerald-400';

export function SiteFooter() {
    return (
        <footer className="border-t-2 border-[#157f3d] bg-footer text-sm text-slate-100">
            <div className="mx-auto grid max-w-[1366px] gap-10 px-6 pt-12 pb-[52px] sm:grid-cols-2 lg:grid-cols-3 lg:px-10 xl:grid-cols-[289px_177px_177px_185px_1fr]">
                <div>
                    <img src="/images/logo-light.svg" alt="MyBDTV" width={157} height={42} className="h-[42px]" />
                    <p className="mt-6 max-w-[285px] leading-[23px] text-slate-300">
                        Bangladesh&apos;s digital TV and entertainment platform. Watch live TV, movies, series, sports and more – anytime,
                        anywhere.
                    </p>
                    <ul className="mt-5 flex gap-2.5">
                        {socialLinks.map(({ label, icon: Icon }) => (
                            <li key={label}>
                                <a
                                    href="#"
                                    aria-label={label}
                                    className="flex size-8 items-center justify-center rounded-full border border-white/15 bg-white/10 transition hover:bg-emerald-600"
                                >
                                    <Icon className="size-4" />
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>

                <div>
                    <h2 className={headingClass}>Support</h2>
                    <ul className="mt-[15px] space-y-[12.5px]">
                        {supportLinks.map((link) => (
                            <li key={link.label}>
                                <a href={link.href} className={linkClass}>
                                    {link.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>

                <div>
                    <h2 className={headingClass}>Download App</h2>
                    <ul className="mt-3.5 space-y-3">
                        <li>
                            <a href={PLAY_STORE_URL} target="_blank" rel="noreferrer" className={`flex items-center gap-2.5 font-medium ${linkClass}`}>
                                <GooglePlayIcon className="size-5" />
                                Google Play Store
                            </a>
                        </li>
                        <li>
                            <a href="#" className={`flex items-center gap-2.5 font-medium ${linkClass}`}>
                                <AppleIcon className="size-5" />
                                Apple App Store
                            </a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h2 className={headingClass}>Legal</h2>
                    <ul className="mt-[15px] space-y-[12.5px]">
                        {legalLinks.map((label) => (
                            <li key={label}>
                                <a href="#" className={linkClass}>
                                    {label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>

                <div>
                    <h2 className={headingClass}>Contact Us</h2>
                    <address className="mt-[15px] space-y-3.5 not-italic">
                        <p className="flex gap-2.5 leading-[19px] text-slate-300">
                            <MapPin className="mt-0.5 size-4 shrink-0 text-emerald-500" />
                            <span className="min-[1366px]:whitespace-nowrap">
                                Wakil Tower (8th Floor)Ta-131.Gulshan-1
                                <br />
                                Badda Link Road,Gulshan,Dhaka-1212
                            </span>
                        </p>
                        <a href="tel:+8809600000000" className={`flex items-center gap-2.5 ${linkClass}`}>
                            <Phone className="size-4 text-emerald-500" />
                            +8809600000000
                        </a>
                        <a href="mailto:support@mybdtv.com" className={`flex items-center gap-2.5 ${linkClass}`}>
                            <Mail className="size-4 text-emerald-500" />
                            support@mybdtv.com
                        </a>
                    </address>
                    <img
                        src="/images/home/payment-methods.webp"
                        alt="We accept Visa, Mastercard, bKash, Nagad, Rocket and Upay"
                        width={264}
                        height={42}
                        loading="lazy"
                        className="mt-5 ml-[5px]"
                    />
                </div>
            </div>

            <SubscribeForm />

            <p className="border-t border-[#1d3a35] py-4 text-center text-xs leading-4 text-slate-300">
                © 2026 MyBDtv. All Rights Reserved.
            </p>

            <button
                type="button"
                aria-label="Back to top"
                onClick={() => window.scrollTo({ top: 0 })}
                className="fixed right-[19px] bottom-6 z-40 flex size-[46px] items-center justify-center rounded-full bg-emerald-600 text-white shadow-lg transition hover:bg-emerald-700"
            >
                <ArrowUp className="size-5" />
            </button>
        </footer>
    );
}
