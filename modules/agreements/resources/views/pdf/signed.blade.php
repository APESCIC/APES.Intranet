<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <title>{{ $agreement->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #12262c; font-size: 12px; margin: 40px; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        .meta { color: #5a6a7a; margin-bottom: 24px; line-height: 1.5; }
        .body { border-top: 1px solid #ccd5d8; padding-top: 16px; margin-bottom: 24px; }
        .sign { border-top: 1px solid #ccd5d8; padding-top: 16px; }
    </style>
</head>
<body>
    <h1>{{ $agreement->title }}</h1>
    <div class="meta">
        <p>Member: {{ $agreement->user?->name }} ({{ $agreement->user?->email }})</p>
        <p>Version: {{ $agreement->version_label }}</p>
        <p>Signed at: {{ $agreement->signed_at?->timezone(config('app.timezone'))->format('j F Y H:i T') }}</p>
        <p>Content hash: {{ $agreement->content_hash }}</p>
    </div>
    <div class="body">{!! $bodyHtml !!}</div>
    <div class="sign">
        <p>Signature artefact: {{ $agreement->signature_path }}</p>
        <p>Signed IP: {{ $agreement->signed_ip }}</p>
    </div>
</body>
</html>
