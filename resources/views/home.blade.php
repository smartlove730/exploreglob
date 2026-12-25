@extends('layouts.app')
@section('SeoTags')
    @include('partials.seo', [
        'seo_title' => 'Postzy | Discover Stories, Guides & Insights',
        'seo_description' => 'Discover curated stories, expert guides, and trending insights on Postzy. Your premium destination for quality content.',
        'seo_keywords' => 'blogs, guides, stories, tips, categories, content, articles, postzy',
        'og_image' => asset('images/postzy-logo.png'),
    ])  
@endsection
@section('content')
@php
    use Illuminate\Support\Facades\Storage;
@endphp

<!-- Modern Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">
                <span class="sparkle">✨</span>
                <span>Discover Curated Stories & Guides</span>
            </div>
            <h1 class="hero-title">Uncover World Stories & Insights</h1>
            <p class="hero-subtitle">
                Explore handcrafted travel itineraries, expert technology perspectives, and trending insights designed for curious minds.
            </p>
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                <a href="#latest-blogs" class="btn btn-light btn-lg">
                    Explore Stories ↓
                </a>
                <a href="#categories-section" class="btn btn-outline-glass btn-lg">
                    Browse Categories →
                </a>
            </div>

            <!-- Hero Stats Ticker -->
            <div class="hero-stats-bar">
                <div class="hero-stat-item">
                    <div class="hero-stat-num" data-counter="1250">1,250+</div>
                    <div class="hero-stat-desc">Curated Stories</div>
                </div>
                <div class="hero-stat-item">
                    <div class="hero-stat-num" data-counter="48">48+</div>
                    <div class="hero-stat-desc">Topic Categories</div>
                </div>
                <div class="hero-stat-item">
                    <div class="hero-stat-num" data-counter="100">100%</div>
                    <div class="hero-stat-desc">Free Access</div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container my-5 py-4" id="latest-blogs">
    <!-- Most Recent Blogs Section -->
    @if(isset($blogs) && $blogs->count() > 0)
    <section class="mb-5 pb-4">
        <h2 class="section-title">Latest Posts</h2>
        <div class="row g-4">
            @foreach($blogs as $index => $blog)
                @php
                    $categoryFolder = 'categories/' . ($blog->category->name ?? 'general');
                    $images = Storage::disk('public')->files($categoryFolder);

                    $randomImage = count($images) > 0
                        ? asset('storage/' . $images[array_rand($images)])
                        : asset('images/default-category.webp');

                    $featuredImages = json_decode($blog->featured_image, true);
                    $featuredImageUrl = is_array($featuredImages) && !empty($featuredImages[0])
                        ? $featuredImages[0]
                        : $randomImage;

                    $postUrl = url('/travel/' . ($blog->category->slug ?? 'travel') . '/' . $blog->slug);
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="animated-card">
                        <div class="card-img-wrapper">
                            @if($blog->category?->name)
                                <span class="card-category-badge">{{ $blog->category->name }}</span>
                            @endif
                            <a href="{{ $postUrl }}">
                                <img src="{{ $featuredImageUrl }}"
                                     class="card-img-top"
                                     alt="{{ $blog->title }}"
                                     loading="lazy">
                            </a>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title">
                                <a href="{{ $postUrl }}">
                                    {{ $blog->title }}
                                </a>
                            </h5>
                            <p class="card-text">
                                {{ Str::limit($blog->excerpt ?? '', 120) }}
                            </p>
                            <div class="card-meta-bar">
                                <div class="d-flex align-items-center gap-1">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>{{ \Carbon\Carbon::parse($blog->published_at)->format('M d, Y') }}</span>
                                </div>
                                <a href="{{ $postUrl }}" class="card-read-more">
                                    <span>Read Story</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <!-- Categories Section -->
    @if(isset($categories) && count($categories) > 0)
    <section class="mt-5 pt-3" id="categories-section">
        <h2 class="section-title">Browse Categories</h2>
        <div class="row g-4" id="category-grid">
            @include('partials.category-cards', ['categories' => $categories])
        </div>

        <div id="category-loader" class="category-loader d-none text-center my-4" aria-live="polite" aria-label="Loading more categories">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>

        <div id="category-scroll-trigger" class="category-scroll-trigger {{ $hasMoreCategories ? '' : 'd-none' }}"></div>
    </section>
    @endif

    <!-- No Content Message -->
    @if((!isset($blogs) || $blogs->count() == 0) && (!isset($categories) || count($categories) == 0))
        <div class="empty-state text-center py-5">
            <div class="empty-state-icon" style="font-size: 3rem;">📝</div>
            <h3 class="mt-3 mb-2">No content available yet</h3>
            <p class="text-muted">Check back soon for new posts and stories!</p>
        </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trigger = document.getElementById('category-scroll-trigger');
    const loader = document.getElementById('category-loader');
    const categoryGrid = document.getElementById('category-grid');

    if (!trigger || !loader || !categoryGrid) {
        return;
    }

    let offset = categoryGrid.children.length;
    let hasMore = {{ $hasMoreCategories ? 'true' : 'false' }};
    let isLoading = false;

    const loadMoreCategories = async () => {
        if (!hasMore || isLoading) {
            return;
        }

        isLoading = true;
        loader.classList.remove('d-none');

        try {
            const response = await fetch(`{{ url('/home/categories/load') }}?offset=${offset}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to load categories');
            }

            const data = await response.json();

            if (data.html) {
                const previousCount = categoryGrid.children.length;
                categoryGrid.insertAdjacentHTML('beforeend', data.html);

                const appendedCards = Array.from(categoryGrid.querySelectorAll('.category-card')).slice(previousCount);

                if (typeof gsap !== 'undefined' && appendedCards.length > 0) {
                    gsap.fromTo(appendedCards,
                        {
                            opacity: 0,
                            scale: 0.9,
                            y: 30
                        },
                        {
                            opacity: 1,
                            scale: 1,
                            y: 0,
                            duration: 0.6,
                            stagger: 0.08,
                            ease: 'power3.out'
                        }
                    );
                } else {
                    appendedCards.forEach((card) => {
                        card.style.opacity = '1';
                        card.style.transform = 'none';
                    });
                }
            }

            offset = data.nextOffset;
            hasMore = data.hasMore;

            if (!hasMore) {
                trigger.classList.add('d-none');
                observer.disconnect();
            }
        } catch (error) {
            console.error(error);
        } finally {
            loader.classList.add('d-none');
            isLoading = false;
        }
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                loadMoreCategories();
            }
        });
    }, {
        rootMargin: '0px 0px 200px 0px',
    });

    if (hasMore) {
        observer.observe(trigger);
    }
});
</script>
@endpush
