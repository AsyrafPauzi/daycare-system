<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        h1 { font-size: 18px; margin-bottom: 8px; }
        .meta { color: #666; margin-bottom: 16px; }
        .body { white-space: pre-wrap; line-height: 1.5; }
        .hash { font-size: 9px; color: #999; margin-top: 24px; }
    </style>
</head>
<body>
    <h1>Appraisal — {{ $appraisal->period_label }}</h1>
    <p class="meta">
        {{ $appraisal->child->first_name }} {{ $appraisal->child->last_name ?? '' }}<br>
        {{ $appraisal->organization->name }}<br>
        @if($appraisal->published_at)
            Published {{ $appraisal->published_at->toDateString() }}
        @endif
    </p>
    <div class="body">{{ $appraisal->body }}</div>
    @if($appraisal->content_hash)
        <p class="hash">Content hash: {{ $appraisal->content_hash }}</p>
    @endif
</body>
</html>
