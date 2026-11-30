import { useRef, useState } from 'react';
import { Move, ZoomIn, ZoomOut } from 'lucide-react';

const buttonClass = 'rounded p-1 text-secondary hover:bg-surface-raised';

/** The original invoice image with zoom and drag-to-pan. */
export function DocumentViewer({ path, name }: { path: string | null; name: string | null }) {
    const [zoom, setZoom] = useState(1);
    const [pan, setPan] = useState({ x: 0, y: 0 });
    const [dragging, setDragging] = useState(false);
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

    return (
        <div className="overflow-hidden rounded-lg border border-border bg-surface-raised">
            <div className="flex items-center justify-between border-b border-border bg-surface px-3 py-2">
                <span className="text-xs font-medium text-muted">{name}</span>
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
            </div>
            <div
                className="relative select-none overflow-hidden bg-surface"
                style={{ height: 'calc(100vh - 14rem)', cursor: dragging ? 'grabbing' : 'grab' }}
                onMouseDown={startDrag}
                onMouseMove={drag}
                onMouseUp={stopDrag}
                onMouseLeave={stopDrag}
            >
                {path ? (
                    <img
                        src={`/storage/${path}`}
                        alt={name ?? 'Invoice'}
                        className="max-w-none transition-transform duration-100"
                        style={{
                            transform: `translate(${pan.x}px, ${pan.y}px) scale(${zoom})`,
                            transformOrigin: 'top start',
                        }}
                        draggable={false}
                    />
                ) : (
                    <div className="flex h-full items-center justify-center text-sm text-muted">
                        No preview available
                    </div>
                )}
            </div>
        </div>
    );
}
