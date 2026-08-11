<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOwnSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sécurité : filtré par site via BelongsToOwnSite (voir Client.php pour le détail).
 * Un relevé ("tâche" de terrain d'un agent) d'un autre site est invisible et
 * inaccessible pour tout utilisateur non-SuperAdmin.
 */
class Releve extends Model
{
    use BelongsToOwnSite, HasFactory;

    protected $fillable = [
        'client_id', 'site_id', 'mois', 'annee',
        'ancien_index', 'nouvel_index', 'date_releve', 'agent_id', 'remarque',
    ];

    protected $casts = [
        'ancien_index' => 'decimal:3',
        'nouvel_index' => 'decimal:3',
        'consommation' => 'decimal:3',
        'date_releve' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function facture(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Facture::class);
    }
}
