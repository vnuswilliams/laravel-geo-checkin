<?php

use Illuminate\Foundation\Auth\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Modèle employé
    |--------------------------------------------------------------------------
    |
    | Classe du modèle employé de l'application consommatrice. Elle est utilisée
    | par les relations `employee()` des modèles du package. Ajustez cette
    | valeur dans votre application (ex. `App\Models\Employee::class`).
    |
    */

    'models' => [
        'employee' => User::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Seuil de précision GPS (mètres)
    |--------------------------------------------------------------------------
    |
    | Si le navigateur renvoie une précision supérieure à ce seuil (mauvais
    | signal, intérieur), le pointage est conservé avec le statut `pending`
    | en attente de validation manuelle plutôt que d'être rejeté injustement.
    |
    */

    'accuracy_threshold_meters' => 150,
];
