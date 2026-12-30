import { Link } from '@inertiajs/react';
import { Check, Lock, Share2, Tv } from 'lucide-react';
import { type CSSProperties, useCallback, useEffect, useMemo, useState } from 'react';
import { ChannelList } from '@/components/watch/channel-list';
import { ChannelLogo } from '@/components/watch/channel-logo';
import { FavoriteButton } from '@/components/watch/favorite-button';
import { Player } from '@/components/watch/player';
import { PanelLayout } from '@/layouts/panel-layout';
import { formatMonths } from '@/lib/format-months';
import { taka } from '@/lib/taka';
import type { LiveCategory, LiveChannel, WatchedChannel } from '@/types';

const COPIED_FOR_MS = 2000;
const SIMILAR_CHANNELS = 4;

interface LiveProps {
    channel: WatchedChannel | null;
    channels: LiveChannel[];
    categories: LiveCategory[];
    packageChannelIds: number[];
    favoriteIds: number[];
}

function LockedChannel({ channel }: { channel: WatchedChannel }) {
    return (
        <div className="flex min-h-64 animate-fade-up flex-col items-center justify-center bg-[#0b1512] px-6 py-8 text-center text-white sm:aspect-video sm:rounded-xl">
            <span className="flex size-14 items-center justify-center rounded-full bg-white/10">
                <Lock className="size-6" />
            </span>
            <p className="mt-4 text-lg font-bold sm:text-xl">{channel.name} is a paid channel</p>
            {channel.packages.length === 0 ? (
                <p className="mt-1 text-sm text-white/70">It is not in any package yet. Please choose another channel.</p>
            ) : (
                <>
                    <p className="mt-1 text-sm text-white/70">Buy a package that has it, and start watching right away.</p>
                    <div className="mt-5 flex flex-wrap justify-center gap-3">
                        {channel.packages.map((item) => (
                            <Link
                                key={item.slug}
                                href={`/checkout/${item.slug}`}
                                className="rounded-lg bg-accent-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-accent-700"
                            >
                                {item.name}: {taka(item.price)} / {formatMonths(item.months)}
                            </Link>
                        ))}
                    </div>
                </>
            )}
        </div>
    );
}

function ShareButton({ channel }: { channel: WatchedChannel }) {
    const [isCopied, setIsCopied] = useState(false);

    useEffect(() => {
        if (isCopied) {
            const timer = setTimeout(() => setIsCopied(false), COPIED_FOR_MS);

            return () => clearTimeout(timer);
        }
    }, [isCopied]);

    const share = async () => {
        const url = `${window.location.origin}/user/live/${channel.id}`;

        try {
            if (navigator.share) {
                await navigator.share({ title: `${channel.name} live on MyBDTV`, url });
            } else {
                await navigator.clipboard.writeText(url);
                setIsCopied(true);
            }
        } catch {
            // The viewer closed the share menu.
        }
    };

    return (
        <div className="relative">
            <button
                type="button"
                aria-label="Share"
                title="Share"
                onClick={share}
                className="flex size-12 items-center justify-center rounded-lg border border-slate-300 text-slate-700 transition duration-200 hover:bg-slate-100 active:scale-90"
            >
                {isCopied ? <Check className="size-5 text-accent-600" /> : <Share2 className="size-5" />}
            </button>
            <span role="status">
                {isCopied && (
                    <span className="absolute top-14 right-0 z-10 animate-pop rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold whitespace-nowrap text-white">
                        Link copied
                    </span>
                )}
            </span>
        </div>
    );
}

export default function Live({ channel, channels, categories, packageChannelIds, favoriteIds }: LiveProps) {
    const [playerHeight, setPlayerHeight] = useState(0);

    // The categories of the list stop right below the player on a phone.
    const measurePlayer = useCallback((element: HTMLDivElement | null) => {
        if (element) {
            const observer = new ResizeObserver(() => setPlayerHeight(element.offsetHeight));
            observer.observe(element);

            return () => observer.disconnect();
        }
    }, []);

    const similar = useMemo(() => {
        const sameCategory = channels.filter((item) => item.category_id === channel?.category_id);
        const position = sameCategory.findIndex((item) => item.id === channel?.id);

        // The ones after this channel, going around to the first.
        return [...sameCategory.slice(position + 1), ...sameCategory.slice(0, Math.max(0, position))].slice(0, SIMILAR_CHANNELS);
    }, [channels, channel]);

    if (!channel) {
        return (
            <PanelLayout title="Live TV" isWide>
                <div className="px-6 py-28 text-center">
                    <Tv className="mx-auto size-12 text-accent-600" />
                    <p className="mt-3 text-lg font-bold">No channels yet</p>
                    <p className="mt-1 text-sm text-slate-500">New channels will show up here.</p>
                </div>
            </PanelLayout>
        );
    }

    return (
        <PanelLayout title={`${channel.name} live`} isWide>
            <div
                className="grid gap-x-6 gap-y-5 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_28rem]"
                style={{ '--player-height': `${playerHeight}px` } as CSSProperties}
            >
                <div className="contents min-w-0 lg:block">
                    <div ref={measurePlayer} className="z-20 min-w-0 max-sm:-mx-4 max-lg:portrait:sticky max-lg:portrait:top-16">
                        {channel.stream_url ? (
                            <Player name={channel.name} logoUrl={channel.logo_url} streamUrl={channel.stream_url} />
                        ) : (
                            <LockedChannel key={channel.id} channel={channel} />
                        )}
                    </div>

                    <div className="min-w-0">
                        <div className="flex items-center gap-4 lg:py-5">
                            <ChannelLogo url={channel.logo_url} className="h-12 w-20 sm:h-14 sm:w-30" />
                            <div className="min-w-0 flex-1 border-l border-slate-300 pl-4 sm:pl-5">
                                <p className="truncate text-lg font-bold sm:text-2xl">{channel.name}</p>
                                <p className="truncate text-sm text-slate-600">{channel.category_name}</p>
                            </div>
                            <FavoriteButton
                                channelId={channel.id}
                                name={channel.name}
                                isFavorite={favoriteIds.includes(channel.id)}
                                className="size-12 border border-slate-300"
                            />
                            <ShareButton channel={channel} />
                        </div>

                        {similar.length > 0 && (
                            <section className="hidden border-t border-slate-300 pt-4 lg:block">
                                <h2 className="text-xl font-bold">More in {channel.category_name}</h2>
                                <ul className="mt-3 grid gap-4 xl:grid-cols-2">
                                    {similar.map((item) => (
                                        <li key={item.id} className="min-w-0 animate-fade-up">
                                            <Link
                                                href={`/user/live/${item.id}`}
                                                only={['channel']}
                                                preserveState
                                                className="group flex h-24 items-center gap-4 rounded-xl border border-slate-200 bg-white pr-4 transition-colors duration-200 hover:border-accent-300"
                                            >
                                                <span className="flex h-full w-36 shrink-0 items-center justify-center rounded-l-xl bg-accent-50 xl:w-44">
                                                    <ChannelLogo
                                                        url={item.logo_url}
                                                        className="h-14 w-28 transition-transform duration-300 group-hover:scale-105"
                                                    />
                                                </span>
                                                <span className="min-w-0">
                                                    <span className="block truncate font-bold">{item.name}</span>
                                                    <span className="flex items-center gap-1.5 text-sm text-slate-600">
                                                        <span className="size-1.5 rounded-full bg-red-600" />
                                                        Live now
                                                    </span>
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}
                    </div>
                </div>

                <div className="min-w-0 lg:sticky lg:top-[5.5625rem] lg:h-[calc(100dvh-7rem)]">
                    <ChannelList
                        channels={channels}
                        categories={categories}
                        currentId={channel.id}
                        favoriteIds={favoriteIds}
                        packageChannelIds={packageChannelIds}
                    />
                </div>
            </div>
        </PanelLayout>
    );
}
