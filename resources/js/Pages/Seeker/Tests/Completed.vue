<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, ArrowRight, LayoutDashboard, ClipboardList } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

defineProps({
    testName: { type: String, required: true },
    application: { type: Object, required: true },
    assessments: { type: Array, default: () => [] },
    allCompleted: { type: Boolean, default: false },
    returnUrl: { type: String, default: null },
    returnLabel: { type: String, default: null },
});
</script>

<template>
    <Head :title="`${testName} Selesai`" />
    <SeekerLayout>
        <div class="mx-auto max-w-2xl space-y-6 text-xs">
            <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex items-start gap-4 border-b border-zinc-200 pb-5 dark:border-zinc-800">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-600 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-400">
                        <CheckCircle2 class="h-6 w-6" />
                    </div>
                    <div>
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                            Jawaban Terekam
                        </span>
                        <h1 class="mt-0.5 text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">
                            {{ testName }} Berhasil Diselesaikan
                        </h1>
                        <p class="mt-1 leading-relaxed text-zinc-500">
                            Terima kasih telah menyelesaikan modul ini untuk
                            <template v-if="application.is_internal_assessment">sesi asesmen</template>
                            <template v-else>posisi</template>
                            <strong class="text-zinc-800 dark:text-zinc-200">{{ application.job_title }}</strong>.
                            Hasil pengerjaan Anda telah dikirim ke tim HR untuk evaluasi.
                        </p>
                    </div>
                </div>

                <!-- Remaining / Completed Modules Checklist -->
                <div v-if="assessments.length" class="mt-5 space-y-2.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Progres Rangkaian Assessment</p>
                    <div class="divide-y divide-zinc-200 rounded-md border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
                        <div
                            v-for="item in assessments"
                            :key="item.key"
                            class="flex items-center justify-between gap-3 px-3.5 py-2.5"
                        >
                            <div>
                                <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ item.name }}</p>
                                <p class="text-[11px] text-zinc-500">{{ item.desc }}</p>
                            </div>
                            <span
                                v-if="item.completed"
                                class="inline-flex shrink-0 items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                <CheckCircle2 class="h-3 w-3" /> Selesai
                            </span>
                            <Link
                                v-else
                                :href="item.url"
                                class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md bg-brand px-3 text-[11px] font-medium text-white hover:bg-brand-hover"
                            >
                                <span>Lanjutkan</span>
                                <ArrowRight class="h-3 w-3" />
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-if="allCompleted" class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200">
                    Seluruh {{ assessments.length }} modul psikotes telah Anda selesaikan. Tim rekrutmen / HR akan segera meninjau hasilnya.
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-end gap-2.5 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <Link
                        href="/seeker/dashboard"
                        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-zinc-300 px-4 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900"
                    >
                        <LayoutDashboard class="h-3.5 w-3.5" /> Dashboard
                    </Link>
                    <Link
                        :href="returnUrl || (application.is_internal_assessment ? '/seeker/assessments' : `/seeker/applications/${application.id}`)"
                        class="inline-flex h-9 items-center gap-1.5 rounded-md bg-brand px-4 font-medium text-white hover:bg-brand-hover"
                    >
                        <ClipboardList class="h-3.5 w-3.5" /> {{ returnLabel || (application.is_internal_assessment ? 'Pusat Psikotes' : 'Detail Lamaran') }}
                    </Link>
                </div>
            </div>
        </div>
    </SeekerLayout>
</template>
