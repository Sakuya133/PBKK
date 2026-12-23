<?php

namespace App\Cells;

use App\Models\CategoryModel;

/**
 * View Cell: potongan tampilan yang mengambil datanya sendiri.
 * Dipakai di navbar (variant "nav") dan footer (variant "footer"), jadi tidak
 * ada controller yang perlu mengirim daftar kategori. Hasilnya di-cache 5 menit
 * lewat parameter ketiga view_cell(), sehingga tidak query ulang di setiap request.
 */
class CategoryMenu
{
    public function render(array $params = []): string
    {
        $variant = ($params['variant'] ?? 'nav') === 'footer' ? 'footer' : 'nav';

        return view('cells/category_' . $variant, [
            'categories' => model(CategoryModel::class)->select('name, slug')->orderBy('name')->findAll(),
        ]);
    }
}
