<?php

/**
 * What each enum case is called on screen and in mail, keyed by the case's
 * stored value. Read by the enums' own label() methods.
 */
return [
    'performance_staff_role' => [
        'performer' => 'Esineja',
        'host' => 'Õhtujuht',
        'technician' => 'Heli- ja valgusmeister',
        'video-operator' => 'Operaator/videoprodutsent',
        'photographer' => 'Fotograaf',
        'ticket-seller' => 'Piletimüüja',
        'bar' => 'Baar',
        'other' => 'Muu',
    ],

    'signup_source' => [
        'anonymous-plan' => 'Tehnikaplaani vorm',
        'signup-form' => 'Registreerimisvorm',
        'authentik-sso' => 'Ruutu10 konto',
        'team-member' => 'Lisatud tiimi liikmena',
        'csv-import' => 'Imporditud failist',
        'admin-created' => 'Loodud halduses',
    ],

    'technical_plan_status' => [
        'draft' => 'Mustand',
        'submitted' => 'Esitatud',
        'received' => 'Tehniku kinnitatud',
        'archived' => 'Arhiveeritud',
    ],
];
