<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Katalog extends MY_Controller
{
    const PER_HALAMAN = 12;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Produk_model', 'produk');
        $this->load->library('pagination');
    }

    /** Katalog dengan kategori, pencarian, urutan harga, dan pagination. */
    public function index($kategori = '')
    {
        $f = array('kategori' => $kategori, 'q' => trim((string) $this->input->get('q', TRUE)), 'urut' => (string) $this->input->get('urut'));
        $halaman = max(1, (int) $this->input->get('halaman'));
        $total = $this->produk->hitung($f);

        $this->pagination->initialize(array(
            'base_url' => site_url($kategori ? 'kategori/' . $kategori : 'katalog'), 'total_rows' => $total, 'per_page' => self::PER_HALAMAN,
            'page_query_string' => TRUE, 'use_page_numbers' => TRUE, 'query_string_segment' => 'halaman', 'reuse_query_string' => TRUE,
            'full_tag_open' => '<ul class="pagination justify-content-center">', 'full_tag_close' => '</ul>',
            'num_tag_open' => '<li class="page-item">', 'num_tag_close' => '</li>',
            'cur_tag_open' => '<li class="page-item active"><span class="page-link">', 'cur_tag_close' => '</span></li>',
            'next_tag_open' => '<li class="page-item">', 'next_tag_close' => '</li>', 'prev_tag_open' => '<li class="page-item">', 'prev_tag_close' => '</li>',
            'first_link' => FALSE, 'last_link' => FALSE, 'next_link' => '&rsaquo;', 'prev_link' => '&lsaquo;',
            'attributes' => array('class' => 'page-link'),
        ));
        $kat = $kategori ? $this->db->get_where('kategori', array('slug' => $kategori))->row() : NULL;
        if ($kategori && !$kat) { show_404(); }

        $this->render('katalog/index', array(
            'title' => $kat ? $kat->nama : 'Katalog', 'rows' => $this->produk->cari($f, self::PER_HALAMAN, ($halaman - 1) * self::PER_HALAMAN),
            'f' => $f, 'total' => $total, 'kat' => $kat, 'pagination' => $this->pagination->create_links(),
        ));
    }

    public function detail($slug)
    {
        $p = $this->produk->by_slug($slug);
        if (!$p) { show_404(); }
        $spek = array();
        foreach (preg_split('/\r?\n/', (string) $p->spesifikasi) as $baris) {
            if (strpos($baris, ':') !== FALSE) {
                list($k, $v) = array_map('trim', explode(':', $baris, 2));
                $spek[$k] = $v;
            }
        }
        $this->render('katalog/detail', array('title' => $p->nama, 'p' => $p, 'spek' => $spek));
    }
}
