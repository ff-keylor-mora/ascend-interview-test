import '@inertiajs/core';

export type Toast = { type: 'success' | 'error' | 'info'; message: string };

export type ImportPreview = {
    token: string;
    new: string[];
    duplicates: string[];
    invalid: string[];
    total: number;
};

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        flashDataType: {
            toast?: Toast;
            importPreview?: ImportPreview;
        };
        sharedPageProps: {
            appName: string;
            isAdmin: boolean;
        };
    }
}
