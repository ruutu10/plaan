<?php

/**
 * The app's own mail templates under resources/views/emails. Subjects are in
 * notifications.php, beside the notification that sends each mail.
 */
return [
    'greeting' => 'Tere!',
    'greeting_named' => 'Tere, :name!',
    'button_fallback' => 'Kui nupp ei tööta, kopeeri see aadress brauserisse:',
    'view_plan' => 'Vaata plaani',

    'layout' => [
        'eyebrow' => 'Etenduse tehnikaplaan',
        'footer' => ':year Ruutu10 tehnikud | :email',
    ],

    'details' => [
        'performance' => 'Etendus',
        'format' => 'Formaat',
        'performer' => 'Esineja',
        'technician' => 'Tehnik',
        'date' => 'Kuupäev',
        'start' => 'Algus',
        'duration' => 'Kestus',
        'location' => 'Asukoht',
    ],

    'magic_login' => [
        'title' => 'Sinu sisselogimislink',
        'preheader' => 'Sinu sisselogimislink tehnikaplaani keskkonda.',
        'heading' => 'Tehnikaplaani esitamine',
        'why' => 'Said selle kirja, sest küsisid linki Ruutu10 tehnikaplaanide keskkonda Plaan sisselogimiseks.',
        'instructions' => 'Vajuta allolevat nuppu ja jätka tehnikaplaani koostamist.',
        'validity' => 'Link kehtib :duration. Pärast plaani esitamist jääd mõneks ajaks sisselogituks.',
        'duration' => '30 minutit',
        'not_requested' => 'Kui sa seda linki ei tellinud, võid selle kirja eirata.',
    ],

    'recording_available' => [
        'title' => 'Etenduse salvestus on saadaval',
        'preheader' => ':format · etenduse salvestus on nüüd vaadatav.',
        'thanks' => 'Aitäh, et esinesid Ruutu10 laval! Sinu etenduse videosalvestus on nüüd järelvaatamiseks saadaval.',
        'purpose' => 'Salvestus on mõeldud eelkõige esinejatele endile: oma show analüüsiks ja grupi tutvustamiseks sotsiaalmeedias.',
        'watch' => 'Vaata Jellyfinis',
        'download' => 'Laadi alla',
        'added_on' => 'lisatud :date',
        'share_warning' => 'Link töötab ilma sisselogimiseta — jaga seda ainult esinejatega.',
        'valid_until' => 'Kehtib kuni :date.',
        'large_file' => 'Fail võib olla mitu gigabaiti suur.',
        'topics' => 'Etenduses käsitletavad teemad',
        'topics_generated' => 'Teemad on tuvastatud tehisaru abil video subtiitritest.',
    ],

    'commented' => [
        'title' => 'Uus kommentaar tehnikaplaanile',
        'preheader' => ':format · :author kommenteeris tehnikaplaani.',
        'by_technical_team' => 'Tehnikatiim kommenteeris sinu tehnikaplaani.',
        'added' => 'Tehnikaplaanile lisati kommentaar.',
        'wrote' => ':author kirjutas',
        'reply' => 'Vasta plaani lehel',
        'commenter' => 'Kommenteeris',
        'technical_team_suffix' => '(tehnikatiim)',
    ],

    'plan_missing' => [
        'title' => 'Tehnikaplaan on esitamata',
        'preheader' => ':format · tehnikaplaan on veel esitamata.',
        'greeting' => 'Hei, :name!',
        'body' => 'Sinu etendus toimub :date kell :time — kuid tehnikaplaan on veel esitamata. Ilma plaanita ei tea tehnik, millist valgust, heli ja erivahendeid etendus laval vajab.',
        'action' => 'Täida tehnikaplaan',
        'action_hint' => 'Link logib sind sisse ja avab plaani esitamiseks õige etenduse.',
    ],

    'plan_received' => [
        'title' => 'Tehnikaplaan on kätte saadud',
        'preheader' => ':format · tehnik on tehnikaplaani kätte saanud.',
        'body' => 'Tehnik kinnitas sinu tehnikaplaani kättesaamist ja valmistab selle järgi etenduse ette. Kui tahad plaani veel muuta, ava see alloleva lingiga, tee muudatused ja vajuta „Salvesta muudatused“.',
        'status' => 'Staatus',
        'confirmed_by' => 'Kinnitas',
    ],

    'plan_submitted' => [
        'title' => 'Esitatud tehnikaplaan',
        'preheader' => ':format · tehnikaplaan on esitatud.',
        'to_author' => 'Sinu tehnikaplaan on tehnikatiimile esitatud. Allpool on plaan tervikuna — hoia see kiri alles. Kui midagi vajab muutmist, ava plaan lingi kaudu, tee parandused ja esita uuesti.',
        'to_team' => 'Esineja esitas uue tehnikaplaani. Allpool on plaani ülevaade — veebis saad plaani muuta ja vaadata stseene tehniku vaates. Kui midagi on puudu, küsi esinejalt plaani „Ülevaade“ sammus kommentaariga.',
        'link' => 'Plaani link',
        'token' => 'Plaani võti:',
        'contact' => 'Kontakt',
        'description' => 'Lühikirjeldus',
        'sound_plan' => 'Heliplaan',
        'mics' => 'Mikrofonid',
        'musician' => 'Oma muusik',
        'scenes' => 'Stseenid',
        'columns' => [
            'number' => 'Nr',
            'name' => 'Nimi',
            'notes' => 'Kirjeldus',
            'light' => 'Valgus',
            'sound' => 'Heli',
        ],
        'equipment' => 'Erivahendid & load',
        'smoke' => 'Suitsuefektid',
        'suggestions' => 'Tehniku pakkumised',
        'notes' => 'Lisainfo',
        'attachments' => 'Manused',
        'confirm_hint' => 'Kui plaan on läbi vaadatud ja sobib, kinnita see — esineja saab selle kohta teate.',
        'confirm' => 'Kinnita plaan',
    ],

    'technician_missing' => [
        'title' => 'Tehnik puudu',
        'preheader' => 'Etendused, millele ei ole veel tehnikut määratud.',
        'body' => 'Järgnevatele etendustele ei ole veel tehnikut määratud. Kui tahad mõnel neist tehnik olla, märgi end selle Planka kaardile.',
        'time' => 'Aeg',
        'planka' => 'Planka',
        'view_card' => 'Vaata kaarti',
    ],
];
