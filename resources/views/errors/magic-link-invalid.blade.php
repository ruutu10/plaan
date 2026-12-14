<!doctype html>
<html lang="et">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $expired ? __('errors.magic_link.expired_title') : __('errors.magic_link.missing_title') }}</title>
</head>
<body style="margin:0; padding:48px 16px; background-color:#f2f4f7; font-family:'Roboto',Arial,sans-serif; color:#0c0f16; text-align:center;">
    @if ($expired)
        <h1 style="margin:0 0 12px 0; font-size:22px;">{{ __('errors.magic_link.expired_title') }}</h1>
        <p style="margin:0; font-size:16px; line-height:1.6;">
            {{ $message ?? __('errors.magic_link.expired') }}
        </p>
    @else
        <h1 style="margin:0 0 12px 0; font-size:22px;">{{ __('errors.magic_link.missing_title') }}</h1>
        <p style="margin:0; font-size:16px; line-height:1.6;">
            {{ __('errors.magic_link.missing') }}
        </p>
    @endif
</body>
</html>
