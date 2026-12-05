<!doctype html>
<html lang="et">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $expired ? 'Link on aegunud' : 'Linki ei leitud' }}</title>
</head>
<body style="margin:0; padding:48px 16px; background-color:#f2f4f7; font-family:'Roboto',Arial,sans-serif; color:#0c0f16; text-align:center;">
    @if ($expired)
        <h1 style="margin:0 0 12px 0; font-size:22px;">Link on aegunud</h1>
        <p style="margin:0; font-size:16px; line-height:1.6;">
            {{ $message ?? 'See link ei kehti enam. Küsi uus link inimeselt, kes selle sulle saatis, või logi Plaani sisse ja loo endale uus.' }}
        </p>
    @else
        <h1 style="margin:0 0 12px 0; font-size:22px;">Linki ei leitud</h1>
        <p style="margin:0; font-size:16px; line-height:1.6;">
            Seda linki pole olemas. Kontrolli, et kopeerisid selle tervikuna.
        </p>
    @endif
</body>
</html>
