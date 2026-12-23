<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuthLogModel;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\UserModel;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $users = new UserModel();
        $logs  = (new AuthLogModel())->filtered()->findAll(10);

        return view('admin/dashboard', [
            'perRole'    => $users->countByRole(),
            'total'      => $users->countAllResults(),
            'registrasi' => $users->registrationsLast7Days(),
            'logs'       => $logs,
            'produk'     => (new ProductModel())->summary(),
            'kategori'   => (new CategoryModel())->countAllResults(),
        ]);
    }
}
