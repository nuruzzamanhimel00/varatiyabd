import { useSyncExternalStore } from 'react';

/**
 * AdSense script loader shared by every <AdSlot>.
 *
 * The script is added once, async, and only when a slot actually renders. A
 * blocked or failed load (ad-blocker, CSP, offline) is remembered so slots can
 * disappear instead of leaving empty boxes. Nothing here throws.
 */

export type ScriptState = 'idle' | 'loading' | 'ready' | 'failed';

type AdsWindow = Window & { adsbygoogle?: unknown[] };

const SCRIPT_ID = 'adsbygoogle-js';
const SCRIPT_URL =
    'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js';

let state: ScriptState = 'idle';
const listeners = new Set<() => void>();
const pushed = new WeakSet<Element>();

function setState(next: ScriptState): void {
    state = next;
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

/** Current script state; always `idle` during server rendering and hydration. */
export function useScriptState(): ScriptState {
    return useSyncExternalStore(
        subscribe,
        () => state,
        () => 'idle',
    );
}

/**
 * Add the AdSense script once. Safe to call from every slot and every navigation.
 * Without advertising consent (`consented` false) it does nothing, so no request
 * to Google is ever made before the visitor agrees.
 */
export function loadAdSenseScript(
    publisherId: string,
    consented: boolean,
): void {
    if (!consented || state !== 'idle' || typeof document === 'undefined') {
        return;
    }

    if (document.getElementById(SCRIPT_ID)) {
        setState('ready');

        return;
    }

    const script = document.createElement('script');
    script.id = SCRIPT_ID;
    script.async = true;
    script.crossOrigin = 'anonymous';
    script.src = `${SCRIPT_URL}?client=${encodeURIComponent(publisherId)}`;
    script.addEventListener('load', () => setState('ready'));
    script.addEventListener('error', () => setState('failed'));

    setState('loading');
    document.head.appendChild(script);
}

/**
 * Ask AdSense to fill one `<ins>` unit, at most once per element. The queue is
 * a plain array until the script loads, so this is also safe while it loads
 * or when it never will.
 */
export function pushAdUnit(unit: HTMLElement): void {
    if (pushed.has(unit) || unit.dataset.adsbygoogleStatus !== undefined) {
        return;
    }

    pushed.add(unit);

    try {
        const adsWindow = window as AdsWindow;
        adsWindow.adsbygoogle = adsWindow.adsbygoogle ?? [];
        adsWindow.adsbygoogle.push({});
    } catch {
        // A script error must never break the page.
    }
}
