import { cn } from '@/lib/utils';
import type { LucideIcon } from 'lucide-react';

type Tone = 'neutral' | 'success' | 'warning' | 'danger';

const valueTone: Record<Tone, string> = {
    neutral: 'text-primary',
    success: 'text-success',
    warning: 'text-warning',
    danger: 'text-danger',
};

interface Props {
    icon: LucideIcon;
    label: string;
    value: string;
    tone: Tone;
    footer?: React.ReactNode;
}

export function MetricTile({ icon: Icon, label, value, tone, footer }: Props) {
    return (
        <div className="rounded-lg border border-border bg-surface-raised p-4">
            <div className="mb-2 flex items-center gap-2">
                <Icon className={cn('h-4 w-4', tone === 'neutral' ? 'text-muted' : valueTone[tone])} />
                <span className="text-xs font-medium uppercase tracking-wide text-muted">{label}</span>
            </div>
            <div className={cn('text-2xl font-bold tabular-nums', valueTone[tone])}>{value}</div>
            {footer}
        </div>
    );
}
