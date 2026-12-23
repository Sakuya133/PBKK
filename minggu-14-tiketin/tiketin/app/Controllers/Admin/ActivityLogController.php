<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;

// log aktivitas penting admin dan transaksi (NFR-015), khusus admin
class ActivityLogController extends BaseController
{
    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));

        $model = new ActivityLogModel();
        $model->select('activity_logs.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = activity_logs.user_id', 'left');
        if ($q !== '') {
            $model->groupStart()->like('activity_logs.activity', $q)->orLike('activity_logs.description', $q)->orLike('users.email', $q)->groupEnd();
        }
        $logs = $model->orderBy('activity_logs.id', 'DESC')->paginate(20);

        return view('admin/logs/index', ['logs' => $logs, 'pager' => $model->pager, 'q' => $q]);
    }
}
