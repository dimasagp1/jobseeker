<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import { useListReturnUrl } from '@/composables/useListFilterMemory';

const props = defineProps({
    job: { type: Object, default: null },
    defaultCompanyId: { type: Number, default: null },
    categories: { type: Array, default: () => [] },
    locations: { type: Array, default: () => [] },
});

const isEdit = Boolean(props.job);
const backUrl = useListReturnUrl('/admin/jobs');

const form = useForm({
    company_id: props.job?.company_id || props.defaultCompanyId,
    title: props.job?.title || '',
    department: props.job?.department || '',
    category_id: props.job?.category_id || (props.categories[0]?.id ?? ''),
    location_id: props.job?.location_id || (props.locations[0]?.id ?? ''),
    work_setting: props.job?.work_setting || 'on_site',
    job_type: props.job?.job_type || 'full_time',
    experience_level: props.job?.experience_level || '1',
    education_level: props.job?.education_level || 's1',
    salary_min: props.job?.salary_min ?? '',
    salary_max: props.job?.salary_max ?? '',
    salary_type: props.job?.salary_type || 'monthly',
    salary_currency: props.job?.salary_currency || 'IDR',
    is_salary_visible: props.job?.is_salary_visible ?? true,
    vacancy: props.job?.vacancy ?? 1,
    deadline: props.job?.deadline || '',
    status: props.job?.status || 'published',
    is_featured: props.job?.is_featured ?? false,
    description: props.job?.description || '',
    requirements: props.job?.requirements || '',
    required_tests: props.job?.required_tests || ['kraepelin', 'disc', 'msdt', 'papi'],
    return_url: '',
});

const testOptions = [
    { id: 'kraepelin', label: 'Kraepelin' },
    { id: 'disc', label: 'DISC' },
    { id: 'msdt', label: 'MSDT' },
    { id: 'papi', label: 'PAPI Kostick' },
];

function toggleTest(id) {
    if (form.required_tests.includes(id)) {
        form.required_tests = form.required_tests.filter((t) => t !== id);
    } else {
        form.required_tests.push(id);
    }
}

function submit() {
    form.return_url = backUrl.value;
    if (isEdit) {
        form.put(`/admin/jobs/${props.job.id}`);
    } else {
        form.post('/admin/jobs');
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Lowongan' : 'Buat Lowongan'" />
    <WorkspaceLayout :title="isEdit ? 'Edit Lowongan' : 'Buat Lowongan Baru'">
        <div class="mx-auto max-w-4xl space-y-5 text-xs">
            <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                <ArrowLeft class="h-3.5 w-3.5" /> Kembali ke Daftar Lowongan
            </Link>

            <form @submit.prevent="submit" class="space-y-6 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block font-medium">Judul Posisi</label>
                        <input v-model="form.title" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        <p v-if="form.errors.title" class="mt-1 text-rose-600">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Departemen</label>
                        <input v-model="form.department" type="text" placeholder="Mis. Engineering / R&D" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Kategori</label>
                        <select v-model="form.category_id" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Lokasi Penempatan</label>
                        <select v-model="form.location_id" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option v-for="l in locations" :key="l.id" :value="l.id">{{ l.name }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Sistem Kerja</label>
                        <select v-model="form.work_setting" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="on_site">On-Site</option>
                            <option value="hybrid">Hybrid</option>
                            <option value="remote">Remote</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Tipe Kerja</label>
                        <select v-model="form.job_type" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="full_time">Penuh Waktu</option>
                            <option value="part_time">Paruh Waktu</option>
                            <option value="contract">Kontrak</option>
                            <option value="internship">Magang</option>
                            <option value="harian_lepas">Harian Lepas</option>
                            <option value="freelance">Freelance</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Pendidikan Minimal</label>
                        <select v-model="form.education_level" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="">Semua Jenjang</option>
                            <option value="sma">SMA / SMK</option>
                            <option value="d3">D3</option>
                            <option value="s1">S1 / D4</option>
                            <option value="s2">S2</option>
                            <option value="s3">S3</option>
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Pengalaman (Tahun / Level)</label>
                        <input v-model="form.experience_level" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Kuota Kebutuhan</label>
                        <input v-model="form.vacancy" type="number" min="1" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Gaji Minimum (IDR)</label>
                        <input v-model="form.salary_min" type="number" min="0" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Gaji Maksimum (IDR)</label>
                        <input v-model="form.salary_max" type="number" min="0" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Batas Lamaran (Deadline)</label>
                        <input v-model="form.deadline" type="date" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>

                    <div>
                        <label class="mb-1 block font-medium">Status Publikasi</label>
                        <select v-model="form.status" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="published">Tayang (Published)</option>
                            <option value="draft">Draft</option>
                            <option value="closed">Ditutup (Closed)</option>
                        </select>
                    </div>
                </div>

                <!-- Required Psychological Tests -->
                <div class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <p class="mb-2 font-medium text-zinc-700 dark:text-zinc-300">Modul Psikotes Wajib</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="t in testOptions"
                            :key="t.id"
                            type="button"
                            @click="toggleTest(t.id)"
                            class="rounded-md border px-3 py-1.5 text-xs font-medium transition"
                            :class="
                                form.required_tests.includes(t.id)
                                    ? 'border-brand bg-brand/10 text-brand-fg'
                                    : 'border-zinc-200 text-zinc-500 dark:border-zinc-800'
                            "
                        >
                            {{ form.required_tests.includes(t.id) ? '✓ ' : '' }}{{ t.label }}
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap gap-5">
                    <label class="flex items-center gap-2">
                        <input v-model="form.is_salary_visible" type="checkbox" class="rounded border-zinc-300 text-brand focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900" />
                        <span>Tampilkan rentang gaji ke publik</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input v-model="form.is_featured" type="checkbox" class="rounded border-zinc-300 text-brand focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900" />
                        <span>Tandai sebagai posisi prioritas</span>
                    </label>
                </div>

                <div class="space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <div>
                        <label class="mb-1 block font-medium">Deskripsi Pekerjaan</label>
                        <textarea v-model="form.description" rows="4" required class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        <p v-if="form.errors.description" class="mt-1 text-rose-600">{{ form.errors.description }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium">Kualifikasi & Persyaratan</label>
                        <textarea v-model="form.requirements" rows="4" class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <Link :href="backUrl" class="flex h-9 items-center rounded-md border border-zinc-200 px-4 font-medium dark:border-zinc-800">Batal</Link>
                    <button type="submit" :disabled="form.processing" class="h-9 rounded-md bg-brand px-5 font-semibold text-white hover:bg-brand-hover disabled:opacity-60">
                        {{ form.processing ? 'Menyimpan...' : isEdit ? 'Perbarui Lowongan' : 'Simpan Lowongan' }}
                    </button>
                </div>
            </form>
        </div>
    </WorkspaceLayout>
</template>
