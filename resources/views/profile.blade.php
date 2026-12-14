@extends('layouts.app')

@section('content')
@php
    $percentSpent = ($currentBudget && $currentBudget->limit_amount > 0) ? ($currentBudget->current_spending / $currentBudget->limit_amount) * 100 : 0;
    // Red only when the limit is passed, amber when close to it
    $barColor = $percentSpent >= 100 ? 'bg-red-500' : ($percentSpent >= 80 ? 'bg-amber-500' : 'bg-emerald-500');
    $stats = [
        ['Items in your list', $shoppingListCount],
        ['Budget changes recorded', $budgetHistoryCount],
        ['Price reports sent', $reportCount],
    ];
@endphp
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 md:p-10">
        <!-- Header: name, email, account type and join date shown once -->
        <div class="mb-8 flex flex-col sm:flex-row items-start sm:items-center gap-5 pb-8 border-b border-gray-200 dark:border-gray-700">
            <div class="w-20 h-20 bg-emerald-500 rounded-2xl flex items-center justify-center text-white overflow-hidden flex-shrink-0">
                @if($user->profile_picture)
                    <img src="{{ asset('storage/' . $user->profile_picture) }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                @else
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                @endif
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white break-words">{{ $user->name }}</h1>
                    @if($user->is_admin)
                        <span class="inline-block bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 px-3 py-1 rounded-full text-xs font-bold">Administrator</span>
                    @else
                        <span class="inline-block bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 px-3 py-1 rounded-full text-xs font-bold">Regular user</span>
                    @endif
                </div>
                <p class="text-gray-600 dark:text-gray-400 mt-1 break-all">{{ $user->email }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Member since {{ $user->created_at->format('F j, Y') }}</p>
            </div>
        </div>

        <!-- Activity -->
        <h2 class="text-xl font-black text-gray-900 dark:text-white mb-4 tracking-tight">Your activity</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            @foreach($stats as [$label, $value])
                <div class="bg-emerald-50 dark:bg-emerald-900/20 rounded-xl p-5 border border-emerald-100 dark:border-emerald-800">
                    <p class="text-3xl font-black text-emerald-700 dark:text-emerald-300 tabular-nums">{{ $value }}</p>
                    <p class="text-sm font-semibold text-emerald-800 dark:text-emerald-400 mt-1">{{ $label }}</p>
                </div>
            @endforeach
        </div>

        <!-- Price alerts -->
        <div class="mb-8">
            <h2 class="text-xl font-black text-gray-900 dark:text-white mb-4 tracking-tight">Price alerts</h2>
            @forelse($alerts as $alert)
                @php $now = $alert->product->bestPriceWithRetailer()['amount']; @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 py-3 border-b border-gray-100 dark:border-gray-700 last:border-0">
                    <div class="min-w-0">
                        <a href="{{ route('product.show', $alert->product_id) }}" class="font-bold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400">{{ $alert->product->name }}</a>
                        <p class="text-sm text-gray-600 dark:text-gray-400 tabular-nums">
                            Target RM {{ number_format($alert->target_price, 2) }}
                            @if($now > 0) &middot; now RM {{ number_format($now, 2) }} @endif
                            @if($now > 0 && $now <= $alert->target_price)
                                <span class="ml-1 inline-block bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 px-2 py-0.5 rounded text-xs font-bold">Target reached</span>
                            @endif
                        </p>
                    </div>
                    <form action="{{ route('product.alert.remove', $alert->product_id) }}" method="POST">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-sm text-gray-500 dark:text-gray-400 hover:text-red-600 underline underline-offset-2">Remove</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-gray-600 dark:text-gray-400">No price alerts yet. Open a product and set a target price to get notified.</p>
            @endforelse
        </div>

        <!-- Budget summary: details live on the budget page -->
        @if($currentBudget)
        <div class="mb-8 p-5 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                <h2 class="text-lg font-black text-gray-900 dark:text-white tracking-tight">Monthly budget</h2>
                <a href="{{ route('budget.index') }}" class="text-sm font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">View budget plan</a>
            </div>
            <p class="text-gray-900 dark:text-gray-100 tabular-nums">
                <span class="text-2xl font-black">RM {{ number_format($currentBudget->current_spending, 2) }}</span>
                <span class="text-gray-500 dark:text-gray-400"> of RM {{ number_format($currentBudget->limit_amount, 2) }} used</span>
            </p>
            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2.5 overflow-hidden mt-3">
                <div class="{{ $barColor }} h-full transition-all" style="width: {{ min(100, $percentSpent) }}%"></div>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-2 tabular-nums">
                RM {{ number_format(max(0, $currentBudget->limit_amount - $currentBudget->current_spending), 2) }} remaining ({{ round($percentSpent) }}% used)
            </p>
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-3">
            <a href="{{ route('profile.edit') }}" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-lg transition-colors text-center">
                Edit profile
            </a>
            <a href="{{ route('dashboard') }}" class="px-6 py-3 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-500 text-gray-700 dark:text-gray-200 font-bold text-sm rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-center">
                Back to marketplace
            </a>
        </div>
    </div>
</div>
@endsection
