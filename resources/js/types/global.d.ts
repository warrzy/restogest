/// <reference types="vite/client" />

interface ImportMetaEnv {
    readonly VITE_APP_NAME?: string;
}

interface ImportMeta {
    readonly env: ImportMetaEnv;
}

/** Props partagées par le middleware HandleInertiaRequests. */
export interface SharedProps {
    app: {
        name: string;
        locale: string;
        version: string;
    };
    [key: string]: unknown;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}
