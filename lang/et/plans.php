<?php

/**
 * Technical plans: the rendered plan document, the wizard's save endpoint and
 * the AI review. Mirrored in the browser by resources/js/locales/et/technicalPlan.json
 * wherever the two render the same thing.
 */
return [
    'untitled' => 'Nimeta plaan',
    'hidden_status' => 'Esitatud, peidetud',
    'stale_revision' => 'Plaani on vahepeal muudetud. Uus versioon on :revision.',
    'confirm_not_submitted' => 'Kinnitada saab ainult esitatud plaani.',
    'archived' => 'See plaan on arhiveeritud ja seda ei saa enam muuta.',

    'document' => [
        'yes' => 'Jah',
        'no' => 'Ei',
        'yes_with' => 'Jah. :text',
        'minutes' => ':minutes min',
        'smoke_no' => 'Ei tohi',
        'smoke_minimal' => 'Jah, kuid minimaalselt',
        'revision' => 'Versioon :revision',
        'unsaved' => 'Salvestamata',
        'no_technician' => 'Tehnikut pole veel kinnitatud',
        'intermission' => 'Vaheaeg, :minutes min',
        'act' => ':num. vaatus',
        'act_with_minutes' => ':num. vaatus, :minutes min',
    ],

    'validation' => [
        'failed' => 'Plaanis on vigu. Paranda märgitud väljad.',
        'performance_required' => 'Vali etendus, mille kohta plaan käib.',
        'performance_missing' => 'Valitud etendust ei leitud. Vali etendus uuesti.',
        'mics_detail' => 'Kirjelda mikrofonide kogust ja paigutust laval.',
        'musician_detail' => 'Kirjelda instrumenti ja muusiku paigutust laval.',
        'sound_url' => 'Heli link peab olema täielik http:// või https:// aadress.',
        'intermission_min' => 'Vaheaeg peab kestma vähemalt ühe minuti.',
        'intermission_max' => 'Vaheaeg saab kesta kuni :max minutit.',
        'act_min' => 'Etenduse osa peab kestma vähemalt ühe minuti.',
        'act_max' => 'Etenduse osa saab kesta kuni :max minutit.',
        'scene_required' => 'Plaanis peab olema vähemalt üks stseen.',
        'sound_both' => 'Helil saab olla kas link või üleslaaditud fail, mitte mõlemad.',
        'sound_neither' => 'Igal helil peab olema kas link või üleslaaditud fail.',
    ],

    'comments' => [
        'body_required' => 'Kommentaar ei saa olla tühi.',
        'body_max' => 'Kommentaar võib olla kuni :max tähemärki pikk.',
    ],

    'ai_review' => [
        'not_configured' => 'Tehisaru ülevaatus pole seadistatud.',
        'failed' => 'Tehisaru ülevaatus ebaõnnestus. Proovi hetke pärast uuesti.',
        'empty' => 'Tagasisidet ei saadud. Proovi uuesti.',
    ],

    'ai_comment' => [
        'intro' => 'Vaatasin plaani üle ja tekkisid küsimused. Palun täpsusta plaanis:',
        'disclaimer' => 'Selle kommentaari kirjutas tehisaru. Tehisaru ei tea kogu etenduse konteksti ja võib eksida. Tagasiside on mõeldud enesekontrolliks. Plaani ei pea selle järgi muutma.',
    ],
];
