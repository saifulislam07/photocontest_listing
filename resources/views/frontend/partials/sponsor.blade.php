@php
    $items = collect($ads ?? []);
    $layout = $layout ?? 'band';
@endphp

@if ($items->isNotEmpty())
    <div class="sponsor-block sponsor-{{ $layout }}">
        <p class="sponsor-label">Sponsored</p>
        <div class="sponsor-items">
            @foreach ($items as $ad)
                <a class="sponsor-link" href="{{ $ad->target_url ?: route('pricing') }}" target="_blank" rel="nofollow sponsored noopener">
                    @if ($ad->image_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($ad->image_path) }}" alt="{{ $ad->name }}">
                    @else
                        <span>{{ $ad->name }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@else
    <a class="sponsor-block sponsor-empty sponsor-{{ $layout }}" href="{{ route('pricing') }}">
        <span class="sponsor-label">Sponsor this section</span>
        <strong>Reach photographers while they compare contests.</strong>
    </a>
@endif
