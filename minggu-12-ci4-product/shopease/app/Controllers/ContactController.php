<?php

namespace App\Controllers;

use App\Models\ContactMessageModel;

class ContactController extends BaseController
{
    public function index(): string
    {
        return view('pages/contact', ['errors' => session('errors') ?? []]);
    }

    /**
     * Filter yang berjalan sebelum method ini: csrf, honeypot, throttle.
     * Di sini hanya validasi, simpan lewat model, lalu redirect (pola PRG).
     */
    public function send()
    {
        if (! $this->validate('contact')) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        model(ContactMessageModel::class)->insert([
            'name'       => trim((string) $this->request->getPost('nama')),
            'email'      => trim((string) $this->request->getPost('email')),
            'subject'    => trim((string) $this->request->getPost('subjek')),
            'message'    => trim((string) $this->request->getPost('pesan')),
            'ip_address' => $this->request->getIPAddress(),
        ]);

        return redirect()->to(url_to('contact'))
            ->with('success', 'Terima kasih. Pesan Anda sudah kami terima dan akan dibalas dalam 1 x 24 jam.');
    }
}
