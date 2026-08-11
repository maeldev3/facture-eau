<?php

namespace App\Imports;

use App\Models\Client;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;

/**
 * Import (création + mise à jour) des clients depuis un fichier Excel/CSV.
 *
 * Règles :
 *  - Une ligne = un client, identifié par `ref_client` (clé d'upsert) : si le
 *    ref_client existe déjà (même soft-deleted), la ligne MET À JOUR le client
 *    au lieu d'échouer sur la contrainte unique.
 *  - Un utilisateur non-SuperAdmin ne peut importer QUE pour son propre site :
 *    la colonne "Site" du fichier est ignorée pour lui, site_id est forcé
 *    côté serveur (même règle que ClientController::store/update).
 *  - Colonne "Site" acceptée par nom (ex: "Manakara") ou par identifiant
 *    numérique ("site_id"), pour rester utilisable par quelqu'un qui ne
 *    connaît pas les IDs internes.
 *  - OnEachRow (plutôt que ToModel) : garde le contrôle ligne par ligne
 *    (upsert + rapport détaillé) sans laisser un import "tout ou rien" : une
 *    ligne invalide est reportée dans $errors et n'interrompt pas les
 *    suivantes.
 *  - $dryRun=true : valide et simule (compte création/mise à jour prévue)
 *    SANS rien écrire en base. Permet de vérifier un fichier avant import réel.
 */
class ClientsImport implements OnEachRow, WithChunkReading, WithHeadingRow
{
    public int $created = 0;

    public int $updated = 0;

    /** @var array<int, array{ligne:int, erreurs:array<int,string>}> */
    public array $errors = [];

    public function __construct(
        protected User $utilisateur,
        protected bool $dryRun = false
    ) {}

    public function onRow(Row $row): void
    {
        // getIndex() est 0-based à partir de la ligne de données (après l'entête) ;
        // +2 pour retrouver le vrai numéro de ligne Excel (1 = entête).
        $numeroLigne = $row->getIndex() + 2;
        $ligne = $row->toArray();

        // Ligne totalement vide (fréquent en fin de fichier Excel) -> ignorée silencieusement.
        if (collect($ligne)->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->isEmpty()) {
            return;
        }

        $siteId = $this->resoudreSiteId($ligne);
        $existant = ! empty($ligne['ref_client'])
            ? Client::withTrashed()->where('ref_client', trim((string) $ligne['ref_client']))->first()
            : null;

        $validator = Validator::make(
            array_merge($ligne, ['site_id' => $siteId]),
            [
                'ref_client' => ['required', 'string', 'max:100'],
                'code_client' => [
                    'required', 'string', 'max:100',
                    // Pas de withoutTrashed() : la contrainte unique en base porte aussi
                    // sur les clients soft-deleted, la validation doit refléter la même règle.
                    Rule::unique('clients', 'code_client')->ignore($existant?->id),
                ],
                'nom' => ['required', 'string', 'max:255'],
                'prenom' => ['nullable', 'string', 'max:255'],
                'adresse' => ['nullable', 'string'],
                'fokontany' => ['nullable', 'string', 'max:255'],
                'telephone' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:255'],
                'categorie' => ['required', 'in:BP,BS'],
                'ref_compteur' => ['nullable', 'string', 'max:100'],
                'site_id' => ['required', 'integer', 'exists:sites,id'],
            ],
            [
                'site_id.required' => 'Site introuvable ou non renseigné (colonne "Site" ou "site_id").',
                'site_id.exists' => 'Ce site n\'existe pas.',
            ]
        );

        if ($validator->fails()) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => $validator->errors()->all()];

            return;
        }

        $donnees = $validator->validated();
        $donnees['is_solvable'] = $this->interpreterBooleen($ligne['solvable'] ?? $ligne['is_solvable'] ?? true);
        $donnees['is_active'] = $this->interpreterBooleen($ligne['actif'] ?? $ligne['is_active'] ?? true);

        if ($this->dryRun) {
            $existant ? $this->updated++ : $this->created++;

            return;
        }

        try {
            Client::withTrashed()->updateOrCreate(['ref_client' => $donnees['ref_client']], $donnees);
            $existant ? $this->updated++ : $this->created++;
        } catch (\Throwable $e) {
            $this->errors[] = ['ligne' => $numeroLigne, 'erreurs' => ['Erreur d\'enregistrement : '.$e->getMessage()]];
        }
    }

    protected function resoudreSiteId(array $ligne): ?int
    {
        // Un non-SuperAdmin importe forcément pour son propre site (même règle
        // que ClientController::store) : toute colonne Site du fichier est ignorée.
        if (! $this->utilisateur->isSuperAdmin()) {
            return $this->utilisateur->site_id;
        }

        if (! empty($ligne['site_id']) && is_numeric($ligne['site_id'])) {
            return (int) $ligne['site_id'];
        }

        $nomSite = trim((string) ($ligne['site'] ?? ''));

        return $nomSite === '' ? null : Site::where('nom', $nomSite)->value('id');
    }

    protected function interpreterBooleen(mixed $valeur): bool
    {
        if (is_bool($valeur)) {
            return $valeur;
        }

        return in_array(mb_strtolower(trim((string) $valeur)), ['oui', 'yes', '1', 'true', 'vrai'], true);
    }

    /**
     * Lecture par paquets de 200 lignes : évite de charger tout le fichier en
     * mémoire d'un coup pour un import volumineux (cohérent avec le chunking
     * déjà utilisé côté export, voir ClientsExport).
     */
    public function chunkSize(): int
    {
        return 200;
    }
}
