<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Clock, ListChecks, CheckSquare } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

defineProps({
    testType: { type: String, required: true }, // disc | msdt | papi
    moduleLabel: { type: String, required: true },
    title: { type: String, required: true },
    subtitle: { type: String, required: true },
    durationLabel: { type: String, required: true },
    questionCountLabel: { type: String, required: true },
    formatLabel: { type: String, required: true },
    rules: { type: Array, required: true },
    application: { type: Object, required: true },
    startUrl: { type: String, required: true },
    backUrl: { type: String, required: true },
});
</script>

<template>
    <Head :title="title" />
    <SeekerLayout>
        <div class="mx-auto max-w-3xl space-y-6 text-xs">
            <div class="flex items-center justify-between">
                <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Assessment Center
                </Link>
                <span class="font-mono text-zinc-500">{{ moduleLabel }}</span>
            </div>

            <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                    <span class="inline-flex items-center rounded border border-brand/30 bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">
                        {{ subtitle }}
                    </span>
                    <h1 class="mt-2 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ title }}</h1>
                    <p class="mt-1 text-zinc-500">
                        {{ application.is_internal_assessment ? 'Sesi Asesmen:' : 'Posisi dilamar:' }}
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ application.job_title }}</span>
                    </p>
                </div>

                <!-- Specs -->
                <div class="mt-5 grid grid-cols-3 gap-3">
                    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                            <Clock class="h-3.5 w-3.5 text-brand-fg" /> Durasi
                        </div>
                        <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">{{ durationLabel }}</p>
                    </div>
                    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                            <ListChecks class="h-3.5 w-3.5 text-brand-fg" /> Jumlah Soal
                        </div>
                        <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">{{ questionCountLabel }}</p>
                    </div>
                    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                            <CheckSquare class="h-3.5 w-3.5 text-brand-fg" /> Format
                        </div>
                        <p class="mt-1 text-base font-semibold text-zinc-950 dark:text-white">{{ formatLabel }}</p>
                    </div>
                </div>

                <!-- Instructions -->
                <div class="mt-6 space-y-3">
                    <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Petunjuk Pengerjaan</h2>
                    <ol class="space-y-2.5 text-zinc-600 dark:text-zinc-300">
                        <li v-for="(rule, idx) in rules" :key="idx" class="flex gap-2.5">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">
                                {{ idx + 1 }}
                            </span>
                            <span class="leading-relaxed">{{ rule }}</span>
                        </li>
                    </ol>
                </div>

                <!-- DISC Visual Example -->
                <div v-if="testType === 'disc'" class="mt-6 rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Contoh Pengisian D.I.S.C.</p>
                    <div class="mt-3 overflow-hidden rounded-md border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-semibold text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900">
                                <tr>
                                    <th class="w-14 px-3 py-2 text-center">P (Paling)</th>
                                    <th class="w-14 px-3 py-2 text-center">K (Kurang)</th>
                                    <th class="px-3 py-2">Pernyataan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                                <tr>
                                    <td class="px-3 py-2 text-center"><span class="inline-block h-3.5 w-3.5 rounded-full border-4 border-brand bg-white dark:bg-zinc-950" /></td>
                                    <td class="px-3 py-2 text-center"><span class="inline-block h-3.5 w-3.5 rounded-full border border-zinc-300 dark:border-zinc-700" /></td>
                                    <td class="px-3 py-2">Mudah bergaul dan antusias dalam tim</td>
                                </tr>
                                <tr>
                                    <td class="px-3 py-2 text-center"><span class="inline-block h-3.5 w-3.5 rounded-full border border-zinc-300 dark:border-zinc-700" /></td>
                                    <td class="px-3 py-2 text-center"><span class="inline-block h-3.5 w-3.5 rounded-full border border-zinc-300 dark:border-zinc-700" /></td>
                                    <td class="px-3 py-2">Teliti terhadap aturan dan prosedur kerja</td>
                                </tr>
                                <tr>
                                    <td class="px-3 py-2 text-center"><span class="inline-block h-3.5 w-3.5 rounded-full border border-zinc-300 dark:border-zinc-700" /></td>
                                    <td class="px-3 py-2 text-center"><span class="inline-block h-3.5 w-3.5 rounded-full border-4 border-rose-500 bg-white dark:bg-zinc-950" /></td>
                                    <td class="px-3 py-2">Cenderung ragu mengambil keputusan cepat</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-[11px] text-zinc-500">Setiap nomor wajib memiliki tepat 1 pilihan P dan 1 pilihan K pada pernyataan yang berbeda.</p>
                </div>

                <!-- Binary Choice Visual Example (MSDT / PAPI) -->
                <div v-else class="mt-6 rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Catatan Penting</p>
                    <p class="mt-1 leading-relaxed text-zinc-600 dark:text-zinc-300">
                        Tidak ada jawaban benar atau salah. Jawaban Anda akan tersimpan otomatis ke server secara berkala saat mengerjakan. Pastikan seluruh nomor terisi sebelum waktu berakhir.
                    </p>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                    <Link :href="backUrl" class="inline-flex h-9 items-center rounded-md border border-zinc-300 px-4 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900">
                        Kembali
                    </Link>
                    <Link :href="startUrl" class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-5 font-medium text-white transition hover:bg-brand-hover">
                        <span>Mulai Pengerjaan</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </div>
    </SeekerLayout>
</template>
