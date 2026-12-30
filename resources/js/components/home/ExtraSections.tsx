import type { ExtraSectionsData } from '@/types/home';
import { Approval } from './Approval';
import { Budget } from './Budget';
import { Counters } from './Counters';
import { Story } from './Story';
import { Visit } from './Visit';

/** The home page sections an admin also put on this page, below its own content. */
export function ExtraSections({
    extra,
    place,
}: {
    extra: ExtraSectionsData;
    place: string;
}) {
    return extra?.sections.map((section) => {
        switch (section.key) {
            case 'story':
                return <Story key={section.key} section={section} />;
            case 'stats':
                return (
                    <Counters
                        key={section.key}
                        section={section}
                        counters={extra.counters}
                    />
                );
            case 'budget':
                return extra.budget ? (
                    <Budget
                        key={section.key}
                        section={section}
                        figures={extra.budget}
                    />
                ) : null;
            case 'approval':
                return <Approval key={section.key} section={section} />;
            case 'visit':
                return (
                    <Visit
                        key={section.key}
                        section={section}
                        showButton={place !== 'safety'}
                    />
                );
            default:
                return null;
        }
    });
}
