<div class="card q">
    <p id="lb-sex">Пол</p>
    <div class="seg-wide" role="group" aria-labelledby="lb-sex" data-seg="sex">
        <button type="button" aria-pressed="true" data-value="m">Мужской</button>
        <button type="button" aria-pressed="false" data-value="f">Женский</button>
    </div>
</div>
<div class="card q field">
    <label for="ck-age">Возраст</label>
    <div class="row"><input id="ck-age" name="age" type="number" inputmode="numeric" min="18" max="110" step="1" placeholder="например, 64"><span class="unit">лет</span></div>
</div>
<div class="card q field">
    <label for="ck-cr">Креатинин сыворотки</label>
    <div class="row"><input id="ck-cr" name="creatinine" type="number" inputmode="decimal" min="0" step="0.1" placeholder="например, 98"></div>
    <div class="seg-wide" role="group" aria-label="Единицы креатинина" data-seg="unit" style="margin-top:8px">
        <button type="button" aria-pressed="true" data-value="umol">мкмоль/л</button>
        <button type="button" aria-pressed="false" data-value="mgdl">мг/дл</button>
    </div>
</div>
<p class="muted" style="margin:0;font-size:14px">Уравнение CKD-EPI 2021 без поправки на расу. Для взрослых, при стабильном уровне креатинина.</p>
