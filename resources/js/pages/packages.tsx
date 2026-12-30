import { Head, Link } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { PackagesSection } from '@/components/home/packages-section';
import { SiteFooter } from '@/components/site-footer';
import { SiteHeader } from '@/components/site-header';
import type { PublicPackage } from '@/types';

interface PackagesProps {
    /** The paid channel that the visitor wanted to watch. */
    channel: { name: string; is_in_package: boolean } | null;
    packages: PublicPackage[];
}

export default function Packages({ channel, packages }: PackagesProps) {
    return (
        <>
            <Head title={channel ? `Subscribe to watch ${channel.name}` : 'Subscription packages'} />
            <SiteHeader />
            <main className="min-h-dvh bg-white">
                <header className="bg-footer px-4 pt-32 pb-10 text-center text-white">
                    {channel ? (
                        <div className="animate-fade-up">
                            <span className="mx-auto flex size-12 items-center justify-center rounded-full bg-white/10">
                                <Lock className="size-5" />
                            </span>
                            <h1 className="mt-4 text-3xl font-extrabold tracking-tight break-words sm:text-4xl">{channel.name} is a paid channel</h1>
                            <p className="mt-2 text-slate-300">
                                {channel.is_in_package
                                    ? 'Buy a package that has it, and start watching right away.'
                                    : 'It is not in any package yet. These packages open other paid channels.'}
                            </p>
                            <Link href="/channels" className="mt-4 inline-block text-sm font-semibold text-emerald-400 hover:underline">
                                Back to all channels
                            </Link>
                        </div>
                    ) : (
                        <>
                            <h1 className="text-3xl font-extrabold tracking-tight sm:text-4xl">Subscription packages</h1>
                            <p className="mt-2 text-slate-300">Watch the paid channels too.</p>
                        </>
                    )}
                </header>
                <PackagesSection packages={packages} />
            </main>
            <SiteFooter />
        </>
    );
}
