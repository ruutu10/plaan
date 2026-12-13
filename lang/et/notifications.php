<?php

/**
 * Mail subjects, and the body of the mails built with Laravel's MailMessage
 * rather than one of the app's own templates (those are in emails.php).
 */
return [
    'about_plaan' => 'Plaan on Ruutu10 improteatri tehnikaplaneerimise süsteem, kus esinevad trupid kirjeldavad oma etenduste valgus- ja helivajadused ning tehnikatiim kogub need plaanid kokku ja juhib nende järgi õhtut.',
    'log_in' => 'Logi sisse',

    'magic_login' => [
        'subject' => 'Sinu sisselogimislink · Tehnikaplaan',
    ],

    'recording_available' => [
        'subject' => 'Etenduse salvestus · :performance',
    ],

    'technical_plan_commented' => [
        'subject' => 'Uus kommentaar tehnikaplaanile · :plan',
    ],

    'technical_plan_missing' => [
        'subject' => 'Tehnikaplaan puudu · :format · :date',
    ],

    'technical_plan_received' => [
        'subject' => 'Tehnikaplaan kätte saadud · :plan',
    ],

    'technical_plan_submitted' => [
        'subject' => 'Tehnikaplaan · :plan',
    ],

    'technician_missing' => [
        'subject' => 'Tehnik puudu · :count etendus|Tehnik puudu · :count etendust',
    ],

    'added_to_team' => [
        'subject' => 'Sind lisati tiimi :team',
        'added' => ':adder lisas sind Plaani tiimi :team.',
        'log_in' => 'Logi alloleva nupuga sisse, et oma konto kinnitada.',
    ],

    'team_invitation' => [
        'subject' => 'Kutse liituda tiimiga :team',
        'invited' => ':inviter kutsus sind Plaanis tiimiga :team liituma.',
        'respond' => 'Logi sisse ja mine oma töölauale, et kutse vastu võtta või tagasi lükata.',
    ],

    'account_created' => [
        'subject' => 'Tere tulemast Plaani',
        'added' => ':creator lisas sind Plaani kasutajaks.',
        'open' => 'Ava Plaan',
    ],
];
