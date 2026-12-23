<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;

// katalog acara publik (FR-009, FR-010, FR-011)
class EventController extends BaseController
{
    // daftar acara dengan pencarian dan filter
    public function index()
    {
        $q        = trim((string) $this->request->getGet('q'));
        $kategori = (int) $this->request->getGet('kategori');
        $dari     = (string) $this->request->getGet('dari');
        $urut     = (string) $this->request->getGet('urut');

        // susun query
        $model = (new EventModel())->katalog();
        if ($q !== '') {
            $model->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)->orLike('events.address', $q)->groupEnd();
        }
        if ($kategori > 0) {
            $model->where('events.category_id', $kategori);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) === 1) {
            $model->where('events.event_date >=', $dari);
        }
        if ($urut === 'murah') {
            $model->orderBy('harga_mulai', 'ASC');
        } else {
            $model->orderBy('events.event_date', 'ASC');
        }
        $acara = $model->paginate(9);

        return view('events/index', [
            'acara' => $acara, 'pager' => $model->pager, 'kategori' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'q' => $q, 'kategoriId' => $kategori, 'dari' => $dari, 'urut' => $urut,
        ]);
    }

    // detail acara beserta kategori tiket
    public function show($slug)
    {
        $event = (new EventModel())->katalog()->where('events.slug', $slug)->first();
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }
        $tiket = (new TicketCategoryModel())->where('event_id', $event['id'])->where('status', 'active')->orderBy('price', 'ASC')->findAll();

        return view('events/show', ['event' => $event, 'tiket' => $tiket]);
    }
}
