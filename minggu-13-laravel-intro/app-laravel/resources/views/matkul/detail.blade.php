@extends('layouts.app')

@section('judul', $matkul['nama'])

@section('konten')
    <h1 class="h3 mb-3">{{ $matkul['nama'] }}</h1>

    <div class="card mb-3">
        <div class="card-body">
            <p class="mb-1"><strong>Kode:</strong> {{ $matkul['kode'] }}</p>
            <p class="mb-1"><strong>SKS:</strong> {{ $matkul['sks'] }}</p>

            {{-- tampilkan label sesuai jumlah SKS --}}
            @if ($matkul['sks'] >= 3)
                <p class="mb-1"><span class="badge text-bg-dark">Mata kuliah inti</span></p>
            @else
                <p class="mb-1"><span class="badge text-bg-secondary">Mata kuliah pendukung</span></p>
            @endif

            <p class="mt-3 mb-0">{{ $matkul['deskripsi'] }}</p>
        </div>
    </div>

    <a class="btn btn-outline-dark" href="{{ route('matkul.index') }}">Kembali ke daftar</a>
@endsection
