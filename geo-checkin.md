# `vnuswilliams/laravel-geo-checkin`

Package Laravel de **pointage de présence par géolocalisation**, conçu pour être installé à la fois dans **Squarhe** (application admin RH/paie) et dans le **portail employé**, deux applications séparées qui partagent la même base de données.

---

## 1. Objectif du package

Permettre à un employé de "pointer" (arrivée / départ) depuis le portail employé, en validant automatiquement sa position GPS par rapport à un ou plusieurs sites de travail définis par l'entreprise côté admin (Squarhe). Le résultat est ensuite consultable et exploitable côté RH : qui a pointé, quel jour, à quelle heure, et depuis où.

**Principe central : sans localisation définie par l'entreprise, aucun pointage ne peut être validé.** C'est la contrainte de base sur laquelle repose tout le package.

---

## 2. Vue d'ensemble du fonctionnement

1. L'entreprise (côté Squarhe, rôle RH/admin) définit un ou plusieurs **sites de travail** : nom, coordonnées GPS (latitude/longitude), et un rayon de tolérance en mètres.
2. L'employé, depuis le portail employé, clique sur "Pointer". Le navigateur lui demande l'autorisation de géolocalisation.
3. Le navigateur renvoie sa position GPS actuelle (latitude, longitude, précision).
4. Le package calcule la distance entre la position de l'employé et le site de travail attendu, via la **formule de Haversine** (distance à vol d'oiseau entre deux points GPS sur une sphère).
5. Si la distance est inférieure ou égale au rayon toléré → pointage **valide**. Sinon → pointage **hors zone** (enregistré quand même, pour traçabilité, mais marqué comme suspect).
6. Le pointage est enregistré dans deux tables : un **log brut** (chaque événement de pointage) et une **synthèse journalière** (une ligne par employé et par jour, avec heure d'arrivée et heure de départ) — c'est cette seconde table qui répond directement à la question "quel jour, quelle heure il a pointé".
7. Côté Squarhe, un tableau de bord permet de consulter, filtrer et exporter ces présences.

---

## 3. Pourquoi un package partagé plutôt que du code dupliqué

Squarhe (admin) et le portail employé sont deux projets Laravel distincts, mais :

- ils partagent la **même base de données** (pas d'API entre les deux) ;
- ils utilisent la **même stack** (Laravel 13, Livewire 4, Flux UI, Tailwind) ;
- la logique de calcul de distance, les modèles, les migrations et une partie des composants d'interface sont **strictement identiques** des deux côtés.

Un package Composer commun évite de dupliquer cette logique, garantit que les deux applications utilisent exactement les mêmes règles de validation, et centralise les évolutions futures (ex. ajout d'une nouvelle règle de tolérance) en un seul endroit.

Pendant le développement, le package est lié en `path repository` dans le `composer.json` des deux projets. Une fois stable, il peut être publié sur Packagist, comme les packages déjà existants (`laravel-subscription`, `laravel-autolang`).

---

## 4. Modèle de données

### 4.1 `work_locations` — les sites de référence (définis côté admin)

| Colonne | Type | Description |
|---|---|---|
| `id` | uuid | Identifiant du site |
| `company_id` | uuid (FK) | Entreprise propriétaire du site |
| `name` | string | Nom du site (ex. "Siège Douala", "Agence Yaoundé") |
| `latitude` | decimal(10,7) | Latitude GPS du site |
| `longitude` | decimal(10,7) | Longitude GPS du site |
| `radius_meters` | unsigned int | Rayon de tolérance autour du point (ex. 100m) |
| `is_active` | boolean | Permet de désactiver un site sans le supprimer |

Une entreprise peut avoir **plusieurs sites** (agences, chantiers, etc.). Un employé peut être rattaché à un site précis, ou l'entreprise peut n'avoir qu'un seul site par défaut.

### 4.2 `attendances` — le log brut de chaque pointage

| Colonne | Type | Description |
|---|---|---|
| `id` | uuid | Identifiant du pointage |
| `employee_id` | uuid (FK) | Employé qui a pointé |
| `work_location_id` | uuid (FK, nullable) | Site auquel le pointage a été comparé |
| `type` | enum | `check_in` (arrivée) ou `check_out` (départ) |
| `latitude` | decimal(10,7) | Position GPS renvoyée par le navigateur au moment du pointage |
| `longitude` | decimal(10,7) | idem |
| `distance_meters` | unsigned int (nullable) | Distance calculée entre la position et le site |
| `accuracy_meters` | unsigned int (nullable) | Précision GPS renvoyée par le navigateur (plus le chiffre est bas, plus c'est précis) |
| `status` | enum | `valid`, `out_of_range`, ou `no_location_defined` |
| `recorded_at` | datetime | Date et heure exactes du pointage |

C'est la table d'**historique/preuve** : chaque clic sur "Pointer" y crée une ligne, avec tous les détails bruts (utile en cas de litige ou d'audit).

### 4.3 `attendance_days` — la synthèse journalière (une ligne par employé/jour)

| Colonne | Type | Description |
|---|---|---|
| `id` | uuid | Identifiant |
| `employee_id` | uuid (FK) | Employé concerné |
| `work_location_id` | uuid (FK, nullable) | Site du jour |
| `date` | date | Le jour concerné (colonne dédiée, indexée) |
| `check_in_at` | datetime (nullable) | Heure exacte d'arrivée |
| `check_out_at` | datetime (nullable) | Heure exacte de départ |
| `check_in_status` | enum (nullable) | Statut du pointage d'arrivée |
| `check_out_status` | enum (nullable) | Statut du pointage de départ |
| `worked_minutes` | unsigned int (nullable) | Durée travaillée calculée (départ − arrivée) |

Contrainte d'unicité : **un seul enregistrement par employé et par jour** (`employee_id` + `date`). C'est cette table que le tableau de bord RH interroge en priorité, car elle répond directement à "quel jour, quelle heure" sans avoir à recalculer à partir du log brut à chaque affichage.

**Pourquoi deux tables plutôt qu'une seule ?**
- `attendances` garde la trace complète de chaque événement (utile pour l'audit, la détection de fraude, les pointages multiples).
- `attendance_days` donne une vue immédiatement exploitable pour le reporting RH et, plus tard, pour un éventuel calcul de paie basé sur les heures réellement travaillées.

---

## 5. Calcul de distance (formule de Haversine)

La comparaison entre la position de l'employé et le site de référence utilise la formule de Haversine, qui calcule la distance entre deux points GPS en tenant compte de la courbure de la Terre.

```php
class GeoDistanceService
{
    public function distanceInMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // rayon moyen de la Terre en mètres

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
```

Le résultat est comparé au `radius_meters` du site : si `distance <= radius_meters`, le pointage est `valid`.

---

## 6. Service central : `CheckinService`

C'est le point d'entrée unique utilisé par les deux applications pour enregistrer un pointage. Il gère la validation de la distance, la création du log brut, et la mise à jour de la synthèse journalière.

```php
class CheckinService
{
    public function register(Employee $employee, float $lat, float $lng, ?float $accuracy, string $type): Attendance
    {
        $location = $this->resolveWorkLocation($employee);

        [$status, $distance] = $location
            ? $this->validateDistance($lat, $lng, $location)
            : ['no_location_defined', null];

        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'work_location_id' => $location?->id,
            'type' => $type,
            'latitude' => $lat,
            'longitude' => $lng,
            'distance_meters' => $distance,
            'accuracy_meters' => $accuracy,
            'status' => $status,
            'recorded_at' => now(),
        ]);

        $day = AttendanceDay::firstOrNew([
            'employee_id' => $employee->id,
            'date' => now()->toDateString(),
        ]);
        $day->work_location_id ??= $location?->id;

        if ($type === 'check_in') {
            $day->check_in_at = now();
            $day->check_in_status = $status;
        } else {
            $day->check_out_at = now();
            $day->check_out_status = $status;
            if ($day->check_in_at) {
                $day->worked_minutes = $day->check_in_at->diffInMinutes(now());
            }
        }
        $day->save();

        return $attendance;
    }
}
```

---

## 7. Composants Livewire 4 (single-file, natifs)

Depuis Livewire 4, Volt est absorbé dans le framework : plus besoin du package séparé, les composants "single-file" (PHP + Blade dans un seul fichier `.blade.php`) sont natifs. On importe `Livewire\Component` directement (et non plus `Livewire\Volt\Component`).

### 7.1 Enregistrement des composants dans le `ServiceProvider` du package

```php
use Livewire\Livewire;

public function boot(): void
{
    $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

    Livewire::addNamespace(
        namespace: 'geo-checkin',
        viewPath: __DIR__.'/../resources/views/livewire',
    );
}
```

Cette méthode `addNamespace` est spécifiquement prévue par Livewire 4 pour les packages : elle permet d'exposer des composants sous un namespace dédié, utilisables directement dans **n'importe quelle application** qui installe le package — exactement le cas de figure Squarhe + portail employé.

### 7.2 Composant côté employé : bouton de pointage

```blade
{{-- resources/views/livewire/employee-checkin-widget.blade.php --}}
<?php

use Livewire\Component;
use VnusWilliams\GeoCheckin\Services\CheckinService;

new class extends Component {
    public string $status = '';

    public function checkin(float $lat, float $lng, ?float $accuracy = null)
    {
        $result = app(CheckinService::class)->register(
            employee: auth()->user(),
            lat: $lat,
            lng: $lng,
            accuracy: $accuracy,
            type: 'check_in',
        );

        $this->status = $result->status;
    }
};
?>

<div>
    <button
        x-data
        x-on:click="
            navigator.geolocation.getCurrentPosition(
                (pos) => $wire.checkin(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
                (err) => alert('Géolocalisation refusée ou indisponible'),
                { enableHighAccuracy: true, timeout: 10000 }
            )
        "
    >
        Pointer
    </button>

    @if ($status)
        <p>Statut : {{ $status }}</p>
    @endif
</div>
```

Utilisation dans le portail employé :
```blade
<livewire:geo-checkin::employee-checkin-widget />
```

### 7.3 Composants côté admin (Squarhe)

- `AdminWorkLocationManager` : CRUD des sites de travail (nom, coordonnées, rayon), avec une carte cliquable (Leaflet.js + OpenStreetMap, sans clé API) pour définir visuellement les coordonnées d'un site.
- `AdminAttendanceReport` : tableau de bord listant les `AttendanceDay`, filtrable par employé, période, statut, avec export Excel/PDF en réutilisant les patterns déjà en place côté Squarhe (`FastExcel`, `DomPDF`).

Utilisation dans Squarhe :
```blade
<livewire:geo-checkin::admin-work-location-manager />
<livewire:geo-checkin::admin-attendance-report />
```

---

## 8. Installation dans les deux applications

1. Le package est développé dans son propre dépôt Git.
2. Pendant le développement, il est référencé en `path repository` dans le `composer.json` de Squarhe **et** du portail employé :
   ```json
   "repositories": [
       { "type": "path", "url": "../laravel-geo-checkin" }
   ]
   ```
3. `composer require vnuswilliams/laravel-geo-checkin` dans chacun des deux projets.
4. `php artisan migrate` — les migrations du package créent `work_locations`, `attendances` et `attendance_days` dans la base partagée (il suffit de les exécuter depuis un seul des deux projets, puisque la base est commune).
5. Le `ServiceProvider` du package est auto-découvert par Laravel (`extra.laravel.providers` dans le `composer.json` du package) — aucune configuration manuelle supplémentaire.
6. Les composants deviennent immédiatement disponibles via `<livewire:geo-checkin::... />` dans les deux applications.


---

## 9. Sécurité et fiabilité

- **Pas de site = pas de validation possible.** Le service renvoie explicitement `no_location_defined` plutôt que de planter, avec un message clair pour l'employé ("contactez votre RH, aucun site n'est configuré").
- **Précision GPS (`accuracy_meters`)** : si le navigateur renvoie une précision trop faible (ex. > 100–150 mètres, ce qui arrive en intérieur ou avec un mauvais signal), le pointage peut être marqué en attente de validation manuelle plutôt que rejeté injustement.
- **Anti-triche** : la géolocalisation via navigateur reste falsifiable (extensions de "mock location", usurpation de position). Le package journalise systématiquement l'IP de la requête en complément, à titre indicatif. Une fiabilité renforcée nécessiterait une application mobile native avec des API de géolocalisation plus difficiles à falsifier — hors du périmètre initial de ce package web.
- **Multi-site** : la table `work_locations` étant liée à `company_id`, une entreprise peut définir plusieurs sites, et chaque `AttendanceDay` conserve la trace du site utilisé ce jour-là.

---

## 10. Évolutions possibles

- Calcul automatique des **retards** en comparant `check_in_at` aux horaires d'ouverture définis dans les réglages de l'entreprise.
- Détection des **absences** (aucun `AttendanceDay` pour un jour ouvré donné).
- Passage à une **application mobile native** pour une géolocalisation plus fiable et anti-triche renforcé.
- Connexion du `worked_minutes` au module heures supplémentaires / paie de Squarhe pour un calcul automatique basé sur la présence réelle.

## 11. Contraintes
- Faire toujours la phpDocs
- ecrire des test et t'assurer qu'il sont okay pour aller plus loin

