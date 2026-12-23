<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

class HomeController extends BaseController
{
    // beranda: acara unggulan dan kategori
    public function index()
    {
        $acara = (new EventModel())->katalog()->orderBy('events.event_date', 'ASC')->limit(6)->find();

        return view('home/index', ['acara' => $acara, 'kategori' => (new EventCategoryModel())->orderBy('category_name')->findAll()]);
    }
}
