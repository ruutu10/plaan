<?php

use Anthropic\Messages\Model;

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => Model::CLAUDE_SONNET_5_5,
        'max_tokens' => 20000,

        // A plot summary is a few paragraphs; this is room for them, and for
        // the model's thinking, with margin — far under the default above,
        // which is sized for reading whole Planka cards.
        'plot_summary_max_tokens' => 5000,

        // How hard the model thinks before it answers. Every call is a reading
        // or a review rather than an open-ended task, and at "low" the model
        // skips thinking on most of them while still free to think through a
        // card that needs it.
        'effort' => 'low',

        // How long an answer is reused for a request that is identical down to
        // the last character of its prompt, in seconds.
        'cache_ttl' => env('ANTHROPIC_CACHE_TTL', 60 * 60 * 24 * 21),
    ],

    /*
    | The Planka board the season is planned on. Every card in the watched
    | lists describes one evening; the import reads their descriptions. The
    | token is a Planka API key, sent in the `X-Api-Key` header.
    */
    'planka' => [
        'url' => env('PLANKA_URL'),
        'list_ids' => env('PLANKA_LIST_IDS'),
        'token' => env('PLANKA_ACCESS_TOKEN'),

        // Cards carrying any of these board labels are not performances and
        // are passed over without being read.
        'excluded_labels' => ['TÖÖTUBA'],
    ],

    /*
    | The Jellyfin library the recordings of played nights live in. A crew
    | member pastes an episode's address onto the performance it recorded, and
    | what this app knows about the night — who played it, when, where — is
    | pushed to that one episode. Nothing is ever read back.
    |
    | The key is an admin API key (Dashboard → API Keys), sent as
    | `Authorization: MediaBrowser Token="..."`. A user's own token is refused:
    | writing an item needs elevation. Leave the URL empty to switch the whole
    | thing off — the field and the link both stay off the screens.
    |
    | `url` is the public address, used for every link a person clicks.
    | `internal_url` is how this app reaches the same server from inside the
    | cluster: every API call, recording downloads included, goes there instead
    | of out to the internet and back. Empty means the public address is used
    | for those too.
    */
    'jellyfin' => [
        'url' => env('JELLYFIN_URL'),
        'internal_url' => env('JELLYFIN_INTERNAL_URL'),
        'api_key' => env('JELLYFIN_API_KEY'),
        // Each download holds a PHP worker for as long as it runs, so this has
        // to stay well under the number of workers.
        'max_concurrent_downloads' => (int) env('JELLYFIN_MAX_CONCURRENT_DOWNLOADS', 5),
        // How long a download link stays good for. The link is the only key —
        // anybody holding it may download — so it should not live forever.
        'download_link_lifetime_days' => (int) env('JELLYFIN_DOWNLOAD_LINK_DAYS', 30),
    ],

    /*
    | Authentik SSO. base_url is the bare Authentik root (e.g.
    | https://sso.example.com — the provider appends /application/o/...
    | itself). Leave client_id empty to disable SSO entirely: the silent
    | login check and the "Continue with Authentik" link both stay inert.
    */
    'authentik' => [
        'base_url' => env('AUTHENTIK_BASE_URL'),
        'client_id' => env('AUTHENTIK_CLIENT_ID'),
        'client_secret' => env('AUTHENTIK_CLIENT_SECRET'),
        'redirect' => env('AUTHENTIK_REDIRECT_URI'),
    ],

];
