@extends('layouts.app')

@section('title', 'Recommendation history')

@section('content')
<p class="page-kicker">Pick up where you left off</p>
<h1 class="h3 mb-1">Recommendation history</h1>
<p class="text-muted">Each box is a list we showed you, newest first. A new list is saved when it changes.</p>

@if ($sessions->count() === 0)
    <div class="alert alert-info" role="status">
        You have not been shown any recommendations yet. Open <a href="{{ route('recommendations') }}">For You</a> to get started.
    </div>
@else
    @foreach ($sessions as $s)
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">
                    {{ \Carbon\Carbon::parse($s->shown_at)->format('d M Y, H:i') }}
                    <span class="text-muted fw-normal">&middot; {{ $s->items }} restaurants</span>
                </h2>
                <ol class="mb-0">
                    @foreach ($items[$s->session_id] ?? [] as $item)
                        <li class="mb-2">
                            <a href="{{ route('restaurants.show', $item->restaurant_id) }}">{{ $item->name }}</a>
                            <span class="text-muted">&middot; {{ $item->cuisine_type }}</span>
                            @if ($item->feedback_type === 'like')
                                <span class="badge text-bg-success">Helpful</span>
                            @elseif ($item->feedback_type === 'dislike')
                                <span class="badge text-bg-secondary">Not for me</span>
                            @endif
                            <div class="small text-muted">{{ $item->reason }}</div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    @endforeach

    <nav class="mt-3" aria-label="History pages">
        {{ $sessions->links('pagination::bootstrap-5') }}
    </nav>
@endif
@endsection
