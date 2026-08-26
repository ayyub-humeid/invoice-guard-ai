import { useState, useRef, useEffect } from 'react';
import axios from 'axios';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import {
    Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter,
} from '@/Components/ui/Dialog';
import { useTranslate } from '@/lib/useTranslate';

interface Props {
    title?: string;
    content?: string;
    button?: string;
    onConfirm: () => void;
    children: React.ReactElement<{ onClick?: (e: React.MouseEvent) => void }>;
}

export function ConfirmsPassword({
    title,
    content,
    button,
    onConfirm,
    children,
}: Props) {
    const t = useTranslate();

    const resolvedTitle = title || t('auth.confirm_password') || 'Confirm Password';
    const resolvedContent = content || t('auth.confirm_password_desc') || 'For your security, please confirm your password to continue.';
    const resolvedButton = button || t('auth.confirm') || 'Confirm';

    const [confirmingPassword, setConfirmingPassword] = useState(false);
    const [form, setForm] = useState({ password: '', error: '', processing: false });
    const passwordInput = useRef<HTMLInputElement>(null);

    const startConfirmingPassword = async () => {
        try {
            const { data } = await axios.get('/user/confirmed-password-status');
            if (data.confirmed) {
                onConfirm();
            } else {
                setConfirmingPassword(true);
                setTimeout(() => passwordInput.current?.focus(), 250);
            }
        } catch (error) {
            console.error("Failed to check confirmed password status.", error);
        }
    };

    const confirmPassword = async (e: React.FormEvent) => {
        e.preventDefault();
        setForm(prev => ({ ...prev, processing: true, error: '' }));

        try {
            await axios.post('/user/confirm-password', {
                password: form.password,
            });
            setForm(prev => ({ ...prev, processing: false, password: '' }));
            setConfirmingPassword(false);
            onConfirm();
        } catch (error: any) {
            setForm(prev => ({
                ...prev,
                processing: false,
                error: error.response?.data?.errors?.password?.[0] || t('auth.password_incorrect') || 'The password you entered is incorrect.',
            }));
            passwordInput.current?.focus();
        }
    };

    const closeModal = () => {
        setConfirmingPassword(false);
        setForm(prev => ({ ...prev, password: '', error: '' }));
    };

    return (
        <>
            <span onClick={startConfirmingPassword}>
                {children}
            </span>

            <Dialog open={confirmingPassword} onClose={closeModal}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{resolvedTitle}</DialogTitle>
                    </DialogHeader>
                    <div className="text-sm text-secondary mb-4">
                        {resolvedContent}
                    </div>
                    <form onSubmit={confirmPassword}>
                        <div className="space-y-2">
                            <Label htmlFor="password">{t('auth.password') || 'Password'}</Label>
                            <Input
                                id="password"
                                type="password"
                                ref={passwordInput}
                                value={form.password}
                                onChange={(e) => setForm(prev => ({ ...prev, password: e.target.value }))}
                                dir="ltr"
                                className="text-start"
                            />
                            {form.error && <p className="text-xs text-danger">{form.error}</p>}
                        </div>
                        <DialogFooter className="mt-6">
                            <Button type="submit" disabled={form.processing}>
                                {resolvedButton}
                            </Button>
                            <Button type="button" variant="outline" onClick={closeModal}>
                                {t('cancel') || 'Cancel'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
