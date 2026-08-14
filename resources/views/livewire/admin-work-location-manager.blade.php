<?php

use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;
use VnusWilliams\GeoCheckin\Models\WorkLocation;

/**
 * Gestionnaire CRUD des sites de travail côté admin (Squarhe).
 *
 * Utilisation dans Squarhe :
 *     <livewire:geo-checkin::admin-work-location-manager />
 */
new class extends Component {
    /** @var string|null Entreprise propriétaire des sites gérés. */
    public ?string $companyId = null;

    /** @var string|null Identifiant du site en cours d'édition. */
    public ?string $editingId = null;

    /** @var string Nom du site. */
    public string $name = '';

    /** @var float Latitude GPS du site. */
    public float $latitude = 4.0511;

    /** @var float Longitude GPS du site. */
    public float $longitude = 9.7679;

    /** @var int Rayon de tolérance en mètres. */
    public int $radiusMeters = 100;

    /** @var bool Le site est-il actif ? */
    public bool $isActive = true;

    /** @var string|null Message de retour sur la géolocalisation du navigateur. */
    public ?string $geoMessage = null;

    /**
     * Initialise le composant avec l'entreprise de l'utilisateur connecté.
     */
    public function mount(): void
    {
        $this->companyId ??= $this->currentCompanyId();
    }

    /**
     * Résout l'identifiant de l'entreprise courante à partir de l'utilisateur
     * connecté, quel que soit le modèle employé de l'application :
     * - attribut `company_id` porté directement par l'utilisateur (portail employé) ;
     * - méthode `company()` (application RH type Squarhe, où le User admin
     *   est rattaché à une Company via sa team).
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
     * Liste des sites de travail de l'entreprise (les plus récents d'abord).
     */
    public function getLocationsProperty(): Collection
    {
        return WorkLocation::query()->when($this->companyId, fn($query) => $query->forCompany($this->companyId))->latest()->get();
    }

    /**
     * Enregistre un nouveau site ou met à jour le site en cours d'édition.
     */
    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radiusMeters' => ['required', 'integer', 'min:1'],
        ]);

        $data = [
            'name' => $this->name,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'radius_meters' => $this->radiusMeters,
            'is_active' => $this->isActive,
        ];

        if ($this->editingId) {
            WorkLocation::findOrFail($this->editingId)->update($data);
        } else {
            WorkLocation::create(['company_id' => $this->companyId] + $data);
        }

        $this->resetForm();
    }

    /**
     * Charge un site dans le formulaire pour le modifier.
     */
    public function edit(string $id): void
    {
        $location = WorkLocation::findOrFail($id);

        $this->editingId = $location->getKey();
        $this->name = $location->name;
        $this->latitude = (float) $location->latitude;
        $this->longitude = (float) $location->longitude;
        $this->radiusMeters = (int) $location->radius_meters;
        $this->isActive = (bool) $location->is_active;

        $this->dispatch('geo-checkin:set-position', lat: $location->latitude, lng: $location->longitude);
    }

    /**
     * Active ou désactive un site sans le supprimer.
     */
    public function toggleActive(string $id): void
    {
        $location = WorkLocation::findOrFail($id);

        $location->update(['is_active' => !$location->is_active]);
    }

    /**
     * Supprime définitivement un site de travail.
     */
    public function delete(string $id): void
    {
        WorkLocation::findOrFail($id)->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    /**
     * Remet le formulaire à son état initial.
     */
    public function resetForm(): void
    {
        $this->reset('editingId', 'name');

        $this->latitude = 4.0511;
        $this->longitude = 9.7679;
        $this->radiusMeters = 100;
        $this->isActive = true;
        $this->geoMessage = null;
    }
};
?>

<div class="space-y-6">
    @assets
        <link rel="stylesheet" href="{{ url('/geo-checkin/assets/checkin.css') }}">
        <script src="{{ url('/geo-checkin/assets/checkin.js') }}" data-navigate-once></script>
    @endassets

    <form wire:submit="save">
        <flux:heading size="lg">{{ $editingId ? 'Modifier le site' : 'Nouveau site de travail' }}</flux:heading>

        <flux:input wire:model="name" label="Nom du site" placeholder="Ex. Siège Douala" required />

        <div class="grid grid-cols-3 gap-3">
            <flux:input class="flex-1" type="number" step="any" wire:model="latitude" label="Latitude"
                placeholder="4.0511" required />
            <flux:input class="flex-1" type="number" step="any" wire:model="longitude" label="Longitude"
                placeholder="9.7679" required />
            <flux:input class="flex-1" type="number" min="1" wire:model="radiusMeters"
                label="Rayon de tolérance (mètres)" placeholder="100" required />
        </div>

        <div class="flex-between">
            <flux:switch wire:model="isActive" label="Site actif" />

            <flux:button type="button" variant="outline" tooltip="Utiliser ma position actuelle" x-data
                x-on:click="
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                $wire.set('latitude', pos.coords.latitude);
                                $wire.set('longitude', pos.coords.longitude);
                                $wire.set('geoMessage', null);
                                window.dispatchEvent(new CustomEvent('geo-checkin:set-position', { detail: { lat: pos.coords.latitude, lng: pos.coords.longitude } }));
                            },
                            () => $wire.set('geoMessage', 'Géolocalisation refusée ou indisponible.'),
                            { enableHighAccuracy: true, timeout: 10000 }
                        )                    
                        "
                        icon="map-pin"
                        square
                    />
                
        </div>

        @if ($geoMessage)
            <flux:text class="text-sm text-red-500">{{ $geoMessage }}</flux:text>
        @endif

        <div id="geo-checkin-map" wire:ignore class="map" x-data="{
            map: null,
            marker: null,
            init() {
                const self = this;
                const lat = {{ $latitude }};
                const lng = {{ $longitude }};
                const start = () => {
                    self.map = L.map(self.$el).setView([lat, lng], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(self.map);
                    self.marker = L.marker([lat, lng]).addTo(self.map);
                    self.map.on('click', (e) => {
                        self.marker.setLatLng(e.latlng);
                        $wire.set('latitude', e.latlng.lat);
                        $wire.set('longitude', e.latlng.lng);
                    });
                    window.addEventListener('geo-checkin:set-position', (e) => {
                        if (e.detail && Number.isFinite(e.detail.lat) && Number.isFinite(e.detail.lng)) {
                            self.marker.setLatLng([e.detail.lat, e.detail.lng]);
                            self.map.setView([e.detail.lat, e.detail.lng], 16);
                        }
                    });
                    const fix = setInterval(() => {
                        if (self.$el.clientWidth > 0) {
                            self.map.invalidateSize();
                            clearInterval(fix);
                        }
                    }, 200);
                };
                if (window.L) {
                    start();
                } else {
                    const poll = setInterval(() => {
                        if (window.L) {
                            clearInterval(poll);
                            start();
                        }
                    }, 200);
                }
            }
        }"></div>

        <div class="flex justify-end gap-3">
            @if ($editingId)
                <flux:button type="button"  wire:click="resetForm">
                    Annuler
                </flux:button>
            @endif

            <flux:button type="submit" variant="primary">
                {{ $editingId ? 'Enregistrer' : 'Ajouter' }}
            </flux:button>
        </div>
    </form>

    <div class="space-y-4">
        <flux:heading size="lg">Sites configurés</flux:heading>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Nom</flux:table.column>
                <flux:table.column>Position</flux:table.column>
                <flux:table.column>Rayon</flux:table.column>
                <flux:table.column>Statut</flux:table.column>
                <flux:table.column>Actions</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->locations as $location)
                    <flux:table.row :key="$location->getKey()">
                        <flux:table.cell>{{ $location->name }}</flux:table.cell>
                        <flux:table.cell>{{ $location->latitude }}, {{ $location->longitude }}</flux:table.cell>
                        <flux:table.cell>{{ $location->radius_meters }} m</flux:table.cell>
                        <flux:table.cell>
                            <span class="badge {{ $location->is_active ? 'badge-active' : 'badge-inactive' }}">
                                {{ $location->is_active ? 'Actif' : 'Désactivé' }}
                            </span>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex-end">
                                <flux:button wire:click="toggleActive('{{ $location->getKey() }}')">
                                    {{ $location->is_active ? 'Désactiver' : 'Activer' }}
                                </flux:button>
                                <flux:button wire:click="edit('{{ $location->getKey() }}')">
                                    <flux:icon.pencil />
                                </flux:button>
                                <flux:button variant="danger" wire:click="delete('{{ $location->getKey() }}')"
                                    wire:confirm="Supprimer ce site ?">
                                    <flux:icon.trash />
                                </flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="text-zinc-500 dark:text-zinc-400">
                            Aucun site de travail configuré.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>
</div>
