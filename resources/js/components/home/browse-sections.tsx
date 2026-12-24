import { ArrowRight, Play, Trophy, Tv } from 'lucide-react';
import type { ReactNode } from 'react';
import { Carousel } from '@/components/home/carousel';
import { categories, type Channel, channels, type SportsEvent, sportsEvents } from '@/data/home';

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
                <a
                    href={link.href}
                    className="right-0 mt-2 inline-flex items-center gap-1 text-sm font-bold text-brand-red hover:underline md:absolute md:top-[18px] md:mt-0"
                >
                    {link.label}
                    <ArrowRight className="size-4" />
                </a>
            )}
        </div>
    );
}

function ChannelCard({ channel }: { channel: Channel }) {
    return (
        <a
            href="#packages"
            className="flex h-28 flex-col items-center rounded-xl border border-[#e8edf3] pt-3.5 text-center text-[11.7px] font-semibold text-slate-600 transition hover:border-emerald-300"
            style={{ backgroundImage: `linear-gradient(to bottom, #fff 45%, ${channel.tint})` }}
        >
            {channel.logo ? (
                <img src={channel.logo} alt="" className="mb-[7px] h-14 w-16 object-contain" />
            ) : (
                <Tv className="mt-2 mb-1.5 size-[42px]" strokeWidth={1.8} style={{ color: channel.iconColor }} />
            )}
            <span className="w-full truncate px-1 leading-4">{channel.name}</span>
        </a>
    );
}

function EventCard({ event }: { event: SportsEvent }) {
    return (
        <a
            href="#packages"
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

export function LiveChannelsSection() {
    return (
        <section id="live-tv" className="border-b border-slate-100 bg-white">
            <div className={`${sectionClass} pt-7 pb-[35px]`}>
                <BrowseHeading
                    icon={<Tv className="size-5 text-brand-red" />}
                    title="Live TV Channels"
                    description="Watch your favorite live HD channels anytime, anywhere."
                    link={{ label: 'View All Channels', href: '#packages' }}
                />
                <div className="mt-8">
                    <Carousel
                        items={channels}
                        label="Next channel"
                        className="auto-cols-[148px] gap-2.5 xl:auto-cols-fr"
                        getKey={(channel) => channel.name}
                        renderItem={(channel) => <ChannelCard channel={channel} />}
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
                        label="Next event"
                        className="auto-cols-[242px] gap-3 xl:auto-cols-fr"
                        getKey={(event) => event.title}
                        renderItem={(event) => <EventCard event={event} />}
                    />
                </div>
            </div>
        </section>
    );
}

export function CategoriesSection() {
    return (
        <section id="categories" className="bg-white">
            <div className={`${sectionClass} pt-[33px] pb-8`}>
                <BrowseHeading
                    title="Explore TV Categories"
                    description="Discover live HD channels across sports, news, entertainment, kids and more."
                />
                <ul className="mx-auto mt-6 grid max-w-[1068px] grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    {categories.map(({ name, icon: Icon, from, to }) => (
                        <li key={name}>
                            <a
                                href="#live-tv"
                                className="flex h-[100px] flex-col items-center justify-center gap-1.5 rounded-lg px-3 text-center text-[13px] leading-4 font-bold tracking-tight text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg"
                                style={{
                                    backgroundImage: `radial-gradient(ellipse at 50% 20%, transparent 15%, rgb(0 0 0 / 0.25)), linear-gradient(to bottom, ${from}, ${to})`,
                                }}
                            >
                                <Icon className="size-7" />
                                {name}
                            </a>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}
