import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';
import { X } from 'lucide-react';
import type { FlashMessages } from '@/types';

interface FlashMessageProps {
    flash: FlashMessages;
}

export function FlashMessage({ flash }: FlashMessageProps) {
    const [visible, setVisible] = useState(false);
    const message = flash.success || flash.error;
    const isError = !!flash.error;

    useEffect(() => {
        if (!message) return;
        setVisible(true);
        const timer = setTimeout(() => setVisible(false), 4000);
        return () => clearTimeout(timer);
    }, [message]);

    if (!visible || !message) return null;

    return (
        <div
            className={cn(
                'fixed top-4 left-1/2 z-50 -translate-x-1/2 flex items-center gap-3 rounded-md border px-4 py-2.5 text-sm shadow-sm transition-opacity duration-150',
                isError
                    ? 'border-danger/20 bg-danger-bg text-danger'
                    : 'border-success/20 bg-success-bg text-success',
            )}
        >
            <span>{message}</span>
            <button
                onClick={() => setVisible(false)}
                className="text-current opacity-60 hover:opacity-100 transition-opacity duration-150"
            >
                <X className="h-4 w-4" />
            </button>
        </div>
    );
}
