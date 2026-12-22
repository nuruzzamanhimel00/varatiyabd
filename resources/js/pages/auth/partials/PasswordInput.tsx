import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps } from 'react';
import { Input } from '@/components/ui/Input';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';

export type PasswordInputProps = Omit<ComponentProps<typeof Input>, 'type'>;

/**
 * Password field with a show/hide toggle. The toggle is a real button with
 * an accessible name and `aria-pressed`; paste is never blocked.
 */
export function PasswordInput({ className, ...props }: PasswordInputProps) {
    const t = useT();
    const [visible, setVisible] = useState(false);

    return (
        <div className="relative">
            <Input
                {...props}
                type={visible ? 'text' : 'password'}
                className={cn('pr-12', className)}
            />
            <button
                type="button"
                onClick={() => setVisible((current) => !current)}
                aria-pressed={visible}
                aria-label={t(
                    visible ? 'auth.password.hide' : 'auth.password.show',
                )}
                className="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-control text-ink-muted hover:text-ink"
            >
                {visible ? (
                    <EyeOff aria-hidden="true" className="size-5" />
                ) : (
                    <Eye aria-hidden="true" className="size-5" />
                )}
            </button>
        </div>
    );
}
