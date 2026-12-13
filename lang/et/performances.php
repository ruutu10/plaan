<?php

return [
    'validation' => [
        'date_required' => 'Etenduse kuupäev on kohustuslik.',
        'date_format' => 'Etenduse kuupäev pole korrektne.',
        'start_time_format' => 'Etenduse algusaeg pole korrektne.',
        'duration_max' => 'Etenduse kestus saab olla kuni 1440 minutit.',
        'title_max' => 'Etteaste nimi saab olla kuni 255 tähemärki.',
        'team_not_yours' => 'Vali tiim, kuhu sa ise kuulud.',
        'status' => 'Vali etenduse olek.',
        'recording_url_technician_only' => 'Salvestuse linki saab lisada ainult tehnik.',
        'recording_url_max' => 'Jellyfini link saab olla kuni 2048 tähemärki.',
        'plot_summary_technician_only' => 'Sisukokkuvõtet saab muuta ainult tehnik.',
        'plot_summary_max' => 'Sisukokkuvõte saab olla kuni 10000 tähemärki.',
        'jellyfin_url' => 'Jellyfini link pole korrektne. Kopeeri video aadress Jellyfini veebiliidesest.',
    ],

    'reminder' => [
        'recipient_required' => 'Vali vähemalt üks saaja.',
        'recipient_not_allowed' => 'Meeldetuletust saab saata ainult etendust mängiva tiimi liikmetele ja etenduse meeskonnale.',
    ],

    'staff' => [
        'user_required' => 'Vali kasutaja.',
        'user_missing' => 'Sellist kasutajat ei ole.',
        'already_on_staff' => 'See kasutaja on selles rollis juba meeskonnas.',
        'role_required' => 'Vali roll.',
        'role_missing' => 'Sellist rolli ei ole.',
    ],

    'planka' => [
        'no_card' => 'Etendusel pole Planka kaardi ID-d, mille järgi importida.',
    ],
];
