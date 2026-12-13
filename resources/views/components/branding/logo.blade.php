@props(['variant' => 'horizontal', 'height' => 42, 'alt' => 'MAHLINE', 'class' => ''])
@php
    $logoPath = $variant === 'symbol' ? 'images/branding/mahline-symbol.webp' : 'images/branding/mahline-logo.webp';
@endphp
<img src="{{ asset($logoPath) }}" alt="{{ $alt }}" class="mahline-brand-image mahline-brand-image--{{ $variant }} {{ $class }}" style="height: {{ (int) $height }}px; width: auto;" decoding="async">
