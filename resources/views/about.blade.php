@extends('layouts.app')

@section('content')
@php
    $features = [
        ['Compare prices', 'See the same product from each store side by side, with the lowest price marked.', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['Plan your budget', 'Set a monthly limit, add items to your list and see how much is left.', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['Find the cheapest store', 'We add up your whole list per store and show which one costs least.', 'M13 10V3L4 14h7v7l9-11h-7z'],
        ['Ask the assistant', 'Use the chat assistant on the site, or our Telegram bot, to look up prices.', 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
        ['Share your list', 'Send your shopping list to a family member or friend by email.', 'M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z'],
        ['Report a wrong price', 'Spot a mistake? Report it from the product page and an admin will check it.', 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
    ];
    $stores = [
        ['Mydin', 'mydin.svg', true],
        ['Shopee', 'shopee.svg', true],
        ["Lotus's", 'lotuss.svg', false],
        ['Lazada', 'lazada.svg', false],
    ];
@endphp
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 md:p-12">

        <!-- Header -->
        <div class="mb-10 text-center">
            <div class="w-16 h-16 bg-emerald-500 rounded-2xl flex items-center justify-center text-white mx-auto mb-5">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            </div>
            <h1 class="text-3xl md:text-4xl font-black text-gray-900 dark:text-white mb-3 tracking-tight">About SmartShopper</h1>
            <p class="text-lg text-gray-600 dark:text-gray-400">Compare grocery and electronics prices across Malaysian stores, and plan what you spend.</p>
        </div>

        <!-- Mission -->
        <div class="mb-10">
            <h2 class="text-2xl font-black text-gray-900 dark:text-white mb-3 tracking-tighter">Why we built it</h2>
            <p class="text-gray-700 dark:text-gray-300 leading-relaxed">
                The same item can cost different amounts at different stores, and checking each one takes time. SmartShopper collects prices in one place so you can see the difference and stay within your budget.
            </p>
        </div>

        <!-- Features -->
        <div class="mb-10">
            <h2 class="text-2xl font-black text-gray-900 dark:text-white mb-5 tracking-tighter">What you can do</h2>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($features as [$title, $text, $icon])
                    <div class="bg-emerald-50 dark:bg-gray-700 rounded-xl p-5 border border-emerald-100 dark:border-gray-600">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 bg-emerald-500 rounded-lg flex items-center justify-center text-white flex-shrink-0" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            </div>
                            <div>
                                <h3 class="font-black text-gray-900 dark:text-white mb-1">{{ $title }}</h3>
                                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $text }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Stores -->
        <div class="mb-10">
            <h2 class="text-2xl font-black text-gray-900 dark:text-white mb-3 tracking-tighter">Stores we compare</h2>
            <p class="text-gray-700 dark:text-gray-300 mb-5">We read prices from these stores' public websites. We are not affiliated with them.</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach($stores as [$name, $logo, $active])
                    <div class="rounded-xl p-5 text-center border {{ $active ? 'bg-gray-50 dark:bg-gray-700 border-gray-100 dark:border-gray-600' : 'bg-white dark:bg-gray-800 border-dashed border-gray-300 dark:border-gray-600' }}">
                        <img src="{{ asset('images/retailers/' . $logo) }}" alt="" class="w-10 h-10 object-contain mx-auto mb-2 {{ $active ? '' : 'opacity-50 grayscale' }}">
                        <p class="font-bold text-gray-900 dark:text-white">{{ $name }}</p>
                        <p class="text-xs mt-1 {{ $active ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-gray-500 dark:text-gray-400' }}">{{ $active ? 'Available now' : 'Coming soon' }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- How prices work -->
        <div class="mb-10 rounded-xl border border-gray-200 dark:border-gray-600 p-6">
            <h2 class="text-lg font-black text-gray-900 dark:text-white mb-2 tracking-tighter">How the prices work</h2>
            <ul class="space-y-2 text-sm text-gray-700 dark:text-gray-300 list-disc pl-5">
                <li>Prices are updated on a schedule, and each price shows when it was last checked.</li>
                <li>Prices are item prices only. Shipping and fees are not included.</li>
                <li>Always confirm the price on the store's website before you buy.</li>
            </ul>
        </div>

        <!-- Contact -->
        <div class="bg-emerald-50 dark:bg-gray-700 border border-emerald-100 dark:border-gray-600 rounded-xl p-8 text-center">
            <h2 class="text-2xl font-black text-gray-900 dark:text-white mb-3 tracking-tighter">Questions or feedback?</h2>
            <p class="text-gray-700 dark:text-gray-300 mb-6">
                Message our Telegram bot, or use the chat assistant at the bottom right of any page.
            </p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="https://t.me/SmartShopper_MY_Bot" target="_blank" rel="noopener noreferrer" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm rounded-lg transition-colors">
                    Open Telegram bot
                </a>
                <a href="{{ route('dashboard') }}" class="px-6 py-3 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-500 text-gray-700 dark:text-gray-200 font-bold text-sm rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Back to marketplace
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
