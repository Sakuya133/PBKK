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
        \App\Validation\PasswordRules::class,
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

    // ---- Autentikasi (aturan dan pesan mengikuti HOL) ----

    /** @var array<string,string> */
    public array $register = [
        'name'             => 'required|min_length[3]|max_length[100]',
        'email'            => 'required|valid_email|is_unique[users.email]|max_length[100]', // max_length: tambahan
        'password'         => 'required|min_length[8]',
        'password_confirm' => 'required|matches[password]',
        // tambahan (bukan HOL): phone dan address bersifat opsional
        'phone'            => 'permit_empty|regex_match[/^(\+62|62|0)8[1-9][0-9]{6,10}$/]',
        'address'          => 'permit_empty|max_length[500]',
    ];

    /** @var array<string,array<string,string>> */
    public array $register_errors = [
        'name' => [
            'required'   => 'Nama wajib diisi.',
            'min_length' => 'Nama minimal 3 karakter.',
            'max_length' => 'Nama maksimal 100 karakter.',
        ],
        'email' => [
            'required'    => 'Email wajib diisi.',
            'valid_email' => 'Format email tidak valid.',
            'max_length'  => 'Email maksimal 100 karakter.',
            'is_unique'   => 'Email sudah terdaftar.',
        ],
        'password' => [
            'required'   => 'Password wajib diisi.',
            'min_length' => 'Password minimal 8 karakter.',
        ],
        'password_confirm' => [
            'required' => 'Konfirmasi password wajib diisi.',
            'matches'  => 'Konfirmasi password tidak sama.',
        ],
        'phone'   => ['regex_match' => 'Nomor telepon tidak valid. Contoh: 081234567890 atau +6281234567890.'],
        'address' => ['max_length' => 'Alamat maksimal 500 karakter.'],
    ];

    /** @var array<string,string> */
    public array $login = [
        'email'    => 'required|valid_email',
        'password' => 'required',
    ];

    /** @var array<string,array<string,string>> */
    public array $login_errors = [
        'email'    => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.'],
        'password' => ['required' => 'Password wajib diisi.'],
    ];

    /** @var array<string,string> */
    public array $profile = [
        'name'    => 'required|min_length[3]|max_length[100]',
        'phone'   => 'permit_empty|regex_match[/^(\+62|62|0)8[1-9][0-9]{6,10}$/]',
        'address' => 'permit_empty|max_length[500]',
    ];

    /** @var array<string,array<string,string>> */
    public array $profile_errors = [
        'name'  => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.', 'max_length' => 'Nama maksimal 100 karakter.'],
        'phone' => ['regex_match' => 'Nomor telepon tidak valid. Contoh: 081234567890 atau +6281234567890.'],
        'address' => ['max_length' => 'Alamat maksimal 500 karakter.'],
    ];

    /** @var array<string,string> */
    public array $password_change = [
        'current_password'     => 'required',
        'new_password'         => 'required|min_length[8]|differs[current_password]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]|not_common',
        'new_password_confirm' => 'required|matches[new_password]',
    ];

    /** @var array<string,array<string,string>> */
    public array $password_change_errors = [
        'current_password' => ['required' => 'Password lama wajib diisi.'],
        'new_password'     => [
            'required'    => 'Password baru wajib diisi.',
            'min_length'  => 'Password baru minimal 8 karakter.',
            'differs'     => 'Password baru tidak boleh sama dengan password lama.',
            'regex_match' => 'Password baru harus mengandung huruf dan angka.',
            'not_common'  => 'Password terlalu umum. Pilih password lain.',
        ],
        'new_password_confirm' => ['required' => 'Konfirmasi password wajib diisi.', 'matches' => 'Konfirmasi password tidak sama.'],
    ];
}
