import { ChevronLeft, ChevronRight } from 'lucide-react';
import { type ReactNode, useCallback, useEffect, useRef, useState } from 'react';

/** How long the row stays still after a visitor has touched it. */
const REST_AFTER_TOUCH_MS = 3000;

interface CarouselProps<Item> {
    items: Item[];
    /** What the arrows bring to the front, such as "channel". */
    itemLabel: string;
    /** Sets the column width and the gap. */
    className: string;
    /** Moves by itself after this time. Without it, only the visitor moves the row. */
    autoPlayMs?: number;
    renderItem: (item: Item, tabIndex?: number) => ReactNode;
    getKey: (item: Item) => string | number;
}

function leftOf(list: HTMLElement, index: number) {
    return (list.children[index] as HTMLElement).getBoundingClientRect().left;
}

/**
 * Endless row that glides one item at a time. The items are drawn twice, so the row can jump back to its start
 * unseen. It waits while a visitor points at it, uses it or cannot see it.
 */
export function Carousel<Item>({ items, itemLabel, className, autoPlayMs, renderItem, getKey }: CarouselProps<Item>) {
    const listRef = useRef<HTMLUListElement>(null);
    const lastTouchRef = useRef(0);
    const [isEndless, setIsEndless] = useState(false);
    const count = items.length;

    /* A row that fits on the screen has nothing to slide to. */
    useEffect(() => {
        const list = listRef.current;

        if (!list || count < 2) {
            return;
        }

        const observer = new ResizeObserver(() => {
            const last = list.children[count - 1].getBoundingClientRect();
            setIsEndless(last.right - leftOf(list, 0) >= list.clientWidth - 2);
        });
        observer.observe(list);

        return () => observer.disconnect();
    }, [count]);

    const move = useCallback(
        (direction: 1 | -1) => {
            const list = listRef.current;

            if (!list || list.children.length <= count) {
                return;
            }

            const start = leftOf(list, 0);
            const step = leftOf(list, 1) - start;
            const loop = leftOf(list, count) - start;

            if (direction === 1 && list.scrollLeft >= loop - 1) {
                list.scrollTo({ left: list.scrollLeft - loop, behavior: 'instant' });
            } else if (direction === -1 && list.scrollLeft < step - 1) {
                list.scrollTo({ left: list.scrollLeft + loop, behavior: 'instant' });
            }

            const isCalm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            list.scrollTo({ left: (Math.round(list.scrollLeft / step) + direction) * step, behavior: isCalm ? 'instant' : 'smooth' });
        },
        [count],
    );

    useEffect(() => {
        const list = listRef.current;

        if (!list || !autoPlayMs || !isEndless || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        let isInView = false;
        const observer = new IntersectionObserver(([entry]) => {
            isInView = entry.isIntersecting;
        });
        observer.observe(list);

        const timer = window.setInterval(() => {
            const isInUse = list.matches(':hover, :has(:focus-visible)') || Date.now() - lastTouchRef.current < REST_AFTER_TOUCH_MS;

            if (isInView && !document.hidden && !isInUse) {
                move(1);
            }
        }, autoPlayMs);

        return () => {
            observer.disconnect();
            window.clearInterval(timer);
        };
    }, [autoPlayMs, isEndless, move]);

    const rest = () => {
        lastTouchRef.current = Date.now();
    };
    const arrowClass =
        'flex size-9 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-800 shadow-md transition hover:bg-slate-50 active:scale-95 max-sm:hidden';
    const renderCopy = (isCopy: boolean) =>
        items.map((item) => (
            <li key={`${getKey(item)}${isCopy ? '-copy' : ''}`} aria-hidden={isCopy || undefined} className="min-w-0 snap-start">
                {renderItem(item, isCopy ? -1 : undefined)}
            </li>
        ));

    return (
        <div className="flex items-center gap-2">
            {isEndless && (
                <button
                    type="button"
                    aria-label={`Previous ${itemLabel}`}
                    onClick={() => {
                        rest();
                        move(-1);
                    }}
                    className={arrowClass}
                >
                    <ChevronLeft className="size-[18px]" />
                </button>
            )}
            <ul
                ref={listRef}
                onTouchStart={rest}
                onTouchMove={rest}
                onTouchEnd={rest}
                className={`no-scrollbar grid min-w-0 flex-1 snap-x snap-mandatory grid-flow-col overflow-x-auto overscroll-x-contain ${className} ${isEndless ? '' : 'justify-center'}`}
            >
                {renderCopy(false)}
                {isEndless && renderCopy(true)}
            </ul>
            {isEndless && (
                <button
                    type="button"
                    aria-label={`Next ${itemLabel}`}
                    onClick={() => {
                        rest();
                        move(1);
                    }}
                    className={arrowClass}
                >
                    <ChevronRight className="size-[18px]" />
                </button>
            )}
        </div>
    );
}
