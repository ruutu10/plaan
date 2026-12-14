{{--
    The submitted technical plan, mailed to the performer and the technical
    team.

    The document itself comes in already rendered as `$doc`, by the same rules
    the wizard's review page and the printout use — see
    App\Http\Resources\PlanDocument. Nothing here decides how a value reads.
--}}
@php
    $cell = 'border:1px solid #dce0e7; padding:8px 11px; vertical-align:top; font-size:14px; line-height:1.5; color:#3d4557;';
    $labelCell = $cell.' width:34%; background-color:#eef0f4; font-weight:700; color:#0c0f16;';
    $headCell = 'border:1px solid #11234f; background-color:#11234f; padding:7px 10px; text-align:left; font-size:12px; font-weight:700; color:#ffffff;';
    $sectionTitle = 'margin:26px 0 10px 0; font-family:\'Futura\',\'Century Gothic\',\'Roboto\',Arial,sans-serif; font-size:14px; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; color:#11234f;';
    $link = 'color:#e85f30; text-decoration:underline;';
@endphp
@extends('emails.layout')

@section('title', __('emails.plan_submitted.title'))

@section('preheader', __('emails.plan_submitted.preheader', ['format' => $doc['formatName']]))

@section('content')
    <h1 style="margin:0 0 16px 0; font-family:'Futura','Century Gothic','Roboto',Arial,sans-serif; font-size:24px; line-height:1.15; font-weight:700; letter-spacing:0.01em; text-transform:uppercase; color:#0c0f16;">
        {{ $doc['formatName'] }}
    </h1>

    @if ($isAuthor)
        <p style="margin:0 0 24px 0; font-size:16px; line-height:1.6;">
            {{ __('emails.plan_submitted.to_author') }}
        </p>
    @else
        <p style="margin:0 0 24px 0; font-size:16px; line-height:1.6;">
            {{ __('emails.plan_submitted.to_team') }}
        </p>
    @endif

    {{-- Sharing link --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f2f4f7; border-radius:14px;">
        <tr>
            <td style="padding:18px 22px;">
                <div style="font-size:11px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:#11234f;">
                    {{ __('emails.plan_submitted.link') }}
                </div>
                <p style="margin:8px 0 0 0; font-size:13px; line-height:1.6; word-break:break-all;">
                    <a href="{{ $publicUrl }}" target="_blank" style="{{ $link }}">{{ $publicUrl }}</a>
                </p>
                <p style="margin:8px 0 0 0; font-size:12px; line-height:1.6; color:#6b7386;">
                    {{ __('emails.plan_submitted.token') }} <strong style="color:#3d4557;">{{ $doc['token'] }}</strong>
                </p>
            </td>
        </tr>
    </table>

    <x-emails.performance-details :details="$details">
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_submitted.contact') }}</td>
            <td style="{{ $cell }}">{{ $doc['contact'] }}</td>
        </tr>
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_submitted.description') }}</td>
            <td style="{{ $cell }} white-space:pre-line;">{{ $doc['description'] }}</td>
        </tr>
    </x-emails.performance-details>

    <div style="{{ $sectionTitle }}">{{ __('emails.plan_submitted.sound_plan') }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_submitted.mics') }}</td>
            <td style="{{ $cell }} white-space:pre-line;">{{ $doc['micsSummary'] }}</td>
        </tr>
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_submitted.musician') }}</td>
            <td style="{{ $cell }} white-space:pre-line;">{{ $doc['musicianSummary'] }}</td>
        </tr>
    </table>

    <div style="{{ $sectionTitle }}">{{ __('emails.plan_submitted.scenes') }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
        <tr>
            <th style="{{ $headCell }} text-align:center;">{{ __('emails.plan_submitted.columns.number') }}</th>
            <th style="{{ $headCell }}">{{ __('emails.plan_submitted.columns.name') }}</th>
            <th style="{{ $headCell }}">{{ __('emails.plan_submitted.columns.notes') }}</th>
            <th style="{{ $headCell }}">{{ __('emails.plan_submitted.columns.light') }}</th>
            <th style="{{ $headCell }}">{{ __('emails.plan_submitted.columns.sound') }}</th>
        </tr>
        @foreach ($doc['scenes'] as $scene)
            @if ($scene['actLabel'])
                {{-- Each part of the show is headed by its own line, its length
                     included, so the technician reads the evening's shape off
                     the table. Only a show played in parts has these. --}}
                <tr>
                    <td colspan="5" style="{{ $cell }} background-color:#11234f; text-align:center; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:#ffffff;">
                        {{ $scene['actLabel'] }}
                    </td>
                </tr>
            @endif
            @if ($scene['intermission'])
                {{-- The interval runs the width of the table: it separates one
                     half of the show from the next, and none of the columns say
                     anything about it. --}}
                <tr>
                    <td colspan="5" style="{{ $cell }} background-color:#eef0f4; text-align:center; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:#11234f;">
                        {{ $scene['name'] }}
                    </td>
                </tr>
                @continue
            @endif
            <tr>
                <td style="{{ $cell }} text-align:center; font-weight:700; color:#11234f;">{{ $scene['num'] }}</td>
                <td style="{{ $cell }} font-weight:700; word-break:break-word;">{{ $scene['name'] }}</td>
                <td style="{{ $cell }} word-break:break-word; white-space:pre-line;">{{ $scene['notes'] }}</td>
                <td style="{{ $cell }} word-break:break-word; white-space:pre-line;">{{ $scene['light'] }}</td>
                <td style="{{ $cell }} word-break:break-word;">
                    {{-- Each cue gets its own line, in the order it is played,
                         so they all stay clickable. --}}
                    @foreach ($scene['sounds'] as $sound)
                        @if ($sound['file'])
                            <a href="{{ $sound['file']['url'] }}" style="{{ $link }}">{{ $sound['file']['name'] }}</a>
                            ({{ $sound['file']['sizeLabel'] }})<br>
                        @else
                            <a href="{{ $sound['url'] }}" style="{{ $link }}">{{ $sound['url'] }}</a><br>
                        @endif
                    @endforeach
                    <span style="white-space:pre-line;">{{ $scene['soundText'] }}</span>
                </td>
            </tr>
        @endforeach
    </table>

    <div style="{{ $sectionTitle }}">{{ __('emails.plan_submitted.equipment') }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
        @foreach ($doc['equipmentItems'] as $item)
            <tr>
                <td style="{{ $labelCell }}">{{ $item['name'] }}</td>
                <td style="{{ $cell }}">{{ $item['use'] }}</td>
            </tr>
        @endforeach
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_submitted.smoke') }}</td>
            <td style="{{ $cell }}">{{ $doc['smokeSummary'] }}</td>
        </tr>
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_submitted.suggestions') }}</td>
            <td style="{{ $cell }} white-space:pre-line;">{{ $doc['suggestionsLine'] }}</td>
        </tr>
    </table>

    <div style="{{ $sectionTitle }}">{{ __('emails.plan_submitted.notes') }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
        <tr>
            <td style="{{ $cell }} white-space:pre-line;">{{ $doc['notes'] }}</td>
        </tr>
    </table>

    @if ($doc['files'])
        <p style="margin:14px 0 6px 0; font-size:12px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#11234f;">
            {{ __('emails.plan_submitted.attachments') }}
        </p>
        @foreach ($doc['files'] as $file)
            <p style="margin:0 0 5px 0; font-size:13px; line-height:1.5; word-break:break-all;">
                <a href="{{ $file['url'] }}" style="{{ $link }}">{{ $file['name'] }}</a>
                <span style="color:#6b7386;">({{ $file['sizeLabel'] }})</span>
            </p>
        @endforeach
    @endif

    @unless ($isAuthor)
        {{-- The technical team's way to confirm the plan. It opens the plan's
             overview page, where the confirming itself is one click: a link in
             a mail must not change anything by being opened, since mail
             scanners follow every link they find. --}}
        <p style="margin:32px 0 14px 0; font-size:14px; line-height:1.6; text-align:center;">
            {{ __('emails.plan_submitted.confirm_hint') }}
        </p>
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto;">
            <tr>
                <td align="center" bgcolor="#ff7f50" style="border-radius:999px;">
                    <a href="{{ $publicUrl }}"
                       target="_blank"
                       style="display:inline-block; padding:15px 34px; font-family:'Roboto','Helvetica Neue',Arial,sans-serif; font-size:15px; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; color:#11234f; text-decoration:none; border-radius:999px;">
                        {{ __('emails.plan_submitted.confirm') }}
                    </a>
                </td>
            </tr>
        </table>
    @endunless
@endsection
