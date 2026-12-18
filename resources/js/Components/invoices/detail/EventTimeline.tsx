import { Clock } from 'lucide-react';
import { usePage } from '@inertiajs/react';
import { formatDateTime } from '@/lib/date';
import { useTranslate } from '@/lib/useTranslate';
import type { InvoiceEvent, PageProps } from '@/types';

/** The audit trail written to invoice_events. */
export function EventTimeline({ events }: { events: InvoiceEvent[] }) {
    const t = useTranslate();
    const { locale } = usePage<PageProps>().props;

    if (events.length === 0) return null;

    return (
        <div className="rounded-lg border border-border bg-surface-raised">
            <div className="border-b border-border px-6 py-4">
                <h3 className="text-sm font-bold text-primary">{t('invoices.timeline')}</h3>
            </div>
            <div className="space-y-4 p-6">
                {events.map((event) => {
                    // Line events carry line statuses (pending, approved...), not invoice statuses.
                    const labels = event.metadata?.line_id ? 'review.line_status_labels' : 'invoices.status_labels';

                    return (
                    <div key={event.id} className="flex items-start gap-3">
                        <div className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-border bg-surface">
                            <Clock className="h-3.5 w-3.5 text-muted" />
                        </div>
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-sm font-medium text-primary">
                                    {t(`invoices.events.${event.event_type}`)}
                                </span>
                                {event.from_status && event.to_status && event.from_status !== event.to_status && (
                                    <span className="text-sm text-secondary">
                                        {t('invoices.status_change', {
                                            from: t(`${labels}.${event.from_status}`),
                                            to: t(`${labels}.${event.to_status}`),
                                        })}
                                    </span>
                                )}
                            </div>
                            <p className="mt-0.5 text-xs text-muted">
                                {formatDateTime(event.created_at, locale)}
                            </p>
                        </div>
                    </div>
                    );
                })}
            </div>
        </div>
    );
}
