<?php

namespace App\Http\Responses;

use Illuminate\Http\Response;
use MagicLink\MagicLink;
use MagicLink\Responses\ResponseContract;

/**
 * What a magic link that cannot be followed answers with, for login and
 * recording download links alike.
 *
 * A link that exists but has run out (or used up its visits) is told so in
 * words, since the person holding it did nothing wrong and only needs a new
 * one. A token that names no link at all gets a plain not-found: nothing about
 * it is worth confirming to whoever is guessing.
 */
class MagicLinkInvalidResponse implements ResponseContract
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function __invoke($options = []): Response
    {
        $token = (string) request()->route('token');

        $expired = MagicLink::getMagicLinkByToken($token) !== null;

        return response()->view('errors.magic-link-invalid', ['expired' => $expired], $expired ? 410 : 404);
    }
}
