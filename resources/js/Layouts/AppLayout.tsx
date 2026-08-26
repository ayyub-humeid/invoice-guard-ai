import { Link, usePage } from '@inertiajs/react';
import { FlashMessage } from '@/Components/FlashMessage';
import { cn } from '@/lib/utils';
import { useTranslate } from '@/lib/useTranslate';
import { LanguageToggle } from '@/Components/LanguageToggle';
import { Package, Users, FileText } from 'lucide-react';
import type { PageProps } from '@/types';

interface AppLayoutProps {
    children: React.ReactNode;
    title?: string;
}

export default function AppLayout({ children, title }: AppLayoutProps) {
    const { flash, auth } = usePage<PageProps>().props;
    const currentPath = typeof window !== 'undefined' ? window.location.pathname : '';
    const t = useTranslate();

    const navItems = [
        { href: '/vendors', label: t('nav.vendors'), icon: Users },
        { href: '/items', label: t('nav.items'), icon: Package },
        { href: '/contracts', label: t('nav.contracts'), icon: FileText },
    ];

    return (
        <div className="flex min-h-screen">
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
                        const isActive = currentPath.startsWith(item.href);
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

                {/* User info */}
                <div className="border-t border-white/10 px-5 py-3">
                    <p className="text-xs text-on-nav font-medium truncate">{auth.user.name}</p>
                    <p className="text-xs text-on-nav/70 truncate">{auth.user.email}</p>
                </div>
            </aside>

            {/* ── Main content ── */}
            <main className="flex-1 ms-56 flex flex-col min-h-screen">
                {/* Top Navbar */}
                <header className="border-b border-border bg-surface-raised px-6 py-4 flex items-center justify-between sticky top-0 z-30">
                    <div>
                        {title && <h1 className="text-lg font-bold text-primary">{title}</h1>}
                    </div>
                    <div className="flex items-center gap-4">
                        <LanguageToggle />
                    </div>
                </header>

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
