<div class="card q">
    <p id="lb-sex">Пол</p>
    <div class="seg-wide" role="group" aria-labelledby="lb-sex" data-seg="sex">
        <button type="button" aria-pressed="true" data-value="m">Мужской</button>
        <button type="button" aria-pressed="false" data-value="f">Женский <span class="p">+1</span></button>
    </div>
</div>
<div class="card q">
    <p id="lb-age">Возраст</p>
    <div class="seg-wide" role="group" aria-labelledby="lb-age" data-seg="age">
        <button type="button" aria-pressed="true" data-value="young" data-points="0">До 65</button>
        <button type="button" aria-pressed="false" data-value="mid" data-points="1">65–74 <span class="p">+1</span></button>
        <button type="button" aria-pressed="false" data-value="old" data-points="2">75 и старше <span class="p">+2</span></button>
    </div>
</div>
@foreach ([
    ['C', 'Хроническая сердечная недостаточность', 'или систолическая дисфункция ЛЖ', 1],
    ['H', 'Артериальная гипертензия', 'в том числе на фоне терапии', 1],
    ['D', 'Сахарный диабет', '1-го или 2-го типа', 1],
    ['S₂', 'Инсульт, ТИА или тромбоэмболия', 'в анамнезе', 2],
    ['V', 'Сосудистое заболевание', 'инфаркт миокарда, атеросклероз периферических артерий, бляшка в аорте', 1],
] as [$letter, $title, $hint, $points])
    <button type="button" class="factor" role="switch" aria-checked="false" data-factor data-points="{{ $points }}">
        <span class="l">{{ $letter }}</span>
        <span class="txt"><b>{{ $title }}</b><span>{{ $hint }}</span></span>
        <span class="pts">+{{ $points }}</span>
        <span class="sw" aria-hidden="true"></span>
    </button>
@endforeach
