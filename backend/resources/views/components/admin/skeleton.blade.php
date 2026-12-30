@props(['lines' => 4])
<div class="ay-card" style="height:100%;display:flex;flex-direction:column;gap:.8rem">
    <div style="display:flex;gap:.6rem;align-items:center">
        <div class="ay-skeleton" style="width:2rem;height:2rem;border-radius:.65rem"></div>
        <div class="ay-skeleton" style="width:40%;height:.8rem"></div>
    </div>
    @for ($i = 0; $i < $lines; $i++)
        <div class="ay-skeleton" style="height:{{ $i === 0 ? '2.4rem' : '.75rem' }};width:{{ [100, 86, 72, 92, 64][$i % 5] }}%"></div>
    @endfor
</div>
