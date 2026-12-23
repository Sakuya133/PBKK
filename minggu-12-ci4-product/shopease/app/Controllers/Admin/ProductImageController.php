<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ProductImageService;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pengelolaan galeri satu produk (tugas pengembangan 2 dan tambahan D):
 * jadikan utama, hapus satu gambar, dan ubah urutan. Semuanya aksi POST.
 */
class ProductImageController extends BaseController
{
    private ProductImageModel $images;
    private ProductImageService $service;

    public function __construct()
    {
        $this->images  = new ProductImageModel();
        $this->service = new ProductImageService();
    }

    public function primary(int $idProduct, int $idImage): RedirectResponse
    {
        $this->milik($idProduct, $idImage);
        $db = db_connect();
        $db->transBegin();
        $db->table('product_images')->where('id_product', $idProduct)->update(['is_primary' => 0]);
        $db->table('product_images')->where('id_image', $idImage)->update(['is_primary' => 1]);
        $db->transStatus() === false ? $db->transRollback() : $db->transCommit();

        return $this->kembali($idProduct)->with('success', 'Gambar utama berhasil diubah.');
    }

    /** Hapus satu gambar: baris dan berkas fisik. Bila yang dihapus gambar utama, gambar berikutnya dipromosikan. */
    public function delete(int $idProduct, int $idImage): RedirectResponse
    {
        $img = $this->milik($idProduct, $idImage);
        $db  = db_connect();
        $db->transBegin();
        $this->images->delete($idImage);
        if ((int) $img['is_primary'] === 1) {
            $berikut = $this->images->where('id_product', $idProduct)->orderBy('sort_order', 'ASC')->orderBy('id_image', 'ASC')->first();
            if ($berikut !== null) {
                $this->images->update($berikut['id_image'], ['is_primary' => 1]);
            }
        }
        if ($db->transStatus() === false) {
            $db->transRollback();

            return $this->kembali($idProduct)->with('error', 'Gambar gagal dihapus.');
        }
        $db->transCommit();
        $this->service->remove($img['image']);

        return $this->kembali($idProduct)->with('success', 'Gambar berhasil dihapus.');
    }

    /** Geser satu langkah ke atas atau ke bawah dengan menukar sort_order tetangganya. */
    public function move(int $idProduct, int $idImage, string $arah): RedirectResponse
    {
        $this->milik($idProduct, $idImage);
        $list = $this->images->ordered($idProduct);
        $pos  = array_search($idImage, array_column($list, 'id_image'), false);
        $tuju = $arah === 'up' ? $pos - 1 : $pos + 1;
        if ($pos === false || ! isset($list[$tuju]) || ! in_array($arah, ['up', 'down'], true)) {
            return $this->kembali($idProduct)->with('error', 'Gambar tidak dapat dipindahkan ke arah itu.');
        }
        // Normalkan urutan 0..n lalu tukar dua posisi.
        $ids = array_column($list, 'id_image');
        [$ids[$pos], $ids[$tuju]] = [$ids[$tuju], $ids[$pos]];
        $db = db_connect();
        $db->transBegin();
        foreach ($ids as $urut => $id) {
            $db->table('product_images')->where('id_image', $id)->update(['sort_order' => $urut]);
        }
        $db->transStatus() === false ? $db->transRollback() : $db->transCommit();

        return $this->kembali($idProduct)->with('success', 'Urutan gambar berhasil diubah.');
    }

    /** Pastikan gambar milik produk itu dan produk belum dihapus. */
    private function milik(int $idProduct, int $idImage): array
    {
        $produk = (new ProductModel())->find($idProduct);
        $img    = $this->images->find($idImage);
        if ($produk === null || $img === null || (int) $img['id_product'] !== $idProduct) {
            throw PageNotFoundException::forPageNotFound('Gambar tidak ditemukan.');
        }

        return $img;
    }

    private function kembali(int $idProduct): RedirectResponse
    {
        return redirect()->to(site_url('admin/products/edit/' . $idProduct) . '#galeri');
    }
}
