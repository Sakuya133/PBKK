<?php

namespace App\Commands;

use App\Models\BookingModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

// php spark tiketin:expire  -> kedaluwarsakan booking pending yang melewati batas bayar
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'tiketin:expire';
    protected $description = 'Ubah booking pending yang lewat batas bayar menjadi Expired dan lepaskan stoknya.';

    public function run(array $params)
    {
        $jumlah = (new BookingModel())->expireOld();
        CLI::write($jumlah . ' booking dikedaluwarsakan.', $jumlah > 0 ? 'green' : 'yellow');
    }
}
