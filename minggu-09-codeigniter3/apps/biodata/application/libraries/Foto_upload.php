<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pembungkus library upload CI3 untuk foto mahasiswa.
 * Aturan: jpg/jpeg/png, maksimum 2 MB, nama diacak (encrypt_name), dan MIME
 * diperiksa ulang dari isi berkas setelah upload.
 */
class Foto_upload
{
    const FOLDER = 'uploads/foto/';
    private $CI;
    public $error = '';

    public function __construct()
    {
        $this->CI =& get_instance();
        $dir = FCPATH . self::FOLDER;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, TRUE);
            file_put_contents($dir . 'index.html', '<html><body>Forbidden</body></html>');
        }
    }

    /** @return string|null nama berkas baru, atau NULL jika tidak ada file / gagal (lihat $error) */
    public function simpan($field)
    {
        $this->error = '';
        if (empty($_FILES[$field]['name'])) {
            return NULL;                                  // tidak ada file dipilih
        }
        $this->CI->load->library('upload', array(
            'upload_path'   => FCPATH . self::FOLDER,
            'allowed_types' => 'jpg|jpeg|png',
            'max_size'      => 2048,                      // KB
            'encrypt_name'  => TRUE,
            'file_ext_tolower' => TRUE,
            'detect_mime'   => TRUE,
        ));
        if (!$this->CI->upload->do_upload($field)) {
            $this->error = strip_tags($this->CI->upload->display_errors('', ''));
            return NULL;
        }
        $d = $this->CI->upload->data();
        // Pemeriksaan ulang: isi berkas harus benar-benar gambar jpeg/png
        $info = @getimagesize($d['full_path']);
        if (!$info || !in_array($info['mime'], array('image/jpeg', 'image/png'), TRUE)) {
            @unlink($d['full_path']);
            $this->error = 'Isi berkas bukan gambar JPG atau PNG yang valid.';
            return NULL;
        }
        return $d['file_name'];
    }

    public function hapus($nama)
    {
        if ($nama && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/', $nama)) {
            $path = FCPATH . self::FOLDER . $nama;
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
