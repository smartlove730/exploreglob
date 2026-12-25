@php
    use Illuminate\Support\Facades\Storage;
@endphp

@foreach($categories as $category)
    @php
        $categoryFolder = 'categories/' . trim($category->name);
        $images = Storage::disk('public')->files($categoryFolder);

        $randomImage = count($images) > 0
            ? asset('storage/' . $images[array_rand($images)])
            : asset('images/default-category.webp');

        $categoryUrl = url('/travel/' . ($category->slug ?? $category->id));
    @endphp
    <div class="col-md-6 col-lg-4">
        <div class="category-card">
            <a href="{{ $categoryUrl }}" class="w-100 d-block overflow-hidden rounded mb-3">
                <img
                    src="{{ $randomImage }}"
                    alt="{{ $category->name }}"
                    class="img-fluid"
                    loading="lazy"
                >
            </a>
            <h5 class="card-title mb-2">
                <a href="{{ $categoryUrl }}" class="text-reset text-decoration-none">
                    {{ $category->name }}
                </a>
            </h5>
            <p class="card-text">
                {{ Str::limit($category->description ?? 'Explore curated stories and comprehensive guides in this category.', 90) }}
            </p>
            <a href="{{ $categoryUrl }}" class="btn btn-primary btn-sm mt-auto w-100">
                Explore Category &rarr;
            </a>
        </div>
    </div>
@endforeach
