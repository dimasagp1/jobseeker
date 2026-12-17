<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Share2, Check } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useClipboard } from '@/composables/useClipboard';
import { useListReturnUrl } from '@/composables/useListFilterMemory';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    job: { type: Object, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || null);
const shareUrl = computed(() => props.job.share_url || (typeof window !== 'undefined' ? window.location.href : ''));
const backUrl = useListReturnUrl('/jobs');
const { copied, copyFailed, copy } = useClipboard();

function copyShareLink() {
    copy(shareUrl.value);
}
</script>

<template>
    <Head :title="job.title" />
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
            <Link
                :href="backUrl"
                class="mb-6 inline-flex items-center gap-1.5 text-xs font-medium text-zinc-500 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100"
            >
                <ArrowLeft class="h-3.5 w-3.5" />
                <span>Kembali ke Daftar Lowongan</span>
            </Link>

            <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-12">
                <!-- Left Editorial Content -->
                <article class="space-y-8 lg:col-span-8">
                    <header class="space-y-3 border-b border-zinc-200 pb-6 dark:border-zinc-800">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                            <span class="font-medium text-brand-fg">{{ job.category_name }}</span>
                            <span>·</span>
                            <span>{{ job.location_name }}</span>
                            <span>·</span>
                            <span>{{ job.work_setting_label }}</span>
                            <span>·</span>
                            <span>{{ job.job_type_label }}</span>
                        </div>
                        <h1 class="text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white sm:text-3xl">
                            {{ job.title }}
                        </h1>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ job.company_name }}</p>
                    </header>

                    <div class="space-y-7 text-sm leading-7 text-zinc-700 dark:text-zinc-300">
                        <section>
                            <h2 class="mb-2.5 text-sm font-semibold text-zinc-950 dark:text-white">Deskripsi Pekerjaan</h2>
                            <div class="whitespace-pre-line">{{ job.description }}</div>
                        </section>

                        <section v-if="job.requirements" class="border-t border-zinc-200 pt-6 dark:border-zinc-800">
                            <h2 class="mb-2.5 text-sm font-semibold text-zinc-950 dark:text-white">Kualifikasi & Persyaratan</h2>
                            <div class="whitespace-pre-line">{{ job.requirements }}</div>
                        </section>

                        <section v-if="job.responsibilities" class="border-t border-zinc-200 pt-6 dark:border-zinc-800">
                            <h2 class="mb-2.5 text-sm font-semibold text-zinc-950 dark:text-white">Tanggung Jawab</h2>
                            <div class="whitespace-pre-line">{{ job.responsibilities }}</div>
                        </section>
                    </div>
                </article>

                <!-- Right Specification & Apply Rail -->
                <aside class="space-y-5 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950 lg:sticky lg:top-20 lg:col-span-4">
                    <dl class="divide-y divide-zinc-100 text-xs dark:divide-zinc-800">
                        <div class="flex justify-between py-2.5 first:pt-0">
                            <dt class="text-zinc-500">Kompensasi</dt>
                            <dd class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ job.salary_formatted }}</dd>
                        </div>
                        <div class="flex justify-between py-2.5">
                            <dt class="text-zinc-500">Pendidikan</dt>
                            <dd class="font-medium uppercase text-zinc-900 dark:text-zinc-100">{{ job.education_level || 'Terbuka' }}</dd>
                        </div>
                        <div class="flex justify-between py-2.5">
                            <dt class="text-zinc-500">Kuota</dt>
                            <dd class="font-medium tabular-nums text-zinc-900 dark:text-zinc-100">{{ job.vacancy || 1 }} posisi</dd>
                        </div>
                        <div class="flex justify-between py-2.5">
                            <dt class="text-zinc-500">Batas Lamaran</dt>
                            <dd class="font-medium text-zinc-900 dark:text-zinc-100">{{ job.deadline_formatted || '-' }}</dd>
                        </div>
                        <div class="flex justify-between py-2.5 last:pb-0">
                            <dt class="text-zinc-500">Pelamar Masuk</dt>
                            <dd class="font-medium tabular-nums text-zinc-900 dark:text-zinc-100">{{ job.applications_count }} orang</dd>
                        </div>
                    </dl>

                    <div class="space-y-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <template v-if="user?.is_seeker">
                            <a
                                :href="job.apply_url"
                                class="flex h-10 w-full items-center justify-center rounded-md bg-brand text-xs font-semibold text-white transition hover:bg-brand-hover"
                            >
                                Lamar Posisi Ini
                            </a>
                        </template>
                        <template v-else-if="user?.is_staff">
                            <a
                                href="/admin/jobs"
                                class="flex h-10 w-full items-center justify-center rounded-md border border-zinc-300 text-xs font-medium text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-900"
                            >
                                Kelola Lowongan
                            </a>
                        </template>
                        <template v-else>
                            <Link
                                href="/login"
                                prefetch
                                view-transition
                                class="flex h-10 w-full items-center justify-center rounded-md bg-brand text-xs font-semibold text-white transition hover:bg-brand-hover"
                            >
                                Masuk untuk Melamar
                            </Link>
                            <Link
                                href="/register"
                                prefetch
                                view-transition
                                class="flex h-9 w-full items-center justify-center rounded-md border border-zinc-200 text-xs font-medium text-zinc-700 transition hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-900"
                            >
                                Buat Akun Pelamar
                            </Link>
                        </template>

                        <button
                            type="button"
                            @click="copyShareLink"
                            class="flex h-9 w-full items-center justify-center gap-1.5 rounded-md border border-zinc-200 text-xs font-medium text-zinc-600 transition hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900"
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
</template>
