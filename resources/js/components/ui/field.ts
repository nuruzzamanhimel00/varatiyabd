/**
 * Shared look of text-like controls (Input, Textarea, Select).
 * Border = line-strong (3.61:1 on white), 16px text (no iOS zoom), 44px min height.
 * Invalid state is driven by `aria-invalid="true"`, so style and semantics cannot drift.
 */
export const fieldControl =
    'block w-full min-h-11 rounded-control border border-line-strong bg-surface px-3.5 py-2 text-base text-ink ' +
    'placeholder:text-ink-subtle transition-colors duration-150 ' +
    'hover:border-ink-subtle focus-visible:border-brand-600 focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-brand-600 ' +
    'read-only:bg-surface-muted ' +
    'disabled:cursor-not-allowed disabled:bg-surface-sunken disabled:text-ink-subtle ' +
    'aria-[invalid=true]:border-danger-solid aria-[invalid=true]:focus-visible:outline-danger-solid';
