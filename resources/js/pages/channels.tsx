import { Head, InfiniteScroll, Link } from '@inertiajs/react';
import { ChannelCard } from '@/components/channel-card';
import { SiteFooter } from '@/components/site-footer';
import { SiteHeader } from '@/components/site-header';
import type { PublicCategory, PublicChannel } from '@/types';

/** Starts loading a little before the end, so a visitor who scrolls slowly never waits. */
const LOAD_AHEAD_PX = 300;

interface ChannelsProps {
    channels: { data: PublicChannel[] };
    categories: PublicCategory[];
    currentCategory: string | null;
}

function CategoryLink({ label, slug, isCurrent }: { label: string; slug?: string; isCurrent: boolean }) {
    return (
        <Link
            href={slug ? `/channels?category=${encodeURIComponent(slug)}` : '/channels'}
            aria-current={isCurrent ? 'page' : undefined}
            className={`flex h-9 items-center rounded-full border px-4 text-sm font-semibold whitespace-nowrap transition-colors duration-300 ${
                isCurrent
                    ? 'border-emerald-700 bg-emerald-700 text-white'
                    : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-400 hover:text-emerald-800'
            }`}
        >
            {label}
        </Link>
    );
}

function LoadingCards() {
    return (
        <div role="status" aria-label="Loading more channels" className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
            {Array.from({ length: 8 }, (_, index) => (
                <div key={index} className="h-28 animate-pulse rounded-xl bg-slate-200/70" />
            ))}
        </div>
    );
}

export default function Channels({ channels, categories, currentCategory }: ChannelsProps) {
    const category = categories.find((item) => item.slug === currentCategory);

    return (
        <>
            <Head title={category ? `${category.name} channels` : 'All channels'} />
            <SiteHeader />
            <main className="min-h-dvh bg-slate-50">
                <header className="bg-footer px-4 pt-32 pb-10 text-center text-white">
                    <h1 className="text-3xl font-extrabold tracking-tight sm:text-4xl">{category?.name ?? 'All'} channels</h1>
                    <p className="mt-2 text-slate-300">Log in to watch the free channels. Paid channels need a package.</p>
                </header>
                <div className="mx-auto max-w-[1366px] px-4 py-8 lg:px-8">
                    <nav aria-label="Categories" className="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 lg:mx-0 lg:flex-wrap lg:px-0">
                        <CategoryLink label="All" isCurrent={currentCategory === null} />
                        {categories.map((item) => (
                            <CategoryLink key={item.slug} label={item.name} slug={item.slug} isCurrent={item.slug === currentCategory} />
                        ))}
                    </nav>

                    {channels.data.length === 0 ? (
                        <p className="py-20 text-center text-slate-500">No channels here yet.</p>
                    ) : (
                        <InfiniteScroll
                            key={currentCategory}
                            data="channels"
                            buffer={LOAD_AHEAD_PX}
                            preserveUrl
                            onlyNext
                            loading={<LoadingCards />}
                            itemsElement="#channel-list"
                            className="mt-6"
                        >
                            <ul id="channel-list" className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                                {channels.data.map((channel) => (
                                    <li key={channel.id} className="min-w-0 animate-fade-up">
                                        <ChannelCard channel={channel} />
                                    </li>
                                ))}
                            </ul>
                        </InfiniteScroll>
                    )}
                </div>
            </main>
            <SiteFooter />
        </>
    );
}
