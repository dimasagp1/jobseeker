<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, FileText } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

defineProps({
    candidate: { type: Object, required: true },
});
</script>

<template>
    <Head :title="`Profil ${candidate.name}`" />
    <WorkspaceLayout title="Detail Profil Pelamar">
        <div class="mx-auto max-w-4xl space-y-6 text-xs">
            <Link href="/admin/users" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Manajemen Pengguna
            </Link>

            <div class="rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-center gap-4">
                    <UserAvatar :src="candidate.avatar_url" :name="candidate.name" size="xl" />
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">{{ candidate.name }}</h2>
                        <p class="mt-0.5 text-zinc-500">{{ candidate.email }} · Bergabung {{ candidate.created_formatted }}</p>
                        <a
                            v-if="candidate.resume_url"
                            :href="candidate.resume_url"
                            target="_blank"
                            class="mt-2 inline-flex items-center gap-1.5 font-medium text-brand-fg hover:underline"
                        >
                            <FileText class="h-3.5 w-3.5" /> Lihat / Unduh CV Pelamar
                        </a>
                    </div>
                </div>

                <dl v-if="candidate.profile" class="mt-5 grid grid-cols-1 gap-4 border-t border-zinc-200 pt-5 dark:border-zinc-800 sm:grid-cols-3">
                    <div><dt class="text-zinc-500">Telepon</dt><dd class="mt-1 font-medium">{{ candidate.profile.phone || '-' }}</dd></div>
                    <div><dt class="text-zinc-500">Kota / Wilayah Domisili</dt><dd class="mt-1 font-medium">{{ candidate.profile.home_location_details || candidate.profile.city || '-' }}</dd></div>
                    <div><dt class="text-zinc-500">Pendidikan</dt><dd class="mt-1 font-medium uppercase">{{ candidate.profile.education_level || '-' }}</dd></div>
                    <div class="sm:col-span-3">
                        <dt class="text-zinc-500">Alamat Domisili</dt>
                        <dd class="mt-1 whitespace-pre-line font-medium text-zinc-800 dark:text-zinc-200">{{ candidate.profile.address || '-' }}</dd>
                    </div>
                </dl>

                <div v-if="candidate.profile?.summary" class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Ringkasan Diri</p>
                    <p class="mt-1 leading-relaxed text-zinc-700 dark:text-zinc-300">{{ candidate.profile.summary }}</p>
                </div>

                <p v-if="!candidate.profile" class="mt-4 text-zinc-500">Pelamar belum melengkapi biodata profil.</p>
            </div>
        </div>
    </WorkspaceLayout>
</template>
