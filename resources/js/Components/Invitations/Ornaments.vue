<script setup>
/* The drawn frame of each theme, in the colours set on a parent as CSS variables. */
defineProps({ theme: { type: String, required: true } });

// Fixed places, so the confetti does not jump around on every change of the text.
const confetti = Array.from({ length: 34 }, (_, i) => ({
    cx: (i * 73) % 100,
    cy: i % 2 ? (i * 7) % 24 : 106 + ((i * 11) % 27),
    r: 0.8 + (i % 4) * 0.45,
    accent: i % 3 !== 0,
}));
</script>

<template>
    <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 133" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <template v-if="theme === 'floral'">
            <g v-for="corner in ['translate(0 0)', 'translate(100 133) rotate(180)']" :key="corner" :transform="corner">
                <g fill="var(--inv-accent)">
                    <g v-for="flower in [[9, 9, 1], [25, 5, 0.6], [5, 25, 0.7]]" :key="flower.join()" :transform="`translate(${flower[0]} ${flower[1]}) scale(${flower[2]})`">
                        <ellipse v-for="angle in [0, 72, 144, 216, 288]" :key="angle" cx="0" cy="-5" rx="3.6" ry="5.4" opacity="0.55" :transform="`rotate(${angle})`" />
                        <circle r="2.6" />
                    </g>
                </g>
                <path d="M14 14 Q 24 18 34 14 M13 16 Q 17 27 13 38" fill="none" stroke="var(--inv-accent)" stroke-width="0.6" opacity="0.6" />
            </g>
        </template>

        <template v-else-if="theme === 'eleganta'">
            <g fill="none" stroke="var(--inv-accent)">
                <rect x="5" y="5" width="90" height="123" stroke-width="0.5" />
                <rect x="7.5" y="7.5" width="85" height="118" stroke-width="0.25" opacity="0.7" />
                <path d="M50 2 L53 5 L50 8 L47 5 Z M50 125 L53 128 L50 131 L47 128 Z" fill="var(--inv-accent)" />
            </g>
        </template>

        <template v-else-if="theme === 'minimal'">
            <g v-for="branch in ['translate(96 6) rotate(35)', 'translate(4 127) rotate(215)']" :key="branch" :transform="branch" fill="var(--inv-accent)" opacity="0.65">
                <path d="M0 0 Q -6 16 0 34" fill="none" stroke="var(--inv-accent)" stroke-width="0.5" />
                <ellipse v-for="leaf in [[-4, 6, -40], [0, 11, 40], [-6, 15, -35], [-1, 20, 45], [-6, 25, -40], [-1, 30, 35]]" :key="leaf.join()" :cx="leaf[0]" :cy="leaf[1]" rx="1.6" ry="4" :transform="`rotate(${leaf[2]} ${leaf[0]} ${leaf[1]})`" />
            </g>
        </template>

        <template v-else-if="theme === 'botez'">
            <g fill="var(--inv-accent)" opacity="0.28">
                <g v-for="cloud in ['translate(2 8)', 'translate(68 16) scale(0.8)', 'translate(-6 116) scale(1.2)', 'translate(64 120)']" :key="cloud" :transform="cloud">
                    <circle cx="8" cy="8" r="6" /><circle cx="17" cy="5" r="8" /><circle cx="27" cy="9" r="5.5" /><rect x="8" y="8" width="19" height="6.5" rx="3" />
                </g>
            </g>
            <path v-for="star in ['translate(50 10)', 'translate(86 46) scale(0.6)', 'translate(12 62) scale(0.5)', 'translate(90 100) scale(0.7)']" :key="star" :transform="star" d="M0 -4 L1.2 -1.2 L4 0 L1.2 1.2 L0 4 L-1.2 1.2 L-4 0 L-1.2 -1.2 Z" fill="var(--inv-accent)" />
        </template>

        <template v-else>
            <circle v-for="(dot, i) in confetti" :key="i" :cx="dot.cx" :cy="dot.cy" :r="dot.r" :fill="dot.accent ? 'var(--inv-accent)' : 'var(--inv-ink)'" :opacity="dot.accent ? 0.9 : 0.35" />
        </template>
    </svg>
</template>
