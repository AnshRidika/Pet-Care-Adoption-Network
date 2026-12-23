<?php
declare(strict_types=1);

return [
    'pets.search'            => ['SearchApi', 'pets', 'GET', ['*']],
    'vets.search'            => ['SearchApi', 'vets', 'GET', ['*']],
    'medical.search'         => ['SearchApi', 'medical', 'GET', ['owner']],
    'patients.search'        => ['SearchApi', 'patients', 'GET', ['vet']],
    'shelter-medical.search' => ['SearchApi', 'shelterMedical', 'GET', ['shelter']],
    'users.search'           => ['SearchApi', 'users', 'GET', ['manager']],
];
