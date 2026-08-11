<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwnSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use BelongsToOwnSite, HasApiTokens, HasFactory, Notifiable;

    /**
     * Rôles possibles.
     * SUPERADMIN est le SEUL rôle qui échappe à l'isolation par site (voir OwnSiteScope).
     */
    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_AGENT = 'agent';

    public const ROLE_LECTEUR = 'lecteur';

    /** Tous les rôles valides. */
    public const ROLES = [
        self::ROLE_SUPERADMIN,
        self::ROLE_ADMIN,
        self::ROLE_AGENT,
        self::ROLE_LECTEUR,
    ];

    /** Rôles qu'un simple "admin" (de site) a le droit d'attribuer à un autre utilisateur. */
    public const ROLES_ASSIGNABLES_PAR_ADMIN = [
        self::ROLE_AGENT,
        self::ROLE_LECTEUR,
    ];

    protected $fillable = [
        'nom', 'prenom', 'email', 'password', 'role', 'site_id', 'avatar_url', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** Admin "de site" : gère son site (utilisateurs, config taxes...) mais reste isolé des autres sites. */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** SuperAdmin : seul rôle avec un accès total, tous sites confondus (voir OwnSiteScope). */
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isAgent(): bool
    {
        return $this->role === self::ROLE_AGENT;
    }

    public function isLecteur(): bool
    {
        return $this->role === self::ROLE_LECTEUR;
    }
}
