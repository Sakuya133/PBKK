<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class HalamanTest extends TestCase
{
    // route /halo (closure) mengembalikan teks
    public function test_halo_mengembalikan_teks(): void
    {
        $response = $this->get('/halo');

        $response->assertStatus(200);
        $response->assertSee('Halo dari Gusde!');
    }

    // halaman welcome bawaan masih bisa dibuka
    public function test_welcome_bisa_dibuka(): void
    {
        $this->get('/')->assertStatus(200)->assertViewIs('welcome');
    }

    public function test_beranda(): void
    {
        $response = $this->get('/beranda');

        $response->assertStatus(200);
        $response->assertViewIs('beranda');
        $response->assertSee('Selamat datang di Belajar Laravel');
        $response->assertSee('Semester ini ada 5 mata kuliah.');
    }

    public function test_tentang(): void
    {
        $response = $this->get('/tentang');

        $response->assertStatus(200);
        $response->assertViewIs('tentang');
        $response->assertSee('Ida Bagus Gde Dimas Sutha Maha');
        $response->assertSee('5025241218');
        $response->assertSee('Keamanan siber');
    }

    public function test_kontak(): void
    {
        $response = $this->get('/kontak');

        $response->assertStatus(200);
        $response->assertViewIs('kontak');
        $response->assertSee('Kontak');
    }

    public function test_daftar_matkul(): void
    {
        $response = $this->get('/matkul');

        $response->assertStatus(200);
        $response->assertViewIs('matkul.index');
        $response->assertSee('Daftar Mata Kuliah');
        $response->assertSee('Pemrograman Berbasis Kerangka Kerja');
        $response->assertSee('Keamanan Informasi');
        $response->assertSee('Grafika Komputer');
        $response->assertSee('Robotika');
        // link detail memakai named route
        $response->assertSee(route('matkul.detail', 'PBKK'));
    }

    public function test_detail_matkul(): void
    {
        $response = $this->get('/matkul/PBKK');

        $response->assertStatus(200);
        $response->assertViewIs('matkul.detail');
        $response->assertSee('Pemrograman Berbasis Kerangka Kerja');
        $response->assertViewHas('matkul');
    }

    // kode huruf kecil tetap ditemukan
    public function test_detail_matkul_huruf_kecil(): void
    {
        $this->get('/matkul/pbkk')->assertStatus(200)->assertSee('Pemrograman Berbasis Kerangka Kerja');
    }

    // kode tidak ada -> 404 dengan halaman custom
    public function test_matkul_tidak_ada_404(): void
    {
        $response = $this->get('/matkul/XXX');

        $response->assertStatus(404);
        $response->assertSee('Halaman tidak ditemukan');
    }

    // URL yang tidak terdaftar juga 404
    public function test_url_tidak_dikenal_404(): void
    {
        $this->get('/tidak-ada')->assertStatus(404);
    }

    // nama route menghasilkan URL yang benar
    public function test_named_route(): void
    {
        $this->assertSame(url('/beranda'), route('beranda'));
        $this->assertSame(url('/matkul/KI'), route('matkul.detail', 'KI'));
    }

    // {{ }} meng-escape HTML, {!! !!} tidak (hanya untuk demonstrasi di test, tidak dipakai di view)
    public function test_blade_escape_dan_raw(): void
    {
        $data = ['teks' => '<b>tebal</b>'];

        $escaped = Blade::render('{{ $teks }}', $data);
        $raw = Blade::render('{!! $teks !!}', $data);

        $this->assertSame('&lt;b&gt;tebal&lt;/b&gt;', $escaped);
        $this->assertSame('<b>tebal</b>', $raw);
    }
}
