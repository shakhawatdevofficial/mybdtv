import { usePage } from '@inertiajs/react';
import { Lock, Tv } from 'lucide-react';
import type { PublicChannel } from '@/types';

const tints = ['#eefbfc', '#f0f6f1', '#fff4f4', '#fff6f0', '#f2f6fe', '#f7f6ff', '#f6f1f3', '#fef3f5'];

/**
 * A free channel opens the player, after signing in if needed. A paid one opens the packages that have it, and from there
 * a viewer who already bought one goes on to the player. Other roles cannot watch, so they see the packages.
 */
export function ChannelCard({ channel, tabIndex }: { channel: PublicChannel; tabIndex?: number }) {
    const { user } = usePage().props.auth;
    const canWatch = !user || user.role === 'user';
    const packagesUrl = channel.is_paid ? `/packages?channel=${channel.id}` : '/packages';

    return (
        <a
            href={canWatch && !channel.is_paid ? `/user/live/${channel.id}` : packagesUrl}
            tabIndex={tabIndex}
            className="group relative flex h-28 flex-col items-center rounded-xl border border-[#e8edf3] px-2 pt-3.5 text-center text-[11.7px] font-semibold text-slate-600 transition duration-300 hover:border-emerald-300 hover:text-slate-900 hover:shadow-md"
            style={{ backgroundImage: `linear-gradient(to bottom, #fff 45%, ${tints[channel.id % tints.length]})` }}
        >
            <span
                className={`absolute top-1.5 right-1.5 flex h-[18px] items-center gap-1 rounded-full px-1.5 text-[10px] font-bold ${
                    channel.is_paid ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800'
                }`}
            >
                {channel.is_paid && <Lock className="size-2.5" strokeWidth={2.75} />}
                {channel.is_paid ? 'Paid' : 'Free'}
            </span>
            {channel.logo_url ? (
                <img
                    src={channel.logo_url}
                    alt=""
                    decoding="async"
                    className="mb-[7px] h-14 w-20 object-contain transition-transform duration-300 group-hover:scale-105"
                />
            ) : (
                <Tv className="mt-2 mb-1.5 size-[42px] text-emerald-700" strokeWidth={1.8} />
            )}
            <span className="w-full truncate leading-4">{channel.name}</span>
        </a>
    );
}
