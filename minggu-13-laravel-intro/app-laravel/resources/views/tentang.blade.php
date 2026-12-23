@extends('layouts.app')

@section('judul', 'Tentang')

@section('konten')
    <h1 class="h3 mb-3">Tentang Saya</h1>

    {{-- data profil dikirim dari controller --}}
    <div class="card">
        <div class="card-body">
            <table class="table table-borderless mb-0">
                <tr>
                    <th style="width: 30%">Nama</th>
                    <td>{{ $profil['nama'] }}</td>
                </tr>
                <tr>
                    <th>NRP</th>
                    <td>{{ $profil['nrp'] }}</td>
                </tr>
                <tr>
                    <th>Program Studi</th>
                    <td>{{ $profil['kampus'] }}</td>
                </tr>
                <tr>
                    <th>Minat</th>
                    <td>{{ $profil['minat'] }}</td>
                </tr>
            </table>
        </div>
    </div>
@endsection
