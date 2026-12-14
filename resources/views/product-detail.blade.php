@extends('layouts.app')

@section('content')
<div class="bg-slate-50 dark:bg-gray-900 text-slate-900 dark:text-white min-h-screen">
@php
    // One offer per store, cheapest first. Only fields the database has: price, link, last check.
    $offers = $product->prices->filter(fn ($p) => (float) $p->amount > 0)->sortBy('amount')->values();
    $lowest = $offers->first();
    $highest = $offers->last();
    $multi = $offers->count() > 1;
    $saving = $multi ? (float) $highest->amount - (float) $lowest->amount : 0;
    $recentRank = $offers->sortByDesc(fn ($p) => $p->scraped_at?->timestamp ?? 0)->keys()->flip();
    $lastChecked = $offers->max(fn ($p) => $p->scraped_at?->timestamp);
    $money = fn ($v) => 'RM ' . number_format((float) $v, 2);
    $storeUrl = fn ($p) => $p->product_url
        ?? ($p->retailer->base_url
            ? rtrim($p->retailer->base_url, '/') . '/search?q=' . urlencode($product->name)
            : 'https://www.google.com/search?q=' . urlencode($p->retailer->name . ' ' . $product->name));
    $budgetLimit = max((float) $budget->limit_amount, 1);
    $budgetPct = min(100, ((float) $budget->current_spending / $budgetLimit) * 100);
@endphp

<div class="max-w-7xl mx-auto px-4 py-5">
    <nav class="text-sm text-slate-500 dark:text-gray-400 mb-4" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="hover:text-slate-900 dark:hover:text-white">Marketplace</a>
        <span class="mx-1.5">/</span>
        <a href="{{ route('products.search', ['query' => $product->category, 'source' => 'database']) }}" class="hover:text-slate-900 dark:hover:text-white">{{ $product->category }}</a>
    </nav>

    {{-- Overview: image | title and tags | price snapshot --}}
    <div class="grid gap-4 lg:grid-cols-[17rem_minmax(0,1fr)_20rem]">
        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-lg p-4 relative flex items-center justify-center aspect-square lg:aspect-auto lg:min-h-[18rem]">
            <svg class="absolute w-16 h-16 text-slate-200" fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16l4-4 4 4 4-5 6 7M3 5h18v14H3V5zm5 3.5h.01"/></svg>
            @if($product->image_url)<img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="relative max-h-full max-w-full object-contain" onerror="this.remove()">@endif
        </div>

        <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-lg p-5 flex flex-col">
            <div class="flex flex-wrap gap-1.5 mb-3">
                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-xs font-medium bg-slate-100 dark:bg-gray-700 text-slate-600 dark:text-gray-300">{{ $product->category }}</span>
                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-xs font-medium bg-slate-100 dark:bg-gray-700 text-slate-600 dark:text-gray-300">{{ $offers->count() }} {{ \Illuminate\Support\Str::plural('store', $offers->count()) }}</span>
            </div>
            <h1 class="text-2xl font-semibold leading-tight tracking-tight">{{ $product->name }}</h1>
            @if($product->description)
                <p class="mt-3 text-sm text-slate-600 dark:text-gray-300 max-w-prose">{{ $product->description }}</p>
            @endif
            <button type="button" onclick="document.getElementById('reportModal').classList.remove('hidden')" class="mt-auto pt-4 self-start text-sm text-slate-600 dark:text-gray-300 underline underline-offset-2 hover:text-slate-900 dark:hover:text-white">
                Report an incorrect price
            </button>
        </div>

        <aside class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-lg p-5" aria-label="Price snapshot">
            <p class="text-sm text-slate-600 dark:text-gray-300">Lowest price</p>
            @if($lowest)
                <p class="mt-1 text-3xl font-semibold tracking-tight tabular-nums">{{ $money($lowest->amount) }}</p>
                <p class="mt-1 text-sm text-slate-600 dark:text-gray-300">at {{ $lowest->retailer->name }}</p>
                @if($saving > 0)
                    <p class="mt-3"><span class="inline-flex items-center rounded px-1.5 py-0.5 text-xs font-medium bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 tabular-nums">Save {{ $money($saving) }} vs {{ $highest->retailer->name }}</span></p>

                    {{-- Where each store sits between the cheapest and the dearest offer --}}
                    <div class="mt-5">
                        <div class="relative h-1.5 rounded-full bg-slate-200 dark:bg-gray-600" role="img" aria-label="Price range across stores">
                            @foreach($offers as $o)
                                <span title="{{ $o->retailer->name }}: {{ $money($o->amount) }}"
                                      class="absolute top-1/2 w-3 h-3 -translate-y-1/2 -translate-x-1/2 rounded-full border-2 border-white {{ $loop->first ? 'bg-emerald-600' : 'bg-slate-500' }}"
                                      style="left: {{ round(($o->amount - $lowest->amount) / $saving * 100) }}%"></span>
                            @endforeach
                        </div>
                        <div class="mt-2 flex justify-between text-xs text-slate-500 dark:text-gray-400 tabular-nums">
                            <span>{{ $money($lowest->amount) }}</span>
                            <span>{{ $money($highest->amount) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-gray-400">Range across stores</p>
                    </div>
                @endif
            @else
                <p class="mt-2 text-sm text-slate-600 dark:text-gray-300">No store has listed a price yet.</p>
            @endif

            {{-- Price alert: tells the user (Telegram if linked, otherwise email) when the lowest price reaches their target --}}
            <div class="mt-5">
                @if(!$lowest)
                    {{-- nothing to alert on yet --}}
                @elseif(auth()->check())
                    <form action="{{ route('product.alert', $product->id) }}" method="POST" class="space-y-2" id="price-alert-form">
                        @csrf
                        <label for="target_price" class="block text-sm font-medium text-slate-700 dark:text-gray-200">Tell me when the price is at or below</label>
                        <div class="flex gap-2">
                            <div class="relative flex-1">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500 dark:text-gray-400">RM</span>
                                <input id="target_price" name="target_price" type="number" step="0.01" min="0.01" required
                                       value="{{ old('target_price', $alert ? number_format($alert->target_price, 2, '.', '') : number_format($lowest->amount * 0.95, 2, '.', '')) }}"
                                       class="h-9 w-full rounded-md border border-slate-300 dark:border-gray-600 bg-white dark:bg-gray-800 pl-9 pr-3 text-sm tabular-nums focus:border-blue-600 focus:ring-1 focus:ring-blue-600">
                            </div>
                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md text-sm font-medium whitespace-nowrap transition-colors bg-white dark:bg-gray-800 text-slate-700 dark:text-gray-200 border border-slate-300 dark:border-gray-600 hover:bg-slate-50 dark:hover:bg-gray-700">{{ $alert ? 'Update' : 'Set alert' }}</button>
                        </div>
                        @error('target_price')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </form>
                    @if($alert)
                        <div class="mt-2 flex items-center justify-between gap-2 text-xs text-slate-600 dark:text-gray-300">
                            @if((float) $lowest->amount <= $alert->target_price)
                                <span class="inline-flex items-center rounded px-1.5 py-0.5 font-medium bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400">Target reached</span>
                            @else
                                <span class="tabular-nums">{{ $money((float) $lowest->amount - $alert->target_price) }} above your target</span>
                            @endif
                            <form action="{{ route('product.alert.remove', $product->id) }}" method="POST" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="underline underline-offset-2 hover:text-red-600">Remove alert</button>
                            </form>
                        </div>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md text-sm font-medium whitespace-nowrap transition-colors w-full bg-white dark:bg-gray-800 text-slate-700 dark:text-gray-200 border border-slate-300 dark:border-gray-600 hover:bg-slate-50 dark:hover:bg-gray-700">Log in to set a price alert</a>
                @endif
            </div>

            <div class="mt-5 pt-4 border-t border-slate-200 dark:border-gray-700">
                <div class="flex justify-between text-sm">
                    <span class="text-slate-600 dark:text-gray-300">Budget plan</span>
                    <span class="tabular-nums">{{ $money($budget->current_spending) }} <span class="text-slate-500 dark:text-gray-400">of {{ $money($budget->limit_amount) }}</span></span>
                </div>
                <div class="mt-2 h-1.5 rounded-full bg-slate-200 dark:bg-gray-600 overflow-hidden"><div class="h-full bg-blue-600" style="width: {{ $budgetPct }}%"></div></div>
            </div>
        </aside>
    </div>

    {{-- Offers --}}
    <section class="mt-6" x-data="{ sort: 'price' }" aria-labelledby="offers-title">
        <div class="md:sticky md:top-20 z-30 flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-t-lg px-4 py-2.5">
            <h2 id="offers-title" class="text-base font-semibold">Offers <span class="text-slate-500 dark:text-gray-400 font-normal tabular-nums">({{ $offers->count() }})</span></h2>
            <div class="flex items-center gap-2 text-sm">
                <label for="offer-sort" class="text-slate-600 dark:text-gray-300">Sort by</label>
                <select id="offer-sort" x-model="sort" class="h-9 w-full rounded-md border border-slate-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-gray-500 focus:border-blue-600 focus:ring-1 focus:ring-blue-600 !h-8 !w-auto !py-0 pr-8">
                    <option value="price">Lowest price</option>
                    <option value="recent">Recently checked</option>
                </select>
            </div>
        </div>

        <ul class="flex flex-col bg-white dark:bg-gray-800 border border-t-0 border-slate-200 dark:border-gray-700 rounded-b-lg divide-y divide-slate-200 dark:divide-gray-700">
            @forelse($offers as $i => $o)
                @php $stale = $o->scraped_at && $o->scraped_at->lt(now()->subDays(30)); @endphp
                <li :style="'order:' + (sort === 'price' ? {{ $i }} : {{ $recentRank[$i] }})"
                    class="p-4 flex flex-col gap-3 md:grid md:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1.1fr)_auto] md:items-center md:gap-x-6">
                    <div class="flex items-center gap-3 min-w-0 order-1 md:order-none">
                        <span class="w-9 h-9 shrink-0 rounded-md border border-slate-200 dark:border-gray-700 bg-white dark:bg-gray-800 flex items-center justify-center p-1">
                            <img src="{{ $o->retailer->logo_url ?? '/images/retailers/default.svg' }}" alt="" class="max-w-full max-h-full object-contain">
                        </span>
                        <div class="min-w-0">
                            <p class="font-medium truncate">{{ $o->retailer->name }}</p>
                            @if($o->retailer->base_url)
                                <p class="text-xs text-slate-500 dark:text-gray-400 truncate">{{ parse_url($o->retailer->base_url, PHP_URL_HOST) ?: $o->retailer->base_url }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="order-3 md:order-none text-sm">
                        <p class="text-xs text-slate-500 dark:text-gray-400">Price checked</p>
                        @if($o->scraped_at)
                            <p class="text-slate-900 dark:text-white" title="{{ $o->scraped_at->format('j M Y, H:i') }}">{{ $o->scraped_at->diffForHumans() }}</p>
                            @if($stale)<p class="text-xs text-amber-700 dark:text-amber-400">Older than 30 days, confirm with the store</p>@endif
                        @else
                            <p class="text-slate-500 dark:text-gray-400">Date unknown</p>
                        @endif
                    </div>

                    <div class="order-2 md:order-none md:text-right">
                        @if($multi && $loop->first)<span class="inline-flex items-center rounded px-1.5 py-0.5 text-xs font-medium bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 mb-1">Lowest price</span>@endif
                        <p class="text-xl font-semibold tracking-tight tabular-nums">{{ $money($o->amount) }}</p>
                        <p class="text-xs text-slate-500 dark:text-gray-400">Item price, shipping not included</p>
                    </div>

                    <div class="order-4 md:order-none flex gap-2">
                        <a href="{{ $storeUrl($o) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md text-sm font-medium whitespace-nowrap transition-colors disabled:opacity-50 disabled:cursor-not-allowed bg-blue-600 text-white hover:bg-blue-700 flex-1 md:flex-none">Go to store ↗</a>
                        @auth
                            <form action="{{ route('budget.check') }}" method="POST" class="flex-1 md:flex-none">
                                @csrf
                                <input type="hidden" name="name" value="{{ $product->name }}">
                                <input type="hidden" name="retailer" value="{{ $o->retailer->name }}">
                                <input type="hidden" name="price" value="{{ $o->amount }}">
                                <button type="submit" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md text-sm font-medium whitespace-nowrap transition-colors disabled:opacity-50 disabled:cursor-not-allowed bg-white dark:bg-gray-800 text-slate-700 dark:text-gray-200 border border-slate-300 dark:border-gray-600 hover:bg-slate-50 dark:hover:bg-gray-700 w-full">Add to plan</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md text-sm font-medium whitespace-nowrap transition-colors disabled:opacity-50 disabled:cursor-not-allowed bg-white dark:bg-gray-800 text-slate-700 dark:text-gray-200 border border-slate-300 dark:border-gray-600 hover:bg-slate-50 dark:hover:bg-gray-700 flex-1 md:flex-none">Log in to add</a>
                        @endauth
                    </div>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-600 dark:text-gray-300">No offers yet. Prices appear here after the next scraper run.</li>
            @endforelse
        </ul>
    </section>

    {{-- Price history and details --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-5">
        <section class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-lg p-5 lg:col-span-3" aria-labelledby="history-title">
            <h2 id="history-title" class="text-base font-semibold">Price history</h2>
            <p class="text-sm text-slate-600 dark:text-gray-300">Lowest price recorded each day, last 90 days</p>

            @if(count($history) >= 2)
                @php
                    $W = 600; $H = 190; $L = 56; $R = 14; $T = 14; $B = 28;
                    $amounts = collect($history)->pluck('amount');
                    $min = $amounts->min(); $max = $amounts->max();
                    if ($min == $max) { $min -= 1; $max += 1; }
                    $t0 = strtotime($history[0]['date']);
                    $t1 = strtotime($history[count($history) - 1]['date']);
                    $x = fn ($d) => $L + (strtotime($d) - $t0) / max($t1 - $t0, 1) * ($W - $L - $R);
                    $y = fn ($v) => $T + (1 - ($v - $min) / ($max - $min)) * ($H - $T - $B);
                    $line = collect($history)->map(fn ($p) => round($x($p['date']), 1) . ',' . round($y($p['amount']), 1))->implode(' ');
                @endphp
                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto mt-4" role="img"
                     aria-label="Line chart of the lowest daily price from {{ $money($amounts->min()) }} to {{ $money($amounts->max()) }}">
                    <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $y($max) }}" y2="{{ $y($max) }}" class="stroke-slate-200 dark:stroke-gray-600"/>
                    <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $y($min) }}" y2="{{ $y($min) }}" class="stroke-slate-200 dark:stroke-gray-600"/>
                    <text x="{{ $L - 8 }}" y="{{ $y($max) + 4 }}" text-anchor="end" font-size="11" class="fill-slate-600 dark:fill-gray-300" style="font-variant-numeric: tabular-nums">{{ number_format($max) }}</text>
                    <text x="{{ $L - 8 }}" y="{{ $y($min) + 4 }}" text-anchor="end" font-size="11" class="fill-slate-600 dark:fill-gray-300" style="font-variant-numeric: tabular-nums">{{ number_format($min) }}</text>
                    <text x="{{ $L }}" y="{{ $H - 8 }}" font-size="11" class="fill-slate-600 dark:fill-gray-300">{{ date('j M', $t0) }}</text>
                    <text x="{{ $W - $R }}" y="{{ $H - 8 }}" text-anchor="end" font-size="11" class="fill-slate-600 dark:fill-gray-300">{{ date('j M', $t1) }}</text>
                    <polyline points="{{ $line }}" fill="none" stroke="#2563EB" stroke-width="2" stroke-linejoin="round"/>
                    @foreach($history as $p)
                        <circle cx="{{ $x($p['date']) }}" cy="{{ $y($p['amount']) }}" r="3" class="fill-white dark:fill-gray-800" stroke="#2563EB" stroke-width="2"><title>{{ date('j M Y', strtotime($p['date'])) }}: {{ $money($p['amount']) }}</title></circle>
                    @endforeach
                </svg>
            @else
                <div class="mt-4 rounded-md border border-dashed border-slate-300 dark:border-gray-600 p-6 text-sm text-slate-600 dark:text-gray-300">
                    @if(count($history) === 1)
                        Only one price check so far: <span class="tabular-nums font-medium text-slate-900 dark:text-white">{{ $money($history[0]['amount']) }}</span> on {{ date('j M Y', strtotime($history[0]['date'])) }}.
                    @else
                        No price checks in the last 90 days.
                    @endif
                    The chart appears once there are checks on two different days.
                </div>
            @endif
        </section>

        <section class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-lg p-5 lg:col-span-2" aria-labelledby="details-title">
            <h2 id="details-title" class="text-base font-semibold">Product details</h2>
            <dl class="mt-3 text-sm divide-y divide-slate-100 dark:divide-gray-700">
                @foreach([
                    'Category' => $product->category,
                    'Stores tracked' => $offers->count(),
                    'Lowest price' => $lowest ? $money($lowest->amount) : '—',
                    'Highest price' => $highest ? $money($highest->amount) : '—',
                    'Last checked' => $lastChecked ? \Carbon\Carbon::createFromTimestamp($lastChecked)->format('j M Y, H:i') : '—',
                ] as $label => $value)
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-slate-600 dark:text-gray-300">{{ $label }}</dt>
                        <dd class="text-right font-medium tabular-nums">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>
</div>

{{-- Report price modal --}}
<div id="reportModal" class="hidden fixed inset-0 bg-slate-900/40 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="report-title">
    <div class="bg-white dark:bg-gray-800 border border-slate-200 dark:border-gray-700 rounded-lg max-w-md w-full p-6">
        <h3 id="report-title" class="text-base font-semibold">Report an incorrect price</h3>
        <p class="mt-1 text-sm text-slate-600 dark:text-gray-300">Tell us what is wrong and an admin will check it.</p>

        <form action="{{ route('product.report', $product->id) }}" method="POST" class="mt-4 space-y-4">
            @csrf
            <div>
                <label for="report-retailer" class="block text-sm font-medium mb-1">Store</label>
                <select id="report-retailer" name="retailer_id" required class="h-9 w-full rounded-md border border-slate-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-gray-500 focus:border-blue-600 focus:ring-1 focus:ring-blue-600">
                    <option value="">Choose a store</option>
                    @foreach($offers as $o)
                        <option value="{{ $o->retailer_id }}">{{ $o->retailer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="report-issue" class="block text-sm font-medium mb-1">Problem</label>
                <select id="report-issue" name="issue_type" required class="h-9 w-full rounded-md border border-slate-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 text-sm text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-gray-500 focus:border-blue-600 focus:ring-1 focus:ring-blue-600">
                    <option value="">Choose a problem</option>
                    <option value="price_wrong">Price is incorrect</option>
                    <option value="price_outdated">Price is out of date</option>
                    <option value="product_unavailable">Product is unavailable</option>
                    <option value="other">Something else</option>
                </select>
            </div>
            <div>
                <label for="report-description" class="block text-sm font-medium mb-1">Details <span class="font-normal text-slate-500 dark:text-gray-400">(optional)</span></label>
                <textarea id="report-description" name="description" rows="3" class="w-full rounded-md border border-slate-300 dark:border-gray-600 px-3 py-2 text-sm focus:border-blue-600 focus:ring-1 focus:ring-blue-600"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('reportModal').classList.add('hidden')" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md text-sm font-medium whitespace-nowrap transition-colors disabled:opacity-50 disabled:cursor-not-allowed bg-white dark:bg-gray-800 text-slate-700 dark:text-gray-200 border border-slate-300 dark:border-gray-600 hover:bg-slate-50 dark:hover:bg-gray-700">Cancel</button>
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-md text-sm font-medium whitespace-nowrap transition-colors disabled:opacity-50 disabled:cursor-not-allowed bg-blue-600 text-white hover:bg-blue-700">Send report</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
