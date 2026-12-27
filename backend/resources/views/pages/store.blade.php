<h1>{{ $heading }}</h1>
<p>Results found: {{ $total }}</p>
@include('pages.product-list')
<nav aria-label="Pages">
    @foreach ($pages as $number => $path)
        <a href="{{ $path }}">{{ $number }}</a>
    @endforeach
</nav>
