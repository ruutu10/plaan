<?php

use App\Http\Responses\MagicLinkInvalidResponse;

/*
| Only what the application changes about cesargb/laravel-magiclink. The
| package merges its own defaults underneath, so every key left out here keeps
| the package's value.
*/
return [

    /*
    | What a link that cannot be followed answers with: a readable page saying
    | whether it has run out or never existed, rather than the package's bare
    | "forbidden". Shared by login links and recording download links.
    */
    'invalid_response' => [
        'class' => MagicLinkInvalidResponse::class,
    ],

];
