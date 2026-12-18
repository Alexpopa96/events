import { compose } from './fields';

/* Made-up words shown in the catalogue and until the client writes their own. */
const party = (name, time) => ({ kind: 'party', name, address: '', time });

const SAMPLES = {
    nunta: {
        title: 'Ana & Mihai', names: ['Ana', 'Mihai'], hosts: 'Împreună cu părinții', godparents: 'Nași: Elena și Victor',
        message: 'Vă invităm cu drag să fiți alături de noi în ziua nunții noastre.',
        locations: [{ kind: 'religious', name: 'Biserica Sfântul Nicolae', address: '', time: '16:00' }, party('Salon Belvedere', '19:00')],
    },
    botez: {
        title: 'Sofia', names: ['Sofia'], hosts: 'Părinții, Ioana și Andrei', godparents: 'Nași: Maria și Dan',
        message: 'Vă așteptăm să sărbătorim împreună botezul fetiței noastre.',
        locations: [{ kind: 'religious', name: 'Biserica Sfânta Maria', address: '', time: '12:00' }, party('Restaurant La Tei', '14:00')],
    },
    aniversare: { title: 'Radu face 30!', names: ['Radu'], hosts: '', message: 'Hai la o seară cu muzică, tort și prieteni buni.', locations: [party('Terasa Apus', '19:00')] },
};

export const sampleFor = (eventType) => {
    const date = new Date();
    date.setDate(date.getDate() + 90);
    const pad = (value) => String(value).padStart(2, '0');

    return compose({
        ...(SAMPLES[eventType] ?? { title: 'Te invităm', hosts: '', message: 'Ne-ar bucura să fii alături de noi.', locations: [party('Sala Armonia', '18:00')] }),
        date: `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`,
    });
};

export const priceLabel = (price) => (price > 0 ? `${price.toLocaleString('ro-RO')} lei` : 'Gratuit');
