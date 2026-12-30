import { Check, LoaderCircle, Maximize, Minimize, Pause, PictureInPicture2, Play, RotateCw, Settings, TriangleAlert, Volume1, Volume2, VolumeX } from 'lucide-react';
import { type ButtonHTMLAttributes, type KeyboardEvent, useEffect, useRef, useState } from 'react';
import { AUTO_QUALITY, useStream } from '@/components/watch/use-stream';
import { usePopover } from '@/lib/use-popover';

const HIDE_CONTROLS_AFTER_MS = 3000;
const HD_HEIGHT = 720;
/** Streams that keep less than this behind have nothing worth going back to. */
const MIN_REWIND_SECONDS = 60;
/** Every player runs a little behind, so this still counts as live. */
const LIVE_DELAY_SECONDS = 25;
const VOLUME_KEY = 'player-volume';

/** Safari on iPhones can only show the video itself on the full screen. */
type AppleVideo = HTMLVideoElement & { webkitEnterFullscreen?: () => void };

function savedVolume() {
    try {
        const volume = Number.parseFloat(localStorage.getItem(VOLUME_KEY) ?? '');

        return volume >= 0 && volume <= 1 ? volume : 1;
    } catch {
        return 1;
    }
}

function ControlButton({ label, className = '', ...props }: ButtonHTMLAttributes<HTMLButtonElement> & { label: string }) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            className={`flex size-10 shrink-0 items-center justify-center rounded-lg text-white transition duration-200 hover:bg-white/15 active:scale-90 ${className}`}
            {...props}
        />
    );
}

interface PlayerProps {
    name: string;
    logoUrl: string | null;
    streamUrl: string;
}

export function Player({ name, logoUrl, streamUrl }: PlayerProps) {
    const containerRef = useRef<HTMLDivElement>(null);
    const videoRef = useRef<AppleVideo>(null);
    const settingsRef = useRef<HTMLDivElement>(null);
    const hideTimer = useRef<ReturnType<typeof setTimeout>>(undefined);
    const stream = useStream(videoRef, streamUrl);
    const settings = usePopover(settingsRef);
    const [isPaused, setIsPaused] = useState(true);
    const [volume, setVolume] = useState(1);
    const [isMuted, setIsMuted] = useState(false);
    const [isFullscreen, setIsFullscreen] = useState(false);
    const [areControlsShown, setAreControlsShown] = useState(true);
    const [canPictureInPicture, setCanPictureInPicture] = useState(false);
    const [time, setTime] = useState({ start: 0, end: 0, current: 0 });

    const canRewind = time.end - time.start >= MIN_REWIND_SECONDS;
    const isLive = !canRewind || time.end - time.current < LIVE_DELAY_SECONDS;
    const position = canRewind && !isLive ? ((time.current - time.start) / (time.end - time.start)) * 100 : 100;
    const isBusy = isPaused || settings.isOpen || stream.hasFailed;

    useEffect(() => {
        if (videoRef.current) {
            videoRef.current.volume = savedVolume();
        }

        // The server cannot know this, so the button comes after the page has opened.
        setCanPictureInPicture(document.pictureInPictureEnabled);

        const onFullscreen = () => setIsFullscreen(document.fullscreenElement === containerRef.current);
        document.addEventListener('fullscreenchange', onFullscreen);

        return () => {
            document.removeEventListener('fullscreenchange', onFullscreen);
            clearTimeout(hideTimer.current);
        };
    }, []);

    const showControls = () => {
        setAreControlsShown(true);
        clearTimeout(hideTimer.current);
        hideTimer.current = setTimeout(() => setAreControlsShown(false), HIDE_CONTROLS_AFTER_MS);
    };

    const goLive = () => {
        const video = videoRef.current;

        if (video && video.seekable.length > 0) {
            video.currentTime = Math.max(0, video.seekable.end(video.seekable.length - 1) - LIVE_DELAY_SECONDS / 2);
            video.play().catch(() => {});
        }
    };

    const togglePlay = () => {
        const video = videoRef.current;

        if (video?.paused) {
            video.play().catch(() => {});
        } else {
            video?.pause();
        }
    };

    const toggleMute = () => {
        const video = videoRef.current;

        if (!video) {
            return;
        }

        video.muted = !video.muted;

        if (!video.muted && video.volume === 0) {
            video.volume = 0.5;
        }

        stream.allowSound();
    };

    const changeVolume = (value: number) => {
        const video = videoRef.current;

        if (!video) {
            return;
        }

        video.volume = Math.min(1, Math.max(0, value));
        video.muted = video.volume === 0;
        stream.allowSound();

        try {
            localStorage.setItem(VOLUME_KEY, video.volume.toString());
        } catch {
            // The volume starts at the top next time.
        }
    };

    const toggleFullscreen = () => {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else if (containerRef.current?.requestFullscreen) {
            containerRef.current.requestFullscreen().catch(() => {});
        } else {
            videoRef.current?.webkitEnterFullscreen?.();
        }
    };

    const togglePictureInPicture = () => {
        if (document.pictureInPictureElement) {
            document.exitPictureInPicture();
        } else {
            videoRef.current?.requestPictureInPicture().catch(() => {});
        }
    };

    const onKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
        showControls();

        // Buttons and sliders already use these keys themselves.
        if (event.target !== event.currentTarget || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        const actions: Record<string, () => void> = {
            ' ': togglePlay,
            k: togglePlay,
            m: toggleMute,
            f: toggleFullscreen,
            ArrowUp: () => changeVolume(volume + 0.1),
            ArrowDown: () => changeVolume(volume - 0.1),
        };
        const action = actions[event.key];

        if (action) {
            event.preventDefault();
            action();
        }
    };

    const VolumeIcon = isMuted ? VolumeX : volume < 0.5 ? Volume1 : Volume2;
    const areControlsVisible = areControlsShown || isBusy;
    const qualities = stream.qualities
        .map((height, index) => ({ height, index }))
        .filter(({ height }, index, all) => height > 0 && all.findLastIndex((item) => item.height === height) === index)
        .sort((first, second) => second.height - first.height);

    return (
        <div
            ref={containerRef}
            role="region"
            aria-label={`${name} player`}
            tabIndex={0}
            onKeyDown={onKeyDown}
            onPointerMove={showControls}
            onPointerLeave={() => setAreControlsShown(false)}
            onFocus={showControls}
            className={`relative aspect-video overflow-hidden bg-black text-white select-none sm:rounded-xl ${isFullscreen ? 'rounded-none!' : ''} ${areControlsVisible ? '' : 'cursor-none'}`}
        >
            <video
                ref={videoRef}
                playsInline
                autoPlay
                className="absolute inset-0 size-full object-contain"
                onClick={(event) => {
                    // On a touch screen the first tap only brings back the controls.
                    if ((event.nativeEvent as PointerEvent).pointerType !== 'touch') {
                        togglePlay();
                    }
                }}
                onDoubleClick={toggleFullscreen}
                onPlay={() => {
                    setIsPaused(false);
                    showControls();
                }}
                onPause={() => setIsPaused(true)}
                onVolumeChange={({ currentTarget: video }) => {
                    setVolume(video.volume);
                    setIsMuted(video.muted);
                }}
                onTimeUpdate={({ currentTarget: video }) => {
                    const { seekable } = video;

                    if (seekable.length > 0) {
                        setTime({ start: seekable.start(0), end: seekable.end(seekable.length - 1), current: video.currentTime });
                    }
                }}
            />

            {!stream.hasFailed && (
                <span className="pointer-events-none absolute top-3 left-3 flex items-center gap-1.5 rounded-md bg-red-600 px-2 py-1 text-xs font-bold sm:top-5 sm:left-6 sm:px-3 sm:text-sm">
                    <span className="size-2 animate-pulse rounded-full bg-white" />
                    LIVE
                </span>
            )}
            {logoUrl && stream.height === 0 && !stream.hasFailed && (
                <img
                    src={logoUrl}
                    alt=""
                    className="pointer-events-none absolute top-3 right-3 h-7 max-w-24 object-contain opacity-90 drop-shadow-md sm:top-5 sm:right-6 sm:h-11 sm:max-w-36"
                />
            )}

            {stream.isLoading && !stream.hasFailed && (
                <div role="status" aria-label="Loading" className="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <LoaderCircle className="size-12 animate-spin text-white/90" />
                </div>
            )}

            {stream.isMutedByBrowser && !stream.hasFailed && (
                <button
                    type="button"
                    onClick={toggleMute}
                    className="absolute top-1/2 left-1/2 flex -translate-1/2 animate-fade-up items-center gap-2 rounded-full bg-black/70 px-5 py-3 text-sm font-semibold whitespace-nowrap backdrop-blur-sm transition-colors hover:bg-black/90"
                >
                    <VolumeX className="size-5" />
                    Turn on sound
                </button>
            )}

            {stream.hasFailed && (
                <div role="alert" className="absolute inset-0 flex animate-fade-up flex-col items-center justify-center gap-1 px-6 text-center">
                    <TriangleAlert className="size-9 text-amber-400 sm:size-11" />
                    <p className="mt-2 font-bold sm:text-lg">{name} is not available right now</p>
                    <p className="text-sm text-white/70">Try again, or choose another channel.</p>
                    <button
                        type="button"
                        onClick={stream.retry}
                        className="mt-3 flex h-10 items-center gap-2 rounded-lg bg-white/15 px-4 text-sm font-semibold transition-colors hover:bg-white/25"
                    >
                        <RotateCw className="size-4" />
                        Try again
                    </button>
                </div>
            )}

            <div
                className={`absolute inset-x-0 bottom-0 bg-linear-to-t from-black/85 to-transparent px-2 pt-12 pb-1.5 transition-opacity duration-300 sm:px-5 sm:pb-3 ${
                    areControlsVisible && !stream.hasFailed ? '' : 'pointer-events-none opacity-0'
                }`}
            >
                <div className="group/bar relative mx-1 flex h-4 items-center">
                    <div className="h-1 w-full overflow-hidden rounded-full bg-white/30">
                        <div className="h-full bg-red-600" style={{ width: `${position}%` }} />
                    </div>
                    <span
                        className="absolute size-3 -translate-x-1/2 rounded-full bg-red-600 transition-transform duration-200 group-hover/bar:scale-125"
                        style={{ left: `${position}%` }}
                    />
                    {canRewind && (
                        <input
                            type="range"
                            aria-label="Go back in time"
                            min={time.start}
                            max={time.end}
                            step={1}
                            value={time.current}
                            onChange={(event) => {
                                if (videoRef.current) {
                                    videoRef.current.currentTime = Number(event.target.value);
                                }
                            }}
                            className="absolute inset-0 w-full cursor-pointer opacity-0"
                        />
                    )}
                </div>

                <div className="flex items-center gap-0.5 sm:gap-1">
                    <ControlButton label={isPaused ? 'Play' : 'Pause'} onClick={togglePlay}>
                        {isPaused ? <Play className="size-6 fill-current" /> : <Pause className="size-6 fill-current" />}
                    </ControlButton>
                    <div className="group/volume flex items-center">
                        <ControlButton label={isMuted ? 'Turn on sound' : 'Mute'} onClick={toggleMute}>
                            <VolumeIcon className="size-6" />
                        </ControlButton>
                        <input
                            type="range"
                            aria-label="Volume"
                            min={0}
                            max={1}
                            step={0.05}
                            value={isMuted ? 0 : volume}
                            onChange={(event) => changeVolume(Number(event.target.value))}
                            className="h-1 w-0 cursor-pointer accent-white opacity-0 transition-all duration-300 group-focus-within/volume:w-20 group-focus-within/volume:opacity-100 group-hover/volume:w-20 group-hover/volume:opacity-100 max-sm:hidden"
                        />
                    </div>
                    <button
                        type="button"
                        onClick={goLive}
                        disabled={isLive}
                        title={isLive ? undefined : 'Go to live'}
                        className="flex h-10 items-center gap-2 rounded-lg px-2 text-sm font-semibold transition-colors enabled:hover:bg-white/15"
                    >
                        <span className={`size-2 rounded-full transition-colors ${isLive ? 'bg-red-600' : 'bg-white/50'}`} />
                        LIVE
                    </button>

                    <div className="ml-auto flex items-center gap-0.5 sm:gap-1">
                        {stream.height >= HD_HEIGHT && (
                            <span className="mx-1 rounded border-2 border-white px-1 text-[11px] leading-4 font-extrabold" title={`${stream.height}p`}>
                                HD
                            </span>
                        )}
                        {qualities.length > 1 && (
                            <div ref={settingsRef} className="relative">
                                <ControlButton label="Quality" aria-expanded={settings.isOpen} onClick={() => settings.setIsOpen(!settings.isOpen)}>
                                    <Settings className={`size-6 transition-transform duration-300 ${settings.isOpen ? 'rotate-60' : ''}`} />
                                </ControlButton>
                                {settings.isOpen && (
                                    <ul className="absolute right-0 bottom-12 max-h-48 w-36 animate-pop overflow-y-auto rounded-xl bg-black/90 p-1.5 text-sm shadow-xl">
                                        {[{ height: 0, index: AUTO_QUALITY }, ...qualities].map(({ height, index }) => (
                                            <li key={index}>
                                                <button
                                                    type="button"
                                                    aria-pressed={stream.quality === index}
                                                    onClick={() => {
                                                        stream.setQuality(index);
                                                        settings.setIsOpen(false);
                                                    }}
                                                    className="flex h-9 w-full items-center justify-between rounded-lg px-3 font-medium transition-colors hover:bg-white/15"
                                                >
                                                    {height === 0 ? 'Auto' : `${height}p`}
                                                    {stream.quality === index && <Check className="size-4" />}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        )}
                        {canPictureInPicture && (
                            <ControlButton label="Small window" onClick={togglePictureInPicture}>
                                <PictureInPicture2 className="size-6" />
                            </ControlButton>
                        )}
                        <ControlButton label={isFullscreen ? 'Leave full screen' : 'Full screen'} onClick={toggleFullscreen}>
                            {isFullscreen ? <Minimize className="size-6" /> : <Maximize className="size-6" />}
                        </ControlButton>
                    </div>
                </div>
            </div>
        </div>
    );
}
