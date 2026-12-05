@forelse ($protocols as $protocol)
    @include('partials.protocol-card', ['protocol' => $protocol, 'removable' => true])
@empty
    <p class="muted">Сохранённые протоколы не найдены — возможно, они были удалены из каталога.</p>
@endforelse
