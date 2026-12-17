<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Bookmark, Check, AlertCircle, Share2 } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';
import { useClipboard } from '@/composables/useClipboard';
import { useListReturnUrl } from '@/composables/useListFilterMemory';

const props = defineProps({
    job: { type: Object, required: true },
    isProfileComplete: { type: Boolean, default: false },
    profileStatus: { type: Object, required: true },
    hasApplied: { type: Boolean, default: false },
    isAcceptedSomewhere: { type: Boolean, default: false },
    hasActiveApplication: { type: Boolean, default: false },
    isSaved: { type: Boolean, default: false },
});

const shareUrl = computed(() => props.job.share_url || (typeof window !== 'undefined' ? window.location.href : ''));
const backUrl = useListReturnUrl('/seeker/jobs');
const { copied, copyFailed, copy } = useClipboard();

function copyShareLink() {
    copy(shareUrl.value);
}

function toggleSave() {
    if (props.isSaved) {
        router.delete(`/seeker/jobs/${props.job.id}/unsave`, { preserveScroll: true });
    } else {
        router.post(`/seeker/jobs/${props.job.id}/save`, {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="job.title" />
    <SeekerLayout>
        <div class="mx-auto max-w-5xl space-y-5 text-xs">
            <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Lowongan
            </Link>

            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
                <article class="space-y-6 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950 lg:col-span-8">
                    <header class="space-y-2 border-b border-zinc-200 pb-5 dark:border-zinc-800">
                        <p class="font-medium text-brand-fg">{{ job.category_name }} · {{ job.location_name }} · {{ job.work_setting }}</p>
                        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ job.title }}</h1>
                        <p class="text-zinc-500">{{ job.company_name }}</p>
                    </header>

                    <div class="space-y-5 text-sm leading-7 text-zinc-700 dark:text-zinc-300">
                        <section>
                            <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Deskripsi Pekerjaan</h2>
                            <div class="whitespace-pre-line">{{ job.description }}</div>
                        </section>
                        <section v-if="job.requirements" class="border-t border-zinc-200 pt-5 dark:border-zinc-800">
                            <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Kualifikasi</h2>
                            <div class="whitespace-pre-line">{{ job.requirements }}</div>
                        </section>
                    </div>
                </article>

                <aside class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950 lg:sticky lg:top-20 lg:col-span-4">
                    <dl class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        <div class="flex justify-between py-2 first:pt-0"><dt class="text-zinc-500">Gaji</dt><dd class="font-semibold">{{ job.salary_formatted }}</dd></div>
                        <div class="flex justify-between py-2"><dt class="text-zinc-500">Pendidikan</dt><dd class="font-medium uppercase">{{ job.education_level || 'Terbuka' }}</dd></div>
                        <div class="flex justify-between py-2"><dt class="text-zinc-500">Kuota</dt><dd class="font-medium">{{ job.vacancy }} posisi</dd></div>
                        <div class="flex justify-between py-2 last:pb-0"><dt class="text-zinc-500">Deadline</dt><dd class="font-medium">{{ job.deadline_formatted }}</dd></div>
                    </dl>

                    <!-- Profile Checklist Warning -->
                    <div v-if="!isProfileComplete" class="space-y-2 rounded-md border border-amber-200 bg-amber-50 p-3 text-amber-800 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                        <p class="flex items-center gap-1.5 font-semibold"><AlertCircle class="h-3.5 w-3.5" /> Lengkapi Profil Sebelum Melamar</p>
                        <ul class="space-y-1 text-[11px]">
                            <li>{{ profileStatus.foto ? '✓' : '○' }} Foto profil</li>
                            <li>{{ profileStatus.deskripsi ? '✓' : '○' }} Ringkasan diri (Tentang Saya)</li>
                            <li>{{ profileStatus.resume ? '✓' : '○' }} Unggah Resume / CV PDF</li>
                        </ul>
                        <Link href="/seeker/profile" class="inline-block pt-1 font-semibold underline">Buka Profil Saya →</Link>
                    </div>

                    <div class="space-y-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <div v-if="hasApplied" class="flex h-9 items-center justify-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 font-semibold text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <Check class="h-3.5 w-3.5" /> Sudah Dilamar
                        </div>
                        <div v-else-if="isAcceptedSomewhere || hasActiveApplication" class="rounded-md border border-zinc-200 bg-zinc-50 p-3 text-center text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">
                            Anda memiliki lamaran aktif yang sedang diproses.
                        </div>
                        <Link
                            v-else-if="isProfileComplete"
                            :href="`/seeker/jobs/${job.id}/apply`"
                            class="flex h-10 w-full items-center justify-center rounded-md bg-brand font-semibold text-white hover:bg-brand-hover"
                        >
                            Lamar Posisi Ini
                        </Link>

                        <button
                            type="button"
                            @click="toggleSave"
                            class="flex h-9 w-full items-center justify-center gap-1.5 rounded-md border border-zinc-200 font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-900"
                        >
                            <Bookmark class="h-3.5 w-3.5" :class="isSaved ? 'fill-current text-brand-fg' : ''" />
                            <span>{{ isSaved ? 'Hapus dari Tersimpan' : 'Simpan Lowongan' }}</span>
                        </button>

                        <button
                            type="button"
                            @click="copyShareLink"
                            class="flex h-9 w-full items-center justify-center gap-1.5 rounded-md border border-zinc-200 font-medium text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900"
                        >
                            <Check v-if="copied" class="h-3.5 w-3.5 text-brand-fg" />
                            <Share2 v-else class="h-3.5 w-3.5" />
                            <span>{{ copied ? 'Tautan disalin' : 'Salin tautan lowongan' }}</span>
                        </button>

                        <div v-if="copyFailed" class="space-y-1 rounded-md border border-zinc-200 bg-zinc-50 p-2.5 dark:border-zinc-800 dark:bg-zinc-900">
                            <p class="text-[11px] text-zinc-500">Salin tautan secara manual:</p>
                            <input
                                :value="shareUrl"
                                readonly
                                @focus="$event.target.select()"
                                class="h-8 w-full rounded border-zinc-300 bg-white px-2 text-[11px] text-zinc-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"
                            />
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </SeekerLayout>
</template>
