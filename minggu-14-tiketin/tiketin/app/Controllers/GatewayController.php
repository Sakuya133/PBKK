<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

// SIMULATOR payment gateway untuk demo. Di sistem nyata, bagian ini adalah milik penyedia gateway.
// Simulator memanggil endpoint webhook TIKETIN dengan tanda tangan HMAC, persis seperti gateway sungguhan.
class GatewayController extends BaseController
{
    // halaman pembayaran simulator
    public function show($referensi)
    {
        $data = $this->ambilPembayaran($referensi);

        return view('gateway/show', $data);
    }

    // tombol "Bayar sekarang": kirim callback berhasil
    public function pay($referensi)
    {
        $data = $this->ambilPembayaran($referensi);

        return $this->kirimCallback($data['pembayaran'], 'payment.paid', (float) $data['pembayaran']['amount']);
    }

    // tombol "Gagalkan pembayaran": kirim callback gagal
    public function fail($referensi)
    {
        $data = $this->ambilPembayaran($referensi);

        return $this->kirimCallback($data['pembayaran'], 'payment.failed', (float) $data['pembayaran']['amount']);
    }

    // pembayaran harus milik booking user yang login
    private function ambilPembayaran($referensi)
    {
        $pembayaran = db_connect()->table('payments p')->select('p.*, b.booking_code, b.user_id, b.expired_at, b.status AS booking_status')
            ->join('bookings b', 'b.id = p.booking_id')->where('p.payment_reference', $referensi)->get()->getRowArray();
        if ($pembayaran === null || (int) $pembayaran['user_id'] !== user_id()) {
            throw PageNotFoundException::forPageNotFound('Pembayaran tidak ditemukan.');
        }

        return ['pembayaran' => $pembayaran];
    }

    // susun payload, tanda tangani, lalu panggil webhook lewat HTTP
    private function kirimCallback($pembayaran, $tipe, $nominal)
    {
        $payload = json_encode([
            'event_id' => 'evt_' . bin2hex(random_bytes(8)), 'type' => $tipe,
            'payment_reference' => $pembayaran['payment_reference'], 'amount' => $nominal,
        ]);
        $tandaTangan = hash_hmac('sha256', $payload, config('Tiketin')->webhookSecret);

        $client = \Config\Services::curlrequest(['timeout' => 15, 'http_errors' => false]);
        $respon = $client->post(rtrim(config('App')->baseURL, '/') . '/webhooks/payment', [
            'headers' => ['Content-Type' => 'application/json', 'X-Signature' => $tandaTangan],
            'body'    => $payload,
        ]);
        $hasil = json_decode($respon->getBody(), true) ?: [];
        $kode = $pembayaran['booking_code'];

        if ($respon->getStatusCode() === 200 && ($hasil['status'] ?? '') === 'processed') {
            $pesan = $tipe === 'payment.paid' ? 'Pembayaran berhasil. E-ticket sudah diterbitkan.' : 'Pembayaran digagalkan.';

            return redirect()->to(site_url('customer/bookings/' . $kode))->with('success', $pesan);
        }

        return redirect()->to(site_url('customer/bookings/' . $kode))->with('error', 'Gateway menolak: ' . ($hasil['message'] ?? 'tidak ada respons') . ' (HTTP ' . $respon->getStatusCode() . ')');
    }
}
