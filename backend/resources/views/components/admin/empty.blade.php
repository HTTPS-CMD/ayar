@props(['icon' => 'heroicon-o-inbox', 'text' => 'در این بازه چیزی ثبت نشده.'])
<div class="ay-empty">
    <div class="ay-empty-mark"><x-filament::icon :icon="$icon" class="h-5 w-5" /></div>
    <div>{{ $text }}</div>
    {{ $slot }}
</div>
