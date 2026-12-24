import { useEffect, useState } from 'react';
import type { Locale } from '@/types/shared';

function hasSpeech(): boolean {
    return typeof window !== 'undefined' && 'speechSynthesis' in window;
}

function voiceFor(locale: Locale): SpeechSynthesisVoice | undefined {
    return window.speechSynthesis
        .getVoices()
        .find((voice) => voice.lang.toLowerCase().startsWith(locale));
}

export type Voice = {
    /** The language it can speak: the page's, else English, else none (null). */
    locale: Locale | null;
    speak: (text: string) => void;
    stop: () => void;
};

/** The browser's own speech engine. Many computers have no Bangla voice; phones often do. */
export function useVoice(pageLocale: Locale): Voice {
    const [locale, setLocale] = useState<Locale | null>(null);

    useEffect(() => {
        if (!hasSpeech()) {
            return;
        }

        const find = () =>
            setLocale(
                voiceFor(pageLocale)
                    ? pageLocale
                    : voiceFor('en')
                      ? 'en'
                      : null,
            );

        find();
        // Voices may arrive after the page.
        window.speechSynthesis.addEventListener('voiceschanged', find);

        return () => {
            window.speechSynthesis.removeEventListener('voiceschanged', find);
            window.speechSynthesis.cancel();
        };
    }, [pageLocale]);

    return {
        locale,
        speak: (text) => {
            const voice = locale === null ? undefined : voiceFor(locale);

            if (!voice) {
                return;
            }

            const utterance = new SpeechSynthesisUtterance(text);

            utterance.voice = voice;
            utterance.lang = voice.lang;
            // A new instruction replaces the one still being spoken.
            window.speechSynthesis.cancel();
            window.speechSynthesis.speak(utterance);
        },
        stop: () => {
            if (hasSpeech()) {
                window.speechSynthesis.cancel();
            }
        },
    };
}
