<?php

namespace App\Models;

use App\Support\RolePermissionService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Cache lookup AkunPengguna per username dalam satu siklus request.
     *
     * @var array<string, AkunPengguna|null>
     */
    protected static array $accountCache = [];

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            if ($user->isProtectedAdmin()) {
                throw new \RuntimeException("Akun Administrator sistem (@{$user->username}) dilindungi secara permanen dan tidak dapat dihapus.");
            }
        });
    }

    public static function clearAccountCache(): void
    {
        self::$accountCache = [];
    }

    public function isProtectedAdmin(): bool
    {
        return strtolower(trim((string) $this->role)) === 'administrator'
            || strtolower(trim((string) $this->username)) === 'admin';
    }

    public function resolveLinkedAkun(): ?AkunPengguna
    {
        $uname = (string) $this->username;
        if ($uname === '') {
            return null;
        }

        if (! array_key_exists($uname, self::$accountCache)) {
            self::$accountCache[$uname] = AkunPengguna::where('nama_pengguna', $uname)->first();
        }

        return self::$accountCache[$uname];
    }

    public function akunPengguna(): AkunPengguna
    {
        $peran = RolePermissionService::normalizeRole($this->role);

        $akun = AkunPengguna::firstOrCreate(
            ['nama_pengguna' => $this->username],
            [
                'nama_lengkap' => $this->name,
                'surel' => $this->email,
                'kata_sandi' => $this->password ?: Hash::make('password'),
                'peran' => $peran,
                'status_akun' => 'aktif',
                'terakhir_masuk' => now(),
            ]
        );

        self::$accountCache[(string) $this->username] = $akun;

        return $akun;
    }

    public function akunPenggunaId(): int
    {
        return (int) $this->akunPengguna()->akun_pengguna_id;
    }

    public function normalizedRole(): string
    {
        if (strtolower(trim((string) $this->username)) === 'admin') {
            return 'administrator';
        }

        $akun = $this->resolveLinkedAkun();

        return RolePermissionService::normalizeRole($akun?->peran ?? $this->role);
    }

    public function isAdministrator(): bool
    {
        return $this->normalizedRole() === 'administrator';
    }

    public function isKoorIt(): bool
    {
        return $this->normalizedRole() === 'ketua_it';
    }

    public function canAccess(string $permission): bool
    {
        return RolePermissionService::can($this->normalizedRole(), $permission);
    }

    public function defaultHomeRoute(): string
    {
        $candidates = [
            ['dashboard.view', fn () => route('dashboard')],
            ['assets.view', fn () => route('assets.index', ['kategori' => 'PC'])],
            ['kerusakan.view', fn () => route('kerusakan.index')],
            ['preventive.jadwal', fn () => route('preventive.page', ['page' => 'jadwal'])],
            ['preventive.checklist', fn () => route('preventive.page', ['page' => 'checklist'])],
            ['qr.scan', fn () => route('validation.page', ['page' => 'pemindaian-qr'])],
            ['validasi.ketua', fn () => route('validation.page', ['page' => 'validasi-ketua'])],
            ['penilaian.view', fn () => route('penilaian.index')],
            ['master.karyawan', fn () => route('karyawan.index')],
            ['master.departemen', fn () => route('departemen.index')],
            ['settings.manage', fn () => route('settings')],
        ];

        foreach ($candidates as [$perm, $resolver]) {
            if ($this->canAccess($perm)) {
                return $resolver();
            }
        }

        return route('dashboard');
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name ?: 'Admin IT'));
        $first = mb_substr($words[0] ?? 'A', 0, 1);
        $second = mb_substr($words[1] ?? ($words[0] ?? 'I'), isset($words[1]) ? 0 : 1, 1);

        return mb_strtoupper($first . ($second ?: 'I'));
    }

    public function roleLabel(): string
    {
        return RolePermissionService::roleLabel($this->normalizedRole());
    }

    public function isKetuaIt(): bool
    {
        return $this->isAdministrator()
            || ($this->normalizedRole() === 'ketua_it' && $this->canAccess('validasi.ketua'));
    }
}
