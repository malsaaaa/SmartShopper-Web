<nav x-data="{ open: false }" @keydown.escape.window="open = false" class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20">
            
            <div class="flex items-center gap-4">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 bg-emerald-500 rounded-xl flex items-center justify-center text-white shadow-lg shadow-emerald-100 group-hover:scale-110 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                    <span class="text-xl font-black text-gray-900 dark:text-white tracking-tighter">SmartShopper</span>
                </a>
            </div>

            <div class="hidden md:flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider {{ request()->routeIs('dashboard') ? 'bg-emerald-50 dark:bg-emerald-900 text-emerald-600 dark:text-emerald-400' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100' }} transition-all">
                    Marketplace
                </a>
                <a href="{{ route('budget.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider {{ request()->routeIs('budget.index') ? 'bg-emerald-50 dark:bg-emerald-900 text-emerald-600 dark:text-emerald-400' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100' }} transition-all">
                    Budget Plan
                </a>
                <a href="{{ route('about') }}" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider {{ request()->routeIs('about') ? 'bg-emerald-50 dark:bg-emerald-900 text-emerald-600 dark:text-emerald-400' : 'text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-gray-100' }} transition-all">
                    About
                </a>
            </div>

            <div class="flex items-center gap-4">
                <a href="https://t.me/SmartShopper_MY_Bot" target="_blank" rel="noopener noreferrer" class="hidden md:flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-500 hover:bg-blue-600 text-white text-xs font-bold uppercase tracking-wider transition-all hover:bg-blue-600" title="Chat with our Telegram Bot">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.4-1.13 7.1-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.98-.65-.34-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69.006-.03.01-.15-.07-.21-.08-.06-.2-.04-.28-.02-.12.02-2.02 1.29-5.7 3.76-.54.37-1.02.55-1.45.54-.48-.01-1.4-.27-2.08-.5-.84-.27-1.5-.42-1.44-.88.03-.24.37-.48 1.02-.72 4.02-1.75 6.7-2.91 8.05-3.48 1.84-.78 2.22-.92 2.47-.92.05 0 .19.01.28.07.07.05.11.15.13.24.01.06.02.13.02.21z"/>
                    </svg>
                    Telegram Bot
                </a>
                <button id="theme-toggle" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <svg id="sun-icon" class="w-5 h-5 text-yellow-500 hidden" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2a1 1 0 011 1v2a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l-2.12-2.12a1 1 0 111.414-1.414l2.12 2.12a1 1 0 11-1.414 1.414zM2.05 6.464l2.12-2.12a1 1 0 011.414 1.414l-2.12 2.12a1 1 0 01-1.414-1.414zM17.657 16.97l-2.12-2.12a1 1 0 111.414-1.414l2.12 2.12a1 1 0 11-1.414 1.414zM5.464 5.465a1 1 0 111.414-1.414l2.12 2.12a1 1 0 11-1.414 1.414l-2.12-2.12zM5.464 15.536a1 1 0 11-1.414-1.414l2.12-2.12a1 1 0 111.414 1.414l-2.12 2.12zM12 20a1 1 0 01-1-1v-2a1 1 0 112 0v2a1 1 0 01-1 1z" clip-rule="evenodd"/></svg>
                    <svg id="moon-icon" class="w-5 h-5 text-gray-600 dark:text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                </button>
            </div>

            <div class="flex items-center gap-8">
                @auth
                    <a href="{{ route('profile') }}" class="flex items-center gap-3 border-r border-gray-100 dark:border-gray-700 pr-8 hidden sm:flex hover:opacity-80 transition-opacity">
                        <div class="w-10 h-10 bg-gray-200 dark:bg-gray-700 rounded-full flex items-center justify-center overflow-hidden flex-shrink-0">
                            @if(Auth::user()->profile_picture)
                                <img src="{{ asset('storage/' . Auth::user()->profile_picture) }}" alt="{{ Auth::user()->name }}" class="w-full h-full object-cover">
                            @else
                                <svg class="w-6 h-6 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            @endif
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest leading-none mb-1">Account</p>
                            <p class="text-sm font-black text-gray-900 dark:text-gray-100 leading-none">{{ Auth::user()->name }}</p>
                        </div>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" id="logout-form" style="display: inline;">
                        @csrf
                        <button type="submit" class="text-xs font-bold text-red-500 dark:text-red-400 uppercase tracking-wider hover:text-red-600 dark:hover:text-red-400 transition-colors" onclick="return confirm('Are you sure you want to logout?')">
                            Logout
                        </button>
                    </form>
                @else
                    <div class="hidden sm:flex items-center gap-4">
                        <a href="{{ route('login') }}" class="text-xs font-bold text-gray-600 dark:text-gray-300 uppercase tracking-wider hover:text-gray-900 dark:hover:text-gray-100 transition-colors">Login</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="text-xs font-bold text-gray-600 dark:text-gray-300 uppercase tracking-wider hover:text-gray-900 dark:hover:text-gray-100 transition-colors">Register</a>
                        @endif
                    </div>
                @endauth
            </div>

            <!-- Mobile menu button -->
            <div class="flex items-center md:hidden">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="mobile-menu" aria-label="Toggle menu"
                        class="p-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="open" style="display:none" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- Mobile menu panel -->
        @php
            $mobileLink = 'block px-3 py-3 rounded-lg text-sm font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700';
        @endphp
        <div id="mobile-menu" x-show="open" x-cloak class="md:hidden border-t border-gray-100 dark:border-gray-700 py-3 space-y-1">
            <a href="{{ route('dashboard') }}" class="{{ $mobileLink }} {{ request()->routeIs('dashboard') ? 'bg-emerald-50 dark:bg-emerald-900 text-emerald-600' : '' }}">Marketplace</a>
            <a href="{{ route('budget.index') }}" class="{{ $mobileLink }} {{ request()->routeIs('budget.index') ? 'bg-emerald-50 dark:bg-emerald-900 text-emerald-600' : '' }}">Budget plan</a>
            <a href="{{ route('about') }}" class="{{ $mobileLink }} {{ request()->routeIs('about') ? 'bg-emerald-50 dark:bg-emerald-900 text-emerald-600' : '' }}">About</a>
            <a href="https://t.me/SmartShopper_MY_Bot" target="_blank" rel="noopener noreferrer" class="{{ $mobileLink }}">Telegram bot</a>
            @auth
                <a href="{{ route('profile') }}" class="{{ $mobileLink }}">Profile ({{ Auth::user()->name }})</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="{{ $mobileLink }} w-full text-left text-red-600 dark:text-red-400">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="{{ $mobileLink }}">Login</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="{{ $mobileLink }}">Register</a>
                @endif
            @endauth
        </div>
    </div>
</nav>

<script>
    const themeToggle = document.getElementById('theme-toggle');
    const sunIcon = document.getElementById('sun-icon');
    const moonIcon = document.getElementById('moon-icon');

    themeToggle.addEventListener('click', () => {
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.theme = 'light';
            sunIcon.classList.add('hidden');
            moonIcon.classList.remove('hidden');
        } else {
            document.documentElement.classList.add('dark');
            localStorage.theme = 'dark';
            sunIcon.classList.remove('hidden');
            moonIcon.classList.add('hidden');
        }
    });

    if (document.documentElement.classList.contains('dark')) {
        sunIcon.classList.remove('hidden');
        moonIcon.classList.add('hidden');
    }
</script>