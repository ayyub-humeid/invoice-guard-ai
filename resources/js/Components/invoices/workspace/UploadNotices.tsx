import { useTranslate } from '@/lib/useTranslate';

interface Props {
    progress: { count: number; percent: number } | null;
    skipped: number;
    errors: string[];
}

export function UploadNotices({ progress, skipped, errors }: Props) {
    const t = useTranslate();

    return (
        <div aria-live="polite">
            {progress && (
                <div className="mb-3 rounded-lg border border-border bg-surface-raised p-3">
                    <p className="mb-2 text-sm text-primary">
                        {t('invoices.uploading')} {progress.count} · {progress.percent}%
                    </p>
                    <div className="upload-progress-track">
                        <div className="upload-progress-fill" style={{ width: `${progress.percent}%` }} />
                    </div>
                </div>
            )}
            {(skipped > 0 || errors.length > 0) && (
                <div className="mb-3 rounded-lg border border-danger/30 bg-danger-bg p-3 text-sm text-danger">
                    {skipped > 0 && <p>{t('invoices.rejected_files', { count: skipped })}</p>}
                    {errors.map((message) => <p key={message}>{message}</p>)}
                </div>
            )}
        </div>
    );
}
