<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwnSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sécurité : ce modèle est automatiquement filtré par site via BelongsToOwnSite
 * (voir app/Models/Scopes/OwnSiteScope.php). Un utilisateur non-SuperAdmin ne
 * peut ni lister, ni afficher (show), ni modifier, ni supprimer un client d'un
 * autre site, y compris via Route Model Binding (`Client $client` en paramètre
 * de contrôleur renvoie une 404 automatiquement si hors périmètre).
 */
class Client extends Model
{
    use BelongsToOwnSite, HasFactory, SoftDeletes;

    protected $fillable = [
        'ref_client', 'code_client', 'nom', 'prenom', 'adresse', 'fokontany',
        'telephone', 'email', 'categorie', 'ref_compteur', 'site_id',
        'is_solvable', 'is_active',
    ];

    protected $casts = [
        'is_solvable' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function releves(): HasMany
    {
        return $this->hasMany(Releve::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    public function getNomCompletAttribute(): string
    {
        return trim($this->nom.' '.$this->prenom);
    }

    /** Dernier relevé enregistré (pour préremplir l'ancien index du mois suivant) */
    public function dernierReleve(): ?Releve
    {
        return $this->releves()->orderByDesc('annee')->orderByDesc('mois')->first();
    }
}
