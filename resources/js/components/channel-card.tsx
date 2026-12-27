import { Tv } from 'lucide-react';
import type { PublicChannel } from '@/types';

const tints = ['#eefbfc', '#f0f6f1', '#fff4f4', '#fff6f0', '#f2f6fe', '#f7f6ff', '#f6f1f3', '#fef3f5'];

/** There is no player yet, so a channel leads to the packages. */
export function ChannelCard({ channel, tabIndex }: { channel: PublicChannel; tabIndex?: number }) {
    return (
        <a
            href="/#packages"
            tabIndex={tabIndex}
            className="group flex h-28 flex-col items-center rounded-xl border border-[#e8edf3] px-2 pt-3.5 text-center text-[11.7px] font-semibold text-slate-600 transition duration-300 hover:border-emerald-300 hover:text-slate-900 hover:shadow-md"
            style={{ backgroundImage: `linear-gradient(to bottom, #fff 45%, ${tints[channel.id % tints.length]})` }}
        >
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
