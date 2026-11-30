@extends('layouts.admin')

@section('title', 'Tambah Jenis Referensi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.reference-types.index') }}">Jenis Referensi</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
<div class="container-fluid pb-5">
    <div class="mb-4">
        <a href="{{ route('admin.reference-types.index') }}" class="text-decoration-none text-muted fw-bold small">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Jenis Referensi
        </a>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-card shadow-sm">
                <div class="form-card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="fw-bold mb-1" style="color: var(--text-heading);">Buat Jenis Referensi Baru</h4>
                        <p class="text-muted small mb-0">Tambahkan opsi jenis referensi kerja untuk formulir kuesioner pelamar.</p>
                    </div>
                    <div class="p-3 rounded-circle" style="background: #eef2ff; color: #4338ca;">
                        <i class="fas fa-folder-plus fa-lg"></i>
                    </div>
                </div>

                <form action="{{ route('admin.reference-types.store') }}" method="POST">
                    @csrf
                    @include('admin.reference-types._form', ['submitLabel' => 'Simpan Jenis Referensi'])
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

