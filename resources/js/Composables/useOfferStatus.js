import { IconCheckCircle, IconClock, IconCurrency, IconX } from '@/icons';

// How an offer's status reads to the provider who sent it.
export const offerStatusMeta = {
    sent: { key: 'offer-sent', label: 'Ofertă trimisă', class: 'bg-primary/10 text-primary', icon: IconCurrency },
    viewed: { key: 'offer-viewed', label: 'Ofertă văzută', class: 'bg-primary/10 text-primary', icon: IconCurrency },
    accepted: { key: 'offer-accepted', label: 'Ofertă acceptată', class: 'bg-success-100 text-success-700', icon: IconCheckCircle },
    declined: { key: 'offer-declined', label: 'Ofertă refuzată', class: 'bg-danger-100 text-danger-700', icon: IconX },
    withdrawn: { key: 'offer-withdrawn', label: 'Ofertă retrasă', class: 'bg-ivt-paper-2 text-ivt-ink-soft', icon: IconX },
    expired: { key: 'offer-expired', label: 'Ofertă expirată', class: 'bg-ivt-paper-2 text-ivt-ink-soft', icon: IconClock },
};
