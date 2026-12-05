@php
    $cls = ['new' => 'badge-new', 'updated' => 'badge-upd', 'outdated' => 'badge-old', 'amended' => 'badge-upd', 'expired' => 'badge-off'][$badge] ?? 'badge-off';
@endphp
<span class="badge {{ $cls }}">{{ \App\Services\UpdatesFeed::BADGES[$badge] ?? $badge }}</span>
