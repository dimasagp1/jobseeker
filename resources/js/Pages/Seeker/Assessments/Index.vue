<script setup>
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    Lock,
} from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

defineProps({
    sessions: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Pusat Psikotes" />
    <SeekerLayout>
        <div class="mx-auto max-w-4xl space-y-6 text-xs">
            <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                    Pusat Psikotes (Assessment Center)
                </h1>
                <p class="mt-0.5 text-zinc-500">
                    Selesaikan seluruh modul asesmen yang telah dibuka oleh tim HR dalam kondisi tenang dan koneksi internet stabil.
                </p>
            </div>

            <div v-if="sessions.length" class="space-y-5">
                <section
                    v-for="session in sessions"
                    :key="session.id"
                    class="space-y-4 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-200 pb-4 dark:border-zinc-800">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-[11px] text-zinc-400">#{{ session.code }}</span>
                                <span
                                    v-if="session.is_internal_assessment"
                                    class="rounded border border-brand/30 bg-brand/10 px-2 py-0.5 text-[10px] font-semibold text-brand-fg"
                                >
                                    Psikotes Karyawan Internal
                                </span>
                            </div>
                            <h2 class="mt-1 text-base font-semibold text-zinc-950 dark:text-white">
                                {{ session.title }}
                            </h2>
                            <p class="mt-0.5 text-zinc-500">
                                {{ session.subtitle }} · Dibuka {{ session.created_formatted }}
                            </p>
                        </div>

                        <div class="flex flex-col items-end gap-1.5">
                            <span
                                class="rounded border px-2.5 py-1 text-[11px] font-semibold"
                                :class="session.status === 'test_completed'
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : !session.test_access_enabled
                                        ? 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300'
                                        : session.is_expired
                                            ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300'
                                            : 'border-brand/30 bg-brand/10 text-brand-fg'"
                            >
                                {{
                                    session.status === 'test_completed'
                                        ? 'Seluruh Modul Selesai'
                                        : !session.test_access_enabled
                                            ? 'Akses Dikunci Admin'
                                            : session.is_expired
                                                ? 'Batas Waktu Berakhir'
                                                : `Progres ${session.completed_count}/${session.total_modules} Modul`
                                }}
                            </span>
                            <span
                                v-if="session.test_expires_formatted && session.status !== 'test_completed'"
                                class="inline-flex items-center gap-1 text-[11px] text-zinc-500"
                            >
                                <Clock class="h-3 w-3" />
                                <span>Batas waktu: {{ session.test_expires_formatted }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Notice jika dikunci atau kedaluwarsa -->
                    <div
                        v-if="session.blocked_reason && session.status !== 'test_completed'"
                        class="flex items-start gap-2.5 rounded-md border p-3.5"
                        :class="!session.test_access_enabled
                            ? 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200'
                            : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200'"
                    >
                        <Lock v-if="!session.test_access_enabled" class="mt-0.5 h-4 w-4 shrink-0" />
                        <AlertTriangle v-else class="mt-0.5 h-4 w-4 shrink-0" />
                        <div>
                            <p class="font-semibold">{{ session.blocked_reason }}</p>
                            <p class="mt-0.5 text-[11px] opacity-85">
                                Hubungi tim HR bila Anda memerlukan pembukaan atau perpanjangan akses psikotes.
                            </p>
                        </div>
                    </div>

                    <!-- Catatan HR -->
                    <div
                        v-if="session.notes"
                        class="rounded-md border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-800 dark:bg-zinc-900"
                    >
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">Catatan dari Tim HR</p>
                        <p class="mt-1 whitespace-pre-line leading-relaxed text-zinc-600 dark:text-zinc-300">{{ session.notes }}</p>
                    </div>

                    <!-- Daftar Modul -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div
                            v-for="mod in session.modules"
                            :key="mod.key"
                            class="flex flex-col justify-between gap-3 rounded-lg border border-zinc-200 p-4 dark:border-zinc-800"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ mod.name }}</p>
                                    <span
                                        v-if="mod.completed"
                                        class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                                    >
                                        <CheckCircle2 class="h-3 w-3" /> Selesai
                                    </span>
                                    <span
                                        v-else-if="mod.can_start"
                                        class="rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300"
                                    >
                                        Menunggu · {{ mod.duration }}
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900"
                                    >
                                        <Lock class="h-3 w-3" /> Tertutup
                                    </span>
                                </div>
                                <p class="mt-1 leading-relaxed text-zinc-500">{{ mod.desc }}</p>
                            </div>

                            <Link
                                v-if="mod.can_start"
                                :href="mod.url"
                                class="inline-flex h-8 items-center justify-center gap-1.5 rounded-md bg-brand px-3 font-semibold text-white transition hover:bg-brand-hover"
                            >
                                <span>Mulai Tes</span>
                                <ArrowRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Empty State jika belum ada izin Admin -->
            <div
                v-else
                class="rounded-lg border border-dashed border-zinc-300 bg-white p-10 text-center dark:border-zinc-800 dark:bg-zinc-950"
            >
                <ClipboardCheck class="mx-auto mb-2.5 h-7 w-7 text-zinc-400" />
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Belum Ada Sesi Psikotes Aktif</p>
                <p class="mx-auto mt-1 max-w-md text-zinc-500">
                    Akses psikotes hanya terbuka apabila tim HR telah mengaktifkan undangan asesmen untuk akun Anda.
                </p>
                <Link
                    href="/seeker/dashboard"
                    class="mt-4 inline-flex h-8 items-center rounded-md border border-zinc-200 px-3.5 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-900"
                >
                    Kembali ke Beranda
                </Link>
            </div>
        </div>
    </SeekerLayout>
</template>
