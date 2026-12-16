<script setup lang="ts">
import { computed, ref } from 'vue';

/**
 * Courbes interactives (survol, clavier) des inscriptions par jour.
 * SVG natif : aucune dépendance, couleurs issues des jetons du thème.
 */
const props = defineProps<{
    points: { date: string; users: number; organizations: number }[];
}>();

const W = 720;
const H = 220;
const PAD = { top: 16, right: 12, bottom: 28, left: 32 };
const active = ref<number | null>(null);

const max = computed(() => Math.max(1, ...props.points.flatMap((p) => [p.users, p.organizations])));
const step = computed(() => (W - PAD.left - PAD.right) / Math.max(1, props.points.length - 1));
const x = (i: number) => PAD.left + i * step.value;
const y = (v: number) => PAD.top + (H - PAD.top - PAD.bottom) * (1 - v / max.value);

function path(key: 'users' | 'organizations'): string {
    return props.points.map((p, i) => `${i === 0 ? 'M' : 'L'}${x(i).toFixed(1)},${y(p[key]).toFixed(1)}`).join(' ');
}
function area(key: 'users' | 'organizations'): string {
    if (props.points.length === 0) {
        return '';
    }
    const base = y(0).toFixed(1);

    return `${path(key)} L${x(props.points.length - 1).toFixed(1)},${base} L${x(0).toFixed(1)},${base} Z`;
}
const ticks = computed(() => {
    const m = max.value;
    return [0, Math.round(m / 2), m].filter((v, i, a) => a.indexOf(v) === i);
});
const labelEvery = computed(() => Math.max(1, Math.ceil(props.points.length / 6)));
const total = computed(() => ({
    users: props.points.reduce((s, p) => s + p.users, 0),
    organizations: props.points.reduce((s, p) => s + p.organizations, 0),
}));

function onMove(event: PointerEvent) {
    const svg = event.currentTarget as SVGSVGElement;
    const rect = svg.getBoundingClientRect();
    const px = ((event.clientX - rect.left) / rect.width) * W;
    active.value = Math.min(props.points.length - 1, Math.max(0, Math.round((px - PAD.left) / step.value)));
}
function onKey(event: KeyboardEvent) {
    const last = props.points.length - 1;
    if (event.key === 'ArrowRight') {
        active.value = Math.min(last, (active.value ?? -1) + 1);
    } else if (event.key === 'ArrowLeft') {
        active.value = Math.max(0, (active.value ?? last + 1) - 1);
    }
}
const shortDate = (d: string) =>
    new Date(`${d}T12:00:00`).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short' });
const current = computed(() => (active.value === null ? null : props.points[active.value]));
</script>

<template>
    <div>
        <div class="mb-2 flex flex-wrap items-center gap-x-5 gap-y-1 text-xs">
            <span class="flex items-center gap-2"
                ><span class="h-0.5 w-4 rounded bg-brand" aria-hidden="true" />Utilisateurs ({{ total.users }})</span
            >
            <span class="flex items-center gap-2"
                ><span class="h-0.5 w-4 rounded bg-brand-gold" aria-hidden="true" />Organisations ({{
                    total.organizations
                }})</span
            >
            <span
                v-if="current"
                class="ml-auto font-medium tabular-nums"
                aria-live="polite"
                data-testid="chart-tooltip"
            >
                {{ shortDate(current.date) }} : {{ current.users }} utilisateur(s),
                {{ current.organizations }} organisation(s)
            </span>
        </div>
        <svg
            :viewBox="`0 0 ${W} ${H}`"
            class="h-auto w-full touch-none overflow-visible outline-none focus-visible:ring-2 focus-visible:ring-ring"
            role="img"
            tabindex="0"
            :aria-label="`Inscriptions : ${total.users} utilisateurs et ${total.organizations} organisations sur la période. Flèches gauche et droite pour parcourir les jours.`"
            data-testid="signup-chart"
            @pointermove="onMove"
            @pointerleave="active = null"
            @keydown="onKey"
        >
            <g class="text-border">
                <line
                    v-for="t in ticks"
                    :key="t"
                    :x1="PAD.left"
                    :x2="W - PAD.right"
                    :y1="y(t)"
                    :y2="y(t)"
                    stroke="currentColor"
                    stroke-dasharray="3 4"
                />
            </g>
            <text
                v-for="t in ticks"
                :key="`l${t}`"
                :x="PAD.left - 8"
                :y="y(t) + 4"
                text-anchor="end"
                class="fill-muted-foreground text-[11px]"
            >
                {{ t }}
            </text>
            <path :d="area('users')" class="fill-brand/10" />
            <path :d="path('users')" fill="none" class="stroke-brand" stroke-width="2.25" stroke-linejoin="round" />
            <path
                :d="path('organizations')"
                fill="none"
                class="stroke-brand-gold"
                stroke-width="2.25"
                stroke-linejoin="round"
            />
            <template v-for="(p, i) in points" :key="p.date">
                <text
                    v-if="i % labelEvery === 0 || i === points.length - 1"
                    :x="x(i)"
                    :y="H - 8"
                    text-anchor="middle"
                    class="fill-muted-foreground text-[11px]"
                >
                    {{ shortDate(p.date) }}
                </text>
            </template>
            <g v-if="current && active !== null">
                <line :x1="x(active)" :x2="x(active)" :y1="PAD.top" :y2="H - PAD.bottom" class="stroke-admin/40" />
                <circle
                    :cx="x(active)"
                    :cy="y(current.users)"
                    r="4.5"
                    class="fill-brand stroke-card"
                    stroke-width="2"
                />
                <circle
                    :cx="x(active)"
                    :cy="y(current.organizations)"
                    r="4.5"
                    class="fill-brand-gold stroke-card"
                    stroke-width="2"
                />
            </g>
        </svg>
    </div>
</template>
