import { useEffect } from 'react';

interface Shortcuts {
    onNext: () => void;
    onPrevious: () => void;
    onApprove: () => void;
    /** H and R open the line, where a reason has to be typed first. */
    onOpen: () => void;
    onToggleHints: () => void;
}

/** J/K move, A approves, H/R open the line, ? shows the hints. Ignored while typing. */
export function useReviewKeyboard(shortcuts: Shortcuts) {
    // Re-subscribed on every render so the handlers always see current state.
    useEffect(() => {
        const keys: Record<string, () => void> = {
            j: shortcuts.onNext,
            k: shortcuts.onPrevious,
            a: shortcuts.onApprove,
            h: shortcuts.onOpen,
            r: shortcuts.onOpen,
            '?': shortcuts.onToggleHints,
        };

        const handle = (event: KeyboardEvent) => {
            const target = event.target as HTMLElement;
            if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA') return;

            const action = keys[event.key.toLowerCase()];
            if (!action) return;

            event.preventDefault();
            action();
        };

        document.addEventListener('keydown', handle);
        return () => document.removeEventListener('keydown', handle);
    });
}
