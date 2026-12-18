/* What an invitation asks for, by type of event, and how the answers become what is shown. */
const PARTY = { kind: 'party', label: 'Petrecerea', placeholder: 'Restaurant / salon' };

const TYPES = {
    nunta: {
        names: ['Numele miresei', 'Numele mirelui'],
        places: [
            { kind: 'religious', label: 'Cununia religioasă', placeholder: 'Biserica' },
            PARTY,
        ],
        godparents: true,
    },
    botez: {
        names: ['Numele copilului'],
        places: [{ kind: 'religious', label: 'Slujba de botez', placeholder: 'Biserica' }, PARTY],
        godparents: true,
    },
    aniversare: { names: ['Numele sărbătoritului'], places: [PARTY] },
};

export const fieldsFor = (eventType) => TYPES[eventType] ?? { names: [], places: [PARTY] };

const LABELS = { religious: 'Ceremonia', party: 'Petrecerea' };
export const placeLabel = (kind, eventType) => fieldsFor(eventType).places.find((place) => place.kind === kind)?.label ?? LABELS[kind] ?? 'Ne vedem la';

/* The form's values from a saved invitation or a draft; either may be older than some fields. */
/* Directions: to the exact point when one was picked, otherwise by what was written. */
export const mapLinks = (place) => {
    const exact = place?.lat && place?.lng ? `${place.lat},${place.lng}` : null;
    const target = encodeURIComponent(exact ?? [place?.name, place?.address].filter(Boolean).join(', '));

    return {
        google: `https://www.google.com/maps/search/?api=1&query=${target}`,
        waze: `https://waze.com/ul?${exact ? 'll' : 'q'}=${target}&navigate=yes`,
    };
};

export const formValues = (source, eventType) => {
    const { names, places } = fieldsFor(eventType);
    const written = source?.locations?.length
        ? source.locations
        // Written with the short editor, which knows a single place: it is the party.
        : (source?.venue || source?.address ? [{ kind: 'party', name: source.venue, address: source.address, time: source.time }] : []);

    return {
        title: source?.title ?? '',
        names: names.map((_, i) => source?.names?.[i] ?? ''),
        hosts: source?.hosts ?? '',
        godparents: source?.godparents ?? '',
        message: source?.message ?? '',
        date: source?.date ?? '',
        respond_by: source?.respond_by ?? '',
        locations: places.map(({ kind }) => {
            const place = written.find((item) => item.kind === kind);

            return { kind, name: place?.name ?? '', address: place?.address ?? '', time: place?.time ?? '', lat: place?.lat ?? '', lng: place?.lng ?? '' };
        }),
    };
};

export const isWritten = (values) => Boolean(values) && (
    ['title', 'hosts', 'godparents', 'message', 'date'].some((field) => values[field])
    || (values.names ?? []).some(Boolean)
    || (values.locations ?? []).some((place) => place.name || place.address || place.time || place.lat)
);

/* The same rules as when saving: the title falls back to the names, empty places are left out. */
export const compose = (values) => {
    const locations = (values.locations ?? []).filter((place) => place.name || place.address || place.lat);
    const main = locations.find((place) => place.kind === 'party') ?? locations[0];

    return {
        ...values,
        title: values.title || (values.names ?? []).filter(Boolean).join(' & '),
        locations,
        venue: main?.name ?? values.venue ?? '',
        address: main?.address ?? values.address ?? '',
        time: (values.locations ?? []).find((place) => place.time)?.time ?? values.time ?? '',
    };
};
