@extends('layouts.app')

@section('judul', 'Beranda')

@section('konten')
    <div class="p-4 p-md-5 mb-4 bg-white border rounded-3">
        <h1 class="display-6">Selamat datang di Belajar Laravel</h1>
        <p class="lead mb-4">Contoh sederhana Router, Controller, dan View Blade pada Laravel.</p>
        <a class="btn btn-dark" href="{{ route('matkul.index') }}">Lihat Mata Kuliah</a>
        <a class="btn btn-outline-dark" href="{{ route('tentang') }}">Tentang Saya</a>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Router</h2>
                    <p class="mb-0">Alamat URL diatur di <code>routes/web.php</code>.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Controller</h2>
                    <p class="mb-0">Logika halaman ditulis di <code>HalamanController</code>.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">View Blade</h2>
                    <p class="mb-0">Tampilan memakai layout dan <code>@@extends</code>.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- jumlah matkul dikirim dari controller --}}
    <p class="mt-4 text-muted">Semester ini ada {{ $jumlahMatkul }} mata kuliah.</p>
@endsection
