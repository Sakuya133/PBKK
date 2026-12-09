<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pembungkus library upload CI3 untuk gambar: jpg/jpeg/png, maksimum 2 MB,
 * nama diacak, dan MIME diperiksa ulang dari isi berkas.
 * Folder privat (mis. bukti) diberi .htaccess "Require all denied".
 */
class Image_upload
{
    private $CI;
    public $error = '';

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    private function _folder($nama, $privat)
    {
        $dir = FCPATH . 'uploads/' . $nama . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, TRUE);
            file_put_contents($dir . 'index.html', '<html><body>Forbidden</body></html>');
            if ($privat) {
                file_put_contents($dir . '.htaccess', "Require all denied\n");
            }
        }
        return $dir;
    }

    /** @return string|null nama berkas, atau NULL (cek $error bila gagal) */
    public function simpan($field, $folder, $privat = FALSE)
    {
        $this->error = '';
        if (empty($_FILES[$field]['name'])) { return NULL; }
        $this->CI->load->library('upload');
        $this->CI->upload->initialize(array(
            'upload_path' => $this->_folder($folder, $privat), 'allowed_types' => 'jpg|jpeg|png',
            'max_size' => 2048, 'encrypt_name' => TRUE, 'file_ext_tolower' => TRUE, 'detect_mime' => TRUE,
        ));
        if (!$this->CI->upload->do_upload($field)) {
            $this->error = strip_tags($this->CI->upload->display_errors('', ''));
            return NULL;
        }
        $d = $this->CI->upload->data();
        $info = @getimagesize($d['full_path']);
        if (!$info || !in_array($info['mime'], array('image/jpeg', 'image/png'), TRUE)) {
            @unlink($d['full_path']);
            $this->error = 'Isi berkas bukan gambar JPG atau PNG yang valid.';
            return NULL;
        }
        return $d['file_name'];
    }

    public function hapus($nama, $folder)
    {
        if ($nama && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png)$/', $nama)) {
            $p = FCPATH . 'uploads/' . $folder . '/' . $nama;
            if (is_file($p)) { unlink($p); }
        }
    }
}
