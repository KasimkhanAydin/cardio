@php
    $cls = match ($status->value) {
        'active' => 'badge-ok',
        'outdated' => 'badge-old',
        default => 'badge-off',
    };
@endphp
<span class="badge dot {{ $cls }} {{ $class ?? '' }}">{{ $status->label() }}</span>
