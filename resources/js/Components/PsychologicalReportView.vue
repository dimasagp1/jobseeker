<script setup>
import { ref, computed } from 'vue';
import { Printer, Download, ExternalLink, CheckCircle2, Clock } from 'lucide-vue-next';

const props = defineProps({
    psychological: { type: Object, required: true },
    candidate: { type: Object, required: true },
    job: { type: Object, required: true },
    requiredTests: { type: Array, default: () => ['kraepelin', 'disc', 'msdt', 'papi'] },
});

const subTab = ref('summary');

const kra = computed(() => props.psychological?.kraepelin || null);
const disc = computed(() => props.psychological?.disc || null);
const msdt = computed(() => props.psychological?.msdt || null);
const papi = computed(() => props.psychological?.papi || null);

const activeModules = computed(() =>
    [
        { key: 'kraepelin', label: 'Kraepelin', done: !!kra.value },
        { key: 'disc', label: 'DISC', done: !!disc.value },
        { key: 'msdt', label: 'MSDT', done: !!msdt.value },
        { key: 'papi', label: 'PAPI', done: !!papi.value },
    ].filter((m) => props.requiredTests.includes(m.key) || m.done)
);

const completedCount = computed(() => activeModules.value.filter((m) => m.done).length);
const targetCount = computed(() => activeModules.value.length || 4);

const kraChartMeta = computed(() => {
    const arr = kra.value?.results_chart || [];
    if (!arr.length) return null;
    const maxVal = Math.max(20, ...arr);
    const width = 560;
    const height = 160;
    const padL = 32;
    const padR = 14;
    const padT = 14;
    const padB = 24;
    const plotW = width - padL - padR;
    const plotH = height - padT - padB;

    const coords = arr.map((v, i) => {
        const x = padL + (i / Math.max(1, arr.length - 1)) * plotW;
        const y = padT + plotH - (v / maxVal) * plotH;
        return { x: Math.round(x * 10) / 10, y: Math.round(y * 10) / 10, val: v, col: i + 1 };
    });

    const line = coords.map((p) => `${p.x},${p.y}`).join(' ');
    const area = `${padL},${padT + plotH} ${line} ${coords[coords.length - 1].x},${padT + plotH}`;
    const meanY = padT + plotH - ((kra.value?.panker || 0) / maxVal) * plotH;

    return { width, height, padL, padR, padT, padB, plotW, plotH, maxVal, coords, line, area, meanY };
});

const maxPhaseAvg = computed(() => {
    const phases = kra.value?.phases || [];
    return Math.max(10, ...phases.map((p) => p.avg));
});

function toneBadge(tone) {
    if (tone === 'good') return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (tone === 'low') return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300';
    return 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300';
}

function toneBar(tone) {
    if (tone === 'good') return 'bg-emerald-600 dark:bg-emerald-500';
    if (tone === 'low') return 'bg-rose-600 dark:bg-rose-500';
    return 'bg-amber-500';
}

function printReport() {
    window.print();
}
</script>

<template>
    <div class="space-y-5">
        <!-- Interactive Screen View -->
        <div class="space-y-5 print:hidden">
            <!-- Header & Action Controls -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-zinc-200 bg-zinc-50/70 p-3.5 dark:border-zinc-800 dark:bg-zinc-900/50">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">
                        Kelengkapan Asesmen: <strong class="text-brand-fg tabular-nums">{{ completedCount }}/{{ targetCount }}</strong>
                    </span>
                    <span class="text-zinc-300 dark:text-zinc-700">|</span>
                    <div class="flex flex-wrap gap-1">
                        <span
                            v-for="item in activeModules"
                            :key="item.key"
                            class="inline-flex items-center gap-1 rounded border px-2 py-0.5 text-[11px] font-medium"
                            :class="
                                item.done
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : 'border-zinc-200 bg-white text-zinc-400 dark:border-zinc-800 dark:bg-zinc-950'
                            "
                        >
                            <CheckCircle2 v-if="item.done" class="h-3 w-3" />
                            <Clock v-else class="h-3 w-3" />
                            {{ item.label }}
                        </span>
                    </div>
                </div>

                <div v-if="completedCount > 0" class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="printReport"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <Printer class="h-3.5 w-3.5" />
                        <span>Cetak</span>
                    </button>
                    <a
                        :href="psychological.all_preview_url"
                        target="_blank"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-2.5 text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <ExternalLink class="h-3.5 w-3.5" />
                        <span>Preview PDF</span>
                    </a>
                    <a
                        :href="psychological.all_pdf_url"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 text-xs font-medium text-white transition hover:bg-brand-hover"
                    >
                        <Download class="h-3.5 w-3.5" />
                        <span>Unduh PDF Lengkap</span>
                    </a>
                </div>
            </div>

            <!-- Sub-Navigation -->
            <div class="flex gap-1 overflow-x-auto border-b border-zinc-200 pb-2.5 dark:border-zinc-800">
                <button
                    v-for="t in [
                        { id: 'summary', label: 'Ringkasan 4 Tes' },
                        { id: 'kraepelin', label: 'Kraepelin' },
                        { id: 'disc', label: 'DISC' },
                        { id: 'msdt', label: 'MSDT' },
                        { id: 'papi', label: 'PAPI Kostick' },
                    ]"
                    :key="t.id"
                    type="button"
                    @click="subTab = t.id"
                    class="shrink-0 rounded-md px-3 py-1.5 text-xs font-medium transition"
                    :class="
                        subTab === t.id
                            ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-950'
                            : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'
                    "
                >
                    {{ t.label }}
                </button>
            </div>

            <!-- TAB: SUMMARY (ALL 4 AT A GLANCE) -->
            <div v-if="subTab === 'summary'" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <!-- Kraepelin Card -->
                <div class="flex flex-col justify-between rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">1. Tes Kraepelin</span>
                            <span v-if="kra" class="rounded border px-2 py-0.5 text-[11px] font-semibold" :class="toneBadge(kra.verdict.tone)">
                                {{ kra.verdict.label }}
                            </span>
                            <span v-else class="text-[11px] text-zinc-400">Belum selesai</span>
                        </div>
                        <template v-if="kra">
                            <p class="text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ kra.summary }}</p>
                            <div class="grid grid-cols-4 gap-2 pt-1 text-center">
                                <div class="rounded border border-zinc-200 p-2 dark:border-zinc-800">
                                    <p class="text-[10px] text-zinc-500">Panker</p>
                                    <p class="font-semibold tabular-nums">{{ kra.panker }}</p>
                                </div>
                                <div class="rounded border border-zinc-200 p-2 dark:border-zinc-800">
                                    <p class="text-[10px] text-zinc-500">Akurasi</p>
                                    <p class="font-semibold tabular-nums">{{ kra.accuracy }}%</p>
                                </div>
                                <div class="rounded border border-zinc-200 p-2 dark:border-zinc-800">
                                    <p class="text-[10px] text-zinc-500">Janker</p>
                                    <p class="font-semibold tabular-nums">{{ kra.janker }}</p>
                                </div>
                                <div class="rounded border border-zinc-200 p-2 dark:border-zinc-800">
                                    <p class="text-[10px] text-zinc-500">Ganker</p>
                                    <p class="font-semibold tabular-nums">{{ kra.ganker >= 0 ? '+' : '' }}{{ kra.ganker }}</p>
                                </div>
                            </div>
                        </template>
                        <p v-else class="py-4 text-xs text-zinc-400">Kandidat belum menyelesaikan modul Kraepelin.</p>
                    </div>
                    <button v-if="kra" type="button" @click="subTab = 'kraepelin'" class="mt-3 text-left text-xs font-medium text-brand-fg hover:underline">
                        Lihat grafik 50 kolom & detail →
                    </button>
                </div>

                <!-- DISC Card -->
                <div class="flex flex-col justify-between rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">2. Profil Perilaku DISC</span>
                            <span v-if="disc" class="rounded border border-brand/30 bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">
                                Tipe {{ disc.combo }}
                            </span>
                            <span v-else class="text-[11px] text-zinc-400">Belum selesai</span>
                        </div>
                        <template v-if="disc">
                            <div>
                                <p class="text-sm font-semibold text-zinc-950 dark:text-white">{{ disc.title }}</p>
                                <p class="mt-1 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ disc.description }}</p>
                            </div>
                            <div class="grid grid-cols-4 gap-2 pt-1">
                                <div v-for="f in disc.factors" :key="f.code" class="space-y-1">
                                    <div class="flex justify-between text-[11px]">
                                        <span class="font-semibold">{{ f.code }}</span>
                                        <span class="tabular-nums text-zinc-500">{{ f.score }}</span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                        <div class="h-full rounded-full" :style="{ width: f.pct + '%', backgroundColor: f.color }" />
                                    </div>
                                </div>
                            </div>
                        </template>
                        <p v-else class="py-4 text-xs text-zinc-400">Kandidat belum menyelesaikan modul DISC.</p>
                    </div>
                    <button v-if="disc" type="button" @click="subTab = 'disc'" class="mt-3 text-left text-xs font-medium text-brand-fg hover:underline">
                        Lihat gaya kerja & komunikasi →
                    </button>
                </div>

                <!-- MSDT Card -->
                <div class="flex flex-col justify-between rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">3. Kepemimpinan MSDT</span>
                            <span v-if="msdt" class="rounded border px-2 py-0.5 text-[11px] font-semibold" :class="toneBadge(msdt.tone)">
                                {{ msdt.style }}
                            </span>
                            <span v-else class="text-[11px] text-zinc-400">Belum selesai</span>
                        </div>
                        <template v-if="msdt">
                            <div>
                                <p class="text-sm font-semibold text-zinc-950 dark:text-white">{{ msdt.title }}</p>
                                <p class="mt-1 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ msdt.description }}</p>
                            </div>
                            <div class="grid grid-cols-3 gap-2 pt-1 text-center">
                                <div v-for="d in msdt.dimensions" :key="d.code" class="rounded border border-zinc-200 p-2 dark:border-zinc-800">
                                    <p class="text-[10px] text-zinc-500">{{ d.code }}</p>
                                    <p class="font-semibold tabular-nums">{{ d.score }}</p>
                                </div>
                            </div>
                        </template>
                        <p v-else class="py-4 text-xs text-zinc-400">Kandidat belum menyelesaikan modul MSDT.</p>
                    </div>
                    <button v-if="msdt" type="button" @click="subTab = 'msdt'" class="mt-3 text-left text-xs font-medium text-brand-fg hover:underline">
                        Lihat analisis 3 dimensi →
                    </button>
                </div>

                <!-- PAPI Card -->
                <div class="flex flex-col justify-between rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">4. PAPI Kostick (20 Dimensi)</span>
                            <span v-if="papi" class="rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300">
                                Selesai
                            </span>
                            <span v-else class="text-[11px] text-zinc-400">Belum selesai</span>
                        </div>
                        <template v-if="papi">
                            <p class="text-[11px] font-medium text-zinc-500">4 Dimensi Paling Menonjol:</p>
                            <div class="space-y-1.5">
                                <div v-for="top in papi.top_strengths" :key="top.code" class="flex items-center justify-between text-xs">
                                    <span class="truncate text-zinc-700 dark:text-zinc-300">
                                        <strong class="font-mono text-brand-fg">{{ top.code }}</strong> · {{ top.name }}
                                    </span>
                                    <span class="font-semibold tabular-nums">{{ top.score }}/9</span>
                                </div>
                            </div>
                        </template>
                        <p v-else class="py-4 text-xs text-zinc-400">Kandidat belum menyelesaikan modul PAPI Kostick.</p>
                    </div>
                    <button v-if="papi" type="button" @click="subTab = 'papi'" class="mt-3 text-left text-xs font-medium text-brand-fg hover:underline">
                        Lihat profil lengkap 20 dimensi →
                    </button>
                </div>
            </div>

            <!-- TAB: KRAEPELIN DETAIL -->
            <div v-else-if="subTab === 'kraepelin'" class="space-y-5">
                <template v-if="kra">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-4" :class="toneBadge(kra.verdict.tone)">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider opacity-80">Rekomendasi Kraepelin</p>
                            <p class="text-base font-bold">{{ kra.verdict.label }}</p>
                            <p class="mt-0.5 text-xs opacity-90">{{ kra.verdict.note }}</p>
                        </div>
                        <div class="flex gap-1.5">
                            <a :href="kra.preview_url" target="_blank" class="rounded-md border border-current/30 bg-white/70 px-2.5 py-1.5 text-xs font-semibold text-zinc-900">Preview PDF</a>
                            <a :href="kra.pdf_url" class="rounded-md bg-zinc-900 px-3 py-1.5 text-xs font-semibold text-white">Unduh PDF</a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div v-for="m in kra.metrics" :key="m.code" class="space-y-2 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="font-mono text-[11px] font-semibold text-zinc-400">{{ m.code }}</span>
                                    <p class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">{{ m.name }}</p>
                                </div>
                                <span class="rounded border px-2 py-0.5 text-[11px] font-semibold" :class="toneBadge(m.tone)">{{ m.label }}</span>
                            </div>
                            <p class="text-lg font-bold tabular-nums text-zinc-950 dark:text-white">{{ m.value }}</p>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full" :class="toneBar(m.tone)" :style="{ width: m.pct + '%' }" />
                            </div>
                            <p class="text-[11px] text-zinc-500">{{ m.desc }}</p>
                        </div>
                    </div>

                    <!-- 50-Column SVG Line & Area Chart -->
                    <div v-if="kraChartMeta" class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">Grafik Kurva Kerja (50 Kolom)</p>
                                <p class="text-[11px] text-zinc-500">Garis putus-putus menunjukkan rata-rata kecepatan ({{ kra.panker }} baris/kolom)</p>
                            </div>
                            <span class="text-[11px] tabular-nums text-zinc-500">Benar: {{ kra.total_correct }} · Salah: {{ kra.total_errors }} · Terlewat: {{ kra.total_skipped }}</span>
                        </div>
                        <svg :viewBox="`0 0 ${kraChartMeta.width} ${kraChartMeta.height}`" class="h-44 w-full">
                            <!-- Grid Lines -->
                            <line v-for="step in [0, 0.25, 0.5, 0.75, 1]" :key="step" :x1="kraChartMeta.padL" :x2="kraChartMeta.width - kraChartMeta.padR" :y1="kraChartMeta.padT + kraChartMeta.plotH * step" :y2="kraChartMeta.padT + kraChartMeta.plotH * step" stroke="currentColor" stroke-opacity="0.1" stroke-width="1" />
                            <!-- Area -->
                            <polygon :points="kraChartMeta.area" fill="rgb(var(--brand-rgb))" fill-opacity="0.12" />
                            <!-- Mean Line -->
                            <line :x1="kraChartMeta.padL" :x2="kraChartMeta.width - kraChartMeta.padR" :y1="kraChartMeta.meanY" :y2="kraChartMeta.meanY" stroke="#f59e0b" stroke-width="1.2" stroke-dasharray="4 3" />
                            <!-- Main Performance Polyline -->
                            <polyline fill="none" stroke="rgb(var(--brand-rgb))" stroke-width="2" :points="kraChartMeta.line" />
                            <!-- Y Axis Labels -->
                            <text :x="kraChartMeta.padL - 6" :y="kraChartMeta.padT + 4" text-anchor="end" font-size="10" fill="currentColor" opacity="0.5">{{ kraChartMeta.maxVal }}</text>
                            <text :x="kraChartMeta.padL - 6" :y="kraChartMeta.padT + kraChartMeta.plotH" text-anchor="end" font-size="10" fill="currentColor" opacity="0.5">0</text>
                            <!-- X Axis Labels -->
                            <text :x="kraChartMeta.padL" :y="kraChartMeta.height - 6" font-size="10" fill="currentColor" opacity="0.5">Kolom 1</text>
                            <text :x="kraChartMeta.padL + kraChartMeta.plotW / 2" :y="kraChartMeta.height - 6" text-anchor="middle" font-size="10" fill="currentColor" opacity="0.5">Kolom 25</text>
                            <text :x="kraChartMeta.width - kraChartMeta.padR" :y="kraChartMeta.height - 6" text-anchor="end" font-size="10" fill="currentColor" opacity="0.5">Kolom {{ kraChartMeta.coords.length }}</text>
                        </svg>

                        <!-- 5-Phase Summary Bars -->
                        <div class="mt-4 grid grid-cols-5 gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                            <div v-for="ph in kra.phases" :key="ph.label" class="space-y-1 text-center">
                                <p class="text-[11px] font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ ph.avg }}</p>
                                <div class="mx-auto flex h-12 w-7 items-end overflow-hidden rounded bg-zinc-100 dark:bg-zinc-800">
                                    <div class="w-full rounded-t bg-brand" :style="{ height: Math.max(8, Math.round((ph.avg / maxPhaseAvg) * 100)) + '%' }" />
                                </div>
                                <p class="text-[10px] text-zinc-500">{{ ph.label }}</p>
                            </div>
                        </div>
                    </div>
                </template>
                <p v-else class="py-10 text-center text-zinc-500">Kandidat belum menyelesaikan Tes Kraepelin.</p>
            </div>

            <!-- TAB: DISC DETAIL -->
            <div v-else-if="subTab === 'disc'" class="space-y-5">
                <template v-if="disc">
                    <div class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <span class="rounded border border-brand/30 bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">
                                    Profil Dominan {{ disc.combo }}
                                </span>
                                <h3 class="mt-2 text-lg font-bold text-zinc-950 dark:text-white">{{ disc.title }}</h3>
                                <p class="mt-1 max-w-2xl text-xs leading-relaxed text-zinc-600 dark:text-zinc-300">{{ disc.description }}</p>
                            </div>
                            <div class="flex gap-1.5">
                                <a :href="disc.preview_url" target="_blank" class="rounded-md border border-zinc-200 px-2.5 py-1.5 text-xs font-medium dark:border-zinc-700">Preview PDF</a>
                                <a :href="disc.pdf_url" class="rounded-md bg-brand px-3 py-1.5 text-xs font-medium text-white">Unduh PDF</a>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-800 sm:grid-cols-2">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Gaya Kerja</p>
                                <p class="mt-1 text-xs leading-relaxed text-zinc-700 dark:text-zinc-300">{{ disc.work_style }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">Gaya Komunikasi</p>
                                <p class="mt-1 text-xs leading-relaxed text-zinc-700 dark:text-zinc-300">{{ disc.communication }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div v-for="f in disc.factors" :key="f.code" class="space-y-2 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 items-center justify-center rounded text-xs font-bold text-white" :style="{ backgroundColor: f.color }">{{ f.code }}</span>
                                    <div>
                                        <p class="text-xs font-semibold text-zinc-900 dark:text-zinc-100">{{ f.name }}</p>
                                        <p class="text-[11px] text-zinc-500">{{ f.label }}</p>
                                    </div>
                                </div>
                                <span class="text-base font-bold tabular-nums">{{ f.score }}</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full" :style="{ width: f.pct + '%', backgroundColor: f.color }" />
                            </div>
                            <p class="text-[11px] text-zinc-500">{{ f.desc }}</p>
                        </div>
                    </div>
                </template>
                <p v-else class="py-10 text-center text-zinc-500">Kandidat belum menyelesaikan Tes DISC.</p>
            </div>

            <!-- TAB: MSDT DETAIL -->
            <div v-else-if="subTab === 'msdt'" class="space-y-5">
                <template v-if="msdt">
                    <div class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <span class="rounded border px-2 py-0.5 text-[11px] font-semibold" :class="toneBadge(msdt.tone)">
                                    Gaya Kepemimpinan MSDT
                                </span>
                                <h3 class="mt-2 text-lg font-bold text-zinc-950 dark:text-white">{{ msdt.title }}</h3>
                                <p class="mt-1 max-w-2xl text-xs leading-relaxed text-zinc-600 dark:text-zinc-300">{{ msdt.description }}</p>
                                <p class="mt-2 text-xs font-medium text-brand-fg">Catatan Penempatan: {{ msdt.recommendation }}</p>
                            </div>
                            <div class="flex gap-1.5">
                                <a :href="msdt.preview_url" target="_blank" class="rounded-md border border-zinc-200 px-2.5 py-1.5 text-xs font-medium dark:border-zinc-700">Preview PDF</a>
                                <a :href="msdt.pdf_url" class="rounded-md bg-brand px-3 py-1.5 text-xs font-medium text-white">Unduh PDF</a>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div v-for="d in msdt.dimensions" :key="d.code" class="space-y-2 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="font-mono text-xs font-bold text-brand-fg">{{ d.code }}</span>
                                    <span class="ml-1.5 text-xs font-semibold text-zinc-900 dark:text-zinc-100">{{ d.name }} ({{ d.label }})</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold tabular-nums">{{ d.score }} / 4.0</span>
                                    <span class="rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium dark:border-zinc-800 dark:bg-zinc-900">{{ d.level }}</span>
                                </div>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                <div class="h-full rounded-full bg-brand" :style="{ width: d.pct + '%' }" />
                            </div>
                            <p class="text-[11px] text-zinc-500">{{ d.desc }}</p>
                        </div>
                    </div>
                </template>
                <p v-else class="py-10 text-center text-zinc-500">Kandidat belum menyelesaikan Tes MSDT.</p>
            </div>

            <!-- TAB: PAPI KOSTICK DETAIL -->
            <div v-else-if="subTab === 'papi'" class="space-y-5">
                <template v-if="papi">
                    <div class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <div class="max-w-2xl">
                            <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Profil 20 Dimensi Peran & Kebutuhan (PAPI Kostick)</h3>
                            <p class="mt-1 text-xs leading-relaxed text-zinc-600 dark:text-zinc-400">{{ papi.interpretation }}</p>
                        </div>
                        <div class="flex gap-1.5">
                            <a :href="papi.preview_url" target="_blank" class="rounded-md border border-zinc-200 px-2.5 py-1.5 text-xs font-medium dark:border-zinc-700">Preview PDF</a>
                            <a :href="papi.pdf_url" class="rounded-md bg-brand px-3 py-1.5 text-xs font-medium text-white">Unduh PDF</a>
                        </div>
                    </div>

                    <!-- Grouped by 7 Psychological Clusters -->
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div
                            v-for="(clusterItems, clusterName) in papi.grouped"
                            :key="clusterName"
                            class="rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950"
                        >
                            <h4 class="mb-3 border-b border-zinc-100 pb-2 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:border-zinc-800">
                                {{ clusterName }}
                            </h4>
                            <div class="space-y-3">
                                <div v-for="item in clusterItems" :key="item.code" class="space-y-1">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="truncate">
                                            <strong class="font-mono text-brand-fg">{{ item.code }}</strong>
                                            <span class="ml-1 font-medium text-zinc-900 dark:text-zinc-100">{{ item.name }}</span>
                                        </span>
                                        <span class="shrink-0 font-semibold tabular-nums">{{ item.score }}/9</span>
                                    </div>
                                    <!-- 9-Segment Scale Bar -->
                                    <div class="grid grid-cols-9 gap-1">
                                        <span
                                            v-for="n in 9"
                                            :key="n"
                                            class="h-1.5 rounded-sm"
                                            :class="n <= item.score ? 'bg-brand' : 'bg-zinc-100 dark:bg-zinc-800'"
                                        />
                                    </div>
                                    <p class="text-[11px] text-zinc-500">{{ item.desc }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
                <p v-else class="py-10 text-center text-zinc-500">Kandidat belum menyelesaikan Tes PAPI Kostick.</p>
            </div>
        </div>

        <!-- DEDICATED PRINT SHEET (Visible ONLY on window.print() — Clean A4 White Editorial Report!) -->
        <div class="hidden space-y-6 bg-white text-zinc-900 print:block">
            <div class="flex items-start justify-between border-b-2 border-zinc-900 pb-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-zinc-500">Laporan Hasil Psikotes</p>
                    <h1 class="text-xl font-bold text-zinc-950">{{ candidate.name }}</h1>
                    <p class="text-xs text-zinc-600">{{ candidate.email }} · Posisi: {{ job.title }}</p>
                </div>
                <div class="text-right text-xs text-zinc-500">
                    <p class="font-semibold text-zinc-900">DOKUMEN RAHASIA HR</p>
                    <p>Kelengkapan: {{ completedCount }}/4 Modul</p>
                </div>
            </div>

            <div v-if="kra" class="break-inside-avoid space-y-2 border-b border-zinc-200 pb-4">
                <h2 class="text-sm font-bold uppercase tracking-wide">1. Tes Kraepelin — {{ kra.verdict.label }}</h2>
                <p class="text-xs leading-relaxed text-zinc-700">{{ kra.summary }}</p>
                <div class="grid grid-cols-4 gap-2 text-xs">
                    <div v-for="m in kra.metrics" :key="m.code" class="rounded border border-zinc-300 p-2">
                        <p class="text-[10px] font-semibold text-zinc-500">{{ m.code }} ({{ m.name }})</p>
                        <p class="font-bold">{{ m.value }}</p>
                        <p class="text-[10px] text-zinc-600">{{ m.label }}</p>
                    </div>
                </div>
            </div>

            <div v-if="disc" class="break-inside-avoid space-y-2 border-b border-zinc-200 pb-4">
                <h2 class="text-sm font-bold uppercase tracking-wide">2. Tes DISC — {{ disc.title }} ({{ disc.combo }})</h2>
                <p class="text-xs leading-relaxed text-zinc-700">{{ disc.description }}</p>
                <div class="grid grid-cols-4 gap-2 text-xs">
                    <div v-for="f in disc.factors" :key="f.code" class="rounded border border-zinc-300 p-2">
                        <p class="font-bold">{{ f.code }} · {{ f.name }}: {{ f.score }}</p>
                        <p class="text-[10px] text-zinc-600">{{ f.label }}</p>
                    </div>
                </div>
            </div>

            <div v-if="msdt" class="break-inside-avoid space-y-2 border-b border-zinc-200 pb-4">
                <h2 class="text-sm font-bold uppercase tracking-wide">3. Tes MSDT — {{ msdt.title }}</h2>
                <p class="text-xs leading-relaxed text-zinc-700">{{ msdt.description }}</p>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <div v-for="d in msdt.dimensions" :key="d.code" class="rounded border border-zinc-300 p-2">
                        <p class="font-bold">{{ d.code }} ({{ d.label }}): {{ d.score }}/4.0</p>
                        <p class="text-[10px] text-zinc-600">Kategori: {{ d.level }}</p>
                    </div>
                </div>
            </div>

            <div v-if="papi" class="break-inside-avoid space-y-2">
                <h2 class="text-sm font-bold uppercase tracking-wide">4. PAPI Kostick (20 Dimensi)</h2>
                <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-[11px]">
                    <div v-for="item in papi.items" :key="item.code" class="flex justify-between border-b border-zinc-200 py-0.5">
                        <span><strong>{{ item.code }}</strong> — {{ item.name }}</span>
                        <span class="font-bold tabular-nums">{{ item.score }}/9 ({{ item.level }})</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
