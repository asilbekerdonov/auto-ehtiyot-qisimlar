@extends('layouts.app')

@section('title', 'Товары — Автозапчасти')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/goods.css') }}?v={{ filemtime(public_path('css/pages/goods.css')) }}">
@endsection

@section('content')
    @php
        // Заглушка, пока у товара нет фото
        $placeholder = 'https://placehold.co/500x300/e8f0f7/024989?text=Фото+товара';

        // Ссылки фильтров сохраняют остальные выбранные фильтры (категория, авто, поиск)
        $goodsFilterUrl = function (array $overrides = []) use ($selectedCategoryId, $selectedCarId, $search) {
            $filters = array_merge([
                'category' => $selectedCategoryId,
                'car' => $selectedCarId,
                'search' => $search,
            ], $overrides);

            return route('goods', array_filter(
                $filters,
                fn ($value) => $value !== null && $value !== ''
            ));
        };

        $goodsEmptyMessage = $search !== ''
            ? 'Ничего не найдено.'
            : ($selectedCarId ? 'У этого автомобиля пока нет товаров.' : 'В этой категории пока нет товаров.');
    @endphp

    <div class="goods-layout">
        {{-- Фильтры: категории и автомобили --}}
        <div class="goods-categories">
            <div class="goods-filter-group">
                <div class="goods-categories-title">Категории</div>
                <div class="goods-filter-links">
                    <a href="{{ $goodsFilterUrl(['category' => null]) }}"
                        class="goods-cat-link {{ !$selectedCategoryId ? 'active' : '' }}">
                        Все категории
                    </a>

                    @foreach ($categories as $category)
                        <a href="{{ $goodsFilterUrl(['category' => $category->id]) }}"
                            class="goods-cat-link {{ (string) $selectedCategoryId === (string) $category->id ? 'active' : '' }}">
                            {{ $category->title }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="goods-filter-group">
                <div class="goods-categories-title">Автомобили</div>
                <div class="goods-filter-links">
                    <a href="{{ $goodsFilterUrl(['car' => null]) }}"
                        class="goods-cat-link {{ !$selectedCarId ? 'active' : '' }}">
                        Все автомобили
                    </a>

                    @forelse ($cars as $car)
                        <a href="{{ $goodsFilterUrl(['car' => $car->id]) }}"
                            class="goods-cat-link {{ (string) $selectedCarId === (string) $car->id ? 'active' : '' }}">
                            {{ $car->title }}
                        </a>
                    @empty
                        <span class="goods-filter-empty">Марки авто ещё не добавлены</span>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Карточки товаров --}}
        <div class="goods-content">
            {{-- Серверный поиск с поддержкой постраничной дозагрузки --}}
            <input type="text" id="goods-search-input" class="goods-search-input"
                value="{{ $search }}"
                placeholder="Например: буф — покажет «Буфер» и похожие"
                autocomplete="off">
            <div class="goods-export-row">
                <a href="{{ route('goods.export') }}" class="btn-primary inline-goods-text-decoration-571a4d64">
                    Экспорт в Excel
                </a>
            </div>
            <div id="goods-products-grid"
                class="goods-products-grid"
                data-fetch-url="{{ route('goods') }}"
                data-category-id="{{ $selectedCategoryId ?? '' }}"
                data-car-id="{{ $selectedCarId ?? '' }}"
                data-search="{{ $search }}"
                data-current-page="{{ $products->currentPage() }}"
                data-has-more="{{ $products->hasMorePages() ? '1' : '0' }}">
                @include('partials.goods-products', ['products' => $products, 'placeholder' => $placeholder])
            </div>
            <p id="goods-empty-message" class="inline-goods-font-size-752da52d {{ $products->isEmpty() ? 'goods-empty-visible' : '' }}">
                {{ $goodsEmptyMessage }}
            </p>
            <div id="goods-loading" class="goods-status goods-loader inline-goods-display-6b99de8b" role="status" aria-live="polite">
                <span class="goods-spinner" aria-hidden="true"></span>
                <span>Загрузка товаров...</span>
            </div>
            <div id="goods-error" class="goods-status goods-error inline-goods-display-6b99de8b" role="alert">
                <span>Не удалось загрузить товары. Попробуйте ещё раз.</span>
                <button type="button" id="goods-retry-btn" class="goods-retry-btn">Повторить</button>
            </div>
            <div id="goods-end-message" class="goods-status goods-end-message inline-goods-display-6b99de8b">
                Все товары загружены.
            </div>
            <div id="goods-scroll-sentinel" aria-hidden="true" class="inline-goods-height-fb237ab3"></div>
        </div>
    </div>

    {{-- Модальное окно "Изменить товар" --}}
    <div id="edit-product-modal" class="inline-goods-display-2ae070d8">
        <div class="inline-goods-background-b003d314">
            <div class="inline-goods-display-e646592f">
                <div class="inline-goods-font-size-5a77046c">Изменить товар</div>
                <button type="button" onclick="closeEditProductModal()" aria-label="Закрыть" class="inline-goods-border-a5c9c30a">&times;</button>
            </div>

            <form id="edit-product-form" method="POST" action="" enctype="multipart/form-data" class="inline-goods-display-c38b7b92">
                @csrf
                @method('PUT')

                <div id="edit-current-image-wrap" class="inline-goods-display-6b99de8b">
                    <label>Текущее фото</label>
                    <img id="edit-current-image" src="" alt="" class="inline-goods-width-efe77b8c">
                </div>

                <div>
                    <label for="edit-image">Новое фото (необязательно)</label>
                    <input type="file" id="edit-image" name="image" accept="image/*" class="inline-goods-width-c08b5e06">
                </div>

                <div>
                    <label for="edit-title">Название</label>
                    <input type="text" id="edit-title" name="title" required>
                </div>

                <div>
                    <label for="edit-category_id">Категория</label>
                    <select id="edit-category_id" name="category_id" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit-position_id">Позиция (необязательно)</label>
                    <select id="edit-position_id" name="position_id">
                        <option value="">Не указано</option>
                        @foreach ($positions as $position)
                            <option value="{{ $position->id }}">{{ $position->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit-color_id">Цвет (необязательно)</label>
                    <select id="edit-color_id" name="color_id">
                        <option value="">Не указано</option>
                        @foreach ($colors as $color)
                            <option value="{{ $color->id }}">{{ $color->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit-car_id">Марка авто (необязательно)</label>
                    <select id="edit-car_id" name="car_id">
                        <option value="">Без привязки</option>
                        @foreach ($cars as $car)
                            <option value="{{ $car->id }}">{{ $car->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit-cost_price">Себестоимость</label>
                    <input type="text" inputmode="numeric" id="edit-cost_price" name="cost_price" class="number-spaced" required>
                </div>

                <div>
                    <label for="edit-markup">Наценка</label>
                    <input type="text" inputmode="numeric" id="edit-markup" name="markup" class="number-spaced">
                </div>

                <div>
                    <label for="edit-quantity">Количество</label>
                    <input type="text" inputmode="numeric" id="edit-quantity" name="quantity" class="number-spaced" required placeholder="Введите количество">
                </div>

                <div>
                    <label for="edit-unit_id">Единица измерения</label>
                    <select id="edit-unit_id" name="unit_id">
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->title }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn-primary">Сохранить изменения</button>
            </form>
        </div>
    </div>

    <script>
        function formatSpaced(value) {
            if (!value) return '';
            return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }

        function openEditProductModal(btn) {
            const form = document.getElementById('edit-product-form');
            form.action = btn.dataset.updateUrl;

            document.getElementById('edit-title').value = btn.dataset.title || '';
            document.getElementById('edit-category_id').value = btn.dataset.categoryId || '';
            document.getElementById('edit-position_id').value = btn.dataset.positionId || '';
            document.getElementById('edit-color_id').value = btn.dataset.colorId || '';
            document.getElementById('edit-car_id').value = btn.dataset.carId || '';
            document.getElementById('edit-unit_id').value = btn.dataset.unitId || '';
            document.getElementById('edit-cost_price').value = formatSpaced(btn.dataset.costPrice);
            document.getElementById('edit-markup').value = formatSpaced(btn.dataset.markup);
            document.getElementById('edit-quantity').value = formatSpaced(btn.dataset.totalStock || 0);
            document.getElementById('edit-image').value = '';

            const imageWrap = document.getElementById('edit-current-image-wrap');
            const imageEl = document.getElementById('edit-current-image');
            if (btn.dataset.image) {
                imageEl.src = btn.dataset.image;
                imageWrap.style.display = 'block';
            } else {
                imageWrap.style.display = 'none';
            }

            document.getElementById('edit-product-modal').style.display = 'flex';
        }

        function closeEditProductModal() {
            document.getElementById('edit-product-modal').style.display = 'none';
        }

        document.getElementById('edit-product-modal').addEventListener('click', function (e) {
            if (e.target === this) closeEditProductModal();
        });

        document.querySelectorAll('#edit-product-form .number-spaced').forEach(function (input) {
            input.addEventListener('input', function () {
                const raw = input.value.replace(/\D/g, '');
                input.value = formatSpaced(raw);
            });
        });

        document.getElementById('edit-product-form').addEventListener('submit', function () {
            ['edit-cost_price', 'edit-markup', 'edit-quantity'].forEach(function (id) {
                const el = document.getElementById(id);
                el.value = el.value.replace(/\s/g, '');
            });
        });

        document.addEventListener('submit', function (e) {
            const form = e.target.closest('.delete-product-form');
            if (!form) return;

            const title = form.dataset.title || 'этот товар';
            if (!confirm('Удалить «' + title + '»? Это действие нельзя отменить.')) {
                e.preventDefault();
            }
        });

        // --- Постраничная дозагрузка (infinite scroll) и серверный поиск ---
        (function () {
            const grid = document.getElementById('goods-products-grid');
            const sentinel = document.getElementById('goods-scroll-sentinel');
            const loadingBox = document.getElementById('goods-loading');
            const errorBox = document.getElementById('goods-error');
            const retryBtn = document.getElementById('goods-retry-btn');
            const endMessage = document.getElementById('goods-end-message');
            const emptyMessage = document.getElementById('goods-empty-message');
            const goodsSearchInput = document.getElementById('goods-search-input');

            if (!grid || !sentinel) return;

            const fetchUrl = grid.dataset.fetchUrl;
            const categoryId = grid.dataset.categoryId || '';
            const carId = grid.dataset.carId || '';

            const state = {
                search: (grid.dataset.search || '').trim(),
                currentPage: Number(grid.dataset.currentPage || 1),
                hasMore: grid.dataset.hasMore === '1',
                isLoading: false,
                failedPage: null,
                failedReplace: false,
                controller: null,
                requestSeq: 0,
                loadedIds: new Set(
                    Array.from(grid.querySelectorAll('[data-product-id]')).map(function (el) {
                        return el.dataset.productId;
                    })
                ),
            };

            function buildRequestUrl(page, searchValue) {
                const url = new URL(fetchUrl, window.location.origin);
                if (categoryId !== '') {
                    url.searchParams.set('category', categoryId);
                }
                if (carId !== '') {
                    url.searchParams.set('car', carId);
                }
                if (searchValue !== '') {
                    url.searchParams.set('search', searchValue);
                }
                url.searchParams.set('page', String(page));
                return url;
            }

            function syncBrowserUrl(searchValue) {
                const url = new URL(window.location.href);
                if (categoryId !== '') {
                    url.searchParams.set('category', categoryId);
                } else {
                    url.searchParams.delete('category');
                }
                if (carId !== '') {
                    url.searchParams.set('car', carId);
                } else {
                    url.searchParams.delete('car');
                }
                if (searchValue !== '') {
                    url.searchParams.set('search', searchValue);
                } else {
                    url.searchParams.delete('search');
                }
                url.searchParams.delete('page');
                window.history.replaceState({}, '', url.toString());
            }

            let observer = null;

            function refreshObserver() {
                if (!observer) return;
                observer.unobserve(sentinel);
                if (state.hasMore && state.failedPage === null) {
                    observer.observe(sentinel);
                }
            }

            async function loadPage(page, options) {
                const opts = options || {};
                const replace = Boolean(opts.replace);
                const searchValue = typeof opts.searchValue === 'string' ? opts.searchValue : state.search;
                const isRetry = Boolean(opts.isRetry);

                if (!replace) {
                    if (state.isLoading || !state.hasMore) return;
                    if (!isRetry && state.failedPage !== null) return;
                }

                if (replace && state.controller) {
                    state.controller.abort();
                }

                const seq = ++state.requestSeq;
                const controller = new AbortController();
                state.controller = controller;
                state.isLoading = true;
                state.failedPage = null;
                state.failedReplace = false;

                errorBox.style.display = 'none';
                endMessage.style.display = 'none';
                loadingBox.style.display = 'flex';

                if (replace) {
                    emptyMessage.style.display = 'none';
                    state.loadedIds.clear();
                }

                const signal = typeof AbortSignal !== 'undefined' && typeof AbortSignal.any === 'function' && typeof AbortSignal.timeout === 'function'
                    ? AbortSignal.any([controller.signal, AbortSignal.timeout(15000)])
                    : controller.signal;

                try {
                    const response = await fetch(buildRequestUrl(page, searchValue).toString(), {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        signal: signal,
                    });

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    const data = await response.json();
                    if (seq !== state.requestSeq) return;

                    const tpl = document.createElement('template');
                    tpl.innerHTML = data.html || '';

                    const newNodes = [];
                    for (const node of Array.from(tpl.content.children)) {
                        const id = node.dataset ? node.dataset.productId : null;
                        if (id && state.loadedIds.has(id)) continue;
                        if (id) state.loadedIds.add(id);
                        newNodes.push(node);
                    }

                    if (replace) {
                        grid.replaceChildren(...newNodes);
                    } else if (newNodes.length > 0) {
                        grid.append(...newNodes);
                    }

                    state.currentPage = Number(data.current_page || page);
                    state.hasMore = Boolean(data.has_more);

                    emptyMessage.textContent = searchValue !== ''
                        ? 'Ничего не найдено.'
                        : (carId !== ''
                            ? 'У этого автомобиля пока нет товаров.'
                            : 'В этой категории пока нет товаров.');
                    emptyMessage.style.display = grid.children.length === 0 ? 'block' : 'none';
                    endMessage.style.display = (!state.hasMore && grid.children.length > 0 && state.currentPage > 1)
                        ? 'block'
                        : 'none';
                } catch (err) {
                    if (err && err.name === 'AbortError' && controller.signal.aborted && seq !== state.requestSeq) {
                        return;
                    }
                    state.failedPage = page;
                    state.failedReplace = replace;
                    errorBox.style.display = 'flex';
                } finally {
                    if (seq === state.requestSeq) {
                        state.isLoading = false;
                        state.controller = null;
                        loadingBox.style.display = 'none';
                        refreshObserver();
                    }
                }
            }

            if ('IntersectionObserver' in window) {
                observer = new IntersectionObserver(function (entries) {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            loadPage(state.currentPage + 1);
                            break;
                        }
                    }
                }, {
                    root: null,
                    rootMargin: '300px 0px',
                    threshold: 0,
                });

                if (state.hasMore) {
                    observer.observe(sentinel);
                }
            } else {
                window.addEventListener('scroll', function () {
                    if (state.isLoading || !state.hasMore || state.failedPage !== null) return;
                    const rect = sentinel.getBoundingClientRect();
                    if (rect.top <= window.innerHeight + 300) {
                        loadPage(state.currentPage + 1);
                    }
                }, { passive: true });
            }

            if (retryBtn) {
                retryBtn.addEventListener('click', function () {
                    if (state.failedPage === null) return;
                    loadPage(state.failedPage, {
                        replace: state.failedReplace,
                        searchValue: state.search,
                        isRetry: true,
                    });
                });
            }

            if (goodsSearchInput) {
                let searchTimer = null;

                function triggerSearch() {
                    const nextSearch = goodsSearchInput.value.trim();
                    if (nextSearch === state.search && state.failedPage === null) return;
                    state.search = nextSearch;
                    state.currentPage = 1;
                    state.hasMore = true;
                    syncBrowserUrl(state.search);
                    loadPage(1, { replace: true, searchValue: state.search });
                }

                goodsSearchInput.addEventListener('input', function () {
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(triggerSearch, 300);
                });

                goodsSearchInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        clearTimeout(searchTimer);
                        triggerSearch();
                    }
                });
            }
        })();
    </script>

    <script>
        // На мобиле ленты фильтров скроллятся горизонтально —
        // прокручиваем к активному пункту, чтобы выбранная марка не осталась за краем
        (function () {
            function centerActiveFilter() {
                document.querySelectorAll('.goods-filter-links').forEach(function (list) {
                    const active = list.querySelector('.goods-cat-link.active');
                    if (!active || list.scrollWidth <= list.clientWidth) return;

                    const listRect = list.getBoundingClientRect();
                    const activeRect = active.getBoundingClientRect();
                    const offset = (activeRect.left - listRect.left)
                        - (list.clientWidth - activeRect.width) / 2;

                    list.scrollLeft += offset;
                });
            }

            centerActiveFilter();
            window.addEventListener('load', centerActiveFilter);
            window.addEventListener('resize', centerActiveFilter);
        })();
    </script>
@endsection
