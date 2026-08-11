<?php

namespace App\Exports;

use App\Models\Releve;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RelevesExport implements FromQuery, ShouldAutoSize, WithChunkReading, WithHeadings, WithMapping, WithStyles
{
    public function __construct(protected array $filters = []) {}

    public function query()
    {
        return Releve::query()->with(['client', 'site'])
            ->when($this->filters['site_id'] ?? null, fn ($q, $v) => $q->where('site_id', $v))
            ->when($this->filters['mois'] ?? null, fn ($q, $v) => $q->where('mois', $v))
            ->when($this->filters['annee'] ?? null, fn ($q, $v) => $q->where('annee', $v))
            ->orderByDesc('annee')->orderByDesc('mois');
    }

    public function chunkSize(): int
    {
        return 500;
    }

    public function headings(): array
    {
        return ['Client', 'Code Client', 'Site', 'Mois', 'Année', 'Ancien Index', 'Nouvel Index', 'Consommation (m3)'];
    }

    public function map($releve): array
    {
        return [
            $releve->client->nom_complet ?? '',
            $releve->client->code_client ?? '',
            $releve->site->nom ?? '',
            $releve->mois,
            $releve->annee,
            (float) $releve->ancien_index,
            (float) $releve->nouvel_index,
            (float) $releve->consommation,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return ['1' => ['font' => ['bold' => true]]];
    }
}
