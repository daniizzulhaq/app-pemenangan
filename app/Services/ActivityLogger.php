<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Mencatat aksi penting ke tabel activity_logs.
 */
class ActivityLogger
{
    public const LOGIN = 'login';
    public const LOGOUT = 'logout';
    public const CREATE = 'create';
    public const UPDATE = 'update';
    public const DELETE = 'delete';
    public const RESET_PASSWORD = 'reset_password';
    public const CHANGE_PASSWORD = 'change_password';
    public const ACTIVATE = 'activate';
    public const DEACTIVATE = 'deactivate';
    public const EXPORT = 'export';
    public const IMPORT = 'import';

    public const LABELS = [
        self::LOGIN => 'Login',
        self::LOGOUT => 'Logout',
        self::CREATE => 'Tambah',
        self::UPDATE => 'Ubah',
        self::DELETE => 'Hapus',
        self::RESET_PASSWORD => 'Reset Password',
        self::CHANGE_PASSWORD => 'Ganti Password',
        self::ACTIVATE => 'Aktifkan',
        self::DEACTIVATE => 'Nonaktifkan',
        self::EXPORT => 'Export',
        self::IMPORT => 'Import',
    ];

    public function __construct(private readonly Request $request) {}

    /** @param array<string, mixed> $properties */
    public function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $causer = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $causer?->id ?? $this->request->user()?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 250),
            'properties' => $properties ?: null,
            'ip_address' => $this->request->ip(),
            'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
        ]);
    }
}
