import { Link, usePage } from '@inertiajs/react';
import { Badge } from '@/Components/ui/Badge';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/Table';
import { formatDateTime } from '@/lib/date';
import { useTranslate } from '@/lib/useTranslate';
import type { DecisionEvent, DecisionEventType, PageProps } from '@/types';

const decisionVariant: Record<DecisionEventType, 'success' | 'danger' | 'default'> = {
    line_approved: 'success',
    line_rejected: 'danger',
    line_held: 'default',
};

/** Who decided what on which line, and why: newest first. */
export function HistoryTable({ events }: { events: DecisionEvent[] }) {
    const t = useTranslate();
    const { locale } = usePage<PageProps>().props;

    return (
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('review_center.when')}</TableHead>
                    <TableHead>{t('review_center.decision')}</TableHead>
                    <TableHead>{t('review_center.line')}</TableHead>
                    <TableHead>{t('invoices.invoice')}</TableHead>
                    <TableHead>{t('review_center.by')}</TableHead>
                    <TableHead>{t('review_center.reason')}</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {events.map((event) => (
                    <TableRow key={event.id}>
                        <TableCell className="whitespace-nowrap text-secondary tabular-nums">
                            {formatDateTime(event.created_at, locale)}
                        </TableCell>
                        <TableCell>
                            <Badge variant={decisionVariant[event.event_type]}>
                                {t(`review_center.decisions.${event.event_type}`)}
                            </Badge>
                        </TableCell>
                        <TableCell className="max-w-56">
                            <span className="block truncate font-medium text-primary" title={event.raw_item_text ?? ''}>
                                {event.item_name ?? event.raw_item_text ?? '—'}
                            </span>
                        </TableCell>
                        <TableCell className="max-w-56">
                            <Link
                                href={`/invoices/${event.invoice_id}/review`}
                                className="block truncate font-semibold text-primary hover:underline"
                            >
                                {event.invoice_number ?? event.original_filename ?? `#${event.invoice_id}`}
                            </Link>
                            <span className="block truncate text-xs text-secondary">{event.vendor_name ?? '—'}</span>
                        </TableCell>
                        <TableCell className="whitespace-nowrap text-secondary">
                            {event.actor_name ?? t('review_center.system')}
                        </TableCell>
                        <TableCell className="max-w-72">
                            <span className="block truncate text-secondary" title={event.reason ?? ''}>
                                {event.reason ?? '—'}
                            </span>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </Table>
    );
}
