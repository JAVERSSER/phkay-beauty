import { useHttp } from '@inertiajs/react';
import { useEffect, useEffectEvent, useState } from 'react';
import { location } from '@/routes/checkout';

type Place = { address: string; city: string };
type Status = 'off' | 'finding' | 'found' | 'unavailable';

/**
 * Look up the customer's address as soon as the page opens. The browser itself
 * asks for permission the first time; websites cannot skip that. Not needed
 * when the address is already known from an earlier order.
 */
export function useDeliveryLocation(
    needed: boolean,
    onFound: (place: Place) => void,
): Status {
    const [status, setStatus] = useState<Status>(needed ? 'finding' : 'off');
    const http = useHttp<{ latitude: number; longitude: number }, Place>({
        latitude: 0,
        longitude: 0,
    });

    const lookUp = useEffectEvent(async ({ coords }: GeolocationPosition) => {
        http.transform(() => ({
            latitude: coords.latitude,
            longitude: coords.longitude,
        }));

        try {
            const place = await http.post(location.url());

            if (place.address || place.city) {
                onFound(place);
                setStatus('found');
            } else {
                setStatus('unavailable');
            }
        } catch {
            setStatus('unavailable');
        }
    });

    useEffect(() => {
        if (!needed) {
            return;
        }

        let active = true;
        const giveUp = () => active && setStatus('unavailable');

        // Missing when the site is opened without HTTPS.
        if (!('geolocation' in navigator)) {
            queueMicrotask(giveUp);
        } else {
            navigator.geolocation.getCurrentPosition(
                (position) => active && void lookUp(position),
                giveUp,
                {
                    enableHighAccuracy: true,
                    timeout: 10_000,
                    maximumAge: 60_000,
                },
            );
        }

        return () => {
            active = false;
        };
    }, [needed]);

    return status;
}
