<?php

namespace App\Models;

use App\Models\Scopes\OwnSiteScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Sécurité : Paiement n'a pas de colonne site_id propre, il hérite du site de
 * sa Facture. On ne peut donc pas utiliser directement BelongsToOwnSite/OwnSiteScope
 * (qui filtrent sur $table.site_id) : on filtre ici via whereHas('facture', ...)
 * avec les mêmes règles (SuperAdmin = tout, sinon uniquement le site de l'utilisateur).
 */
class Paiement extends Model
{
    use HasFactory;

    protected $fillable = [
        'facture_id', 'montant', 'date_paiement', 'mode_paiement',
        'reference', 'agent_id', 'notes',
    ];

    protected $casts = [
        'date_paiement' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('ownSiteViaFacture', function ($builder) {
            $user = Auth::user();

            if (! $user instanceof User || $user->isSuperAdmin()) {
                return;
            }

            if ($user->site_id) {
                $builder->whereHas('facture', function ($q) use ($user) {
                    $q->withoutGlobalScope(OwnSiteScope::class)->where('site_id', $user->site_id);
                });
            } else {
                $builder->whereRaw('1 = 0');
            }
        });
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }
}
