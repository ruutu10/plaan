{{--
    The word to a plan's author that the video of their night is up: that there
    is one, where to watch it, and — once read off its subtitles — the topics
    the night touched on.
--}}
@php
    $link = 'color:#e85f30; text-decoration:underline;';
@endphp
@extends('emails.layout')

@section('title', __('emails.recording_available.title'))

@section('preheader', __('emails.recording_available.preheader', ['format' => $formatName]))

@section('content')
    <h1 style="margin:0 0 16px 0; font-family:'Futura','Century Gothic','Roboto',Arial,sans-serif; font-size:24px; line-height:1.15; font-weight:700; letter-spacing:0.01em; text-transform:uppercase; color:#0c0f16;">
        {{ $formatName }}
    </h1>

    <p style="margin:0 0 24px 0; font-size:16px; line-height:1.6;">
        {{ __('emails.recording_available.thanks') }}
    </p>

    <p style="margin:0 0 24px 0; font-size:16px; line-height:1.6;">
        {{ __('emails.recording_available.purpose') }}
    </p>

    @if ($recordingUrl || $downloadUrl)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f2f4f7; border-radius:14px;">
            <tr>
                <td align="center" style="padding:22px 22px;">
                    @if ($recordingUrl)
                        <a href="{{ $recordingUrl }}"
                           target="_blank"
                           style="display:inline-block; margin:4px; padding:14px 30px; border-radius:999px; background-color:#e85f30; font-family:'Futura','Century Gothic','Roboto',Arial,sans-serif; font-size:14px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#ffffff; text-decoration:none;">
                            {{ __('emails.recording_available.watch') }}
                        </a>
                    @endif
                    @if ($downloadUrl)
                        <a href="{{ $downloadUrl }}"
                           target="_blank"
                           style="display:inline-block; margin:4px; padding:14px 30px; border-radius:999px; background-color:#0c0f16; font-family:'Futura','Century Gothic','Roboto',Arial,sans-serif; font-size:14px; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:#ffffff; text-decoration:none;">
                            {{ __('emails.recording_available.download') }}
                        </a>
                        @if ($recordingFile)
                            <p style="margin:14px 0 0 0; font-size:14px; line-height:1.5; color:#0c0f16; word-break:break-word;">
                                {{ $recordingFile->name }}
                            </p>
                            <p style="margin:2px 0 0 0; font-size:13px; line-height:1.5; color:#6b7386;">
                                {{ $recordingFile->sizeLabel() }}@if ($recordingFile->addedOnLabel()) · {{ __('emails.recording_available.added_on', ['date' => $recordingFile->addedOnLabel()]) }}@endif
                            </p>
                        @endif
                        <p style="margin:12px 0 0 0; font-size:13px; line-height:1.5; color:#6b7386;">
                            {{ __('emails.recording_available.share_warning') }}@if ($downloadLinkExpiresOn) {{ __('emails.recording_available.valid_until', ['date' => $downloadLinkExpiresOn]) }}@endif @unless ($recordingFile) {{ __('emails.recording_available.large_file') }}@endunless
                        </p>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    @if ($plotTags !== [])
        <h2 style="margin:32px 0 14px 0; font-family:'Futura','Century Gothic','Roboto',Arial,sans-serif; font-size:18px; line-height:1.3; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; color:#0c0f16;">
            {{ __('emails.recording_available.topics') }}
        </h2>

        <p style="margin:0 0 12px 0; font-size:16px; line-height:1.4;">
            @foreach ($plotTags as $tag)
                <span style="display:inline-block; margin:0 6px 8px 0; padding:8px 16px; border-radius:999px; background-color:#e85f30; font-weight:700; color:#ffffff; white-space:nowrap;">{{ $tag }}</span>
            @endforeach
        </p>

        @if ($plotTagsAreGenerated)
            <p style="margin:0 0 4px 0; font-size:13px; line-height:1.5; color:#6b7386;">
                {{ __('emails.recording_available.topics_generated') }}
            </p>
        @endif
    @endif

    <x-emails.performance-details :details="$details" />

@endsection
