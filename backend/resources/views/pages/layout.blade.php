<header>
    <nav class="container" aria-label="Categories">
        <a href="/">Raktas</a>
        <a href="/store">All products</a>
        @foreach (App\Enums\ProductType::cases() as $type)
            <a href="/store?type={{ $type->value }}">{{ $type->label() }}</a>
        @endforeach
        <a href="/how-it-works">How it works</a>
    </nav>
</header>
<main class="container">{!! $content !!}</main>
