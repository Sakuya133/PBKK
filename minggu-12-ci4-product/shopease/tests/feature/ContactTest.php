<?php

namespace Tests\Feature;

use CodeIgniter\Honeypot\Exceptions\HoneypotException;
use CodeIgniter\Security\Exceptions\SecurityException;
use Tests\Support\ShopTestCase;

/**
 * @internal
 */
final class ContactTest extends ShopTestCase
{
    public function testPostValidTersimpanDiDatabase(): void
    {
        $hasil = $this->post('contact', $this->validContact() + $this->csrfFields());

        $hasil->assertRedirectTo(url_to('contact'));
        $this->seeInDatabase('contact_messages', [
            'name' => 'Ida Bagus Gde Dimas', 'email' => 'dimas@example.test', 'subject' => 'Tanya stok produk',
        ]);
    }

    public function testPostTidakValidDiarahkanKembaliDenganError(): void
    {
        $hasil = $this->post('contact', $this->validContact(['nama' => 'ab', 'email' => 'bukan-email', 'pesan' => 'pendek']) + $this->csrfFields());

        $hasil->assertRedirect();
        $hasil->assertSessionHas('errors');
        $errors = $_SESSION['errors'] ?? [];
        $this->assertSame('Nama minimal 3 karakter.', $errors['nama']);
        $this->assertSame('Format email tidak valid.', $errors['email']);
        $this->assertSame('Pesan minimal 10 karakter.', $errors['pesan']);
        $this->dontSeeInDatabase('contact_messages', ['email' => 'bukan-email']);
    }

    public function testPesanKosongDitolakDenganPesanBahasaIndonesia(): void
    {
        $this->post('contact', ['nama' => '', 'email' => '', 'subjek' => '', 'pesan' => ''] + $this->csrfFields());
        $this->assertSame('Nama wajib diisi.', $_SESSION['errors']['nama']);
        $this->assertSame('Subjek wajib diisi.', $_SESSION['errors']['subjek']);
    }

    public function testTanpaTokenCsrfDitolak(): void
    {
        $this->expectException(SecurityException::class);
        $this->post('contact', $this->validContact());
    }

    public function testHoneypotTerisiDitolak(): void
    {
        $this->expectException(HoneypotException::class);
        $this->post('contact', $this->validContact() + $this->csrfFields() + [config('Honeypot')->name => 'bot']);
    }

    public function testHoneypotTerisiTidakMenyimpanData(): void
    {
        try {
            $this->post('contact', $this->validContact() + $this->csrfFields() + [config('Honeypot')->name => 'bot']);
        } catch (HoneypotException) {
            // diharapkan
        }
        $this->dontSeeInDatabase('contact_messages', ['email' => 'dimas@example.test']);
    }

    public function testThrottlerMembatasiLimaKaliPerMenit(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('contact', $this->validContact() + $this->csrfFields())->assertRedirectTo(url_to('contact'));
        }
        $keenam = $this->post('contact', $this->validContact() + $this->csrfFields());
        $keenam->assertRedirect();
        $this->assertStringContainsString('terlalu sering', $_SESSION['error'] ?? '');
        $this->assertSame(5, $this->db->table('contact_messages')->countAllResults());
    }
}
