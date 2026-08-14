<?php

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;
use VnusWilliams\GeoCheckin\Models\AttendanceDay;

/**
 * Tableau de bord RH listant les synthèses journalières de présence.
 *
 * Filtrable par employé, période et statut, avec export CSV.
 * Les exports Excel (FastExcel) et PDF (DomPDF) peuvent être branchés par
 * l'application consommatrice en réutilisant ses propres patterns.
 *
 * Utilisation dans Squarhe :
 *     <livewire:geo-checkin::admin-attendance-report />
 */
new class extends Component
{
    /** @var string|null Identifiant de l'employé à filtrer. */
    public ?string $employeeId = null;

    /** @var string|null Date de début de période (YYYY-MM-DD). */
    public ?string $dateFrom = null;

    /** @var string|null Date de fin de période (YYYY-MM-DD). */
    public ?string $dateTo = null;

    /** @var string|null Statut de pointage à filtrer (valid, out_of_range, ...). */
    public ?string $status = null;

    /**
     * Résout l'identifiant de l'entreprise courante à partir de l'utilisateur
     * connecté (attribut `company_id` direct ou méthode `company()`, cf.
     * admin-work-location-manager). Aucune restriction quand il n'y a pas
     * d'utilisateur authentifié ou d'entreprise résolue.
     */
    protected function currentCompanyId(): ?string
    {
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $direct = $user->getAttribute('company_id');

        if (filled($direct)) {
            return $direct;
        }

        if (method_exists($user, 'company') && ($company = $user->company()) !== null) {
            return $company->getKey();
        }

        return null;
    }

    /**
     * Employés de l'entreprise courante, pour le filtre par employé.
     * Tous les employés du modèle configuré quand aucune entreprise n'est résolue.
     */
    public function getEmployeesProperty(): Collection
    {
        $employeeClass = config('geo-checkin.models.employee');
        $companyId = $this->currentCompanyId();

        return $employeeClass::query()
            ->select(['id', 'name'])
            ->when($companyId, fn (Builder $query) => $query->where('company_id', $companyId))
            ->orderBy('name')
            ->get();
    }

    /**
     * Synthèses journalières filtrées (500 résultats maximum par rendu).
     */
    public function getDaysProperty(): Collection
    {
        return $this->daysQuery()
            ->latest('date')
            ->limit(500)
            ->get();
    }

    /**
     * Requête de base appliquant les filtres actifs.
     *
     * En environnement multi-entreprises, le rapport est restreint aux employés
     * de l'entreprise courante pour éviter toute fuite de données entre clients.
     */
    protected function daysQuery(): Builder
    {
        $companyId = $this->currentCompanyId();

        return AttendanceDay::query()
            ->with('employee')
            ->when(
                $companyId,
                fn (Builder $query) => $query->whereHas(
                    'employee',
                    fn (Builder $employeeQuery) => $employeeQuery->where('company_id', $companyId),
                ),
            )
            ->when($this->employeeId, fn (Builder $query) => $query->forEmployee($this->employeeId))
            ->when($this->dateFrom && $this->dateTo, fn (Builder $query) => $query->between($this->dateFrom, $this->dateTo))
            ->when($this->status, fn (Builder $query) => $query->withStatus($this->status));
    }

    /**
     * Remet tous les filtres à zéro.
     */
    public function resetFilters(): void
    {
        $this->reset('employeeId', 'dateFrom', 'dateTo', 'status');
    }

    /**
     * Exporte les présences filtrées dans un fichier CSV (téléchargement).
     */
    public function exportCsv(): StreamedResponse
    {
        $headers = [
            'employe', 'date', 'site_id', 'arrivee', 'depart',
            'statut_arrivee', 'statut_depart', 'minutes_travaillees',
        ];

        $rows = $this->daysQuery()->get()->map(fn (AttendanceDay $day): array => [
            $day->employee?->name ?? $day->employee_id,
            $day->date->toDateString(),
            $day->work_location_id ?? '',
            $day->check_in_at?->toDateTimeString() ?? '',
            $day->check_out_at?->toDateTimeString() ?? '',
            $day->check_in_status?->value ?? '',
            $day->check_out_status?->value ?? '',
            $day->worked_minutes ?? '',
        ]);

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://temp', 'r+');

            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_values($row));
            }

            rewind($handle);
            echo stream_get_contents($handle);
            fclose($handle);
        }, 'attendances-'.now()->format('Y-m-d-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
};
?>

<div class="space-y-4">
        <flux:heading size="lg">Rapport de présence</flux:heading>
        <flux:subheading>Synthèse journalière des pointages, filtrable et exportable en CSV.</flux:subheading>

        <div class="flex align-center gap-4">
            <div>
                <flux:select wire:model.live="employeeId" label="Employé">
                    <option value="">Tous</option>
                    @foreach ($this->employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->name }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div>
                <flux:input type="date" wire:model.live="dateFrom" label="Du" />
            </div>

            <div>
                <flux:input type="date" wire:model.live="dateTo" label="Au" />
            </div>

            <div>
                <flux:select wire:model.live="status" label="Statut">
                    <option value="">Tous</option>
                    @foreach (\VnusWilliams\GeoCheckin\Enums\AttendanceStatus::cases() as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </flux:select>
            </div>

                <flux:button square variant="ghost"icon="arrow-path" wire:click="resetFilters"
                    tooltip="Réinitialiser"
                />
                <flux:button square variant="primary" icon="arrow-down-tray" tooltip="Exporter CSV" wire:click="exportCsv"
                    />
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Employé</flux:table.column>
                <flux:table.column>Date</flux:table.column>
                <flux:table.column>Arrivée</flux:table.column>
                <flux:table.column>Départ</flux:table.column>
                <flux:table.column>Durée</flux:table.column>
                <flux:table.column>Statuts</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->days as $day)
                    <flux:table.row :key="$day->getKey()">
                        <flux:table.cell>{{ $day->employee?->name ?? $day->employee_id }}</flux:table.cell>
                        <flux:table.cell>{{ $day->date->format('d/m/Y') }}</flux:table.cell>
                        <flux:table.cell>{{ $day->check_in_at?->format('H:i') ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $day->check_out_at?->format('H:i') ?? '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $day->worked_minutes !== null ? $day->worked_minutes.' min' : '—' }}</flux:table.cell>
                        <flux:table.cell>{{ $day->check_in_status?->label() ?? '—' }} / {{ $day->check_out_status?->label() ?? '—' }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-zinc-500 dark:text-zinc-400">
                            Aucune présence enregistrée.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
</div>
