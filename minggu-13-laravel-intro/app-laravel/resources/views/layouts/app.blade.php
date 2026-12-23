<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') | Belajar Laravel</title>
    {{-- Bootstrap 5 disimpan lokal di public/bootstrap --}}
    <link rel="stylesheet" href="{{ asset('bootstrap/css/bootstrap.min.css') }}">
    <style>
        body { background: #f6f8fb; }
        .navbar-brand { font-weight: 700; }
        footer { color: #6c757d; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

    {{-- navbar: menu aktif ditandai dengan request()->routeIs() --}}
    <nav class="navbar navbar-expand-md navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="{{ route('beranda') }}">Belajar Laravel</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}" href="{{ route('beranda') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('matkul.*') ? 'active' : '' }}" href="{{ route('matkul.index') }}">Mata Kuliah</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('tentang') ? 'active' : '' }}" href="{{ route('tentang') }}">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('kontak') ? 'active' : '' }}" href="{{ route('kontak') }}">Kontak</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    {{-- isi halaman --}}
    <main class="container my-4 flex-grow-1">
        @yield('konten')
    </main>

    {{-- footer --}}
    <footer class="border-top py-3 bg-white">
        <div class="container small">
            PBKK Minggu 13 &middot; Ida Bagus Gde Dimas Sutha Maha &middot; 5025241218
        </div>
    </footer>

    <script src="{{ asset('bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
