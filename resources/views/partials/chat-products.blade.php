@foreach ($products as $product)
    <article class="chat-card">
        <img src="{{ $product->primaryImageUrl() }}" alt="" loading="lazy">
        <div>
            <a class="chat-card__name" href="{{ route('product.details', $product->ProductID) }}">{{ $product->ProductName }}</a>
            <strong>{{ vnd($product->BasePrice) }}</strong>
            <form class="chat-add">
                <input type="hidden" name="ProductID" value="{{ $product->ProductID }}">
                <input type="hidden" name="Quantity" value="1">
                <select name="Variant" aria-label="Màu và size của {{ $product->ProductName }}" required>
                    <option value="">Chọn màu, size</option>
                    @foreach ($product->productVariants->sortBy(['ColorID', 'SizeID']) as $variant)
                        <option value="{{ $variant->ColorID }}-{{ $variant->SizeID }}">{{ $variant->color?->ColorName }}, {{ $variant->size?->SizeName }}</option>
                    @endforeach
                </select>
                <button type="submit">Thêm vào giỏ</button>
            </form>
        </div>
    </article>
@endforeach
