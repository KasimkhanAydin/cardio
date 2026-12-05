@extends('layouts.app', ['title' => 'Источники', 'tab' => 'more'])

@php $tz = config('cardio.display_timezone'); @endphp

@section('content')
<div class="container page">
    <h1 class="page-title">Источники</h1>
    <p class="page-lead" style="max-width:760px">Протоколы и акты собираются с этих сайтов автоматически. На каждой странице протокола есть ссылка на первоисточник и дата последней проверки.</p>

    <div class="table-wrap" style="margin-top:24px">
        <table class="table">
            <thead><tr><th scope="col">Сайт</th><th scope="col">Что собирается</th><th scope="col">Последняя проверка</th><th scope="col">Статус</th><th scope="col">Итог сбора</th></tr></thead>
            <tbody>
                @foreach ($sources as $s)
                    <tr>
                        <td><a href="{{ $s->base_url }}" target="_blank" rel="noopener">{{ $s->name }}</a>@if ($s->is_official) <span class="badge badge-upd">официальный</span>@endif</td>
                        <td>{{ $s->kind->label() }}</td>
                        <td class="num">{{ $s->last_run_at ? $s->last_run_at->timezone($tz)->format('d.m.Y H:i') : '—' }}</td>
                        <td>
                            @if (! $s->is_active)
                                <span class="badge badge-off">Подключается</span>
                            @elseif ($s->last_status)
                                @php $cls = ['success' => 'badge-ok', 'partial' => 'badge-old', 'failed' => 'badge-hi', 'running' => 'badge-upd'][$s->last_status->value] ?? 'badge-off'; @endphp
                                <span class="badge {{ $cls }}">{{ $s->last_status->label() }}</span>
                            @else
                                <span class="badge badge-off">Ещё не проверялся</span>
                            @endif
                        </td>
                        <td class="muted" style="font-size:14px">
                            @if ($run = $s->latestScrapeRun)
                                найдено {{ $run->found }}, новых {{ $run->created }}, обновлено {{ $run->updated }}@if ($run->missing), пропало {{ $run->missing }}@endif @if ($run->failed), ошибок {{ $run->failed }}@endif
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
