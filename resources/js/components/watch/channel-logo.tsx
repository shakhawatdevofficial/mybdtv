import { Tv } from 'lucide-react';
import { useState } from 'react';

/** Logos are made for a light background, so they keep one in the dark theme. */
export function ChannelLogo({ url, className = 'h-11 w-20' }: { url: string | null; className?: string }) {
    const [brokenUrl, setBrokenUrl] = useState<string | null>(null);

    return (
        <span className={`channel-logo flex shrink-0 items-center justify-center rounded-lg ${className}`}>
            {url && url !== brokenUrl ? (
                <img src={url} alt="" loading="lazy" decoding="async" onError={() => setBrokenUrl(url)} className="size-full object-contain" />
            ) : (
                <Tv className="size-7 text-accent-700" strokeWidth={1.8} />
            )}
        </span>
    );
}
