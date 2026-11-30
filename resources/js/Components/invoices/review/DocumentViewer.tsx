import { useRef, useState } from 'react';
import { Move, ZoomIn, ZoomOut } from 'lucide-react';
import { useTranslate } from '@/lib/useTranslate';

const buttonClass = 'rounded p-1 text-secondary hover:bg-surface-raised';

const isPdf = (name: string | null, path: string | null) =>
    /\.pdf$/i.test(name ?? '') || /\.pdf$/i.test(path ?? '');

/**
 * Invoice document: PDF rendered in an <object>, image with zoom and pan.
 * Served by the authenticated /invoices/{id}/file route (private disk).
 */
export function DocumentViewer({
    invoiceId,
    path,
    name,
}: {
    invoiceId: number;
    path: string | null;
    name: string | null;
}) {
    const t = useTranslate();
    const [zoom, setZoom] = useState(1);
    const [pan, setPan] = useState({ x: 0, y: 0 });
    const [dragging, setDragging] = useState(false);
    const [failed, setFailed] = useState(false);
    const dragStart = useRef({ x: 0, y: 0 });

    const startDrag = (e: React.MouseEvent) => {
        setDragging(true);
        dragStart.current = { x: e.clientX - pan.x, y: e.clientY - pan.y };
    };

    const drag = (e: React.MouseEvent) => {
        if (!dragging) return;
        setPan({ x: e.clientX - dragStart.current.x, y: e.clientY - dragStart.current.y });
    };

    const stopDrag = () => setDragging(false);

    const url = path ? `/invoices/${invoiceId}/file` : null;
    const pdf = isPdf(name, path);

    return (
        <div className="overflow-hidden rounded-lg border border-border bg-surface-raised">
            <div className="flex items-center justify-between border-b border-border bg-surface px-3 py-2">
                <span dir="ltr" className="truncate text-xs font-medium text-muted">{name}</span>
                {!pdf && (
                    <div className="flex items-center gap-1">
                        <button onClick={() => setZoom((z) => Math.max(0.5, z - 0.25))} className={buttonClass}>
                            <ZoomOut className="h-3.5 w-3.5" />
                        </button>
                        <span className="w-10 text-center text-xs tabular-nums text-muted">
                            {Math.round(zoom * 100)}%
                        </span>
                        <button onClick={() => setZoom((z) => Math.min(3, z + 0.25))} className={buttonClass}>
                            <ZoomIn className="h-3.5 w-3.5" />
                        </button>
                        <button onClick={() => { setZoom(1); setPan({ x: 0, y: 0 }); }} className={buttonClass}>
                            <Move className="h-3.5 w-3.5" />
                        </button>
                    </div>
                )}
            </div>
            <div
                className="relative h-[22rem] select-none overflow-hidden bg-surface 2xl:h-[calc(100vh-14rem)]"
                style={{
                    cursor: pdf ? 'default' : dragging ? 'grabbing' : 'grab',
                }}
                onMouseDown={pdf ? undefined : startDrag}
                onMouseMove={pdf ? undefined : drag}
                onMouseUp={pdf ? undefined : stopDrag}
                onMouseLeave={pdf ? undefined : stopDrag}
            >
                {!url || failed ? (
                    <div className="flex h-full items-center justify-center text-sm text-muted">
                        {t('invoices.file.missing')}
                    </div>
                ) : pdf ? (
                    <object data={url} type="application/pdf" className="h-full w-full">
                        <a href={url} target="_blank" rel="noreferrer" className="text-sm text-link underline">
                            {name ?? t('invoices.file.open')}
                        </a>
                    </object>
                ) : (
                    <img
                        src={url}
                        alt={name ?? t('invoices.invoice')}
                        className="w-full max-w-none transition-transform duration-100"
                        style={{
                            transform: `translate(${pan.x}px, ${pan.y}px) scale(${zoom})`,
                            transformOrigin: 'top center',
                        }}
                        draggable={false}
                        onError={() => setFailed(true)}
                    />
                )}
            </div>
        </div>
    );
}
