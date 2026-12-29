import { ImageUp } from 'lucide-react';
import { useRef } from 'react';
import { Button } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { homeFieldId } from './BilingualField';

/** A stored picture (`image`) or a newly chosen file with its local preview. */
export type Picture = {
    image: string | null;
    file: File | null;
    preview: string | null;
};

/** Picture with a preview and one button to choose another; uploaded when the form is saved. */
export function PictureField({
    name,
    label,
    size,
    value,
    onChange,
    error,
}: {
    /** Error key of the file, e.g. `slides.0.file`. */
    name: string;
    label: string;
    /** Smallest allowed size, e.g. `1200×675`. */
    size: string;
    value: Picture;
    onChange: (value: Picture) => void;
    error?: string;
}) {
    const t = useT();
    const { locale } = useLocale();
    const input = useRef<HTMLInputElement>(null);
    const id = homeFieldId(name);

    const choose = (file: File | undefined) => {
        if (!file) {
            return;
        }

        if (value.file && value.preview) {
            URL.revokeObjectURL(value.preview);
        }

        onChange({ ...value, file, preview: URL.createObjectURL(file) });
    };

    return (
        <div className="space-y-2">
            <p className="text-sm font-medium text-ink">{label}</p>
            <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                <div className="aspect-video w-full shrink-0 overflow-hidden rounded-card border border-line bg-surface-sunken sm:w-56">
                    {value.preview ? (
                        <img
                            src={value.preview}
                            alt=""
                            className="size-full object-cover"
                        />
                    ) : null}
                </div>
                <div className="space-y-2">
                    <input
                        ref={input}
                        type="file"
                        tabIndex={-1}
                        aria-hidden="true"
                        accept="image/jpeg,image/png,image/webp"
                        className="hidden"
                        onChange={(event) => {
                            choose(event.target.files?.[0]);
                            event.target.value = '';
                        }}
                    />
                    <Button
                        id={id}
                        variant="outline"
                        aria-label={`${label}: ${t('home.admin.choosePicture')}`}
                        aria-describedby={`${id}-hint`}
                        leadingIcon={
                            <ImageUp aria-hidden="true" className="size-5" />
                        }
                        onClick={() => input.current?.click()}
                    >
                        {t('home.admin.choosePicture')}
                    </Button>
                    <p id={`${id}-hint`} className="text-sm text-ink-muted">
                        {value.file
                            ? t('home.admin.pictureChosen')
                            : t('home.admin.pictureHint', {
                                  size: localizeDigits(size, locale),
                              })}
                    </p>
                    {error ? (
                        <p
                            role="alert"
                            className="text-sm font-medium text-danger-fg"
                        >
                            {localizeDigits(error, locale)}
                        </p>
                    ) : null}
                </div>
            </div>
        </div>
    );
}
