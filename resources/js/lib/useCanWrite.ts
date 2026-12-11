import { usePage } from '@inertiajs/react';
import type { PageProps } from '@/types';

/** False while the super admin is viewing a company. The server enforces it too. */
export function useCanWrite(): boolean {
    return usePage<PageProps>().props.auth.can.write;
}
