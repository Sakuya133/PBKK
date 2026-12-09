<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Validation\StrictRules\CreditCardRules;
use CodeIgniter\Validation\StrictRules\FileRules;
use CodeIgniter\Validation\StrictRules\FormatRules;
use CodeIgniter\Validation\StrictRules\Rules;

class Validation extends BaseConfig
{
    // --------------------------------------------------------------------
    // Setup
    // --------------------------------------------------------------------

    /**
     * Stores the classes that contain the
     * rules that are available.
     *
     * @var list<string>
     */
    public array $ruleSets = [
        Rules::class,
        FormatRules::class,
        FileRules::class,
        CreditCardRules::class,
    ];

    /**
     * Specifies the views that are used to display the
     * errors.
     *
     * @var array<string, string>
     */
    public array $templates = [
        'list'   => 'CodeIgniter\Validation\Views\list',
        'single' => 'CodeIgniter\Validation\Views\single',
    ];

    // --------------------------------------------------------------------
    // Rules
    // --------------------------------------------------------------------

    /** Aturan form kontak. */
    public array $contact = [
        'nama'   => 'required|min_length[3]|max_length[80]',
        'email'  => 'required|valid_email|max_length[120]',
        'subjek' => 'required|min_length[3]|max_length[100]',
        'pesan'  => 'required|min_length[10]|max_length[1000]',
    ];

    /** Pesan error Bahasa Indonesia untuk form kontak. */
    public array $contact_errors = [
        'nama' => [
            'required'   => 'Nama wajib diisi.',
            'min_length' => 'Nama minimal 3 karakter.',
            'max_length' => 'Nama maksimal 80 karakter.',
        ],
        'email' => [
            'required'    => 'Email wajib diisi.',
            'valid_email' => 'Format email tidak valid.',
            'max_length'  => 'Email maksimal 120 karakter.',
        ],
        'subjek' => [
            'required'   => 'Subjek wajib diisi.',
            'min_length' => 'Subjek minimal 3 karakter.',
            'max_length' => 'Subjek maksimal 100 karakter.',
        ],
        'pesan' => [
            'required'   => 'Pesan wajib diisi.',
            'min_length' => 'Pesan minimal 10 karakter.',
            'max_length' => 'Pesan maksimal 1000 karakter.',
        ],
    ];
}
