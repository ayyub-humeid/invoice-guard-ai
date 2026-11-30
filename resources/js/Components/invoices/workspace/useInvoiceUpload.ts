import { useState } from 'react';
import { router } from '@inertiajs/react';
import type { Batch } from '@/types';

// Mirrors UploadInvoicesRequest, so obvious rejects never leave the browser.
const acceptedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
const maxFileSize = 10 * 1024 * 1024;
const maxFiles = 20;

/** Uploads files into the selected batch and reports progress and skipped files. */
export function useInvoiceUpload(batch: Batch | null) {
    const [progress, setProgress] = useState<{ count: number; percent: number } | null>(null);
    const [skipped, setSkipped] = useState(0);

    const upload = (list: FileList) => {
        if (progress || batch?.status === 'archived') return;

        const all = Array.from(list);
        const files = all
            .filter((file) => acceptedTypes.includes(file.type) && file.size <= maxFileSize)
            .slice(0, maxFiles);
        setSkipped(all.length - files.length);
        if (files.length === 0) return;

        const data = new FormData();
        files.forEach((file) => data.append('files[]', file));
        if (batch) data.append('batch_id', String(batch.id));

        setProgress({ count: files.length, percent: 0 });
        router.post('/invoices', data, {
            forceFormData: true,
            preserveScroll: true,
            preserveState: true,
            onProgress: (event) => setProgress({ count: files.length, percent: event?.percentage ?? 0 }),
            onFinish: () => setProgress(null),
        });
    };

    return { upload, progress, skipped };
}
