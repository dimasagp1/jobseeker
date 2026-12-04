<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, ShieldAlert, Clock, Layers, ArrowUp } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

const props = defineProps({
    application: { type: Object, required: true },
    startUrl: { type: String, required: true },
    backUrl: { type: String, required: true },
});

const practiceAns1 = ref('');
const practiceAns2 = ref('');
</script>

<template>
    <Head title="Petunjuk Tes Kraepelin" />
    <SeekerLayout>
        <div class="mx-auto max-w-3xl space-y-6 text-xs">
            <div class="flex items-center justify-between">
                <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Assessment Center
                </Link>
                <span class="font-mono text-zinc-500">Modul 1 · Kraepelin</span>
            </div>

            <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                    <span class="inline-flex items-center rounded border border-brand/30 bg-brand/10 px-2 py-0.5 text-[11px] font-semibold text-brand-fg">
                        Tes Kecepatan &amp; Ketelitian Kerja
                    </span>
                    <h1 class="mt-2 text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                        Petunjuk Pengerjaan Tes Kraepelin
                    </h1>
                    <p class="mt-1 text-zinc-500">
                        {{ application.is_internal_assessment ? 'Sesi Asesmen:' : 'Posisi dilamar:' }}
                        <span class="font-medium text-zinc-800 dark:text-zinc-200">{{ application.job_title }}</span>
                    </p>
                </div>

                <!-- Key Specs -->
                <div class="mt-5 grid grid-cols-3 gap-3">
                    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                            <Layers class="h-3.5 w-3.5 text-brand-fg" /> Jumlah Kolom
                        </div>
                        <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">50 Kolom</p>
                    </div>
                    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                            <Clock class="h-3.5 w-3.5 text-brand-fg" /> Waktu / Kolom
                        </div>
                        <p class="mt-1 text-base font-semibold tabular-nums text-zinc-950 dark:text-white">30 Detik</p>
                    </div>
                    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-zinc-500">
                            <ArrowUp class="h-3.5 w-3.5 text-brand-fg" /> Arah Pengerjaan
                        </div>
                        <p class="mt-1 text-base font-semibold text-zinc-950 dark:text-white">Bawah ke Atas</p>
                    </div>
                </div>

                <!-- Rules + Visual Demo -->
                <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-5">
                    <div class="space-y-3 md:col-span-3">
                        <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Cara Mengerjakan</h2>
                        <ol class="space-y-2.5 text-zinc-600 dark:text-zinc-300">
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">1</span>
                                <span>Jumlahkan dua angka yang berdekatan dimulai dari <strong>paling bawah ke atas</strong>.</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">2</span>
                                <span>Jika hasil penjumlahan terdiri dari dua digit (contoh: <code class="rounded bg-zinc-100 px-1 py-0.5 font-mono dark:bg-zinc-800">8 + 7 = 15</code>), ketik <strong>digit satuannya saja</strong> (<code class="rounded bg-zinc-100 px-1 py-0.5 font-mono dark:bg-zinc-800">5</code>).</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">3</span>
                                <span>Setelah mengetik satu angka, kursor akan <strong>otomatis berpindah ke kotak di atasnya</strong>. Tekan <kbd class="rounded border border-zinc-300 px-1 py-0.5 font-mono text-[10px] dark:border-zinc-700">Backspace</kbd> untuk kembali ke bawah.</span>
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-brand/10 font-mono text-[11px] font-bold text-brand-fg">4</span>
                                <span>Setiap 30 detik kolom aktif otomatis berpindah ke kanan. Tidak perlu menyelesaikan satu kolom penuh—utamakan <strong>kecepatan stabil dan ketelitian</strong>.</span>
                            </li>
                        </ol>
                    </div>

                    <!-- Interactive Mini Practice -->
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-900 md:col-span-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Simulasi Singkat</p>
                        <p class="mt-0.5 text-[11px] text-zinc-500">Coba isi dari bawah ke atas:</p>

                        <div class="mt-3 flex flex-col items-center gap-1.5 font-mono">
                            <span class="text-base font-bold text-zinc-900 dark:text-zinc-100">9</span>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="practiceAns2"
                                    maxlength="1"
                                    inputmode="numeric"
                                    placeholder="?"
                                    class="h-8 w-11 rounded border border-zinc-300 bg-white text-center text-sm font-bold text-brand-fg focus:border-brand focus:outline-none dark:border-zinc-700 dark:bg-zinc-950"
                                />
                                <span class="text-[11px] text-zinc-500">
                                    {{ practiceAns2 === '' ? '7 + 9 = 16 → 6' : practiceAns2 === '6' ? 'Benar' : 'Harusnya 6' }}
                                </span>
                            </div>
                            <span class="text-base font-bold text-zinc-900 dark:text-zinc-100">7</span>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="practiceAns1"
                                    maxlength="1"
                                    inputmode="numeric"
                                    placeholder="?"
                                    class="h-8 w-11 rounded border border-zinc-300 bg-white text-center text-sm font-bold text-brand-fg focus:border-brand focus:outline-none dark:border-zinc-700 dark:bg-zinc-950"
                                />
                                <span class="text-[11px] text-zinc-500">
                                    {{ practiceAns1 === '' ? '5 + 7 = 12 → 2' : practiceAns1 === '2' ? 'Benar' : 'Harusnya 2' }}
                                </span>
                            </div>
                            <span class="text-base font-bold text-zinc-900 dark:text-zinc-100">5</span>
                        </div>
                    </div>
                </div>

                <!-- Anti-Cheat Notice -->
                <div class="mt-6 flex items-start gap-2.5 rounded-md border border-amber-200 bg-amber-50 p-3.5 text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
                    <ShieldAlert class="mt-0.5 h-4 w-4 shrink-0" />
                    <div class="space-y-0.5">
                        <p class="font-semibold">Perhatian Sistem Pengawasan</p>
                        <p class="leading-relaxed opacity-90">
                            Jangan berpindah tab browser atau menutup jendela selama tes berlangsung. Sistem akan mencatat peringatan otomatis; jika terjadi 3 kali perpindahan layar, tes akan dikirim otomatis.
                        </p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                    <Link :href="backUrl" class="inline-flex h-9 items-center rounded-md border border-zinc-300 px-4 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900">
                        Nanti Saja
                    </Link>
                    <Link :href="startUrl" class="inline-flex h-9 items-center gap-2 rounded-md bg-brand px-5 font-medium text-white transition hover:bg-brand-hover">
                        <span>Mulai Tes Kraepelin</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </div>
    </SeekerLayout>
</template>
