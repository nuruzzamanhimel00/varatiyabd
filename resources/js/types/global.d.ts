import type { SharedProps } from '@/types/shared';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}

/** Dictionaries are flat `{ "dotted.key": "text" }` maps (resolveJsonModule is off). */
declare module '*.json' {
    const dictionary: Record<string, string>;
    export default dictionary;
}
