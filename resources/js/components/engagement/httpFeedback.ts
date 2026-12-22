import type { HttpResponse } from '@inertiajs/core';

export type HttpProblem = {
    status: number;
    message: string | null;
    /** Seconds from the `Retry-After` header, when the server sent one. */
    retryAfter: number | null;
};

/** Read status, message and Retry-After from a failed JSON response. */
export function readProblem(response: HttpResponse): HttpProblem {
    let message: string | null = null;

    try {
        const body: unknown = JSON.parse(response.data);

        if (
            body !== null &&
            typeof body === 'object' &&
            'message' in body &&
            typeof body.message === 'string'
        ) {
            message = body.message;
        }
    } catch {
        message = null;
    }

    const header = Number(response.headers['retry-after']);

    return {
        status: response.status,
        message,
        retryAfter: Number.isFinite(header) && header > 0 ? header : null,
    };
}

/** Whole minutes to wait, at least 1. */
export function retryMinutes(seconds: number | null): number {
    return Math.max(1, Math.ceil((seconds ?? 60) / 60));
}
