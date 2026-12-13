{{--
    The word back to a plan's author that the technical team has picked their
    plan up. Short by design — it carries none of the plan's content, only the
    fact that it was seen, and a link back to it.
--}}
@php
    $cell = 'border:1px solid #dce0e7; padding:8px 11px; vertical-align:top; font-size:14px; line-height:1.5; color:#3d4557;';
    $labelCell = $cell.' width:34%; background-color:#eef0f4; font-weight:700; color:#0c0f16;';
    $link = 'color:#e85f30; text-decoration:underline;';
@endphp
@extends('emails.layout')

@section('title', __('emails.plan_received.title'))

@section('preheader', __('emails.plan_received.preheader', ['format' => $formatName]))

@section('content')
    <h1 style="margin:0 0 16px 0; font-family:'Futura','Century Gothic','Roboto',Arial,sans-serif; font-size:24px; line-height:1.15; font-weight:700; letter-spacing:0.01em; text-transform:uppercase; color:#0c0f16;">
        {{ $formatName }}
    </h1>

    <p style="margin:0 0 24px 0; font-size:16px; line-height:1.6;">
        {{ __('emails.plan_received.body') }}
    </p>


    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f2f4f7; border-radius:14px;">
        <tr>
            <td align="center" style="padding:26px 22px;">
                <a href="{{ $publicUrl }}"
                   target="_blank"
                   style="display:inline-block; padding:14px 30px; border-radius:999px; background-color:#e85f30; font-family:'Futura','Century Gothic','Roboto',Arial,sans-serif; font-size:14px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#ffffff; text-decoration:none;">
                    {{ __('emails.view_plan') }}
                </a>
            </td>
        </tr>
    </table>

    <x-emails.performance-details :details="$details">
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_received.status') }}</td>
            <td style="{{ $cell }}">{{ $statusLabel }}</td>
        </tr>
        <tr>
            <td style="{{ $labelCell }}">{{ __('emails.plan_received.confirmed_by') }}</td>
            <td style="{{ $cell }}">{{ $confirmedByName }}</td>
        </tr>
    </x-emails.performance-details>

@endsection
