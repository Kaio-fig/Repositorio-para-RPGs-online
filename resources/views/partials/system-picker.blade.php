<nav class="system-picker" aria-label="Sistema de jogo">
    <span class="system-picker-label">Sistema</span>
    @foreach ($systems as $option)
        <a href="{{ route($destination, ['system' => $option->code]) }}"
           data-switch-system="{{ $option->code }}"
           @if ($option->code === $system->code) aria-current="page" @endif>{{ $option->name }}</a>
    @endforeach
</nav>
