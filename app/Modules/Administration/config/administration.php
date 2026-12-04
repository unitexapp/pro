<?php

return [
    'guard' => env('ADMINISTRATION_GUARD', 'web'),

    // Renseigner l'identifiant du compte Super Admin dans le fichier .env.
    'super_admin_id' => env('ADMINISTRATION_SUPER_ADMIN_ID'),

    'protected_groups' => ['super-admin'],
];
