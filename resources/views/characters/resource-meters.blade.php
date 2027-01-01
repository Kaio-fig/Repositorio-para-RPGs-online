@php
    $meters = [
        'health' => ['label' => 'Vida', 'short' => 'PV', 'path' => 'M20.8 8.6c0 4.2-8.8 10.2-8.8 10.2S3.2 12.8 3.2 8.6a4.7 4.7 0 0 1 8.8-2.2 4.7 4.7 0 0 1 8.8 2.2Z'],
        'pe' => ['label' => 'Energia', 'short' => 'PE', 'path' => 'M13.5 2.8 5.8 13h5.7l-1 8.2L18.2 10h-5.7l1-7.2Z'],
        'sanity' => ['label' => 'Sanidade', 'short' => 'SAN', 'path' => 'M2.8 12s3.5-6.2 9.2-6.2 9.2 6.2 9.2 6.2-3.5 6.2-9.2 6.2S2.8 12 2.8 12Zm9.2 3.2a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4Z'],
        'pd' => ['label' => 'Determinação', 'short' => 'PD', 'path' => 'M12 2.8 4.5 11 12 21.2 19.5 11 12 2.8Zm0 4.3v10.1M4.5 11h15'],
    ];
@endphp
<div class="resource-meters" @if ($preview ?? false) id="resource-preview-value" aria-live="polite" aria-atomic="true" @endif>
    @foreach ($meters as $key => $meter)
        @php
            $visible = $key === 'health' || (($mode ?? 'standard') === 'pd' ? $key === 'pd' : in_array($key, ['pe', 'sanity'], true));
            $valueKey = $key === 'health' ? 'hp' : $key;
        @endphp
        <div class="resource-meter resource-meter--{{ in_array($key, ['pe', 'pd'], true) ? 'energy' : $key }}" data-resource="{{ $key }}" @if (!$visible) hidden @endif>
            <span class="resource-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $meter['path'] }}"/></svg></span>
            <span class="resource-label">{{ $meter['label'] }} <small>{{ $meter['short'] }}</small></span>
            <strong class="resource-value">{{ $values[$valueKey] ?? '—' }}</strong>
        </div>
    @endforeach
</div>
