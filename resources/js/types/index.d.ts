export interface User {
    id: number;
    name: string;
    email: string;
    two_factor_confirmed_at: string | null;
    has_password: boolean;
}

export interface Vendor {
    id: number;
    name: string;
    tax_number: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    created_at: string;
    updated_at: string;
}

export interface Item {
    id: number;
    name: string;
    sku: string | null;
    base_uom: string;
    uom_conversions: Record<string, number> | null;
    created_at: string;
    updated_at: string;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface FlashMessages {
    success?: string;
    error?: string;
}

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User;
    };
    flash: FlashMessages;
    translations: Record<string, any>;
    locale: string;
};
