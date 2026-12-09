<?php

namespace App\Validation;

/** Aturan validasi password kustom untuk ubah password. */
class PasswordRules
{
    /** Menolak password yang ada pada daftar 20 password paling umum. */
    public function not_common(?string $str, ?string &$error = null): bool
    {
        $umum = require APPPATH . 'Data/common_passwords.php';
        if (in_array(strtolower((string) $str), $umum, true)) {
            $error = 'Password terlalu umum. Pilih password lain.';

            return false;
        }

        return true;
    }
}
