<h1>{{ $heading }}</h1>
<p>{{ $description }}</p>
@foreach ($rows as $row)
    <section>
        <h2>{{ $row['title'] }}</h2>
        @include('pages.product-list', ['products' => $row['products']])
        <a href="{{ $row['link'] }}">Show all</a>
    </section>
@endforeach
