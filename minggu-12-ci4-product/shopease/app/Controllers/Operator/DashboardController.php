<?php

namespace App\Controllers\Operator;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\UserModel;

class DashboardController extends BaseController
{
    public function index(): string
    {
        return view('operator/dashboard', [
            'user'     => (new UserModel())->find((int) session('user_id')),
            'produk'   => (new ProductModel())->summary(),
            'kategori' => (new CategoryModel())->countAllResults(),
        ]);
    }
}
