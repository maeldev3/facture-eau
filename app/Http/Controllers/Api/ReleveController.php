<?php

namespace App\Http\Controllers\Api;

use App\Exports\RelevesExport;
use App\Exports\RelevesImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReleveRequest;
use App\Http\Requests\UpdateReleveRequest;
use App\Http\Resources\ReleveResource;
use App\Imports\RelevesImport;
use App\Models\Client;
use App\Models\Releve;
use App\Services\FactureService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReleveController extends Controller
{
    public function __construct(protected FactureService $factureService) {}

    /** GET /api/releves */
    public function index(Request $request)
    {
        $releves = Releve::with(['client', 'site'])
            ->when($request->site_id, fn ($q) => $q->where('site_id', $request->site_id))
            ->when($request->client_id, fn ($q) => $q->where('client_id', $request->client_id))
            ->when($request->mois, fn ($q) => $q->where('mois', $request->mois))
            ->when($request->annee, fn ($q) => $q->where('annee', $request->annee))
            ->orderByDesc('annee')->orderByDesc('mois')
            ->paginate($request->integer('per_page', 20));

        return ReleveResource::collection($releves);
    }

    /**
     * GET /api/releves/ancien-index?client_id=..
     * Retourne l'ancien index par défaut (= dernier nouvel index enregistré) pour préremplir un relevé.
     */
    public function ancienIndexParDefaut(Request $request)
    {
        $request->validate(['client_id' => ['required', 'exists:clients,id']]);
        $client = Client::findOrFail($request->client_id);

        return response()->json([
            'client_id' => $client->id,
            'ancien_index' => $this->factureService->ancienIndexParDefaut($client),
        ]);
    }

    /** POST /api/releves */
    public function store(StoreReleveRequest $request)
    {
        $client = Client::findOrFail($request->client_id);

        $ancienIndex = $request->ancien_index ?? $this->factureService->ancienIndexParDefaut($client);

        $releve = Releve::create([
            'client_id' => $client->id,
            'site_id' => $client->site_id,
            'mois' => $request->mois,
            'annee' => $request->annee,
            'ancien_index' => $ancienIndex,
            'nouvel_index' => $request->nouvel_index,
            'date_releve' => $request->date_releve ?? now()->toDateString(),
            'agent_id' => $request->user()?->id,
            'remarque' => $request->remarque,
        ]);

        return new ReleveResource($releve->load(['client', 'site']));
    }

    /** GET /api/releves/{releve} */
    public function show(Releve $releve)
    {
        return new ReleveResource($releve->load(['client', 'site']));
    }

    /** PUT/PATCH /api/releves/{releve} */
    public function update(UpdateReleveRequest $request, Releve $releve)
    {
        $releve->update($request->validated());

        return new ReleveResource($releve->load(['client', 'site']));
    }

    /** DELETE /api/releves/{releve} */
    public function destroy(Releve $releve)
    {
        $releve->delete();

        return response()->json(['message' => 'Relevé supprimé.']);
    }

    /** POST /api/releves/bulk-delete */
    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => ['required', 'array', 'min:1']]);
        $count = Releve::whereIn('id', $request->ids)->delete();

        return response()->json(['message' => "{$count} relevé(s) supprimé(s)."]);
    }

    /** GET /api/releves/export */
    public function export(Request $request)
    {
        return Excel::download(new RelevesExport($request->all()), 'releves_'.now()->format('Y-m-d_His').'.xlsx');
    }

    /** GET /api/releves/import/template */
    public function importTemplate()
    {
        return Excel::download(new RelevesImportTemplateExport(), 'modele_import_releves.xlsx');
    }

    /**
     * POST /api/releves/import  (multipart/form-data : champ "file")
     * Import (création + mise à jour) en masse de relevés depuis un fichier
     * Excel/CSV, préalable pratique à une génération de factures en lot
     * (voir FactureController::genererEnLot). Voir App\Imports\RelevesImport.
     *
     * ?dry_run=1 : rapport prévisionnel sans écriture en base.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ]);

        $import = new RelevesImport($request->user(), $this->factureService, $request->boolean('dry_run'));
        Excel::import($import, $request->file('file'));

        return response()->json([
            'dry_run' => $request->boolean('dry_run'),
            'crees' => $import->created,
            'mis_a_jour' => $import->updated,
            'lignes_en_erreur' => count($import->errors),
            'erreurs' => $import->errors,
            'message' => $request->boolean('dry_run')
                ? "Vérification : {$import->created} création(s) et {$import->updated} mise(s) à jour seraient effectuées."
                : "{$import->created} relevé(s) créé(s), {$import->updated} mis à jour, ".count($import->errors).' ligne(s) en erreur.',
        ]);
    }
}
