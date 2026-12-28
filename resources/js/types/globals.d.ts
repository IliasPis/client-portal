/// <reference types="vite/client" />

import type { SharedProps } from '@/types';

declare module '@inertiajs/core' {
    interface PageProps extends SharedProps {}
}

declare module 'ziggy-js' {
    interface TypeConfig {
        strictRouteNames: true;
    }
}
