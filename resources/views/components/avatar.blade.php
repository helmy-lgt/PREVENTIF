@props(['name' => '?', 'size' => 38])
@php
    $words = preg_split('/\s+/', trim((string) $name)) ?: ['?'];
    $initials = mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1) . (isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));
    $gradients = [
        'linear-gradient(135deg, #4338ca 0%, #6366f1 100%)',
        'linear-gradient(135deg, #1e293b 0%, #475569 100%)',
        'linear-gradient(135deg, #0f766e 0%, #14b8a6 100%)',
        'linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%)',
        'linear-gradient(135deg, #b45309 0%, #d97706 100%)',
        'linear-gradient(135deg, #6d28d9 0%, #8b5cf6 100%)',
    ];
    $bg = $gradients[abs(crc32((string) $name)) % count($gradients)];
@endphp
<span {{ $attributes->class(['avatar']) }} style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.36) }}px;background:{{ $bg }};box-shadow:0 2px 6px rgba(15,23,42,0.12)">{{ $initials }}</span>

