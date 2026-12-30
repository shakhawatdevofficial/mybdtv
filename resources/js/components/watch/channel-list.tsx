import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, LayoutGrid, List, Lock, Search } from 'lucide-react';
import { memo, useDeferredValue, useEffect, useMemo, useRef, useState } from 'react';
import { ChannelLogo } from '@/components/watch/channel-logo';
import { FavoriteButton } from '@/components/watch/favorite-button';
import type { LiveCategory, LiveChannel } from '@/types';

/** Moves the row of categories by most of its width. */
const SCROLL_PART = 0.7;

interface ChannelItemProps {
    channel: LiveChannel;
    categoryName: string;
    isCurrent: boolean;
    isFavorite: boolean;
    isLocked: boolean;
    isGrid: boolean;
}

function PlayingBars() {
    return (
        <span role="img" aria-label="Playing" className="flex h-3.5 shrink-0 items-end gap-0.5">
            {[0, 1, 2].map((bar) => (
                <span key={bar} className="playing-bar w-1 rounded-sm bg-accent-500" style={{ animationDelay: `${bar * -0.35}s` }} />
            ))}
        </span>
    );
}

/** Off-screen channels are skipped by the browser, so a list of a thousand stays quick. */
const ChannelItem = memo(function ChannelItem({ channel, categoryName, isCurrent, isFavorite, isLocked, isGrid }: ChannelItemProps) {
    const link = {
        href: `/user/live/${channel.id}`,
        only: ['channel'],
        preserveState: true,
        preserveScroll: true,
        'aria-current': isCurrent ? ('true' as const) : undefined,
    };

    if (isGrid) {
        return (
            <li className="min-w-0 [contain-intrinsic-size:auto_6.5rem] [content-visibility:auto]">
                <Link
                    {...link}
                    className={`relative flex h-26 flex-col items-center justify-center gap-2 rounded-xl border px-2 text-center text-xs font-semibold transition-colors duration-200 ${
                        isCurrent ? 'border-accent-600 bg-accent-50' : 'border-slate-200 hover:border-accent-300 hover:bg-slate-50'
                    }`}
                >
                    <ChannelLogo url={channel.logo_url} />
                    <span className="w-full truncate">{channel.name}</span>
                    {isLocked && <Lock aria-label="Needs a package" className="absolute top-2 right-2 size-3.5 text-slate-500" />}
                </Link>
            </li>
        );
    }

    return (
        <li
            className={`flex items-center border-b border-l-4 border-b-slate-200 pr-2 transition-colors duration-200 [contain-intrinsic-size:auto_4.5rem] [content-visibility:auto] ${
                isCurrent ? 'border-l-accent-600 bg-accent-50' : 'border-l-transparent hover:bg-slate-50'
            }`}
        >
            <Link {...link} className="flex h-18 min-w-0 flex-1 items-center gap-4 pl-3">
                <ChannelLogo url={channel.logo_url} />
                <span className="min-w-0 flex-1">
                    <span className="flex items-center gap-2">
                        <span className="truncate font-bold">{channel.name}</span>
                        {isCurrent && <PlayingBars />}
                        {isLocked && <Lock aria-label="Needs a package" className="size-3.5 shrink-0 text-slate-500" />}
                    </span>
                    <span className="block truncate text-sm text-slate-600">{categoryName}</span>
                </span>
            </Link>
            <FavoriteButton channelId={channel.id} name={channel.name} isFavorite={isFavorite} />
        </li>
    );
});

function CategoryRow({ categories, current, onChange }: { categories: LiveCategory[]; current: number | null; onChange: (id: number | null) => void }) {
    const rowRef = useRef<HTMLDivElement>(null);
    const [edges, setEdges] = useState({ canGoBack: false, canGoOn: false });

    const measure = () => {
        const row = rowRef.current;

        if (row) {
            setEdges({ canGoBack: row.scrollLeft > 4, canGoOn: row.scrollLeft + row.clientWidth < row.scrollWidth - 4 });
        }
    };

    useEffect(() => {
        measure();
        window.addEventListener('resize', measure);

        return () => window.removeEventListener('resize', measure);
    }, [categories]);

    const move = (direction: number) =>
        rowRef.current?.scrollBy({ left: direction * rowRef.current.clientWidth * SCROLL_PART, behavior: 'smooth' });
    const arrowClass =
        'absolute inset-y-0 flex w-8 items-center justify-center bg-white text-slate-600 transition-opacity duration-200 hover:text-slate-900';

    return (
        <div className="relative">
            <div ref={rowRef} role="group" aria-label="Categories" onScroll={measure} className="no-scrollbar flex gap-2 overflow-x-auto">
                {[{ id: null, name: 'All' }, ...categories].map(({ id, name }) => (
                    <button
                        key={id}
                        type="button"
                        aria-pressed={current === id}
                        onClick={() => onChange(id)}
                        className={`h-10 shrink-0 rounded-lg px-4 text-sm font-semibold transition-colors duration-200 ${
                            current === id ? 'bg-accent-600 text-white' : 'bg-slate-100 text-slate-800 hover:bg-slate-200'
                        }`}
                    >
                        {name}
                    </button>
                ))}
            </div>
            <button
                type="button"
                tabIndex={-1}
                aria-hidden="true"
                onClick={() => move(-1)}
                className={`left-0 ${arrowClass} ${edges.canGoBack ? '' : 'pointer-events-none opacity-0'}`}
            >
                <ChevronLeft className="size-5" />
            </button>
            <button
                type="button"
                tabIndex={-1}
                aria-hidden="true"
                onClick={() => move(1)}
                className={`right-0 ${arrowClass} ${edges.canGoOn ? '' : 'pointer-events-none opacity-0'}`}
            >
                <ChevronRight className="size-5" />
            </button>
        </div>
    );
}

interface ChannelListProps {
    channels: LiveChannel[];
    categories: LiveCategory[];
    currentId?: number;
    favoriteIds: number[];
    packageChannelIds: number[];
}

export function ChannelList({ channels, categories, currentId, favoriteIds, packageChannelIds }: ChannelListProps) {
    const listRef = useRef<HTMLUListElement>(null);
    const categoryBarRef = useRef<HTMLDivElement>(null);
    const [term, setTerm] = useState('');
    const [categoryId, setCategoryId] = useState<number | null>(null);
    const [isGrid, setIsGrid] = useState(false);
    const search = useDeferredValue(term.trim().toLowerCase());
    const favorites = useMemo(() => new Set(favoriteIds), [favoriteIds]);
    const unlocked = useMemo(() => new Set(packageChannelIds), [packageChannelIds]);
    const categoryNames = useMemo(() => new Map(categories.map(({ id, name }) => [id, name])), [categories]);
    const shown = useMemo(
        () =>
            channels.filter(
                (channel) => (categoryId === null || channel.category_id === categoryId) && (search === '' || channel.name.toLowerCase().includes(search)),
            ),
        [channels, categoryId, search],
    );

    const filter = (change: () => void) => {
        change();
        listRef.current?.scrollTo({ top: 0 });

        // On a phone the page scrolls and not the list, so it goes back to the first channel below the categories.
        const hidden = (categoryBarRef.current?.getBoundingClientRect().bottom ?? 0) - (listRef.current?.getBoundingClientRect().top ?? 0);

        if (listRef.current && hidden > 0) {
            window.scrollBy({ top: -hidden, behavior: 'instant' });
        }
    };

    // Opening the page shows the channel that plays, wherever it is in the list.
    useEffect(() => {
        const list = listRef.current;
        const current = list?.querySelector<HTMLElement>('[aria-current]')?.closest('li');

        if (list && current) {
            list.scrollTop = current.offsetTop - list.offsetTop - current.offsetHeight;
        }
    }, []);

    return (
        <section aria-label="Channels" className="flex flex-col rounded-xl border border-slate-200 bg-white lg:h-full">
            <div className="space-y-3 px-4 pt-4">
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-bold">
                        Channels <span className="text-sm font-medium text-slate-500 tabular-nums">{shown.length}</span>
                    </h2>
                    <button
                        type="button"
                        onClick={() => setIsGrid(!isGrid)}
                        aria-label={isGrid ? 'Show as a list' : 'Show as a grid'}
                        title={isGrid ? 'Show as a list' : 'Show as a grid'}
                        className="flex size-10 items-center justify-center rounded-lg text-slate-700 transition-colors duration-200 hover:bg-slate-100"
                    >
                        {isGrid ? <List className="size-6" /> : <LayoutGrid className="size-6" />}
                    </button>
                </div>
                <label className="relative block">
                    <span className="sr-only">Search channels</span>
                    <Search className="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-500" />
                    <input
                        type="search"
                        value={term}
                        onChange={(event) => filter(() => setTerm(event.target.value))}
                        placeholder="Search channels"
                        className="h-11 w-full rounded-lg border border-slate-300 bg-slate-100 pr-3 pl-11 text-sm transition-colors duration-200 placeholder:text-slate-500 focus:border-accent-500 focus:bg-white focus:outline-none"
                    />
                </label>
            </div>
            <div
                ref={categoryBarRef}
                className="z-10 border-b border-slate-200 bg-white px-4 py-3 max-lg:sticky max-lg:top-16 max-lg:portrait:top-[calc(4rem+var(--player-height,0px))]"
            >
                <CategoryRow categories={categories} current={categoryId} onChange={(id) => filter(() => setCategoryId(id))} />
            </div>

            {shown.length === 0 ? (
                <p className="px-6 py-16 text-center text-sm text-slate-500">No channel found.</p>
            ) : (
                <ul
                    ref={listRef}
                    className={`min-h-0 flex-1 overscroll-contain lg:overflow-y-auto ${isGrid ? 'grid auto-rows-min grid-cols-2 gap-2 p-3 sm:grid-cols-4 lg:grid-cols-3' : ''}`}
                >
                    {shown.map((channel) => (
                        <ChannelItem
                            key={channel.id}
                            channel={channel}
                            categoryName={categoryNames.get(channel.category_id) ?? ''}
                            isCurrent={channel.id === currentId}
                            isFavorite={favorites.has(channel.id)}
                            isLocked={channel.is_paid && !unlocked.has(channel.id)}
                            isGrid={isGrid}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}
