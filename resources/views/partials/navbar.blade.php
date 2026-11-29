<nav class="bg-indigo-950 text-white shadow">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <a href="{{ route('products.index') }}" class="font-bold text-base sm:text-lg tracking-tight text-white">
            Jastip Anime JP
        </a>

        @auth
            <div class="flex items-center gap-5 text-sm">
                <a href="{{ route('products.index') }}"
                   class="{{ request()->routeIs('products.index') || request()->routeIs('products.show') ? 'text-amber-300 font-semibold' : 'text-slate-300 hover:text-white' }}">
                    Katalog Merch
                </a>

                @if (auth()->user()->role === 'penjual')
                    <a href="{{ route('products.create') }}"
                       class="{{ request()->routeIs('products.create') ? 'text-amber-300 font-semibold' : 'text-slate-300 hover:text-white' }}">
                        + Tambah Merch
                    </a>
                @endif

                <a href="{{ route('orders.index') }}"
                   class="{{ request()->routeIs('orders.*') ? 'text-amber-300 font-semibold' : 'text-slate-300 hover:text-white' }}">
                    {{ auth()->user()->role === 'penjual' ? 'Pesanan Masuk' : 'Pesanan Saya' }}
                </a>
            </div>

            <div class="flex items-center gap-3 text-xs sm:text-sm">
                <span class="text-slate-300 hidden md:inline">
                    {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})
                </span>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="rounded-md border border-slate-500 px-3 py-1.5 text-slate-200 hover:bg-indigo-900 hover:text-white cursor-pointer">
                        Logout
                    </button>
                </form>
            </div>
        @endauth

        @guest
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('products.index') }}" class="text-slate-300 hover:text-white">Katalog</a>
                <a href="{{ route('login') }}" class="rounded-md bg-amber-400 px-3 py-1.5 font-medium text-slate-950 hover:bg-amber-300">
                    Login
                </a>
            </div>
        @endguest
    </div>
</nav>
