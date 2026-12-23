<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table         = 'events';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = ['organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'event_date', 'start_time', 'end_time', 'venue', 'address', 'status'];

    // acara yang tampil di katalog publik: published dan belum lewat, lengkap dengan harga termurah
    public function katalog()
    {
        return $this->select('events.*, event_categories.category_name,
            (SELECT MIN(price) FROM ticket_categories t WHERE t.event_id = events.id AND t.status = \'active\') AS harga_mulai,
            (SELECT COALESCE(SUM(quota - reserved_qty - sold_qty),0) FROM ticket_categories t WHERE t.event_id = events.id AND t.status = \'active\') AS sisa_total', false)
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));
    }
}
