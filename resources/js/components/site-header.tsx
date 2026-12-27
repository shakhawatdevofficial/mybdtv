import { Link, usePage } from '@inertiajs/react';
import { ChevronDown, LogIn, Menu, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { AccountMenu } from '@/components/account-menu';

interface NavItem {
    label: string;
    href: string;
    children?: { label: string; href: string }[];
}

const navItems: NavItem[] = [
    { label: 'Home', href: '/' },
    { label: 'Live TV', href: '/#live-tv' },
    {
        label: 'Offers',
        href: '/#offers',
        children: [
            { label: 'Latest Offers', href: '/#offers' },
            { label: 'Subscription Packages', href: '/#packages' },
        ],
    },
    {
        label: 'Support',
        href: '/#support',
        children: [
            { label: 'Contact Support', href: '/#support' },
        ],
    },
];

const loginClass =
    'flex h-[35px] items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 text-sm font-semibold text-white transition hover:bg-white/20';

function LoginLink({ className }: { className: string }) {
    return (
        <Link href="/login" className={`${loginClass} ${className}`}>
            <LogIn className="size-3.5" />
            Login
        </Link>
    );
}

/** Floats over the top of the page as a rounded bar. After a little scrolling it sticks to the top edge in full width. */
export function SiteHeader() {
    const { url, props } = usePage();
    const { user } = props.auth;
    const isHome = url.split(/[?#]/)[0] === '/';
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const [isScrolled, setIsScrolled] = useState(false);

    useEffect(() => {
        const updateScrolled = () => setIsScrolled(window.scrollY > 20);
        updateScrolled();
        window.addEventListener('scroll', updateScrolled, { passive: true });

        return () => window.removeEventListener('scroll', updateScrolled);
    }, []);

    const isSolid = isScrolled || isMenuOpen;

    return (
        <header
            className={`fixed inset-x-0 z-50 transition-[top,padding] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] ${
                isScrolled ? 'top-0 px-0' : 'top-3.5 px-4 lg:px-[79px]'
            }`}
        >
            <div
                className={`mx-auto border backdrop-blur-md transition-[max-width,border-radius,border-color,background-color,box-shadow] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] ${
                    isScrolled ? 'max-w-[100vw] rounded-none border-transparent shadow-lg shadow-black/20' : 'max-w-[1208px] rounded-[34px] border-white/20'
                } ${isSolid ? 'bg-[#0c1823]/95' : 'bg-[#0c1823]/60'}`}
            >
                <div className="relative mx-auto flex h-[66px] max-w-[1208px] items-center justify-between pr-4 pl-5 lg:pr-[25px] lg:pl-8">
                    <Link href="/" aria-label="MyBDTV home">
                        <img src="/images/logo-light.svg" alt="MyBDTV" width={131} height={35} />
                    </Link>

                    <nav
                        aria-label="Main"
                        className="absolute left-[304px] hidden items-center gap-6 text-sm font-semibold whitespace-nowrap text-white xl:flex"
                    >
                        {navItems.map((item, index) =>
                            item.children ? (
                                <div key={item.label} className="group relative">
                                    <a href={item.href} className="flex items-center gap-[3px] py-2 transition hover:text-emerald-400">
                                        {item.label}
                                        <ChevronDown className="size-3.5 transition group-hover:rotate-180" strokeWidth={2.5} />
                                    </a>
                                    <div className="invisible absolute top-full left-0 min-w-52 rounded-2xl border border-white/15 bg-[#0c1823] p-2 opacity-0 shadow-xl transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                                        {item.children.map((child) => (
                                            <a
                                                key={child.label}
                                                href={child.href}
                                                className="block rounded-xl px-3 py-2 font-medium transition hover:bg-white/10 hover:text-emerald-400"
                                            >
                                                {child.label}
                                            </a>
                                        ))}
                                    </div>
                                </div>
                            ) : (
                                <a
                                    key={item.label}
                                    href={item.href}
                                    aria-current={isHome && index === 0 ? 'page' : undefined}
                                    className={`transition hover:text-emerald-400 ${isHome && index === 0 ? 'text-[#1fae7c]' : ''}`}
                                >
                                    {item.label}
                                </a>
                            ),
                        )}
                        <a href="/#packages" className="flex h-8 items-center rounded-full bg-brand-red px-4 transition-colors duration-300 hover:bg-red-700">
                            Subscribe Now
                        </a>
                        <a
                            href="/#app"
                            className="flex h-[34px] items-center rounded-full border border-emerald-500/50 bg-white/10 px-4 transition-colors duration-300 hover:border-brand-red hover:bg-brand-red"
                        >
                            Download App
                        </a>
                    </nav>

                    <div className="flex items-center gap-3 lg:gap-[18px]">
                        {user ? <AccountMenu user={user} /> : <LoginLink className="max-sm:hidden" />}
                        <button
                            type="button"
                            className="p-1 text-white xl:hidden"
                            aria-label={isMenuOpen ? 'Close menu' : 'Open menu'}
                            aria-expanded={isMenuOpen}
                            onClick={() => setIsMenuOpen(!isMenuOpen)}
                        >
                            {isMenuOpen ? <X className="size-6" /> : <Menu className="size-6" />}
                        </button>
                    </div>
                </div>

                {isMenuOpen && (
                    <nav
                        aria-label="Mobile"
                        className="mx-auto flex max-h-[calc(100dvh-80px)] max-w-[1208px] animate-fade-up flex-col gap-1 overflow-y-auto border-t border-white/10 px-5 pt-3 pb-5 text-sm font-semibold text-white xl:hidden"
                        onClick={(event) => {
                            if ((event.target as HTMLElement).closest('a')) {
                                setIsMenuOpen(false);
                            }
                        }}
                    >
                        {navItems.map((item) => (
                            <a key={item.label} href={item.href} className="rounded-lg px-2 py-2.5 hover:bg-white/10">
                                {item.label}
                            </a>
                        ))}
                        <div className="mt-2 flex flex-wrap gap-3">
                            <a href="/#packages" className="rounded-full bg-brand-red px-4 py-2 transition-colors duration-300 hover:bg-red-700">
                                Subscribe Now
                            </a>
                            <a href="/#app" className="rounded-full border border-emerald-500/50 bg-white/10 px-4 py-2 transition-colors duration-300 hover:border-brand-red hover:bg-brand-red">
                                Download App
                            </a>
                            {!user && <LoginLink className="sm:hidden" />}
                        </div>
                    </nav>
                )}
            </div>
        </header>
    );
}
