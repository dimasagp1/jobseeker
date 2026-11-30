@php
    $selectedTypeId = (string) ($ref['reference_type_id'] ?? '');
    $hasSelectedType = $selectedTypeId !== '';
    $isTemplate = $index === '__INDEX__';
    $displayNumber = $isTemplate ? '' : ((int) $index + 1);
@endphp

<div class="reference-item card border rounded-4 bg-light p-3 p-md-4 mb-3" data-index="{{ $index }}">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold">
            <i class="fas fa-user-tie me-1"></i> Referensi Kerja #<span class="reference-number">{{ $displayNumber }}</span>
        </span>
        <button type="button"
                class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold btn-remove-reference {{ ($totalCount ?? 1) <= 1 ? 'd-none' : '' }}">
            <i class="fas fa-trash-alt me-1"></i> Hapus
        </button>
    </div>

    <div class="row g-3">
        <div class="col-12">
            <label class="form-label-custom">Jenis Referensi <span class="text-danger">*</span></label>
            <select name="references[{{ $index }}][reference_type_id]"
                    data-field="reference_type_id"
                    class="form-select input-custom reference-type-select @if(!$isTemplate && $errors->has("references.$index.reference_type_id")) is-invalid @endif"
                    required>
                <option value="" {{ !$hasSelectedType ? 'selected' : '' }} disabled>Pilih Jenis Referensi...</option>
                @foreach($referenceTypes as $type)
                    <option value="{{ $type->id }}" {{ $selectedTypeId === (string) $type->id ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
            @if(!$isTemplate && $errors->has("references.$index.reference_type_id"))
                <div class="invalid-feedback d-block">{{ $errors->first("references.$index.reference_type_id") }}</div>
            @endif
        </div>
    </div>

    <div class="reference-detail-fields row g-3 mt-1 {{ $hasSelectedType ? '' : 'd-none' }}">
        <div class="col-md-6">
            <label class="form-label-custom">1. Nama Lengkap Referensi Kerja <span class="text-danger">*</span></label>
            <input type="text"
                   name="references[{{ $index }}][full_name]"
                   data-field="full_name"
                   class="form-control input-custom @if(!$isTemplate && $errors->has("references.$index.full_name")) is-invalid @endif"
                   value="{{ $ref['full_name'] ?? '' }}"
                   placeholder="Contoh: Budi Santoso"
                   {{ $hasSelectedType ? 'required' : 'disabled required' }}>
            @if(!$isTemplate && $errors->has("references.$index.full_name"))
                <div class="invalid-feedback d-block">{{ $errors->first("references.$index.full_name") }}</div>
            @endif
        </div>

        <div class="col-md-6">
            <label class="form-label-custom">2. Hubungan <span class="text-danger">*</span></label>
            <input type="text"
                   name="references[{{ $index }}][relationship]"
                   data-field="relationship"
                   class="form-control input-custom @if(!$isTemplate && $errors->has("references.$index.relationship")) is-invalid @endif"
                   value="{{ $ref['relationship'] ?? '' }}"
                   placeholder="Contoh: Supervisor Produksi di PT Maju Jaya (2023–2025)"
                   {{ $hasSelectedType ? 'required' : 'disabled required' }}>
            @if(!$isTemplate && $errors->has("references.$index.relationship"))
                <div class="invalid-feedback d-block">{{ $errors->first("references.$index.relationship") }}</div>
            @endif
        </div>

        <div class="col-md-6">
            <label class="form-label-custom">3. No WhatsApp <span class="text-danger">*</span></label>
            <input type="tel"
                   name="references[{{ $index }}][whatsapp_number]"
                   data-field="whatsapp_number"
                   class="form-control input-custom @if(!$isTemplate && $errors->has("references.$index.whatsapp_number")) is-invalid @endif"
                   value="{{ $ref['whatsapp_number'] ?? '' }}"
                   placeholder="Contoh: 081234567890 atau +6281234567890"
                   pattern="^(\+?[1-9][0-9\s\-]{7,18}|(0|62)[0-9\s\-]{8,18})$"
                   title="Masukkan nomor WhatsApp aktif, contoh: 081234567890 atau +6281234567890"
                   {{ $hasSelectedType ? 'required' : 'disabled required' }}>
            <small class="text-muted" style="font-size: 0.72rem;">Pastikan nomor WhatsApp aktif dan dapat dihubungi HRD.</small>
            @if(!$isTemplate && $errors->has("references.$index.whatsapp_number"))
                <div class="invalid-feedback d-block">{{ $errors->first("references.$index.whatsapp_number") }}</div>
            @endif
        </div>

        <div class="col-md-6">
            <label class="form-label-custom">4. Email Aktif <span class="text-danger">*</span></label>
            <input type="email"
                   name="references[{{ $index }}][email]"
                   data-field="email"
                   class="form-control input-custom @if(!$isTemplate && $errors->has("references.$index.email")) is-invalid @endif"
                   value="{{ $ref['email'] ?? '' }}"
                   placeholder="Contoh: budi.santoso@perusahaan.com"
                   {{ $hasSelectedType ? 'required' : 'disabled required' }}>
            @if(!$isTemplate && $errors->has("references.$index.email"))
                <div class="invalid-feedback d-block">{{ $errors->first("references.$index.email") }}</div>
            @endif
        </div>
    </div>
</div>

