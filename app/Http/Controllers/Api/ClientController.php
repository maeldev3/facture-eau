<?php

namespace App\Http\Controllers\Api;

use App\Exports\ClientsExport;
use App\Exports\ClientsImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Imports\ClientsImport;
use App\Models\Client;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ClientController extends Controller
{
    /**
     * GET /api/clients
     * Le filtrage par site d'un utilisateur non-SuperAdmin est déjà garanti par
     * le scope global du modèle Client (BelongsToOwnSite) : inutile de le
     * refaire ici. Le paramètre ?site_id= ne sert donc plus qu'à un SuperAdmin
     * pour filtrer sur un site précis (pour les autres, il est de toute façon
     * neutralisé par le scope, au pire ne renvoie rien s'il diffère de leur site).
     */
    public function index(Request $request)
    {
        $clients = Client::with('site')
            ->when($request->site_id, fn ($q) => $q->where('site_id', $request->site_id))
            ->when($request->categorie, fn ($q) => $q->where('categorie', $request->categorie))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($qq) use ($request) {
                    $qq->where('nom', 'like', "%{$request->search}%")
                        ->orWhere('prenom', 'like', "%{$request->search}%")
                        ->orWhere('ref_client', 'like', "%{$request->search}%")
                        ->orWhere('code_client', 'like', "%{$request->search}%");
                });
            })
            ->orderBy('nom')
            ->paginate($request->integer('per_page', 20));

        return ClientResource::collection($clients);
    }

    /** POST /api/clients */
    public function store(StoreClientRequest $request)
    {
        $data = $request->validated();

        // Un utilisateur non-SuperAdmin ne peut créer un client QUE pour son
        // propre site, quelle que soit la valeur de site_id envoyée par le
        // client HTTP (Flutter/Nuxt) : on l'écrase côté serveur.
        if (! $request->user()->isSuperAdmin()) {
            $data['site_id'] = $request->user()->site_id;
        }

        $client = Client::create($data);

        return new ClientResource($client->load('site'));
    }

    /**
     * GET /api/clients/{client}
     * Le Route Model Binding applique automatiquement le scope de site : un
     * client d'un autre site renvoie une 404, pas une fuite de données.
     */
    public function show(Client $client)
    {
        return new ClientResource($client->load('site'));
    }

    /** PUT/PATCH /api/clients/{client} */
    public function update(UpdateClientRequest $request, Client $client)
    {
        $data = $request->validated();

        // Même règle qu'à la création : un non-SuperAdmin ne peut pas faire
        // "voyager" un client vers un autre site en modifiant site_id.
        if (! $request->user()->isSuperAdmin()) {
            $data['site_id'] = $client->site_id;
        }

        $client->update($data);

        return new ClientResource($client->load('site'));
    }

    /** DELETE /api/clients/{client} */
    public function destroy(Client $client)
    {
        $client->delete();

        return response()->json(['message' => 'Client supprimé.']);
    }

    /**
     * POST /api/clients/bulk-delete  { ids: [1,2,3] }
     * Le scope global filtre déjà whereIn() : les ids d'un autre site sont
     * silencieusement ignorés (non supprimés), le compteur retourné reflète
     * uniquement ce qui a réellement été supprimé.
     */
    public function bulkDelete(Request $request)
    {
        $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer']]);

        $count = Client::whereIn('id', $request->ids)->delete();

        return response()->json(['message' => "{$count} client(s) supprimé(s)."]);
    }

    /**
     * GET /api/clients/export
     * ClientsExport interroge Client::query(), qui porte le scope global :
     * un agent ne peut donc exporter que les clients de son propre site.
     */
    public function export(Request $request)
    {
        return Excel::download(new ClientsExport($request->all()), 'clients_'.now()->format('Y-m-d_His').'.xlsx');
    }

    /**
     * GET /api/clients/import/template
     * Télécharge un fichier Excel vierge (avec une ligne d'exemple) contenant
     * les colonnes attendues pour l'import de clients.
     */
    public function importTemplate()
    {
        return Excel::download(new ClientsImportTemplateExport(), 'modele_import_clients.xlsx');
    }

    /**
     * POST /api/clients/import  (multipart/form-data : champ "file")
     * Import (création + mise à jour) en masse de clients depuis un fichier
     * Excel/CSV. Voir App\Imports\ClientsImport pour le détail des règles
     * (upsert par ref_client, scoping par site, colonne Site par nom ou id...).
     *
     * ?dry_run=1 : valide le fichier et retourne le rapport prévisionnel SANS
     * rien écrire en base, pour vérifier un fichier avant l'import réel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ]);

        $import = new ClientsImport($request->user(), $request->boolean('dry_run'));
        Excel::import($import, $request->file('file'));

        return response()->json([
            'dry_run' => $request->boolean('dry_run'),
            'crees' => $import->created,
            'mis_a_jour' => $import->updated,
            'lignes_en_erreur' => count($import->errors),
            'erreurs' => $import->errors,
            'message' => $request->boolean('dry_run')
                ? "Vérification : {$import->created} création(s) et {$import->updated} mise(s) à jour seraient effectuées."
                : "{$import->created} client(s) créé(s), {$import->updated} mis à jour, ".count($import->errors).' ligne(s) en erreur.',
        ]);
    }
}
