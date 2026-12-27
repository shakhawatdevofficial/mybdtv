import { Link } from '@inertiajs/react';
import { ArrowRight, Play, Trophy, Tv } from 'lucide-react';
import type { ReactNode } from 'react';
import { ChannelCard } from '@/components/channel-card';
import { Carousel } from '@/components/home/carousel';
import { type SportsEvent, sportsEvents } from '@/data/home';
import type { PublicCategory, PublicChannel } from '@/types';

interface BrowseHeadingProps {
    icon?: ReactNode;
    title: string;
    description: string;
    link?: { label: string; href: string };
}

function BrowseHeading({ icon, title, description, link }: BrowseHeadingProps) {
    return (
        <div className="relative text-center">
            <h2 className="flex items-center justify-center gap-2 text-xl leading-8 font-extrabold tracking-tight text-slate-900 sm:text-2xl">
                {icon}
                {title}
            </h2>
            <p className="mt-1 text-sm leading-5 text-slate-500">{description}</p>
            {link && (
                <Link
                    href={link.href}
                    className="right-0 mt-2 inline-flex items-center gap-1 text-sm font-bold text-brand-red hover:underline md:absolute md:top-[18px] md:mt-0"
                >
                    {link.label}
                    <ArrowRight className="size-4" />
                </Link>
            )}
        </div>
    );
}

function EventCard({ event, tabIndex }: { event: SportsEvent; tabIndex?: number }) {
    return (
        <a
            href="#packages"
            tabIndex={tabIndex}
            className="group relative flex h-[132px] items-end overflow-hidden rounded-xl bg-slate-900 bg-cover bg-center p-3 text-white"
            style={{
                backgroundImage: `linear-gradient(to top, rgb(0 0 0 / 0.88), rgb(0 0 0 / 0.36) 50%, rgb(0 0 0 / 0.2)), url('${event.image}')`,
            }}
        >
            {event.isLive ? (
                <span className="absolute top-3 right-3 flex h-5 items-center gap-1 rounded-md bg-brand-red px-2 text-[10.5px] font-extrabold">
                    <span className="size-1.5 rounded-full bg-white" />
                    LIVE
                </span>
            ) : (
                <span className="absolute top-3 right-3 flex h-5 items-center rounded-md bg-slate-900/85 px-2 text-[10px] font-bold">
                    Full Time
                </span>
            )}
            <span className="flex w-full items-center gap-2.5">
                <span className="flex size-8 shrink-0 items-center justify-center rounded-full border border-white/80 bg-emerald-600/90 transition group-hover:scale-110">
                    <Play className="size-3.5 fill-current" />
                </span>
                <span className="min-w-0">
                    <span className="block truncate text-sm leading-[18px] font-extrabold tracking-tight">{event.title}</span>
                    <span className="block truncate text-[11px] leading-[14px] font-medium text-slate-200">{event.league}</span>
                </span>
            </span>
        </a>
    );
}

const sectionClass = 'mx-auto max-w-[1366px] px-4 lg:px-8';

export function LiveChannelsSection({ channels }: { channels: PublicChannel[] }) {
    if (channels.length === 0) {
        return null;
    }

    return (
        <section id="live-tv" className="border-b border-slate-100 bg-white">
            <div className={`${sectionClass} pt-7 pb-[35px]`}>
                <BrowseHeading
                    icon={<Tv className="size-5 text-brand-red" />}
                    title="Live TV Channels"
                    description="Watch your favorite live HD channels anytime, anywhere."
                    link={{ label: 'View All Channels', href: '/channels' }}
                />
                <div className="mt-8">
                    <Carousel
                        items={channels}
                        itemLabel="channel"
                        autoPlayMs={1000}
                        className="auto-cols-[148px] gap-2.5 xl:auto-cols-[calc((100%-70px)/8)]"
                        getKey={(channel) => channel.id}
                        renderItem={(channel, tabIndex) => <ChannelCard channel={channel} tabIndex={tabIndex} />}
                    />
                </div>
            </div>
        </section>
    );
}

export function SportsEventsSection() {
    return (
        <section id="sports" className="border-b border-slate-100 bg-white">
            <div className={`${sectionClass} pt-7 pb-8`}>
                <BrowseHeading
                    icon={
                        <span className="flex size-6 items-center justify-center rounded-full bg-red-50">
                            <Trophy className="size-4 text-brand-red" />
                        </span>
                    }
                    title="Live Sports & Upcoming Events"
                    description="Catch live matches, major leagues, and upcoming fixtures in HD."
                    link={{ label: 'View Full Schedule', href: '#sports' }}
                />
                <div className="mt-7">
                    <Carousel
                        items={sportsEvents}
                        itemLabel="event"
                        className="auto-cols-[242px] gap-3 xl:auto-cols-[calc((100%-48px)/5)]"
                        getKey={(event) => event.title}
                        renderItem={(event, tabIndex) => <EventCard event={event} tabIndex={tabIndex} />}
                    />
                </div>
            </div>
        </section>
    );
}

export function CategoriesSection({ categories }: { categories: PublicCategory[] }) {
    if (categories.length === 0) {
        return null;
    }

    return (
        <section id="categories" className="bg-white">
            <div className={`${sectionClass} pt-[33px] pb-8`}>
                <BrowseHeading
                    title="Explore TV Categories"
                    description="Discover live HD channels across sports, news, entertainment, kids and more."
                />
                <ul className="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7">
                    {categories.map((category) => (
                        <li key={category.slug}>
                            <Link
                                href={`/channels?category=${encodeURIComponent(category.slug)}`}
                                className="group relative flex aspect-video items-end overflow-hidden rounded-lg bg-linear-to-b from-[#1f9050] to-[#064e26] text-white shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-lg"
                            >
                                {category.image_url && (
                                    <img
                                        src={category.image_url}
                                        alt=""
                                        loading="lazy"
                                        className="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    />
                                )}
                                <span className="relative w-full truncate bg-linear-to-t from-black/85 to-transparent px-2.5 pt-6 pb-2 text-center text-[13px] leading-4 font-bold tracking-tight">
                                    {category.name}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}
