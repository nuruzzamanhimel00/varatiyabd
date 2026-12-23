import { Download, FileText, ImageIcon } from 'lucide-react';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import type { AttachmentFile } from '@/types/support';
import { formatFileSize } from './format';

/**
 * Downloadable attachments. Plain anchors on purpose: the server answers with
 * a file (Content-Disposition: attachment), not an Inertia page.
 */
export function AttachmentList({ files }: { files: AttachmentFile[] }) {
    const t = useT();
    const { locale } = useLocale();

    if (files.length === 0) {
        return null;
    }

    return (
        <ul aria-label={t('support.attachments')} className="mt-3 space-y-2">
            {files.map((file) => (
                <li key={file.id}>
                    <a
                        href={file.url}
                        download
                        className="inline-flex min-h-11 max-w-full items-center gap-2 rounded-control border border-line bg-surface px-3 py-1.5 text-base text-brand-700 underline-offset-4 hover:bg-surface-sunken hover:underline"
                    >
                        {file.mime === 'application/pdf' ? (
                            <FileText
                                aria-hidden="true"
                                className="size-5 shrink-0"
                            />
                        ) : (
                            <ImageIcon
                                aria-hidden="true"
                                className="size-5 shrink-0"
                            />
                        )}
                        <span className="min-w-0 break-all">{file.name}</span>
                        <span className="text-sm whitespace-nowrap text-ink-muted">
                            {formatFileSize(file.size, locale)}
                        </span>
                        <Download
                            aria-hidden="true"
                            className="size-4 shrink-0"
                        />
                        <span className="sr-only">{t('support.download')}</span>
                    </a>
                </li>
            ))}
        </ul>
    );
}
