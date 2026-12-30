import { useTour } from '@/hooks/useTour';
import { TourFinish } from './TourFinish';
import { TourStage } from './TourStage';
import { TourWelcome } from './TourWelcome';

/** The tour itself; downloaded only once somebody opens it. */
export default function TourExperience() {
    const { stage } = useTour();

    if (stage === 'welcome') {
        return <TourWelcome />;
    }

    return stage === 'finish' ? <TourFinish /> : <TourStage />;
}
