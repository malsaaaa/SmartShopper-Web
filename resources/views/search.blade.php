@extends('layouts.app')

@section('content')
@php
    $money = fn ($v) => 'RM ' . number_format((float) $v, 2);
    $btn = 'inline-flex items-center justify-center h-9 px-3.5 rounded-lg text-sm font-bold whitespace-nowrap transition-colors';
    $chip = 'inline-flex items-center gap-1.5 h-8 px-3 rounded-full text-sm font-semibold border transition-colors';
    $chipOff = 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:border-emerald-500';
    $chipOn = 'bg-emerald-600 border-emerald-600 text-white';
    $searchUrl = fn (array $extra = []) => route('products.search', array_filter(array_merge(['query' => $query, 'sort' => $sort === 'relevance' ? null : $sort], $extra), fn ($v) => $v !== null && $v !== ''));
@endphp
<div class="bg-gray-50 dark:bg-gray-900 min-h-screen pb-12">
    {{-- Search bar --}}
    <div class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col md:flex-row md:items-center gap-3 md:gap-6">
            <h1 class="text-xl md:text-2xl font-black text-gray-900 dark:text-white tracking-tight shrink-0">
                @if($query !== '') Results for "{{ $query }}" @elseif($category) {{ $category }} @else Search products @endif
            </h1>
            <form action="{{ route('products.search') }}" method="GET" role="search" class="relative w-full">
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <label for="search-input" class="sr-only">Search products</label>
                <input id="search-input" name="query" type="text" value="{{ $query }}" placeholder="Search products or categories" autocomplete="off"
                       class="w-full pl-12 pr-24 py-3 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl focus:bg-white dark:focus:bg-gray-700 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 font-semibold text-gray-800 dark:text-gray-100 dark:placeholder-gray-500">
                @if($sort !== 'relevance')<input type="hidden" name="sort" value="{{ $sort }}">@endif
                @if($query !== '')
                    <a href="{{ route('products.search') }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-sm font-semibold text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white px-2 py-1">Clear</a>
                @endif
            </form>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if($query === '' && !$category)
            {{-- Nothing searched yet: offer the categories --}}
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-8 text-center">
                <p class="text-lg font-bold text-gray-900 dark:text-white">Type a product name, or pick a category</p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    @foreach($allCategories as $c)
                        <a href="{{ route('products.search', ['category' => $c]) }}" class="{{ $chip }} {{ $chipOff }}">{{ $c }}</a>
                    @endforeach
                </div>
            </div>
        @else
            {{-- Toolbar: count, category chips, sort --}}
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-5">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-sm font-semibold text-gray-600 dark:text-gray-300 mr-1">{{ $total }} {{ \Illuminate\Support\Str::plural('product', $total) }}</p>
                    @if($categoryCounts->count() > 1 || $category)
                        <a href="{{ $searchUrl() }}" class="{{ $chip }} {{ !$category ? $chipOn : $chipOff }}">All</a>
                        @foreach($categoryCounts as $c => $n)
                            <a href="{{ $searchUrl(['category' => $c]) }}" class="{{ $chip }} {{ $category === $c ? $chipOn : $chipOff }}">{{ $c }} <span class="{{ $category === $c ? 'text-white/80' : 'text-gray-400' }} tabular-nums">{{ $n }}</span></a>
                        @endforeach
                    @endif
                </div>
                <form action="{{ route('products.search') }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="query" value="{{ $query }}">
                    @if($category)<input type="hidden" name="category" value="{{ $category }}">@endif
                    <label for="sort" class="text-sm text-gray-600 dark:text-gray-300">Sort by</label>
                    <select id="sort" name="sort" onchange="this.form.submit()" class="h-9 py-0 pl-3 pr-8 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-sm font-semibold text-gray-800 dark:text-gray-100 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="relevance" @selected($sort === 'relevance')>Best match</option>
                        <option value="price" @selected($sort === 'price')>Lowest price</option>
                        <option value="saving" @selected($sort === 'saving')>Biggest saving</option>
                        <option value="name" @selected($sort === 'name')>Name A to Z</option>
                    </select>
                    <noscript><button type="submit" class="{{ $btn }} bg-gray-900 text-white">Apply</button></noscript>
                </form>
            </div>

            {{-- Results --}}
            @if($products->count())
                <ul class="space-y-3">
                    @foreach($products as $product)
                        @php
                            $lowest = $product->lowest;
                            $multi = $product->offers->count() > 1;
                        @endphp
                        <li class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 flex flex-col md:flex-row md:items-center gap-4">
                            <a href="{{ route('product.show', $product->id) }}" class="flex items-center gap-4 min-w-0 md:w-[42%]">
                                <span class="relative shrink-0 w-16 h-16 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center overflow-hidden">
                                    <svg class="absolute w-7 h-7 text-gray-300 dark:text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16l4-4 4 4 4-5 6 7M3 5h18v14H3V5zm5 3.5h.01"/></svg>
                                    @if($product->image_url)<img src="{{ $product->image_url }}" alt="" class="relative max-h-full max-w-full object-contain" onerror="this.remove()">@endif
                                </span>
                                <span class="min-w-0">
                                    <span class="block font-bold text-gray-900 dark:text-white leading-snug hover:text-emerald-600 dark:hover:text-emerald-400">{{ $product->name }}</span>
                                    <span class="mt-1 inline-block rounded px-1.5 py-0.5 text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">{{ $product->category }}</span>
                                </span>
                            </a>

                            <div class="flex-1 min-w-0">
                                @if($product->offers->isEmpty())
                                    <p class="text-sm text-gray-500 dark:text-gray-400">No store has listed a price yet.</p>
                                @else
                                    <div class="flex flex-wrap gap-x-5 gap-y-1 text-sm tabular-nums">
                                        @foreach($product->offers as $offer)
                                            <span class="{{ $multi && $loop->first ? 'font-bold text-emerald-700 dark:text-emerald-400' : 'text-gray-600 dark:text-gray-300' }}">
                                                {{ $offer->retailer->name }} <span class="font-semibold">{{ $money($offer->amount) }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                    @if($product->saving > 0)
                                        <p class="mt-1 text-xs font-medium text-emerald-700 dark:text-emerald-400">Save {{ $money($product->saving) }} by buying at {{ $lowest->retailer->name }}</p>
                                    @endif
                                @endif
                            </div>

                            <div class="flex items-center justify-between md:justify-end gap-4 md:w-[26%]">
                                @if($lowest)
                                    <div class="md:text-right">
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $multi ? 'Lowest price' : 'Price' }}</p>
                                        <p class="text-xl font-black text-gray-900 dark:text-white tabular-nums">{{ $money($lowest->amount) }}</p>
                                    </div>
                                @endif
                                @if($lowest)
                                    @auth
                                        <form action="{{ route('budget.check') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="name" value="{{ $product->name }}">
                                            <input type="hidden" name="retailer" value="{{ $lowest->retailer->name }}">
                                            <input type="hidden" name="price" value="{{ $lowest->amount }}">
                                            <button type="submit" class="{{ $btn }} bg-emerald-600 text-white hover:bg-emerald-700">Add to plan</button>
                                        </form>
                                    @else
                                        <a href="{{ route('login') }}" class="{{ $btn }} border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Log in to add</a>
                                    @endauth
                                @else
                                    <a href="{{ route('product.show', $product->id) }}" class="{{ $btn }} border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">View</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-6">{{ $products->links() }}</div>
            @else
                {{-- One empty state --}}
                <div class="bg-white dark:bg-gray-800 border border-dashed border-gray-300 dark:border-gray-600 rounded-xl py-14 px-6 text-center">
                    <svg class="w-12 h-12 mx-auto mb-3 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <p class="text-lg font-bold text-gray-900 dark:text-white">No products found for "{{ $query }}"@if($category) in {{ $category }}@endif</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Check the spelling, try fewer words, or browse a category.</p>
                    @if($category)
                        <a href="{{ $searchUrl() }}" class="mt-4 {{ $btn }} border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Search all categories</a>
                    @endif
                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                        @foreach($allCategories as $c)
                            <a href="{{ route('products.search', ['category' => $c]) }}" class="{{ $chip }} {{ $chipOff }}">{{ $c }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Shopee: only searched when asked, because the crawler can be slow or blocked --}}
            @if($query !== '')
                <section class="mt-10" aria-labelledby="shopee-heading">
                    <h2 id="shopee-heading" class="text-lg font-black text-gray-900 dark:text-white">Shopee.com.my</h2>
                    @if(!$shopeeRequested)
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Not in the list above? Search Shopee live for "{{ $query }}". This can take a few seconds.</p>
                        <a href="{{ $searchUrl(['category' => $category, 'shopee' => 1]) }}" class="mt-3 {{ $btn }} border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Search Shopee</a>
                    @elseif(empty($crawledProducts))
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Shopee results are not available right now. Try again later, or use the results above.</p>
                    @else
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ count($crawledProducts) }} live results. Prices are from Shopee at the time of search.</p>
                        <ul class="mt-3 space-y-3">
                            @foreach($crawledProducts as $item)
                                <li class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-4 flex flex-col md:flex-row md:items-center gap-4">
                                    <div class="flex items-center gap-4 min-w-0 md:w-[42%]">
                                        <span class="shrink-0 w-16 h-16 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center overflow-hidden">
                                            @if($item['image_url'])<img src="{{ $item['image_url'] }}" alt="" class="max-h-full max-w-full object-contain" onerror="this.remove()">@endif
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-bold text-gray-900 dark:text-white leading-snug line-clamp-2">{{ $item['name'] }}</p>
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $item['shop_name'] ?? 'Shopee' }}@if(($item['rating'] ?? 0) > 0) &middot; {{ number_format($item['rating'], 1) }} rating @endif</p>
                                        </div>
                                    </div>
                                    <div class="flex-1"></div>
                                    <div class="flex items-center justify-between md:justify-end gap-3 md:w-[40%]">
                                        <p class="text-xl font-black text-gray-900 dark:text-white tabular-nums">{{ $money($item['price']) }}</p>
                                        <div class="flex gap-2">
                                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" class="{{ $btn }} border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">View on Shopee</a>
                                            @auth
                                                <form action="{{ route('budget.check') }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="name" value="{{ $item['name'] }}">
                                                    <input type="hidden" name="retailer" value="{{ $item['shop_name'] ?? 'Shopee' }}">
                                                    <input type="hidden" name="price" value="{{ $item['price'] }}">
                                                    <button type="submit" class="{{ $btn }} bg-emerald-600 text-white hover:bg-emerald-700">Add to plan</button>
                                                </form>
                                            @else
                                                <a href="{{ route('login') }}" class="{{ $btn }} border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Log in to add</a>
                                            @endauth
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        @endif
    </div>
</div>
@endsection
