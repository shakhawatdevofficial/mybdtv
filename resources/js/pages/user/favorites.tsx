import { Link } from '@inertiajs/react';
import { Heart, Lock } from 'lucide-react';
import { ChannelLogo } from '@/components/watch/channel-logo';
import { buttonClass } from '@/components/ui/button';
import { PanelLayout } from '@/layouts/panel-layout';
import { removeFavorite } from '@/lib/favorites';
import type { LiveCategory, LiveChannel } from '@/types';

interface FavoritesProps {
    channels: LiveChannel[];
    categories: LiveCategory[];
    packageChannelIds: number[];
}

export default function Favorites({ channels, categories, packageChannelIds }: FavoritesProps) {
    return (
        <PanelLayout title="Favorites" description="The channels you like, in one place.">
            {channels.length === 0 ? (
                <div className="animate-fade-up rounded-xl border border-slate-200 bg-white px-6 py-16 text-center">
                    <Heart className="mx-auto size-10 text-accent-600" />
                    <p className="mt-3 font-semibold">No favorites yet</p>
                    <p className="mt-1 text-sm text-slate-500">Press the heart next to a channel to keep it here.</p>
                    <Link href="/user/live" className={`mt-5 ${buttonClass()}`}>
                        Watch live TV
                    </Link>
                </div>
            ) : (
                <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                    {channels.map((channel) => (
                        <li key={channel.id} className="relative min-w-0 animate-fade-up">
                            <Link
                                href={`/user/live/${channel.id}`}
                                className="group flex h-40 flex-col items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-center transition duration-200 hover:border-accent-300 hover:shadow-md"
                            >
                                <ChannelLogo url={channel.logo_url} className="h-14 w-24 transition-transform duration-300 group-hover:scale-105" />
                                <span className="mt-3 flex w-full items-center justify-center gap-1.5 font-bold">
                                    <span className="truncate">{channel.name}</span>
                                    {channel.is_paid && !packageChannelIds.includes(channel.id) && (
                                        <Lock aria-label="Needs a package" className="size-3.5 shrink-0 text-slate-500" />
                                    )}
                                </span>
                                <span className="w-full truncate text-sm text-slate-600">
                                    {categories.find(({ id }) => id === channel.category_id)?.name}
                                </span>
                            </Link>
                            <button
                                type="button"
                                aria-label={`Remove ${channel.name} from favorites`}
                                title="Remove from favorites"
                                onClick={() => removeFavorite(channel.id)}
                                className="absolute top-1.5 right-1.5 flex size-10 items-center justify-center rounded-lg transition duration-200 hover:bg-accent-100 active:scale-75"
                            >
                                <Heart className="size-5 fill-accent-600 text-accent-600" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </PanelLayout>
    );
}
