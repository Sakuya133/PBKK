@extends('layouts.app')

@section('judul', 'Daftar Mata Kuliah')

@section('konten')
    <h1 class="h3 mb-3">Daftar Mata Kuliah</h1>

    {{-- tabel matkul --}}
    <div class="table-responsive">
        <table class="table table-striped table-bordered bg-white align-middle">
            <thead class="table-dark">
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>SKS</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                {{-- ulangi untuk tiap matkul --}}
                @foreach ($daftarMatkul as $matkul)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $matkul['kode'] }}</td>
                        <td>{{ $matkul['nama'] }}</td>
                        <td>{{ $matkul['sks'] }}</td>
                        <td>
                            <a class="btn btn-sm btn-dark" href="{{ route('matkul.detail', $matkul['kode']) }}">Detail</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
