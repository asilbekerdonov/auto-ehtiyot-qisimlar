@php
    $placeholder = $placeholder ?? 'https://placehold.co/500x300/e8f0f7/024989?text=Фото+товара';
    $deferRender = $deferRender ?? false;
@endphp

@foreach ($products as $product)
    <div class="product-card{{ $deferRender ? ' product-card--deferred' : '' }}"
         data-product-id="{{ $product->id }}"
         data-search="{{ Str::lower($product->title) }}">
        <img src="{{ $product->image ? asset('storage/' . $product->image) : $placeholder }}"
             alt="{{ $product->title }}"
             @if ($deferRender) loading="lazy" decoding="async" @endif>
        <div class="product-card-body">
            {{-- Название с позицией и цветом сбоку --}}
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                <span style="font-size:20px; font-weight:500;">{{ $product->title }}</span>
                @if ($product->position)
                    <span style="font-size:20px; background:#e8f0f7; color:#024989; padding:2px 8px; border-radius:6px; font-weight:500;">
                        {{ $product->position->title }}
                    </span>
                @endif

                @if ($product->car)
                <div style="font-size:20px; color:#0a6b3a; margin-bottom:8px;">{{ $product->car->title }}</div>
            @endif
                @if ($product->color)
                    <span style="font-size:20px; background:#e8f0f7; color:#024989; padding:2px 8px; border-radius:6px; font-weight:500;">
                        {{ $product->color->title }}
                    </span>
                @endif
            </div>
           
            <div style="font-size:20px; color:#777; margin-bottom:8px;">{{ $product->category?->title }}</div>

           
            <div style="font-size:20px; color:#024989; font-weight:600; margin-bottom:4px;">
                {{ number_format($product->selling_price, 0, ',', ' ') }} сум
            </div>
            <div style="font-size:16px; color:#555; margin-bottom:12px;">Остаток: {{ $product->total_stock }} шт</div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button"
                    class="icon-btn icon-btn--edit"
                    title="Изменить"
                    aria-label="Изменить товар"
                    onclick="openEditProductModal(this)"
                    data-update-url="{{ route('products.update', $product) }}"
                    data-title="{{ $product->title }}"
                    data-category-id="{{ $product->category_id }}"
                    data-position-id="{{ $product->position_id }}"
                    data-color-id="{{ $product->color_id }}"
                    data-car-id="{{ $product->car_id }}"
                    data-unit-id="{{ $product->unit_id }}"
                    data-cost-price="{{ (int) $product->cost_price }}"
                    data-markup="{{ (int) $product->markup }}"
                    data-image="{{ $product->image ? asset('storage/' . $product->image) : '' }}"
                    data-total-stock="{{ $product->total_stock }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"></path>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                    </svg>
                </button>

                <form method="POST" action="{{ route('products.destroy', $product) }}" class="delete-product-form" data-title="{{ $product->title }}" style="margin:0;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="icon-btn icon-btn--delete" title="Удалить" aria-label="Удалить товар">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18"></path>
                            <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                            <path d="M10 11v6"></path>
                            <path d="M14 11v6"></path>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endforeach
