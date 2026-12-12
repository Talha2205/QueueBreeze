import { useEffect, useState } from 'react';

export type Appearance = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'appearance';

const mediaQuery = () => window.matchMedia('(prefers-color-scheme: dark)');

const stored = (): Appearance => {
    try {
        const value = localStorage.getItem(STORAGE_KEY);

        return value === 'light' || value === 'dark' || value === 'system' ? value : 'system';
    } catch {
        return 'system';
    }
};

const applyTheme = (appearance: Appearance) => {
    const isDark = appearance === 'dark' || (appearance === 'system' && mediaQuery().matches);

    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
};

const handleSystemThemeChange = () => applyTheme(stored());

export function initializeTheme() {
    applyTheme(stored());

    // Follow the operating system while the choice is "system".
    mediaQuery().addEventListener('change', handleSystemThemeChange);
}

export function useAppearance() {
    const [appearance, setAppearance] = useState<Appearance>(stored);

    const updateAppearance = (mode: Appearance) => {
        setAppearance(mode);
        try {
            localStorage.setItem(STORAGE_KEY, mode);
        } catch {
            // Private mode: the choice just won't be remembered.
        }
        applyTheme(mode);
    };

    useEffect(() => {
        applyTheme(appearance);
    }, [appearance]);

    return { appearance, updateAppearance };
}
