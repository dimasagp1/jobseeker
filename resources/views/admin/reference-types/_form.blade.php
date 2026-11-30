<style>
    :root {
        --slate-50: #f8fafc;
        --slate-100: #f1f5f9;
        --slate-200: #e2e8f0;
        --text-heading: #1e293b;
        --brand-primary: #0d6efd;
    }
    .form-card {
        border-radius: 16px;
        border: 1px solid var(--slate-200);
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        background: #fff;
    }
    .form-card-header {
        border-bottom: 1px solid var(--slate-100);
        padding: 24px;
        background: #fff;
        border-radius: 16px 16px 0 0;
    }
    .form-label-custom {
        font-size: 0.75rem;
        font-weight: 700;
        color: #64748b;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    .input-style {
        background-color: var(--slate-50);
        border: 1px solid var(--slate-200);
        border-radius: 12px;
        padding: 12px 16px;
        font-size: 0.95rem;
        transition: all 0.2s;
        height: auto;
    }
    .input-style:focus {
        background-color: #fff;
        border-color: var(--brand-primary);
        box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1);
        outline: none;
    }
    .info-box-soft {
        background-color: #f0f9ff;
        border: 1px solid #e0f2fe;
        border-radius: 12px;
        padding: 16px;
    }
</style>

@php
    $isEdit = isset($referenceType);
    $isChecked = old('name') !== null ? (bool) old('is_active') : ($isEdit ? $referenceType->is_active : true);
@endphp

<div class="card-body p-4 p-md-5">
    <div class="row g-4">
        <div class="col-md-7">
            <h6 class="fw-bold text-dark mb-4 pb-2 border-bottom">
                <i class="fas fa-info-circle text-primary me-2"></i>Detail Jenis Referensi
            </h6>

            <div class="mb-4">
                <label class="form-label-custom" for="name">Nama Jenis Referensi <span class="text-danger">*</span></label>
                <input type="text"
                       name="name"
                       id="name"
                       class="form-control input-style @error('name') is-invalid @enderror"
                       value="{{ old('name', $referenceType->name ?? '') }}"
                       placeholder="Contoh: Atasan Sebelumnya, Rekan Kerja, HRD Sebelumnya"
                       required>
                @error('name')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>

            <div class="mb-4">
                <label class="form-label-custom" for="description">Deskripsi (Opsional)</label>
                <textarea name="description"
                          id="description"
                          class="form-control input-style @error('description') is-invalid @enderror"
                          rows="4"
                          placeholder="Jelaskan konteks jenis referensi ini agar mudah dipahami pelamar...">{{ old('description', $referenceType->description ?? '') }}</textarea>
                @error('description')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="col-md-5 border-start ps-md-5">
            <h6 class="fw-bold text-dark mb-4 pb-2 border-bottom">
                <i class="fas fa-cog text-secondary me-2"></i>Pengaturan
            </h6>

            <div class="mb-4">
                <label class="form-label-custom d-block">Status Jenis Referensi</label>
                <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ $isChecked ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold" for="is_active" style="cursor: pointer;">Aktif di Kuesioner</label>
                </div>
                <small class="text-muted d-block mt-2">Hanya jenis referensi yang aktif yang akan muncul pada pilihan kuesioner pelamar.</small>
            </div>

            <div class="info-box-soft mt-4">
                <h6 class="fw-bold mb-2" style="color: #0369a1;">
                    <i class="fas fa-info-circle me-1"></i> Informasi
                </h6>
                <p class="small mb-0" style="color: #0c4a6e;">
                    Pelamar akan memilih Jenis Referensi ini terlebih dahulu sebelum mengisikan Nama Lengkap, Hubungan, No WhatsApp, dan Email Aktif referensi kerja.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="card-footer bg-light text-end py-4" style="border-top: 1px solid var(--slate-100); border-radius: 0 0 16px 16px;">
    <a href="{{ route('admin.reference-types.index') }}" class="btn btn-white border px-4 fw-bold" style="border-radius: 20px;">Batal</a>
    <button type="submit" class="btn btn-primary px-5 ms-2 fw-bold shadow-sm" style="border-radius: 20px;">
        <i class="fas fa-save me-1"></i> {{ $submitLabel }}
    </button>
</div>

