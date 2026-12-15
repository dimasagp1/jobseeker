<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Building2, Check, Mail } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import { PALETTES } from '@/composables/useTheme';

const props = defineProps({
    settings: { type: Object, required: true },
});

const form = useForm({
    company_name: props.settings.company_name,
    company_description: props.settings.company_description,
    company_website: props.settings.company_website,
    industry: props.settings.industry,
    company_size: props.settings.company_size,
    facebook: props.settings.facebook,
    twitter: props.settings.twitter,
    linkedin: props.settings.linkedin,
    instagram: props.settings.instagram,
    company_profile_url: props.settings.company_profile_url,
    hero_title: props.settings.hero_title,
    hero_description: props.settings.hero_description,
    hero_cta_text: props.settings.hero_cta_text,
    register_title: props.settings.register_title,
    register_description: props.settings.register_description,
    guest_banner_title: props.settings.guest_banner_title,
    guest_banner_description: props.settings.guest_banner_description,
    pdf_header_title: props.settings.pdf_header_title,
    pdf_header_subtitle: props.settings.pdf_header_subtitle,
    theme_palette: props.settings.theme_palette || 'emerald',
    default_theme_mode: props.settings.default_theme_mode || 'light',
    company_logo: null,
    favicon: null,
    hero_image: null,
    guest_banner_image: null,
});

function submit() {
    form.post('/admin/settings', {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Identitas & Tema Global" />
    <WorkspaceLayout title="Identitas, Branding & Tema Global">
        <div class="mx-auto max-w-4xl space-y-6 text-xs">
            <!-- Settings Navigation Tabs -->
            <div class="flex flex-wrap items-center gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                <Link
                    href="/admin/settings"
                    class="inline-flex items-center gap-1.5 rounded-md bg-brand px-3 py-1.5 text-xs font-semibold text-white"
                >
                    <Building2 class="h-3.5 w-3.5" />
                    <span>Identitas & Tema</span>
                </Link>
                <Link
                    href="/admin/email-settings"
                    class="inline-flex items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-3 py-1.5 text-xs font-medium text-zinc-600 transition hover:bg-zinc-50 hover:text-zinc-900 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-900"
                >
                    <Mail class="h-3.5 w-3.5" />
                    <span>Pengaturan Email & Template</span>
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
            <!-- Global Theme & Color Palette -->
            <section class="rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Tema & Palet Warna Global (Default Portal)</h2>
                <p class="mt-0.5 text-zinc-500">Menentukan warna aksen dan mode tampilan default bagi seluruh pengunjung dan pengguna baru.</p>

                <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-6">
                    <button
                        v-for="p in PALETTES"
                        :key="p.id"
                        type="button"
                        @click="form.theme_palette = p.id"
                        class="flex items-center justify-between rounded-md border px-2.5 py-2 transition"
                        :class="
                            form.theme_palette === p.id
                                ? 'border-brand bg-zinc-50 font-semibold text-zinc-950 dark:bg-zinc-900 dark:text-white'
                                : 'border-zinc-200 text-zinc-600 dark:border-zinc-800 dark:text-zinc-400'
                        "
                    >
                        <span class="flex items-center gap-2">
                            <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: p.hex }" />
                            <span>{{ p.name }}</span>
                        </span>
                        <Check v-if="form.theme_palette === p.id" class="h-3.5 w-3.5 text-brand-fg" />
                    </button>
                </div>

                <div class="mt-4 flex gap-2">
                    <button
                        type="button"
                        @click="form.default_theme_mode = 'light'"
                        class="h-8 rounded-md border px-3 font-medium"
                        :class="form.default_theme_mode === 'light' ? 'border-brand bg-brand text-white' : 'border-zinc-200 text-zinc-600 dark:border-zinc-800 dark:text-zinc-400'"
                    >
                        Default Light Mode
                    </button>
                    <button
                        type="button"
                        @click="form.default_theme_mode = 'dark'"
                        class="h-8 rounded-md border px-3 font-medium"
                        :class="form.default_theme_mode === 'dark' ? 'border-brand bg-brand text-white' : 'border-zinc-200 text-zinc-600 dark:border-zinc-800 dark:text-zinc-400'"
                    >
                        Default Dark Mode
                    </button>
                </div>
            </section>

            <!-- Company Identity -->
            <section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Identitas Instansi</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-medium">Nama Portal / Perusahaan</label>
                        <input v-model="form.company_name" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Industri</label>
                        <input v-model="form.industry" type="text" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-medium">Deskripsi Singkat</label>
                        <textarea v-model="form.company_description" rows="2" class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Logo Perusahaan</label>
                        <input type="file" accept="image/*" @change="form.company_logo = $event.target.files[0]" class="w-full text-xs text-zinc-500" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Favicon</label>
                        <input type="file" accept="image/*" @change="form.favicon = $event.target.files[0]" class="w-full text-xs text-zinc-500" />
                    </div>
                </div>
            </section>

            <!-- Hero & PDF Header -->
            <section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Konten Landing & Header PDF Psikotes</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-medium">Judul Hero Beranda</label>
                        <input v-model="form.hero_title" type="text" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Gambar Hero Beranda (Opsional)</label>
                        <input type="file" accept="image/*" @change="form.hero_image = $event.target.files[0]" class="w-full text-xs text-zinc-500" />
                        <img v-if="settings.hero_image_url" :src="settings.hero_image_url" alt="Hero preview" class="mt-2 h-16 w-28 rounded border border-zinc-200 object-cover dark:border-zinc-800" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-medium">Deskripsi Hero Beranda</label>
                        <textarea v-model="form.hero_description" rows="2" class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Judul Banner Halaman Login / Daftar</label>
                        <input v-model="form.guest_banner_title" type="text" placeholder="Rekrutmen terstruktur dalam satu ruang kerja." class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Background Gambar Login / Daftar (Opsional)</label>
                        <input type="file" accept="image/*" @change="form.guest_banner_image = $event.target.files[0]" class="w-full text-xs text-zinc-500" />
                        <p class="mt-1 text-[11px] text-zinc-500">Jika kosong, otomatis menggunakan Gambar Hero Beranda.</p>
                        <img v-if="settings.guest_banner_image_url" :src="settings.guest_banner_image_url" alt="Banner login preview" class="mt-2 h-16 w-28 rounded border border-zinc-200 object-cover dark:border-zinc-800" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-medium">Deskripsi Banner Halaman Login / Daftar</label>
                        <textarea v-model="form.guest_banner_description" rows="2" placeholder="Kelola lamaran, berkas CV, psikotes online, dan jadwal seleksi..." class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Header Judul PDF Psikotes</label>
                        <input v-model="form.pdf_header_title" type="text" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Header Subjudul PDF Psikotes</label>
                        <input v-model="form.pdf_header_subtitle" type="text" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" :disabled="form.processing" class="h-9 rounded-md bg-brand px-5 text-xs font-semibold text-white hover:bg-brand-hover disabled:opacity-60">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Semua Pengaturan' }}
                </button>
            </div>
            </form>
        </div>
    </WorkspaceLayout>
</template>
