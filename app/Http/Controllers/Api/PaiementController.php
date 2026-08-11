<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaiementRequest;
use App\Models\Facture;
use App\Models\Paiement;
use App\Support\RecapitulatifCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaiementController extends Controller
{
    /** GET /api/factures/{facture}/paiements */
    public function index(Facture $facture)
    {
        return $facture->paiements()->orderByDesc('date_paiement')->get();
    }

    /** POST /api/factures/{facture}/paiements */
    public function store(StorePaiementRequest $request, Facture $facture)
    {
        return DB::transaction(function () use ($request, $facture) {
            $paiement = $facture->paiements()->create([
                ...$request->validated(),
                'agent_id' => $request->user()?->id,
            ]);

            $facture->refresh();
            $totalPaye = (float) $facture->paiements()->sum('montant');
            $facture->montant_paye = $totalPaye;
            $facture->statut = $totalPaye >= (float) $facture->total_ttc ? 'payee' : 'non_payee';
            $facture->save();

            // montant_paye affiché dans le récapitulatif -> invalider le cache concerné.
            RecapitulatifCache::forget($facture->mois, $facture->annee, $facture->site_id);

            return response()->json([
                'message' => 'Paiement enregistré.',
                'paiement' => $paiement,
                'facture' => $facture->fresh(),
            ], 201);
        });
    }

    /** DELETE /api/paiements/{paiement} */
    public function destroy(Paiement $paiement)
    {
        $facture = $paiement->facture;
        $paiement->delete();

        $totalPaye = (float) $facture->paiements()->sum('montant');
        $facture->montant_paye = $totalPaye;
        $facture->statut = $totalPaye >= (float) $facture->total_ttc ? 'payee' : 'non_payee';
        $facture->save();

        RecapitulatifCache::forget($facture->mois, $facture->annee, $facture->site_id);

        return response()->json(['message' => 'Paiement supprimé.']);
    }
}
