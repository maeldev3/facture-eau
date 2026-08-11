<?php

namespace App\Models;

use App\Models\Concerns\IsOwnSiteRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sécurité : un utilisateur non-SuperAdmin ne voit/ne peut cibler que SON
 * propre site (voir OwnSiteRecordScope). La création et la suppression de
 * sites restent en plus réservées au rôle SuperAdmin au niveau des routes
 * (voir routes/api.php).
 */
class Site extends Model
{
    use HasFactory, IsOwnSiteRecord;

    protected $fillable = [
        'nom', 'agence', 'telephone', 'email', 'siege', 'adresse',
        'tarif_bp', 'tarif_bs',
    ];

    protected $casts = [
        'tarif_bp' => 'decimal:2',
        'tarif_bs' => 'decimal:2',
    ];

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function releves(): HasMany
    {
        return $this->hasMany(Releve::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    public function configTaxe(): HasMany
    {
        return $this->hasMany(ConfigTaxe::class);
    }

    /** Tarif applicable (Ar/m3) selon la catégorie du client */
    public function tarifPour(string $categorie): float
    {
        return $categorie === 'BS' ? (float) $this->tarif_bs : (float) $this->tarif_bp;
    }
}
