import { useLayoutEffect, useRef } from 'react';

const STORAGE_KEY = 'panel-menu-scroll';

/**
 * Keeps a menu where the user scrolled it. Every page draws its own menu, which would otherwise start at the top again.
 * Spread the result on the element that scrolls.
 */
export function useKeptScroll<MenuElement extends HTMLElement>() {
    const ref = useRef<MenuElement>(null);

    useLayoutEffect(() => {
        const menu = ref.current;

        /* A menu made for another screen size is in the page too, but has no size. */
        if (!menu || menu.clientHeight === 0) {
            return;
        }

        const [left, top] = (sessionStorage.getItem(STORAGE_KEY) ?? '0,0').split(',').map(Number);
        menu.scrollLeft = left;
        menu.scrollTop = top;

        const current = menu.querySelector('[aria-current=page]')?.getBoundingClientRect();
        const frame = menu.getBoundingClientRect();

        if (!current) {
            return;
        }

        /* The page may have been opened from somewhere else, so bring its link into view. */
        if (current.top < frame.top || current.bottom > frame.bottom) {
            menu.scrollTop += current.top - frame.top - (frame.height - current.height) / 2;
        }

        if (current.left < frame.left || current.right > frame.right) {
            menu.scrollLeft += current.left - frame.left - (frame.width - current.width) / 2;
        }
    }, []);

    const onScroll = () => {
        if (ref.current && ref.current.clientHeight > 0) {
            sessionStorage.setItem(STORAGE_KEY, `${ref.current.scrollLeft},${ref.current.scrollTop}`);
        }
    };

    return { ref, onScroll };
}
