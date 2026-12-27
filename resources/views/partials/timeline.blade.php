<section class="panel timeline-panel" aria-labelledby="timeline-title">
    <div class="panel-head">
        <h2 id="timeline-title">Next 90 days</h2>
        @if ($timeline['hidden'] > 0)
            <span class="muted">{{ $timeline['hidden'] }} more in the list below</span>
        @endif
    </div>

    @if ($timeline['items'] === [])
        <p class="muted">Nothing expires in the next 90 days.</p>
    @else
        <div class="timeline" style="--rows: {{ max(3, $timeline['rows']) }}">
            @foreach ([0, 30, 60, 90] as $day)
                <span class="tick" style="left: {{ $day / 90 * 100 }}%">
                    <span>{{ $day === 0 ? 'Today' : today()->addDays($day)->format('j M') }}</span>
                </span>
            @endforeach
            <ul>
                @foreach ($timeline['items'] as $item)
                    <li class="marker tone-{{ $item['asset']->status()->value }} @if ($item['flip']) flip @endif" style="--at: {{ $item['position'] }}%; --row: {{ $item['row'] }}">
                        <a href="{{ route('assets.edit', $item['asset']) }}" title="{{ $item['asset']->name }} {{ $item['asset']->expiryText() }}, {{ $item['asset']->expires_at->format('j M Y') }}">
                            <strong>{{ $item['asset']->name }}</strong>
                            <span>{{ $item['asset']->expires_at->format('j M') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
