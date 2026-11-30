import type { Auth } from '@/types/auth';
import type { PortalNavItem } from '@/types/navigation';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            navigation: PortalNavItem[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
