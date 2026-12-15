import {
    IconCamera,
    IconVideoCamera,
    IconMusicNote,
    IconMicrophone,
    IconStorefront,
    IconPaintBrush,
    IconSparkle,
    IconCake,
    IconTruck,
    IconSpeaker,
    IconLightBulb,
    IconSwatches,
    IconScissors,
    IconEnvelope,
    IconHouse,
    IconTag,
} from '@/icons';

const categoryIcons = {
    'fotograf': IconCamera,
    'videograf': IconVideoCamera,
    'dj': IconMusicNote,
    'formatie': IconMusicNote,
    'mc': IconMicrophone,
    'wedding-planner': IconSparkle,
    'restaurant': IconStorefront,
    'salon-evenimente': IconStorefront,
    'decor': IconPaintBrush,
    'florist': IconSparkle,
    'torturi': IconCake,
    'candy-bar': IconCake,
    'cabina-foto': IconCamera,
    'cabina-360': IconCamera,
    'limuzine': IconTruck,
    'sonorizare': IconSpeaker,
    'lumini': IconLightBulb,
    'machiaj': IconSwatches,
    'coafura': IconScissors,
    'invitatii': IconEnvelope,
    'cazare': IconHouse,
};

export function categoryIcon(slug) {
    return categoryIcons[slug] ?? IconTag;
}
