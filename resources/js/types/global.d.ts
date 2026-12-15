/// <reference types="vite/client" />

interface ImportMetaEnv {
    readonly VITE_APP_NAME?: string;
}

interface ImportMeta {
    readonly env: ImportMetaEnv;
}

export interface AuthUser {
    ulid: string;
    name: string;
    first_name: string | null;
    email: string;
    initials: string;
    avatar_url: string | null;
    email_verified: boolean;
}

export interface TenantShared {
    organization: { ulid: string; name: string; logo_url: string | null };
    role: { key: string; name: string };
    permissions: string[];
    organizations: { ulid: string; name: string }[];
    establishment: { ulid: string; name: string } | null;
    establishments: { ulid: string; name: string }[];
}

export interface PendingInvitation {
    ulid: string;
    organization: string;
    role: string;
}

/** Props partagées par le middleware HandleInertiaRequests. */
export interface SharedProps {
    app: { name: string; locale: string; version: string };
    flash: { success: string | null; error: string | null };
    auth: { user: AuthUser } | null;
    tenant: TenantShared | null;
    invitations: PendingInvitation[];
    errors: Record<string, string>;
    [key: string]: unknown;
}

export interface Option {
    value: string;
    label: string;
}

export interface CountryOption extends Option {
    dialCode: string;
    currency: string;
    timezone: string;
}

export interface FormOptions {
    countries: CountryOption[];
    currencies: Option[];
    locales: Option[];
    timezones: string[];
    establishmentTypes?: Option[];
}

export interface Breadcrumb {
    label: string;
    href?: string;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}
