<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use CodeIgniter\API\ResponseTrait;

// endpoint callback dari payment gateway (FR-040, FR-041)
class WebhookController extends BaseController
{
    use ResponseTrait;

    public function payment()
    {
        $db = db_connect();

        // ambil body mentah, tanda tangan dihitung dari body yang persis sama
        $body = (string) $this->request->getBody();
        $tandaTangan = (string) $this->request->getHeaderLine('X-Signature');
        $rahasia = config('Tiketin')->webhookSecret;

        // cek tanda tangan HMAC-SHA256 dengan hash_equals
        $seharusnya = hash_hmac('sha256', $body, $rahasia);
        if (! hash_equals($seharusnya, $tandaTangan)) {
            $this->simpanLog(null, '', $body, 0, 'ditolak: tanda tangan tidak valid', false);

            return $this->respond(['status' => 'rejected', 'message' => 'Tanda tangan tidak valid.'], 401);
        }

        // baca isi callback
        $data = json_decode($body, true);
        if (! is_array($data) || empty($data['event_id']) || empty($data['type']) || empty($data['payment_reference']) || ! isset($data['amount'])) {
            $this->simpanLog(null, '', $body, 1, 'ditolak: payload tidak lengkap', false);

            return $this->respond(['status' => 'rejected', 'message' => 'Payload tidak lengkap.'], 400);
        }
        $idEvent = substr((string) $data['event_id'], 0, 100);

        // tolak event yang sudah pernah diproses
        $sudah = $db->table('payment_logs')->where('gateway_event_id', $idEvent)->where('signature_valid', 1)->where('processed_at IS NOT NULL')->countAllResults();
        if ($sudah > 0) {
            $this->simpanLog(null, $idEvent, $body, 1, 'diabaikan: event sudah diproses', false);

            return $this->respond(['status' => 'duplicate', 'message' => 'Event sudah diproses sebelumnya.'], 200);
        }

        // cocokkan referensi pembayaran
        $pembayaran = $db->table('payments')->where('payment_reference', (string) $data['payment_reference'])->get()->getRowArray();
        if ($pembayaran === null) {
            $this->simpanLog(null, $idEvent, $body, 1, 'ditolak: referensi tidak dikenal', false);

            return $this->respond(['status' => 'rejected', 'message' => 'Referensi pembayaran tidak dikenal.'], 404);
        }

        // nominal harus sama dengan tagihan
        if (round((float) $data['amount'], 2) !== round((float) $pembayaran['amount'], 2)) {
            $this->simpanLog((int) $pembayaran['id'], $idEvent, $body, 1, 'ditolak: nominal tidak sama', false);

            return $this->respond(['status' => 'rejected', 'message' => 'Nominal tidak sama dengan tagihan.'], 422);
        }

        // booking yang lewat batas bayar dikedaluwarsakan dulu
        (new BookingModel())->expireOld();

        if ($data['type'] === 'payment.paid') {
            // lunas: status, stok, dan e-ticket diproses dalam satu transaksi
            [$ok, $pesan] = (new PaymentModel())->bayarLunas($pembayaran['id']);
            if (! $ok) {
                $this->simpanLog((int) $pembayaran['id'], $idEvent, $body, 1, 'ditolak: ' . $pesan, false);

                return $this->respond(['status' => 'rejected', 'message' => $pesan], 409);
            }
            $this->simpanLog((int) $pembayaran['id'], $idEvent, $body, 1, 'diproses: lunas', true);

            return $this->respond(['status' => 'processed', 'message' => $pesan], 200);
        }

        if ($data['type'] === 'payment.failed') {
            // gagal: hanya payment yang masih pending boleh diubah
            $db->table('payments')->where('id', $pembayaran['id'])->where('payment_status', 'pending')->update(['payment_status' => 'failed']);
            $this->simpanLog((int) $pembayaran['id'], $idEvent, $body, 1, 'diproses: gagal', true);

            return $this->respond(['status' => 'processed', 'message' => 'Pembayaran ditandai gagal.'], 200);
        }

        $this->simpanLog((int) $pembayaran['id'], $idEvent, $body, 1, 'ditolak: tipe tidak dikenal', false);

        return $this->respond(['status' => 'rejected', 'message' => 'Tipe event tidak dikenal.'], 400);
    }

    // catat setiap callback ke payment_logs (processed_at hanya diisi bila benar-benar diproses)
    private function simpanLog($idPayment, $idEvent, $body, $tandaTanganValid, $hasil, $diproses)
    {
        db_connect()->table('payment_logs')->insert([
            'payment_id' => $idPayment, 'gateway_event_id' => $idEvent, 'payload' => mb_substr($body, 0, 5000),
            'signature_valid' => $tandaTanganValid, 'result' => $hasil, 'received_at' => date('Y-m-d H:i:s'),
            'processed_at' => $diproses ? date('Y-m-d H:i:s') : null,
        ]);
    }
}
