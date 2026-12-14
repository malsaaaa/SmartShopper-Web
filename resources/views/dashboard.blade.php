@extends('layouts.app')

@section('content')
@php
    $budget_limit = optional($budget)->limit_amount ?? 1000;
    $budget_spent = optional($budget)->current_spending ?? 0;
    $budget_remaining = $budget_limit - $budget_spent;
    $budget_percentage = $budget_limit > 0 ? ($budget_spent / $budget_limit) * 100 : 0;
    $over_budget = $budget_spent > $budget_limit;

    $categories = $products->pluck('category')->filter()->unique()->values();
    $lastUpdated = $products->flatMap->prices->max('scraped_at');
    $previewCount = 10;
    // Which stores have at least one price in each category, so empty store columns can be hidden
    $storesByCategory = $products->groupBy('category')->map(
        fn($group) => $group->flatMap->prices->where('amount', '>', 0)->pluck('retailer_id')->unique()->values()
    );
@endphp
<div class="bg-gradient-to-br from-gray-50 via-blue-50 to-emerald-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 min-h-screen pb-12 relative overflow-hidden">
        <!-- Background Overlay Image -->
        <div class="absolute inset-0 opacity-50 dark:opacity-10" style="background-image: url('/images/background-mall.jpg'); background-size: cover; background-position: center; filter: blur(3px);"></div>

        <!-- Header Section with Gradient -->
        <div class="bg-gradient-to-r from-emerald-500 via-teal-500 to-blue-600 dark:from-emerald-600 dark:via-teal-600 dark:to-blue-700 border-b-4 border-emerald-600 shadow-lg relative z-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                    <div>
                        <h1 class="text-4xl font-black text-white tracking-tighter drop-shadow-lg">
                            @auth Hello, {{ Auth::user()->name }}! @else Welcome to SmartShopper! @endauth
                        </h1>
                        <p class="text-sm font-bold text-emerald-100 uppercase tracking-[.25em] mt-3">Your smart shopping assistant</p>
                    </div>

                    <!-- Budget Cards -->
                    <div class="flex gap-4 w-full md:w-auto">
                        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-4 flex-1 md:flex-none md:min-w-[13rem] border-l-4 border-emerald-500">
                            <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Available budget</p>
                            <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">RM {{ number_format($budget_remaining, 2) }}</p>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mt-2 overflow-hidden">
                                <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-full" style="width: {{ min($budget_percentage, 100) }}%"></div>
                            </div>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5 tabular-nums">{{ number_format($budget_percentage, 1) }}% used</p>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-4 flex-1 md:flex-none md:min-w-[11rem] border-l-4 {{ $over_budget ? 'border-orange-500' : 'border-gray-300 dark:border-gray-600' }}">
                            <p class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Total spent</p>
                            <p class="text-2xl font-black mt-1 tabular-nums {{ $over_budget ? 'text-orange-600 dark:text-orange-400' : 'text-gray-900 dark:text-white' }}">RM {{ number_format($budget_spent, 2) }}</p>
                            <p class="text-xs {{ $over_budget ? 'text-orange-600 dark:text-orange-400 font-bold' : 'text-gray-400 dark:text-gray-500' }} mt-3 tabular-nums">{{ $over_budget ? 'Over the' : 'of' }} RM {{ number_format($budget_limit, 2) }}{{ $over_budget ? ' limit' : '' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 relative z-10">
            <div class="space-y-6" x-data="{ cat: 'All', all: false, stores: @js($storesByCategory), showStore(id) { return this.cat === 'All' || (this.stores[this.cat] || []).includes(id); } }">
                <!-- Search -->
                <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-lg p-4 border-2 border-emerald-200 dark:border-emerald-700">
                    <form action="{{ route('products.search') }}" method="GET" role="search" class="relative flex items-center group">
                        <div style="width: 20px; height: 20px;" class="absolute left-5 text-gray-400 dark:text-gray-600 group-focus-within:text-emerald-500 transition-colors pointer-events-none">
                            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input name="query" type="text" aria-label="Search products" placeholder="Search for items like Milo, Rice, Cooking Oil..."
                               class="w-full pl-14 pr-32 py-3 bg-gray-50 dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 rounded-full shadow-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent font-bold text-gray-700 dark:text-gray-200 dark:placeholder-gray-400 transition-all">
                        <div class="absolute right-2 top-1.5 bottom-1.5">
                            <button type="submit" class="h-full bg-gradient-to-r from-emerald-500 to-teal-500 text-white px-8 rounded-full font-black text-xs uppercase tracking-widest hover:shadow-lg hover:from-emerald-600 hover:to-teal-600 transition-all">Search</button>
                        </div>
                    </form>
                </div>

                <!-- Marketplace Table -->
                <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-xl border-4 border-gray-100 dark:border-gray-700 overflow-hidden w-full">
                    <!-- Table Header -->
                    <div class="bg-gradient-to-r from-gray-900 to-gray-800 dark:from-gray-950 dark:to-gray-900 px-8 py-5 flex flex-wrap gap-3 justify-between items-center text-white">
                        <div class="flex items-center gap-3">
                            <svg class="w-6 h-6 text-emerald-300 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1-5h16l1 5M3 9v11h18V9M3 9h18M9 20v-6h6v6"/></svg>
                            <div>
                                <h3 class="text-lg font-black uppercase tracking-widest">Product Marketplace</h3>
                                <p class="text-xs text-emerald-300 font-bold mt-0.5">Compare prices across retailers · {{ $products->count() }} products</p>
                            </div>
                        </div>
                        @if($lastUpdated)
                            <div class="flex items-center gap-2 bg-emerald-500 px-4 py-2 rounded-full">
                                <span class="text-xs font-black tabular-nums">Updated {{ \Carbon\Carbon::parse($lastUpdated)->format('M d, H:i') }}</span>
                            </div>
                        @endif
                    </div>

                    <!-- Category filter -->
                    @if($categories->count() > 1)
                        <div class="flex flex-wrap gap-2 px-8 py-3 border-b border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800" role="group" aria-label="Filter by category">
                            <button type="button" @click="cat = 'All'" :class="cat === 'All' ? 'bg-emerald-500 text-white border-emerald-500' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:border-emerald-400'"
                                    class="px-4 py-1.5 rounded-full border text-xs font-bold transition-colors">All</button>
                            @foreach($categories as $c)
                                <button type="button" @click="cat = @js($c)" :class="cat === @js($c) ? 'bg-emerald-500 text-white border-emerald-500' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:border-emerald-400'"
                                        class="px-4 py-1.5 rounded-full border text-xs font-bold transition-colors">{{ $c }}</button>
                            @endforeach
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gradient-to-r from-gray-50 to-blue-50 dark:from-gray-700 dark:to-gray-600 text-xs font-black text-gray-700 dark:text-gray-200 uppercase tracking-widest border-b-2 border-gray-200 dark:border-gray-600">
                            <tr>
                                <th class="px-8 py-3">Product item</th>
                                @foreach($retailers as $r)
                                    <th class="px-6 py-3 text-center" x-show="showStore({{ $r->id }})">
                                        <span class="inline-flex items-center gap-2">
                                            <img src="{{ $r->logo_url ?? '/images/retailers/default.svg' }}" class="w-6 h-6 object-contain" alt="">
                                            {{ $r->name }}
                                        </span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($products as $product)
                            @php
                                $bestInfo = $product->bestPriceWithRetailer();
                                $best = $bestInfo['amount'];
                                $pricedCount = $product->prices->where('amount', '>', 0)->pluck('retailer_id')->unique()->count();
                            @endphp
                            <tr x-show="cat === 'All' ? (all || {{ $loop->index }} < {{ $previewCount }}) : cat === @js($product->category)"
                                class="hover:bg-gradient-to-r hover:from-emerald-50 hover:to-blue-50 dark:hover:from-gray-700/50 dark:hover:to-gray-600/50 transition-colors group border-l-4 border-emerald-300 hover:border-emerald-500">
                                <td class="px-8 py-3">
                                    <div class="flex items-center gap-4">
                                        <!-- Image sits over a placeholder icon, and removes itself if it fails to load -->
                                        <div class="relative w-14 h-14 rounded-xl overflow-hidden flex-shrink-0 flex items-center justify-center bg-gray-100 dark:bg-gray-700 border border-gray-200 dark:border-gray-600">
                                            <svg class="w-6 h-6 text-gray-300 dark:text-gray-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4-4 4 4 4-5 4 5M4 5h16v14H4z"/></svg>
                                            @if($product->image_url)
                                                <img src="{{ $product->image_url }}" alt="" loading="lazy" onerror="this.remove()" class="absolute inset-0 w-full h-full object-contain p-1">
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('product.show', $product->id) }}" class="block font-black text-gray-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors text-base leading-snug">{{ $product->name }}</a>
                                            <span class="inline-block text-xs font-bold text-white bg-blue-500 dark:bg-blue-600 px-3 py-0.5 rounded-full mt-1.5">{{ $product->category }}</span>
                                        </div>
                                    </div>
                                </td>

                                @foreach($retailers as $r)
                                    @php
                                        $p = $product->prices->firstWhere('retailer_id', $r->id);
                                        $amount = $p?->amount;
                                        $productUrl = $p?->product_url ?? ($r->base_url ? rtrim($r->base_url, '/') . '/search?q=' . urlencode($product->name) : 'https://www.google.com/search?q=' . urlencode($r->name . ' ' . $product->name));
                                    @endphp

                                    <td class="px-6 py-3" x-show="showStore({{ $r->id }})">
                                        @if($amount && (float)$amount > 0)
                                            <div class="flex items-center justify-center gap-3">
                                                <div class="text-right">
                                                    <div class="flex items-center justify-end gap-2">
                                                        @if($pricedCount > 1 && ((float)$amount) === ((float)$best))
                                                            <span title="Lowest price" class="inline-block bg-gradient-to-r from-yellow-400 to-orange-400 text-gray-900 text-xs font-black px-2.5 py-0.5 rounded-full shadow-md">BEST</span>
                                                        @endif
                                                        <span class="font-black text-gray-800 dark:text-gray-100 text-lg tabular-nums whitespace-nowrap">RM {{ number_format($amount, 2) }}</span>
                                                    </div>
                                                    @if($p && $p->scraped_at)
                                                        <div class="text-xs text-gray-500 dark:text-gray-400 font-semibold tabular-nums mt-0.5">{{ \Carbon\Carbon::parse($p->scraped_at)->format('M d, H:i') }}</div>
                                                    @endif
                                                </div>
                                                <form action="{{ route('budget.check') }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="name" value="{{ $product->name }}">
                                                    <input type="hidden" name="retailer" value="{{ $r->name }}">
                                                    <input type="hidden" name="price" value="{{ $amount }}">
                                                    <button type="submit" class="bg-gradient-to-r from-emerald-500 to-teal-500 text-white w-9 h-9 flex items-center justify-center rounded-full hover:shadow-lg hover:from-emerald-600 hover:to-teal-600 transition-all shadow-md font-bold" aria-label="Add {{ $product->name }} from {{ $r->name }}" title="Add to budget">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="3" d="M12 4v16m8-8H4"/></svg>
                                                    </button>
                                                </form>
                                                <a href="{{ $productUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 px-2 py-1 rounded hover:bg-emerald-100 dark:hover:bg-emerald-900/30 transition-all whitespace-nowrap">View →</a>
                                            </div>
                                        @else
                                            <div class="text-center text-2xl text-gray-300 dark:text-gray-600">—</div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>

                    <!-- Expand the full catalogue -->
                    @if($products->count() > $previewCount)
                        <div x-show="cat === 'All' && !all" class="px-8 py-4 text-center border-t border-gray-100 dark:border-gray-700">
                            <button type="button" @click="all = true" class="text-sm font-black text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">
                                Show all {{ $products->count() }} products ↓
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
