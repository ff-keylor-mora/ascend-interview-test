import '@inertiajs/core';

export type Toast = { type: 'success' | 'error' | 'info'; message: string };

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        flashDataType: {
            toast?: Toast;
        };
        sharedPageProps: {
            appName: string;
            isAdmin: boolean;
        };
    }
}
