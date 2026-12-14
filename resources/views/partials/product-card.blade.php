<div class="swiper-slide">
    <div class="product-card image-zoom-effect link-effect d-flex flex-wrap">
        <div class="image-holder">
            <a href="{{ route('product.details', $product->ProductID) }}">
                <img style="min-height: 100%"
                     src="{{ $product->primaryImageUrl() }}"
                     alt="product-item" class="product-image img-fluid">
            </a>

        </div>
        <div class="cart-concern opacity-100">
            <h3 class="card-title text-capitalize pt-3 ">
                <a href="{{ route('product.details', $product->ProductID) }}">{{ $product->ProductName }}</a>
            </h3>
            @if ($product->category)
                <div class="small text-muted mb-1">
                    Danh mục:
                    <a href="{{ route('product.index', ['catId' => $product->CategoryID]) }}">{{ $product->category->CategoryName }}</a>
                </div>
            @endif
            @if (($product->reviews_count ?? 0) > 0)
                <div class="small mb-1 d-flex align-items-center gap-1">
                    <i class="bi bi-star-fill text-warning"></i>
                    <span class="fw-semibold text-dark">{{ number_format((float) $product->reviews_avg_rating, 1) }}</span>
                    <span class="text-muted">({{ $product->reviews_count }})</span>
                </div>
            @endif
            <div class="cart-info">

                <a class="fw-bold" href="{{ route('product.details', $product->ProductID) }}"
                   data-after="Xem chi tiết">
                    <span>{{ vnd($product->BasePrice) }}</span>
                </a>
            </div>
        </div>
    </div>
</div>
