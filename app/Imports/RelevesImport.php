<?php

namespace App\Imports;

use App\Models\Client;
use App\Models\Releve;
use App\Models\User;
use App\Services\FactureService;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;

/**
 * Import (création + mise à jour) des relevés depuis un fichier Excel/CSV.
 *
 * Le client est identifié par `code_client` (ou `ref_client` si fourni à la
 * place). Comme Client porte le scope BelongsToOwnSite, un non-SuperAdmin qui
 * référence le code d'un client d'un autre site obtient simplement "client
 * introuvable" (pas de fuite d'information inter-site).
 *
 * Si `ancien_index` est vide, il est prérempli avec le dernier `nouvel_index`
 * connu du client (même règle que ReleveController::ancienIndexParDefaut).
 *
 * Upsert sur (client_id, mois, annee), comme la contrainte unique en base.
 */
class RelevesImport implements OnEachRow, WithChunkReading, WithHeadingRow
{
    public int $created = 0;

    public int $updated = 0;

    /** @var array<int, array{ligne:int, erreurs:array<int,string>}> */
    public array $errors = [];

    public function __construct(
        protected User $utilisateur,
        protected FactureService $factureService,
        protected bool $dryRun = false
    ) {}

    public function onRow(Row $row): void
    {
        $numeroLigne = $row->getIndex() + 2;
        $ligne = $row->toArray();

        if (collect($ligne)->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->isEmpty()) {
            return;
        }

        $identifiant = trim((string) ($ligne['code_client'] ?? $ligne['ref_client'] ?? ''));
        // IMPORTANT : le orWhere est groupé dans une closure pour ne pas casser
        // le scope global BelongsToOwnSite (sans ça, "code_client = X OR ref_client
        // = X AND site_id = Y" serait interprété comme "code_client = X OR
        // (ref_client = X AND site_id = Y)" à cause de la priorité de AND sur OR,
        // ce qui laisserait passer un client d'un autre site). Ainsi groupé, un
        // code d'un autre site n'est simplement pas trouvé pour un non-SuperAdmin.
        $client = $identifiant !== ''
            ? Client::where(fn ($q) => $q->where('code_client', $identifiant)->orWhere('ref_client', $identifiant))->first()
            : null;

        $validator = Validator::make($ligne, [
            'code_client' => ['required_without:ref_client'],
            'mois' => ['required', 'integer', 'between:1,12'],
            'annee' => ['required', 'integer', 'digits:4'],
            'nouvel_index' => ['required', 'numeric', 'min:0'],
            'ancien_index' => ['nullable', 'numeric', 'min:0'],
            'date_releve' => ['nullable', 'date'],
        ]);

        if ($client === null) {
            $validator->errors()->add('code_client', 'Client introuvable pour ce code/référence.');
        }

        if ($validator->fails()) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => $validator->errors()->all()];

            return;
        }

        $ancienIndex = $ligne['ancien_index'] !== null && $ligne['ancien_index'] !== ''
            ? (float) $ligne['ancien_index']
            : $this->factureService->ancienIndexParDefaut($client);
        $nouvelIndex = (float) $ligne['nouvel_index'];

        if ($nouvelIndex < $ancienIndex) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => ['Le nouvel index ne peut pas être inférieur à l\'ancien index.']];

            return;
        }

        $existant = Releve::where('client_id', $client->id)
            ->where('mois', (int) $ligne['mois'])
            ->where('annee', (int) $ligne['annee'])
            ->first();

        if ($this->dryRun) {
            $existant ? $this->updated++ : $this->created++;

            return;
        }

        try {
            Releve::updateOrCreate(
                ['client_id' => $client->id, 'mois' => (int) $ligne['mois'], 'annee' => (int) $ligne['annee']],
                [
                    'site_id' => $client->site_id,
                    'ancien_index' => $ancienIndex,
                    'nouvel_index' => $nouvelIndex,
                    'date_releve' => ! empty($ligne['date_releve']) ? $ligne['date_releve'] : now()->toDateString(),
                    'agent_id' => $this->utilisateur->id,
                    'remarque' => $ligne['remarque'] ?? null,
                ]
            );
            $existant ? $this->updated++ : $this->created++;
        } catch (\Throwable $e) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => ['Erreur d\'enregistrement : '.$e->getMessage()]];
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }
}
