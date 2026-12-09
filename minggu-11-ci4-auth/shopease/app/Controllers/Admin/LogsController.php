<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuthLogModel;

class LogsController extends BaseController
{
    public function index(): string
    {
        $event = (string) $this->request->getGet('event');
        $model = (new AuthLogModel())->filtered($event);
        $page  = max(1, (int) $this->request->getGet('page'));

        return view('admin/logs', [
            'logs'   => $model->paginate(20, 'default', $page),
            'pager'  => $model->pager,
            'event'  => in_array($event, AuthLogModel::EVENTS, true) ? $event : '',
            'events' => AuthLogModel::EVENTS,
        ]);
    }
}
