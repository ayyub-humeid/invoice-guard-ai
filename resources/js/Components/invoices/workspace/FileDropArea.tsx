import { useState } from 'react';
import { Upload } from 'lucide-react';

interface Props {
    disabled: boolean;
    /** Shown over the area while files are dragged above it. */
    label: string;
    onFiles: (files: FileList) => void;
    children: React.ReactNode;
}

export function FileDropArea({ disabled, label, onFiles, children }: Props) {
    const [dragging, setDragging] = useState(false);

    return (
        <section
            className="relative min-w-0"
            onDragOver={(e) => {
                if (!e.dataTransfer.types.includes('Files')) return;
                e.preventDefault();
                setDragging(!disabled);
            }}
            onDragLeave={(e) => {
                if (!e.currentTarget.contains(e.relatedTarget as Node)) setDragging(false);
            }}
            onDrop={(e) => {
                e.preventDefault();
                setDragging(false);
                onFiles(e.dataTransfer.files);
            }}
        >
            {dragging && (
                <div className="pointer-events-none absolute inset-0 z-20 flex items-start justify-center rounded-lg border-2 border-dashed border-gold bg-surface/90 pt-24">
                    <p className="flex items-center gap-2 text-base font-bold text-primary">
                        <Upload className="h-5 w-5 text-gold" />
                        {label}
                    </p>
                </div>
            )}
            {children}
        </section>
    );
}
