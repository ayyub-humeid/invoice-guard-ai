import { Button } from '@/Components/ui/Button';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/Dialog';
import { useTranslate } from '@/lib/useTranslate';

interface Props {
    open: boolean;
    title: string;
    description: string;
    confirmLabel: string;
    icon: React.ReactNode;
    destructive?: boolean;
    onConfirm: () => void;
    onClose: () => void;
}

export function ConfirmDialog({
    open, title, description, confirmLabel, icon, destructive, onConfirm, onClose,
}: Props) {
    const t = useTranslate();

    return (
        <Dialog open={open} onClose={onClose}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                </DialogHeader>
                <p className="text-sm text-secondary">{description}</p>
                <DialogFooter>
                    <Button variant="outline" onClick={onClose}>{t('cancel')}</Button>
                    <Button variant={destructive ? 'destructive' : 'default'} onClick={onConfirm}>
                        {icon}
                        {confirmLabel}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
