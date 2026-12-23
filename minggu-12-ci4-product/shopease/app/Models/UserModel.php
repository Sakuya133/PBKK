<?php

namespace App\Models;

use CodeIgniter\Model;

/** Model pengguna, mengikuti HOL Authentication. */
class UserModel extends Model
{
    public const ROLES = ['customer', 'operator', 'admin'];

    protected $table            = 'users';
    protected $primaryKey       = 'id_user';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    // Kolom failed_login_attempts dan locked_until adalah tambahan di luar HOL.
    protected $allowedFields    = ['name', 'email', 'password', 'role', 'phone', 'address', 'failed_login_attempts', 'locked_until'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /** Kolom aman untuk ditampilkan (tanpa password). */
    private const PUBLIC_COLUMNS = 'id_user, name, email, role, phone, address, created_at';

    public function findByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }

    /** Daftar pengguna untuk admin: tanpa kolom password, dengan pencarian nama atau email. */
    public function listForAdmin(string $q = ''): self
    {
        $this->select(self::PUBLIC_COLUMNS)->orderBy('created_at', 'DESC')->orderBy('id_user', 'DESC');
        if ($q !== '') {
            $this->groupStart()->like('name', $q)->orLike('email', $q)->groupEnd();
        }

        return $this;
    }

    /** @return array<string,int> jumlah user per role (semua role selalu ada). */
    public function countByRole(): array
    {
        $hasil = array_fill_keys(self::ROLES, 0);
        foreach ($this->builder()->select('role, COUNT(*) AS jumlah')->groupBy('role')->get()->getResultArray() as $r) {
            $hasil[$r['role']] = (int) $r['jumlah'];
        }

        return $hasil;
    }

    /** @return list<array{tanggal:string,jumlah:int}> registrasi 7 hari terakhir (termasuk hari ini). */
    public function registrationsLast7Days(): array
    {
        $dari = date('Y-m-d', strtotime('-6 days'));
        $rows = $this->builder()->select('DATE(created_at) AS tanggal, COUNT(*) AS jumlah')
            ->where('created_at >=', $dari . ' 00:00:00')->groupBy('DATE(created_at)')->get()->getResultArray();
        $peta = array_column($rows, 'jumlah', 'tanggal');
        $out  = [];
        for ($i = 6; $i >= 0; $i--) {
            $t     = date('Y-m-d', strtotime("-{$i} days"));
            $out[] = ['tanggal' => $t, 'jumlah' => (int) ($peta[$t] ?? 0)];
        }

        return $out;
    }

    /**
     * Ubah role user lain. Aturan: tidak boleh mengubah role diri sendiri,
     * tidak boleh menurunkan admin terakhir, role harus salah satu dari ROLES.
     *
     * @return array{ok:bool,message:string,from?:string}
     */
    public function changeRole(int $actorId, int $targetId, string $newRole): array
    {
        if (! in_array($newRole, self::ROLES, true)) {
            return ['ok' => false, 'message' => 'Role tidak valid.'];
        }
        if ($actorId === $targetId) {
            return ['ok' => false, 'message' => 'Kamu tidak bisa mengubah role dirimu sendiri.'];
        }
        $target = $this->find($targetId);
        if (! $target) {
            return ['ok' => false, 'message' => 'Pengguna tidak ditemukan.'];
        }
        if ($target['role'] === $newRole) {
            return ['ok' => false, 'message' => 'Role tidak berubah.'];
        }
        if ($target['role'] === 'admin' && $newRole !== 'admin' && $this->where('role', 'admin')->countAllResults() <= 1) {
            return ['ok' => false, 'message' => 'Admin terakhir tidak bisa diubah rolenya.'];
        }
        $this->update($targetId, ['role' => $newRole]);

        return ['ok' => true, 'message' => "Role {$target['name']} diubah dari {$target['role']} menjadi {$newRole}.", 'from' => $target['role']];
    }
}
