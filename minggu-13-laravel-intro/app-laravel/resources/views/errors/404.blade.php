@extends('layouts.app')

@section('judul', 'Halaman Tidak Ditemukan')

@section('konten')
    <div class="text-center py-5">
        <p class="display-1 fw-bold mb-0">404</p>
        <h1 class="h4 mb-3">Halaman tidak ditemukan</h1>
        <p class="text-muted">Alamat yang kamu buka tidak ada atau datanya tidak tersedia.</p>
        <a class="btn btn-dark" href="{{ route('beranda') }}">Kembali ke beranda</a>
    </div>
@endsection
