import { Link, usePage } from '@inertiajs/react';
import { ChevronDown, LayoutDashboard, LogIn, Menu, Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';

interface NavItem {
    label: string;
    href: string;
    children?: { label: string; href: string }[];
}

const navItems: NavItem[] = [
    { label: 'Home', href: '/' },
    { label: 'Live TV', href: '#live-tv' },
    {
        label: 'Offers',
        href: '#offers',
        children: [
            { label: 'Latest Offers', href: '#offers' },
            { label: 'Subscription Packages', href: '#packages' },
        ],
    },
    {
        label: 'Support',
        href: '#support',
        children: [
            { label: 'Contact Support', href: '#support' },
            { label: 'Quick Recharge', href: '#recharge' },
        ],
    },
];

const loginClass =
    'flex h-[35px] items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 text-sm font-semibold text-white transition hover:bg-white/20';

function AccountLink({ className }: { className: string }) {
    const { user } = usePage().props.auth;

    return (
        <Link href={user?.dashboard_url ?? '/login'} className={`${loginClass} ${className}`}>
            {user ? <LayoutDashboard className="size-3.5" /> : <LogIn className="size-3.5" />}
            {user ? 'Dashboard' : 'Login'}
        </Link>
    );
}

export function SiteHeader() {
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const [isScrolled, setIsScrolled] = useState(false);

    useEffect(() => {
        const updateScrolled = () => setIsScrolled(window.scrollY > 40);
        updateScrolled();
        window.addEventListener('scroll', updateScrolled, { passive: true });

        return () => window.removeEventListener('scroll', updateScrolled);
    }, []);

    const isSolid = isScrolled || isMenuOpen;

    return (
        <header className="fixed inset-x-0 top-3.5 z-50 px-4 lg:px-[79px]">
            <div
                className={`mx-auto max-w-[1208px] rounded-[34px] border border-white/20 backdrop-blur-md transition-colors ${
                    isSolid ? 'bg-[#0c1823]/90' : 'bg-[#0c1823]/60'
                }`}
            >
                <div className="relative flex h-[66px] items-center justify-between pr-4 pl-5 lg:pr-[25px] lg:pl-8">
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
                                    aria-current={index === 0 ? 'page' : undefined}
                                    className={`transition hover:text-emerald-400 ${index === 0 ? 'text-[#1fae7c]' : ''}`}
                                >
                                    {item.label}
                                </a>
                            ),
                        )}
                        <a href="#packages" className="flex h-8 items-center rounded-full bg-[#10b981] px-4 transition hover:bg-emerald-600">
                            Subscribe Now
                        </a>
                        <a
                            href="#app"
                            className="flex h-[34px] items-center rounded-full border border-emerald-500/50 bg-white/10 px-4 transition hover:bg-white/20"
                        >
                            Download App
                        </a>
                    </nav>

                    <div className="flex items-center gap-3 lg:gap-[18px]">
                        <a href="#live-tv" aria-label="Browse channels" className="text-white transition hover:text-emerald-400">
                            <Search className="size-4 text-slate-200" />
                        </a>
                        <AccountLink className="max-sm:hidden" />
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
                        className="flex flex-col gap-1 border-t border-white/10 px-5 pt-3 pb-5 text-sm font-semibold text-white xl:hidden"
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
                            <a href="#packages" className="rounded-full bg-emerald-500 px-4 py-2">
                                Subscribe Now
                            </a>
                            <a href="#app" className="rounded-full border border-emerald-500/50 bg-white/10 px-4 py-2">
                                Download App
                            </a>
                            <AccountLink className="sm:hidden" />
                        </div>
                    </nav>
                )}
            </div>
        </header>
    );
}
