import { Keyboard, X } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';

export function KeyboardHints({ onClose }: { onClose: () => void }) {
    const t = useTranslate();

    return (
        <div className="fixed bottom-6 start-1/2 z-50 flex -translate-x-1/2 items-center gap-3 rounded-lg bg-surface-nav px-5 py-3 text-sm text-on-nav shadow-lg">
            <Keyboard className="h-4 w-4 text-gold" />
            <span>{t('review.keyboard_hints')}</span>
            <button onClick={onClose} className="text-on-nav/60 hover:text-on-nav">
                <X className="h-4 w-4" />
            </button>
        </div>
    );
}
