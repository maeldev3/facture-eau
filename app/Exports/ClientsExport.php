<?php

namespace App\Exports;

use App\Models\Client;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * FromQuery + WithChunkReading (au lieu de FromCollection) : le paquet Excel lit
 * et écrit les clients par lots de 500 au fur et à mesure, sans jamais charger
 * l'intégralité de la table clients en mémoire d'un coup. Indispensable dès que
 * la base grossit (plusieurs milliers de clients).
 */
class ClientsExport implements FromQuery, ShouldAutoSize, WithChunkReading, WithHeadings, WithMapping, WithStyles
{
    public function __construct(protected array $filters = []) {}

    public function query()
    {
        return Client::query()->with('site')
            ->when($this->filters['site_id'] ?? null, fn ($q, $v) => $q->where('site_id', $v))
            ->when($this->filters['categorie'] ?? null, fn ($q, $v) => $q->where('categorie', $v))
            ->orderBy('nom');
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function headings(): array
    {
        return [
            'Réf Client', 'Code Client', 'Nom', 'Prénom', 'Adresse', 'Fokontany',
            'Téléphone', 'Email', 'Catégorie', 'Réf Compteur', 'Site', 'Solvable',
        ];
    }

    public function map($client): array
    {
        return [
            $client->ref_client,
            $client->code_client,
            $client->nom,
            $client->prenom,
            $client->adresse,
            $client->fokontany,
            $client->telephone,
            $client->email,
            $client->categorie,
            $client->ref_compteur,
            $client->site->nom ?? '',
            $client->is_solvable ? 'Oui' : 'Non',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return ['1' => ['font' => ['bold' => true]]];
    }
}
