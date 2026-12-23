<?php

namespace App\Models;

use CodeIgniter\Model;

/** Catatan audit autentikasi (tambahan, bukan bagian HOL). */
class AuthLogModel extends Model
{
    public const EVENTS = ['login_success', 'login_failed', 'locked', 'logout', 'register', 'password_changed', 'role_changed'];

    protected $table         = 'auth_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'email_attempted', 'event', 'ip_address', 'user_agent', 'detail', 'created_at'];
    protected $useTimestamps = false;

    /** Mencatat satu kejadian. IP dan user agent diambil dari request saat ini. */
    public function record(string $event, ?int $userId, ?string $email = null, array $detail = []): void
    {
        $request = service('request');
        $agent   = method_exists($request, 'getUserAgent') ? (string) $request->getUserAgent() : '';
        $this->insert([
            'user_id'         => $userId,
            'email_attempted' => $email !== null ? mb_substr($email, 0, 100) : null,
            'event'           => $event,
            'ip_address'      => $request->getIPAddress(),
            'user_agent'      => $agent !== '' ? mb_substr($agent, 0, 255) : null,
            'detail'          => $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    public function filtered(string $event = ''): self
    {
        $this->select('auth_logs.*, users.name AS user_name')
            ->join('users', 'users.id_user = auth_logs.user_id', 'left')
            ->orderBy('auth_logs.id', 'DESC');
        if (in_array($event, self::EVENTS, true)) {
            $this->where('auth_logs.event', $event);
        }

        return $this;
    }
}
