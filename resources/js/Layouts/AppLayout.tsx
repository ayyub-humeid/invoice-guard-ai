import { Link, router, usePage } from '@inertiajs/react';
import { FlashMessage } from '@/Components/FlashMessage';
import { cn } from '@/lib/utils';
import { useTranslate } from '@/lib/useTranslate';
import { LanguageToggle } from '@/Components/LanguageToggle';
import { Package, Users, FileText, LayoutDashboard, Receipt, Archive, Layers, UserCog, Building2, Eye, LogOut, User as UserIcon, ClipboardCheck } from 'lucide-react';
import type { PageProps } from '@/types';
import { Button } from '@/Components/ui/Button';
import { useState, useRef, useEffect } from 'react';

interface AppLayoutProps {
    children: React.ReactNode;
    title?: string;
}

export default function AppLayout({ children, title }: AppLayoutProps) {
    const { flash, auth } = usePage<PageProps>().props;
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';
    const t = useTranslate();
    const isRtl = document.documentElement.dir === 'rtl';
    const [dropdownOpen, setDropdownOpen] = useState(false);
    const dropdownRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
                setDropdownOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // A review page lives under /invoices but belongs to the Review Center.
    const reviewPage = /^\/invoices\/\d+\/review/.test(currentPath);

    const companyNav = [
        { href: '/dashboard', label: t('nav.dashboard') || 'Dashboard', icon: LayoutDashboard },
        { href: '/invoices', label: t('nav.invoices') || 'Invoices', icon: Receipt, active: !reviewPage && currentPath.startsWith('/invoices') },
        { href: '/review-center', label: t('nav.review_center'), icon: ClipboardCheck, active: reviewPage || currentPath.startsWith('/review-center') },
        { href: '/batches', label: t('nav.batches') || 'Batches', icon: Layers },
        { href: '/vendors', label: t('nav.vendors'), icon: Users },
        { href: '/items', label: t('nav.items'), icon: Package },
        { href: '/contracts', label: t('nav.contracts'), icon: FileText },
        { href: '/inventory', label: t('nav.inventory') || 'Inventory', icon: Archive },
        ...(auth.user.role === 'admin' ? [{ href: '/users', label: t('nav.users'), icon: UserCog }] : []),
    ];
    // The super admin has company pages only while viewing a company.
    const platformNav = [{ href: '/companies', label: t('nav.companies'), icon: Building2, active: currentPath.startsWith('/companies') }];
    let navItems = companyNav;
    if (auth.user.role === 'super_admin') {
        navItems = auth.viewing ? [...platformNav, ...companyNav] : platformNav;
    }

    return (
        <div className="flex min-h-screen rtl:flex-row-reverse bg-surface">
            {/* ── Sidebar ── */}
            <aside className="fixed inset-y-0 start-0 z-40 flex w-56 flex-col bg-surface-nav">
                {/* Logo */}
                <div className="flex h-14 items-center border-b border-white/10 px-5">
                    <span className="text-base font-bold tracking-tight">
                        <span className="text-on-nav-active">Invoice</span>
                        <span className="text-gold mx-1 text-[8px] align-middle">●</span>
                        <span className="text-gold">Guard</span>
                    </span>
                </div>

                {/* Nav links */}
                <nav className="flex-1 space-y-0.5 px-3 py-4">
                    {navItems.map((item) => {
                        const isActive = item.active ?? currentPath.startsWith(item.href);
                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors duration-150',
                                    isActive
                                        ? 'bg-white/10 text-on-nav-active border-s-2 border-gold'
                                        : 'text-on-nav hover:bg-white/5 hover:text-on-nav-active',
                                )}
                            >
                                <item.icon className="h-4 w-4 shrink-0" />
                                {item.label}
                            </Link>
                        );
                    })}
                </nav>
            </aside>

            {/* ── Main content ── */}
            <main className="flex min-h-screen min-w-0 flex-1 flex-col ms-56">
                {/* Top Navbar */}
                <header className="border-b border-border bg-surface-raised px-6 py-4 flex items-center justify-between sticky top-0 z-30">
                    <div>
                        {title && <h1 className="text-lg font-bold text-primary">{title}</h1>}
                    </div>
                    <div className="flex items-center gap-4">
                        <LanguageToggle />
                        
                        <div className="relative" ref={dropdownRef}>
                            <Button 
                                variant="ghost" 
                                className="flex flex-col items-start gap-0 h-auto py-1 px-3"
                                onClick={() => setDropdownOpen(!dropdownOpen)}
                            >
                                <span className="text-xs text-primary font-medium truncate">{auth.user.name}</span>
                                <span className="text-[10px] text-secondary truncate">{auth.user.email}</span>
                            </Button>
                            
                            {dropdownOpen && (
                                <div className="absolute end-0 mt-2 w-48 rounded-md shadow-lg bg-surface-raised ring-1 ring-black ring-opacity-5 z-50 py-1">
                                    <Link 
                                        href="/profile/settings" 
                                        className="flex items-center gap-2 px-4 py-2 text-sm text-primary hover:bg-surface w-full"
                                        onClick={() => setDropdownOpen(false)}
                                    >
                                        <UserIcon className="h-4 w-4" />
                                        {t('auth.profile_settings') || 'Profile Settings'}
                                    </Link>
                                    <Link 
                                        href="/logout" 
                                        method="post" 
                                        as="button" 
                                        className="flex items-center gap-2 px-4 py-2 text-sm text-danger hover:bg-surface w-full text-start"
                                    >
                                        <LogOut className="h-4 w-4" />
                                        {t('auth.logout') || 'Logout'}
                                    </Link>
                                </div>
                            )}
                        </div>
                    </div>
                </header>

                {auth.viewing && (
                    <div role="status" className="flex flex-wrap items-center justify-between gap-3 border-b border-warning/40 bg-warning-bg px-6 py-2 text-sm text-primary">
                        <span className="flex items-center gap-2">
                            <Eye className="h-4 w-4 shrink-0 text-warning" />
                            {t('companies.viewing', { name: auth.viewing.name })}
                        </span>
                        <Button variant="outline" size="sm" onClick={() => router.delete('/company-view')}>
                            {t('companies.leave')}
                        </Button>
                    </div>
                )}

                {/* Page content */}
                <div className="p-6 flex-1">
                    {children}
                </div>
            </main>

            {/* Flash messages */}
            <FlashMessage flash={flash} />
        </div>
    );
}
