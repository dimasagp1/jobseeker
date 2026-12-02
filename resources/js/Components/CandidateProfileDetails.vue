<script setup>
import {
    Briefcase,
    ExternalLink,
    GraduationCap,
    MapPin,
    MessageCircle,
    Sparkles,
} from 'lucide-vue-next';

defineProps({
    candidate: { type: Object, required: true },
    showEmptySections: { type: Boolean, default: false },
});
</script>

<template>
    <div class="space-y-6 text-xs">
        <!-- Biodata & Kontak -->
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <dt class="text-zinc-500">Telepon / WhatsApp</dt>
                <dd class="mt-0.5 flex flex-wrap items-center gap-2 font-medium text-zinc-900 dark:text-zinc-100">
                    <span>{{ candidate.phone || '-' }}</span>
                    <a
                        v-if="candidate.whatsapp_url"
                        :href="candidate.whatsapp_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300"
                    >
                        <MessageCircle class="h-3 w-3" /> WA
                    </a>
                </dd>
            </div>

            <div>
                <dt class="text-zinc-500">Kota / Wilayah Domisili</dt>
                <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ candidate.city || '-' }}</dd>
            </div>

            <div>
                <dt class="text-zinc-500">Pendidikan Terakhir</dt>
                <dd class="mt-0.5 font-medium uppercase text-zinc-900 dark:text-zinc-100">{{ candidate.education_level || '-' }}</dd>
            </div>

            <div>
                <dt class="text-zinc-500">Tanggal Lahir</dt>
                <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">
                    {{ candidate.birth_date_formatted || '-' }}
                    <span v-if="candidate.age !== null && candidate.age !== undefined" class="text-zinc-500">
                        ({{ candidate.age }} th)
                    </span>
                </dd>
            </div>

            <div>
                <dt class="text-zinc-500">Jenis Kelamin</dt>
                <dd class="mt-0.5 font-medium text-zinc-900 dark:text-zinc-100">{{ candidate.gender_label || '-' }}</dd>
            </div>

            <div>
                <dt class="text-zinc-500">Ekspektasi Gaji (Profil)</dt>
                <dd class="mt-0.5 font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">
                    {{ candidate.expected_salary_formatted || '-' }}
                </dd>
            </div>

            <div class="sm:col-span-3">
                <dt class="text-zinc-500">Alamat Domisili</dt>
                <dd class="mt-1 flex items-start gap-1.5 font-medium text-zinc-900 dark:text-zinc-100">
                    <MapPin v-if="candidate.address" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-fg" />
                    <span class="whitespace-pre-line leading-relaxed">{{ candidate.address || '-' }}</span>
                </dd>
            </div>

            <div v-if="candidate.linkedin_url || candidate.portfolio_url" class="flex flex-wrap gap-3 sm:col-span-3">
                <a
                    v-if="candidate.linkedin_url"
                    :href="candidate.linkedin_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-medium text-brand-fg hover:underline"
                >
                    <span>LinkedIn</span>
                    <ExternalLink class="h-3 w-3" />
                </a>
                <a
                    v-if="candidate.portfolio_url"
                    :href="candidate.portfolio_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-medium text-brand-fg hover:underline"
                >
                    <span>Portofolio</span>
                    <ExternalLink class="h-3 w-3" />
                </a>
            </div>
        </dl>

        <!-- Ringkasan Profil -->
        <div v-if="candidate.summary || showEmptySections" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
            <h3 class="mb-1.5 font-semibold text-zinc-900 dark:text-zinc-100">Ringkasan Profil (Tentang Saya)</h3>
            <p v-if="candidate.summary" class="whitespace-pre-line leading-relaxed text-zinc-600 dark:text-zinc-300">
                {{ candidate.summary }}
            </p>
            <p v-else class="italic text-zinc-400">Belum ada ringkasan diri.</p>
        </div>

        <!-- Pengalaman Kerja -->
        <div v-if="candidate.experiences?.length || showEmptySections" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
            <h3 class="mb-2.5 flex items-center gap-1.5 font-semibold text-zinc-900 dark:text-zinc-100">
                <Briefcase class="h-3.5 w-3.5 text-brand-fg" />
                <span>Pengalaman Kerja</span>
                <span v-if="candidate.experiences?.length" class="text-[11px] font-normal text-zinc-500">({{ candidate.experiences.length }})</span>
            </h3>
            <div v-if="candidate.experiences?.length" class="space-y-2.5">
                <div
                    v-for="exp in candidate.experiences"
                    :key="exp.id"
                    class="rounded-md border border-zinc-200 p-3 dark:border-zinc-800"
                >
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ exp.job_title }}</p>
                        <span class="text-[11px] tabular-nums text-zinc-500">{{ exp.period }}</span>
                    </div>
                    <p class="text-[11px] text-zinc-500">
                        {{ exp.company_name }}<span v-if="exp.location"> · {{ exp.location }}</span>
                    </p>
                    <p v-if="exp.description" class="mt-1.5 whitespace-pre-line leading-relaxed text-zinc-600 dark:text-zinc-300">
                        {{ exp.description }}
                    </p>
                </div>
            </div>
            <p v-else class="italic text-zinc-400">Belum ada pengalaman kerja tercatat.</p>
        </div>

        <!-- Riwayat Pendidikan -->
        <div v-if="candidate.educations?.length || showEmptySections" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
            <h3 class="mb-2.5 flex items-center gap-1.5 font-semibold text-zinc-900 dark:text-zinc-100">
                <GraduationCap class="h-3.5 w-3.5 text-brand-fg" />
                <span>Riwayat Pendidikan</span>
                <span v-if="candidate.educations?.length" class="text-[11px] font-normal text-zinc-500">({{ candidate.educations.length }})</span>
            </h3>
            <div v-if="candidate.educations?.length" class="space-y-2">
                <div
                    v-for="edu in candidate.educations"
                    :key="edu.id"
                    class="flex flex-wrap items-baseline justify-between gap-2 rounded-md border border-zinc-200 p-3 dark:border-zinc-800"
                >
                    <div>
                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ edu.institution }}</p>
                        <p class="text-[11px] text-zinc-500">
                            {{ edu.degree }}<span v-if="edu.field_of_study"> · {{ edu.field_of_study }}</span>
                        </p>
                    </div>
                    <span class="text-[11px] tabular-nums text-zinc-500">{{ edu.period }}</span>
                </div>
            </div>
            <p v-else class="italic text-zinc-400">Belum ada riwayat pendidikan tercatat.</p>
        </div>

        <!-- Keahlian -->
        <div v-if="candidate.skills?.length || showEmptySections" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
            <h3 class="mb-2 flex items-center gap-1.5 font-semibold text-zinc-900 dark:text-zinc-100">
                <Sparkles class="h-3.5 w-3.5 text-brand-fg" />
                <span>Keahlian</span>
                <span v-if="candidate.skills?.length" class="text-[11px] font-normal text-zinc-500">({{ candidate.skills.length }})</span>
            </h3>
            <div v-if="candidate.skills?.length" class="flex flex-wrap gap-1.5">
                <span
                    v-for="skill in candidate.skills"
                    :key="skill.id"
                    class="rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-medium text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                >
                    {{ skill.skill_name }}<span v-if="skill.proficiency_level" class="ml-1 text-zinc-400">· {{ skill.proficiency_level }}</span>
                </span>
            </div>
            <p v-else class="italic text-zinc-400">Belum ada keahlian tercatat.</p>
        </div>

        <!-- Bahasa (jika ada) -->
        <div v-if="candidate.languages?.length" class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
            <h3 class="mb-2 font-semibold text-zinc-900 dark:text-zinc-100">Bahasa</h3>
            <div class="flex flex-wrap gap-1.5">
                <span
                    v-for="lang in candidate.languages"
                    :key="lang"
                    class="rounded-md border border-zinc-200 bg-zinc-50 px-2.5 py-1 text-[11px] font-medium text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                >
                    {{ lang }}
                </span>
            </div>
        </div>
    </div>
</template>

