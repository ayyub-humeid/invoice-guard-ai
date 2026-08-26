import { useEffect } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { useTranslate } from '@/lib/useTranslate';
import { LanguageToggle } from '@/Components/LanguageToggle';
import { FlashMessage } from '@/Components/FlashMessage';
import {
    Card, CardContent, CardDescription, CardHeader, CardTitle,
} from '@/Components/ui/Card';
import type { PageProps } from '@/types';

export default function ConfirmPassword({ flash }: PageProps) {
    const t = useTranslate();
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    useEffect(() => {
        return () => {
            reset('password');
        };
    }, []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/user/confirm-password');
    };

    return (
        <div className="min-h-screen flex flex-col md:flex-row rtl:flex-row-reverse bg-surface-nav text-on-nav overflow-hidden relative">
            <Head title={`${t('auth.confirm') || 'Confirm Password'} - Invoice Guard`} />
            <FlashMessage flash={flash} />
            
            <div className="absolute top-4 end-4 z-50 bg-surface-raised rounded-md shadow-sm">
                <LanguageToggle />
            </div>

            {/* ── Left Side (Brand Message) ── */}
            <div className="hidden md:flex md:w-1/2 flex-col justify-center p-12 bg-surface-nav">
                <div className="max-w-md space-y-6">
                    <h1 className="text-4xl font-bold tracking-tight text-white leading-tight">
                        {t('auth.hero_title') || 'Welcome to Invoice Guard'}
                    </h1>
                    <p className="text-lg text-on-nav opacity-90 leading-relaxed">
                        {t('auth.hero_desc') || 'Your intelligent partner for invoice and contract management.'}
                    </p>
                </div>
            </div>

            {/* ── Right Side (Form) ── */}
            <div className="flex-1 flex items-center justify-center p-6 bg-surface">
                <div className="w-full max-w-sm">
                    <Card className="w-full shadow-lg border-border border">
                        <CardHeader className="space-y-2 pb-6">
                            <CardTitle className="text-2xl text-primary font-bold text-center">
                                {t('auth.confirm_password') || 'Confirm Password'}
                            </CardTitle>
                            <CardDescription className="text-center text-secondary">
                                {t('auth.confirm_password_desc') || 'This is a secure area of the application. Please confirm your password before continuing.'}
                            </CardDescription>
                        </CardHeader>

                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="space-y-2">
                                    <Label htmlFor="password">{t('auth.password') || 'Password'}</Label>
                                    <Input
                                        id="password"
                                        type="password"
                                        name="password"
                                        value={data.password}
                                        autoFocus
                                        onChange={(e) => setData('password', e.target.value)}
                                        dir="ltr"
                                        className="text-start"
                                        required
                                    />
                                    {errors.password && (
                                        <p className="text-xs text-danger mt-1">{errors.password}</p>
                                    )}
                                </div>

                                <Button
                                    type="submit"
                                    className="w-full mt-6 h-10"
                                    disabled={processing}
                                >
                                    {processing ? t('auth.confirming') || 'Confirming...' : t('auth.confirm') || 'Confirm'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    );
}
