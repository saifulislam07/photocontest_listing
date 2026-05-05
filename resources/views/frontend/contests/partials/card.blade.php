<article class="contest-card">
    <p class="meta">{{ $contest->category?->name ?? 'Open call' }} / {{ $contest->country?->name ?? 'Global' }}</p>
    <h3><a href="{{ route('contests.show', $contest) }}">{{ $contest->title }}</a></h3>
    <p>{{ str($contest->description)->stripTags()->limit(130) }}</p>
    <div class="card-footer">
        <span class="pill">{{ $contest->entry_fee > 0 ? $contest->currency.' '.$contest->entry_fee : 'Free' }}</span>
        <span>{{ $contest->deadline ? 'Deadline '.$contest->deadline->format('M d') : 'Rolling' }}</span>
    </div>
</article>
