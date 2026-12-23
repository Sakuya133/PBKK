<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

// pengaturan khusus TIKETIN, nilainya bisa diubah lewat .env (tiketin.adminFee, dst.)
class Tiketin extends BaseConfig
{
    // biaya admin per booking dalam rupiah (contoh PRD 11.1: Rp5.000)
    public int $adminFee = 5000;

    // batas waktu bayar dalam menit (PRD 17: awal 15 menit, dapat dikonfigurasi)
    public int $paymentTimeLimit = 15;

    // kunci rahasia untuk tanda tangan webhook (HMAC-SHA256)
    public string $webhookSecret = 'ganti-di-env';

    // batas ukuran poster: 2 MB
    public int $maxPosterBytes = 2097152;
}
