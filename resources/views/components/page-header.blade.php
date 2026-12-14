@props(['title', 'subtitle' => null, 'crumbs' => []])
<div class="page-header">
    <div>
        <nav class="crumbs">
            <a href="{{ route('dashboard') }}">SIMAIT</a>
            @foreach($crumbs as $c)
                <span class="sep">/</span>
                @if(is_array($c) && isset($c[1]) && !$loop->last)
                    <a href="{{ $c[1] }}">{{ $c[0] }}</a>
                @else
                    <span class="{{ $loop->last ? 'cur' : '' }}">{{ is_array($c) ? $c[0] : $c }}</span>
                @endif
            @endforeach
        </nav>
        <h1 class="page-title">{{ $title }}</h1>
        @if($subtitle)<p class="page-sub">{{ $subtitle }}</p>@endif
    </div>
    @if(isset($actions) && !$actions->isEmpty())
        <div class="page-actions">{{ $actions }}</div>
    @endif
</div>

