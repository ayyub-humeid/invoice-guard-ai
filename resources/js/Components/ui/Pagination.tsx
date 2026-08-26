import { router } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { useTranslate } from '@/lib/useTranslate';
import type { PaginationLink } from '@/types';

interface PaginationProps {
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
}

export function Pagination({ links, from, to, total }: PaginationProps) {
    const t = useTranslate();

    if (links.length <= 3) return null; // prev + current + next only

    return (
        <div className="flex items-center justify-between border-t border-border px-3 py-3">
            <span className="text-xs text-muted">
                {from && to
                    ? t('showing', { from, to, total })
                    : `${total}`}
            </span>
            <div className="flex gap-1">
                {links.map((link, i) => (
                    <button
                        key={i}
                        disabled={!link.url}
                        onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                        className={cn(
                            'h-8 min-w-8 rounded px-2 text-xs transition-colors duration-150',
                            link.active
                                ? 'bg-gold text-white'
                                : 'text-secondary hover:bg-surface',
                            !link.url && 'pointer-events-none opacity-40',
                        )}
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ))}
            </div>
        </div>
    );
}
