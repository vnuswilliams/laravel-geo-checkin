<?php

use Livewire\Component;
use VnusWilliams\GeoCheckin\Enums\AttendanceType;
use VnusWilliams\GeoCheckin\Services\CheckinService;

/**
 * Widget de pointage côté employé.
 *
 * Utilisation dans le portail employé :
 *     <livewire:geo-checkin::employee-checkin-widget />
 */
new class extends Component
{
    /** @var string Statut du dernier pointage effectué (valid, out_of_range, ...). */
    public string $status = '';

    /** @var string|null Message de retour affiché à l'employé. */
    public ?string $message = null;

    /**
     * Enregistre un pointage d'arrivée (check-in).
     *
     * @param  float  $latitude  Latitude GPS renvoyée par le navigateur.
     * @param  float  $longitude  Longitude GPS renvoyée par le navigateur.
     * @param  float|null  $accuracy  Précision GPS renvoyée par le navigateur (mètres).
     */
    public function checkin(float $latitude, float $longitude, ?float $accuracy = null): void
    {
        $this->register(AttendanceType::CheckIn, $latitude, $longitude, $accuracy);
    }

    /**
     * Enregistre un pointage de départ (check-out).
     *
     * @param  float  $latitude  Latitude GPS renvoyée par le navigateur.
     * @param  float  $longitude  Longitude GPS renvoyée par le navigateur.
     * @param  float|null  $accuracy  Précision GPS renvoyée par le navigateur (mètres).
     */
    public function checkout(float $latitude, float $longitude, ?float $accuracy = null): void
    {
        $this->register(AttendanceType::CheckOut, $latitude, $longitude, $accuracy);
    }

    /**
     * Appelle le service central et met à jour l'état du composant.
     */
    protected function register(AttendanceType $type, float $latitude, float $longitude, ?float $accuracy): void
    {
        $result = app(CheckinService::class)->register(
            employee: auth()->user(),
            latitude: $latitude,
            longitude: $longitude,
            accuracyMeters: $accuracy,
            type: $type,
        );

        $this->status = $result->status->value;
        $this->message = $result->status->label();
    }
};
?>

<div class="gc-space-y-4">
    <div class="gc-flex">
        <flux:button
            type="button"
            variant="primary"
            x-data
            x-on:click="
                navigator.geolocation.getCurrentPosition(
                    (pos) => $wire.checkin(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
                    (err) => $wire.set('message', 'Géolocalisation refusée ou indisponible.'),
                    { enableHighAccuracy: true, timeout: 10000 }
                )
            "
        >
            Pointer (arrivée)
        </flux:button>

        <flux:button
            type="button"
            variant="outline"
            x-data
            x-on:click="
                navigator.geolocation.getCurrentPosition(
                    (pos) => $wire.checkout(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
                    (err) => $wire.set('message', 'Géolocalisation refusée ou indisponible.'),
                    { enableHighAccuracy: true, timeout: 10000 }
                )
            "
        >
            Dépointer (départ)
        </flux:button>
    </div>

    @if ($message)
        <flux:text class="text-sm">{{ $message }}</flux:text>
    @endif
</div>
