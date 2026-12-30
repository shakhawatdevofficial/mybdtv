import { router } from '@inertiajs/react';
import type Hls from 'hls.js';
import { type RefObject, useCallback, useEffect, useRef, useState } from 'react';

/** Lets the player choose the quality by itself. */
export const AUTO_QUALITY = -1;

const MAX_RECOVERIES = 3;
const PLAYLIST_TIMEOUT_MS = 10_000;
/** A channel that shows nothing for this long counts as not available. */
const START_TIMEOUT_MS = 20_000;

const START = { hasFailed: false, isLoading: true, isMutedByBrowser: false, qualities: [] as number[], quality: AUTO_QUALITY, height: 0 };

/** Plays a live HLS stream in a video element, and starts again after short problems with the network or the video. */
export function useStream(videoRef: RefObject<HTMLVideoElement | null>, url: string) {
    const hlsRef = useRef<Hls | null>(null);
    const isSilenced = useRef(false);
    const [state, setState] = useState(START);
    const [attempt, setAttempt] = useState(0);

    useEffect(() => {
        const video = videoRef.current;

        if (!video) {
            return;
        }

        let isGone = false;
        let recoveries = 0;
        const update = (changes: Partial<typeof START>) => !isGone && setState((current) => ({ ...current, ...changes }));
        const fail = () => update({ hasFailed: true, isLoading: false });

        /* Browsers block sound until the visitor has clicked something, but a silent video may start. */
        const play = () =>
            video.play().catch((error: DOMException) => {
                if (error.name !== 'NotAllowedError' || isGone) {
                    return;
                }

                video.muted = true;
                isSilenced.current = true;
                update({ isMutedByBrowser: true });
                video.play().catch(() => update({ isLoading: false }));
            });

        const startTimer = setTimeout(() => video.readyState < HTMLMediaElement.HAVE_CURRENT_DATA && fail(), START_TIMEOUT_MS);

        const onPlaying = () => {
            recoveries = 0;
            update({ isLoading: false, hasFailed: false });
        };
        const onWaiting = () => update({ isLoading: true });
        const onResize = () => update({ height: video.videoHeight });

        const start = async () => {
            const { default: Hls } = await import('hls.js');

            if (isGone) {
                return;
            }

            if (!Hls.isSupported()) {
                // iPhones play HLS on their own.
                video.src = url;
                video.addEventListener('error', fail);
                play();

                return;
            }

            const hls = new Hls({ capLevelToPlayerSize: true, backBufferLength: 60, manifestLoadingTimeOut: PLAYLIST_TIMEOUT_MS, manifestLoadingMaxRetry: 1 });
            hlsRef.current = hls;
            hls.on(Hls.Events.MANIFEST_PARSED, (_, { levels }) => {
                update({ qualities: levels.map((level) => level.height || 0) });
                play();
            });
            hls.on(Hls.Events.ERROR, (_, { fatal, type, details }) => {
                if (!fatal) {
                    return;
                }

                recoveries += 1;

                if (recoveries > MAX_RECOVERIES || details.startsWith('manifest')) {
                    hls.destroy();
                    fail();
                } else if (type === Hls.ErrorTypes.MEDIA_ERROR) {
                    hls.recoverMediaError();
                } else {
                    hls.startLoad();
                }
            });
            hls.loadSource(url);
            hls.attachMedia(video);
        };

        // The viewer has clicked by now, so the sound may come back with the next channel.
        if (isSilenced.current) {
            isSilenced.current = false;
            video.muted = false;
        }

        setState(START);
        video.addEventListener('playing', onPlaying);
        video.addEventListener('waiting', onWaiting);
        video.addEventListener('resize', onResize);
        start().catch(fail);

        return () => {
            isGone = true;
            clearTimeout(startTimer);
            video.removeEventListener('playing', onPlaying);
            video.removeEventListener('waiting', onWaiting);
            video.removeEventListener('resize', onResize);
            video.removeEventListener('error', fail);
            hlsRef.current?.destroy();
            hlsRef.current = null;
            video.removeAttribute('src');
            video.load();
        };
    }, [videoRef, url, attempt]);

    const setQuality = useCallback((quality: number) => {
        if (hlsRef.current) {
            hlsRef.current.nextLevel = quality;
            setState((current) => ({ ...current, quality }));
        }
    }, []);

    const allowSound = useCallback(() => {
        isSilenced.current = false;
        setState((current) => ({ ...current, isMutedByBrowser: false }));
    }, []);
    // The address of a channel only works for some hours, so this asks for a new one.
    const retry = useCallback(() => router.reload({ only: ['channel'], onFinish: () => setAttempt((current) => current + 1) }), []);

    return { ...state, setQuality, allowSound, retry };
}
