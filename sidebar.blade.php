<aside class="flex flex-col w-64 h-full text-zinc-100 bg-zinc-900 border-r border-zinc-800">
    <div class="flex items-center justify-center h-16 border-b border-slate-700">
        <span class="text-2xl font-bold tracking-wider uppercase text-slate-100">Silah</span>
    </div>

    <nav class="flex-1 px-4 py-6 space-y-2">
        <x-nav-link href="/dashboard" :active="request()->is('dashboard')">
            Dashboard
        </x-nav-link>

        <x-nav-link href="#tasks">
            Task Board
        </x-nav-link>

        <x-nav-link href="#grocery-list">
            Grocery List
        </x-nav-link>

        <x-nav-link href="#meal-planner">
            Meal Planner
        </x-nav-link>
    </nav>

    <div class="p-4 border-t border-slate-700 bg-slate-900/50">
        <p class="text-xs text-slate-400">Logged in as: {{ auth()->user()->name ?? 'Guest' }}</p>
    </div>
</aside>