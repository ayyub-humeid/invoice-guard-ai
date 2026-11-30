import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

export function BackLink({ href, label }: { href: string; label: string }) {
    return (
        <div className="mb-4">
            <Link href={href} className="flex items-center gap-1 text-sm text-gold hover:underline">
                <ArrowRight className="h-3 w-3 rtl:rotate-180" />
                {label}
            </Link>
        </div>
    );
}
