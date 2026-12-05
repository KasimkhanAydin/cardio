{{-- Список НПА: $acts (paginator), $emptyQuery --}}
<div class="acts">
    @forelse ($acts as $act)
        <article class="card act hv">
            <div class="top">
                <span>{{ $act->act_type->label() }}</span>
                @php $cls = $act->status->value === 'active' ? 'badge-ok' : 'badge-off'; @endphp
                <span class="badge dot {{ $cls }}">{{ $act->status->label() }}</span>
                @if ($act->is_demo)<span>· демо</span>@endif
            </div>
            <h2><a href="{{ $act->source_url }}" target="_blank" rel="noopener">{{ $act->title }}</a></h2>
            <p class="meta">
                <span>{{ $act->act_type === \App\Enums\LegalActType::Code ? 'Кодекс РК' : 'Приказ МЗ РК' }} № {{ $act->number ?: '…' }} от {{ $act->adopted_at?->format('d.m.Y') ?? '…' }}</span>
                @if ($act->amended_at)<span>Изменён: {{ $act->amended_at->format('d.m.Y') }}</span>@endif
                @isset($act->protocols_count)<span>Связано протоколов: {{ $act->protocols_count }}</span>@endisset
            </p>
            <a class="ext" href="{{ $act->source_url }}" target="_blank" rel="noopener">Источник: {{ parse_url($act->source_url, PHP_URL_HOST) }}<x-icon name="external" /><span class="sr-only">(откроется в новой вкладке)</span></a>
        </article>
    @empty
        <div class="card empty-state">
            <span class="ico"><x-icon name="scale" :size="26" /></span>
            <div>
                <h2>{{ $emptyQuery !== '' ? 'Актов по запросу «'.$emptyQuery.'» не найдено' : 'Актов пока нет' }}</h2>
                <p>Нормативные акты появятся после подключения сборщика с adilet.zan.kz.</p>
            </div>
        </div>
    @endforelse
</div>
@include('partials.pager', ['paginator' => $acts])
