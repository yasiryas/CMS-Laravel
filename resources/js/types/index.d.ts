export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string | null;
    permissions?: string[];
    roles?: string[];
}

export interface ContentTypeNavItem {
    id: number;
    handle: string;
    name: string;
}

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User | null;
    };
    flash: {
        success?: string | null;
        error?: string | null;
        status?: string | null;
    };
    appName: string;
    contentTypes: ContentTypeNavItem[];
};
