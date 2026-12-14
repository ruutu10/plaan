<?php

namespace App\Enums;

use App\Concerns\HasValues;

enum SignupSource: string
{
    use HasValues;

    case AnonymousPlan = 'anonymous-plan';
    case SignupForm = 'signup-form';
    case AuthentikSso = 'authentik-sso';
    case TeamMember = 'team-member';
    case CsvImport = 'csv-import';
    case AdminCreated = 'admin-created';

    /**
     * How the door the account came through is named in the interface.
     */
    public function label(): string
    {
        return __('enums.signup_source.'.$this->value);
    }
}
