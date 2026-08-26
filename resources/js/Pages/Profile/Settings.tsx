import { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/Card';
import { useTranslate } from '@/lib/useTranslate';
import type { PageProps } from '@/types';
import axios from 'axios';
import { router } from '@inertiajs/react';
import { ConfirmsPassword } from '@/Components/ConfirmsPassword';

export default function Settings() {
    const t = useTranslate();
    const { auth, flash } = usePage<PageProps>().props;
    const user = auth.user;

    const [enabling2FA, setEnabling2FA] = useState(false);
    const [qrCode, setQrCode] = useState<string | null>(null);
    const [setupKey, setSetupKey] = useState<string | null>(null);
    const [recoveryCodes, setRecoveryCodes] = useState<string[]>([]);

    // Profile Update Form
    const profileForm = useForm({
        name: user.name,
        email: user.email,
    });

    // Password Update Form
    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    // 2FA Confirm Form
    const confirm2FAForm = useForm({
        code: '',
    });

    const updateProfile = (e: React.FormEvent) => {
        e.preventDefault();
        profileForm.put('/user/profile-information', {
            errorBag: 'updateProfileInformation',
            preserveScroll: true,
        });
    };

    const updatePassword = (e: React.FormEvent) => {
        e.preventDefault();
        passwordForm.put('/user/password', {
            errorBag: 'updatePassword',
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
        });
    };

    const enable2FA = async () => {
        setEnabling2FA(true);
        try {
            await axios.post('/user/two-factor-authentication');
            const [qrResponse, keyResponse, codesResponse] = await Promise.all([
                axios.get('/user/two-factor-qr-code'),
                axios.get('/user/two-factor-secret-key'),
                axios.get('/user/two-factor-recovery-codes')
            ]);
            setQrCode(qrResponse.data.svg);
            setSetupKey(keyResponse.data.secretKey);
            setRecoveryCodes(codesResponse.data);
            router.reload({ only: ['auth'] });
        } catch (error) {
            console.error('Failed to enable 2FA', error);
        } finally {
            setEnabling2FA(false);
        }
    };

    const confirm2FA = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await axios.post('/user/confirmed-two-factor-authentication', {
                code: confirm2FAForm.data.code
            });
            router.reload({ only: ['auth'] });
            setQrCode(null);
            setSetupKey(null);
        } catch (err: any) {
            if (err.response?.data?.errors?.code) {
                confirm2FAForm.setError('code', err.response.data.errors.code[0]);
            }
        }
    };

    const disable2FA = async () => {
        try {
            await axios.delete('/user/two-factor-authentication');
            router.reload({ only: ['auth'] });
            setQrCode(null);
            setSetupKey(null);
            setRecoveryCodes([]);
        } catch (error) {
            console.error('Failed to disable 2FA', error);
        }
    };

    const regenerateRecoveryCodes = async () => {
        try {
            await axios.post('/user/two-factor-recovery-codes');
            const response = await axios.get('/user/two-factor-recovery-codes');
            setRecoveryCodes(response.data);
        } catch (error) {
            console.error('Failed to regenerate recovery codes', error);
        }
    };

    return (
        <AppLayout title={t('profile.settings') || 'Profile Settings'}>
            <Head title={t('profile.settings') || 'Profile Settings'} />

            <div className="max-w-4xl mx-auto py-8 space-y-8">

                {/* Update Profile Information */}
                <Card>
                    <CardHeader>
                        <CardTitle>{t('profile.update_info') || 'Update Profile Information'}</CardTitle>
                        <CardDescription>
                            {t('profile.update_info_desc') || "Update your account's profile information and email address."}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={updateProfile} className="space-y-4 max-w-xl">
                            <div className="space-y-2">
                                <Label htmlFor="name">{t('auth.name') || 'Name'}</Label>
                                <Input
                                    id="name"
                                    value={profileForm.data.name}
                                    onChange={(e) => profileForm.setData('name', e.target.value)}
                                    className="text-start"
                                />
                                {profileForm.errors.name && <p className="text-xs text-danger">{profileForm.errors.name}</p>}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="email">{t('auth.email') || 'Email'}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={profileForm.data.email}
                                    onChange={(e) => profileForm.setData('email', e.target.value)}
                                    dir="ltr"
                                    className="text-start"
                                />
                                {profileForm.errors.email && <p className="text-xs text-danger">{profileForm.errors.email}</p>}
                            </div>
                            <Button type="submit" disabled={profileForm.processing}>
                                {t('save') || 'Save'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {/* Update Password */}
                <Card>
                    <CardHeader>
                        <CardTitle>{t('profile.update_password') || 'Update Password'}</CardTitle>
                        <CardDescription>
                            {t('profile.update_password_desc') || 'Ensure your account is using a long, random password to stay secure.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={updatePassword} className="space-y-4 max-w-xl">
                            {user.has_password && (
                                <div className="space-y-2">
                                    <Label htmlFor="current_password">{t('profile.current_password') || 'Current Password'}</Label>
                                    <Input
                                        id="current_password"
                                        type="password"
                                        value={passwordForm.data.current_password}
                                        onChange={(e) => passwordForm.setData('current_password', e.target.value)}
                                        dir="ltr"
                                        className="text-start"
                                    />
                                    {passwordForm.errors.current_password && <p className="text-xs text-danger">{passwordForm.errors.current_password}</p>}
                                </div>
                            )}
                            <div className="space-y-2">
                                <Label htmlFor="password">{t('profile.new_password') || 'New Password'}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    value={passwordForm.data.password}
                                    onChange={(e) => passwordForm.setData('password', e.target.value)}
                                    dir="ltr"
                                    className="text-start"
                                />
                                {passwordForm.errors.password && <p className="text-xs text-danger">{passwordForm.errors.password}</p>}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="password_confirmation">{t('auth.confirm_password') || 'Confirm Password'}</Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    value={passwordForm.data.password_confirmation}
                                    onChange={(e) => passwordForm.setData('password_confirmation', e.target.value)}
                                    dir="ltr"
                                    className="text-start"
                                />
                                {passwordForm.errors.password_confirmation && <p className="text-xs text-danger">{passwordForm.errors.password_confirmation}</p>}
                            </div>
                            <Button type="submit" disabled={passwordForm.processing}>
                                {t('save') || 'Save'}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {/* Two Factor Authentication */}
                <Card>
                    <CardHeader>
                        <CardTitle>{t('profile.two_factor') || 'Two Factor Authentication'}</CardTitle>
                        <CardDescription>
                            {t('profile.two_factor_desc') || 'Add additional security to your account using two factor authentication.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {!user.two_factor_confirmed_at ? (
                            <div className="space-y-4">
                                {qrCode ? (
                                    <>
                                        <p className="text-sm font-medium">
                                            {t('profile.two_factor_finish_enabling') || "Finish enabling two factor authentication."}
                                        </p>
                                        <div className="mt-4 p-4 inline-block bg-white" dangerouslySetInnerHTML={{ __html: qrCode }} />
                                        {setupKey && (
                                            <p className="text-sm mt-2">
                                                {t('profile.setup_key') || 'Setup Key'}: <span className="font-mono bg-muted px-2 py-1 rounded">{setupKey}</span>
                                            </p>
                                        )}
                                        <form onSubmit={confirm2FA} className="space-y-4 max-w-sm mt-4">
                                            <div className="space-y-2">
                                                <Label htmlFor="code">{t('auth.code') || 'Code'}</Label>
                                                <Input
                                                    id="code"
                                                    value={confirm2FAForm.data.code}
                                                    onChange={(e) => confirm2FAForm.setData('code', e.target.value)}
                                                    dir="ltr"
                                                    className="tracking-widest text-start"
                                                />
                                                {confirm2FAForm.errors.code && <p className="text-xs text-danger">{confirm2FAForm.errors.code}</p>}
                                            </div>
                                            <div className="flex gap-2">
                                                <Button type="submit" disabled={confirm2FAForm.processing}>
                                                    {t('auth.confirm') || 'Confirm'}
                                                </Button>
                                                <ConfirmsPassword onConfirm={disable2FA}>
                                                    <Button type="button" variant="outline">
                                                        {t('cancel') || 'Cancel'}
                                                    </Button>
                                                </ConfirmsPassword>
                                            </div>
                                        </form>
                                    </>
                                ) : (
                                    <>
                                        <p className="text-sm text-secondary">
                                            {t('profile.two_factor_not_enabled') || "You have not enabled two factor authentication."}
                                        </p>
                                        <ConfirmsPassword onConfirm={enable2FA}>
                                            <Button disabled={enabling2FA}>
                                                {t('enable') || 'Enable'}
                                            </Button>
                                        </ConfirmsPassword>
                                    </>
                                )}
                            </div>
                        ) : (
                            <div className="space-y-4">
                                <p className="text-sm font-medium text-success">
                                    {t('profile.two_factor_enabled') || "You have enabled two factor authentication."}
                                </p>

                                {recoveryCodes.length > 0 && (
                                    <div className="mt-4">
                                        <p className="text-sm font-medium mb-2">{t('profile.recovery_codes') || "Recovery Codes:"}</p>
                                        <div className="grid grid-cols-2 gap-2 max-w-sm">
                                            {recoveryCodes.map(code => (
                                                <div key={code} className="bg-muted p-2 rounded text-sm font-mono text-center">{code}</div>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                <div className="flex gap-2 mt-4">
                                    <ConfirmsPassword onConfirm={regenerateRecoveryCodes}>
                                        <Button variant="outline">
                                            {t('regenerate_recovery_codes') || 'Regenerate Recovery Codes'}
                                        </Button>
                                    </ConfirmsPassword>
                                    <ConfirmsPassword onConfirm={disable2FA}>
                                        <Button variant="destructive">
                                            {t('disable') || 'Disable'}
                                        </Button>
                                    </ConfirmsPassword>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>

            </div>
        </AppLayout>
    );
}
