import { Card, CardBody, Checkbox, FieldGroup } from '@/components/ui';
import { useT } from '@/hooks/useT';

/** Other public pages the section is shown on as well. */
export function PlacesField({
    places,
    value,
    error,
    onChange,
}: {
    places: string[];
    value: string[];
    error?: string;
    onChange: (places: string[]) => void;
}) {
    const t = useT();

    return (
        <Card>
            <CardBody>
                <FieldGroup legend={t('home.admin.places')} error={error}>
                    <p className="text-base text-ink-muted">
                        {t('home.admin.placesHint')}
                    </p>
                    {places.map((place) => (
                        <Checkbox
                            key={place}
                            checked={value.includes(place)}
                            onChange={(event) =>
                                onChange(
                                    event.target.checked
                                        ? [...value, place]
                                        : value.filter(
                                              (other) => other !== place,
                                          ),
                                )
                            }
                            label={t(`home.admin.place.${place}`)}
                        />
                    ))}
                </FieldGroup>
            </CardBody>
        </Card>
    );
}
