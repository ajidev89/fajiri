<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $document->title }}</title>
    <style>
        @page { margin: 40px 48px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; line-height: 1.6; color: #1e293b; }
        .header { border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 20px; }
        .header img { height: 36px; }
        h1.title { font-size: 20px; margin: 12px 0 4px; color: #002B49; }
        .meta { font-size: 10px; color: #64748b; }
        .content h1, .content h2, .content h3 { color: #002B49; margin: 16px 0 6px; }
        .content p { margin: 0 0 8px; }
        .content ul, .content ol { margin: 0 0 8px 18px; padding: 0; }
        .content a { color: #002B49; }
        .content table { width: 100%; border-collapse: collapse; }
        .content td, .content th { border: 1px solid #e2e8f0; padding: 4px 6px; }
    </style>
</head>
<body>
    <div class="header">
        @if (is_file(public_path('logo.png')))
            <img src="{{ public_path('logo.png') }}" alt="FAJIRI">
        @endif
        <h1 class="title">{{ $document->title }}</h1>
        <div class="meta">Last updated {{ $document->updated_at?->format('j F Y') }}</div>
    </div>
    <div class="content">{!! $document->content !!}</div>
</body>
</html>
