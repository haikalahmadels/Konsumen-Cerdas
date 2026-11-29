<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $subject }}</title>
<style>
    @page { margin: 2.5cm 2.5cm 3cm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 11pt; line-height: 1.5; color: #1a1a1a; }
    h1 { font-size: 12pt; margin: 0 0 18pt; }
    .disclaimer { position: fixed; bottom: -1.8cm; left: 0; right: 0; font-size: 8.5pt; color: #555; border-top: 0.5pt solid #999; padding-top: 4pt; }
</style>
</head>
<body>
    <div class="disclaimer">{{ $disclaimer }}</div>
    <h1>Perihal: {{ $subject }}</h1>
    {{-- values are escaped first, then line breaks kept --}}
    <div>{!! nl2br(e($body)) !!}</div>
</body>
</html>
