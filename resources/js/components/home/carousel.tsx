import { ChevronRight } from 'lucide-react';
import { type ReactNode, useRef, useState } from 'react';

interface CarouselProps<Item> {
    items: Item[];
    label: string;
    className: string;
    renderItem: (item: Item) => ReactNode;
    getKey: (item: Item) => string;
}

/** Horizontally scrollable row whose arrow brings the next item to the front, looping at the end. */
export function Carousel<Item>({ items, label, className, renderItem, getKey }: CarouselProps<Item>) {
    const [firstIndex, setFirstIndex] = useState(0);
    const listRef = useRef<HTMLUListElement>(null);
    const orderedItems = [...items.slice(firstIndex), ...items.slice(0, firstIndex)];

    const showNext = () => {
        setFirstIndex((firstIndex + 1) % items.length);
        listRef.current?.scrollTo({ left: 0 });
    };

    return (
        <div className="flex items-center gap-2">
            <ul ref={listRef} className={`no-scrollbar grid min-w-0 flex-1 grid-flow-col overflow-x-auto ${className}`}>
                {orderedItems.map((item) => (
                    <li key={getKey(item)} className="min-w-0">
                        {renderItem(item)}
                    </li>
                ))}
            </ul>
            <button
                type="button"
                aria-label={label}
                onClick={showNext}
                className="flex size-9 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-800 shadow-md transition hover:bg-slate-50"
            >
                <ChevronRight className="size-[18px]" />
            </button>
        </div>
    );
}
