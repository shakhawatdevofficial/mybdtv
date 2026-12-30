import { useSyncExternalStore } from 'react';

const STORAGE_KEY = 'theme';
const listeners = new Set<() => void>();

let isDark: boolean | undefined;

function readIsDark() {
    if (isDark === undefined) {
        try {
            isDark = localStorage.getItem(STORAGE_KEY) === 'dark';
        } catch {
            isDark = false;
        }
    }

    return isDark;
}

function subscribe(listener: () => void) {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function toggle() {
    isDark = !readIsDark();

    try {
        localStorage.setItem(STORAGE_KEY, isDark ? 'dark' : 'light');
    } catch {
        // Without storage the choice lasts until the page is closed.
    }

    listeners.forEach((listener) => listener());
}

/** Light or dark, as the viewer left it on this device. */
export function useTheme() {
    return { isDark: useSyncExternalStore(subscribe, readIsDark, () => false), toggle };
}
