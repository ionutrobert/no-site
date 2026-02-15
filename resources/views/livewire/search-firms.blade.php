<div class="rounded-xl border border-gray-100 bg-white p-6 font-sans shadow-xl dark:border-gray-700 dark:bg-gray-800">
    <div class="mb-8 flex flex-col justify-between gap-6 md:flex-row md:items-center">
        <div>
            <h2 class="mb-2 text-3xl font-extrabold leading-tight text-gray-900 dark:text-white">
                Find <span class="bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">Untapped
                    Leads</span>
            </h2>
            <p class="text-gray-600 dark:text-gray-400">Discover Romanian firms with weak online presence ready for your
                outreach.</p>
        </div>

        <div
            class="flex items-center gap-6 rounded-2xl border border-gray-200/50 bg-gray-50/50 px-6 py-4 shadow-inner dark:border-gray-700/50 dark:bg-gray-900/50">
            <div class="flex flex-col">
                <span class="mb-1 text-[10px] font-black uppercase tracking-widest text-gray-400">Status Filter</span>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" wire:model="showClosed" class="peer sr-only">
                    <div
                        class="peer h-6 w-11 rounded-full bg-gray-200 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:border after:border-gray-300 after:bg-white after:transition-all after:content-[''] peer-checked:bg-blue-600 peer-checked:after:translate-x-full peer-checked:after:border-white peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:border-gray-600 dark:bg-gray-700 dark:peer-focus:ring-blue-800">
                    </div>
                    <span class="ml-3 text-sm font-bold text-gray-700 dark:text-gray-300">Show Closed</span>
                </label>
            </div>
        </div>
    </div>

    <!-- Search Form -->
    <div class="mb-10 grid grid-cols-1 gap-4 md:grid-cols-5">
        <div class="space-y-1">
            <label class="ml-1 text-xs font-bold uppercase tracking-tighter text-gray-500">Firm Name</label>
            <input type="text" wire:model.defer="firmName" placeholder="e.g. MLNOffice"
                class="w-full rounded-xl border-gray-200 px-4 py-2.5 shadow-sm transition-all duration-200 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder-gray-400 dark:focus:bg-gray-900">
        </div>
        <div class="space-y-1">
            <label class="ml-1 text-xs font-bold uppercase tracking-tighter text-gray-500">City / Județ</label>
            <input type="text" wire:model.defer="city" placeholder="e.g. Valcea"
                class="w-full rounded-xl border-gray-200 px-4 py-2.5 shadow-sm transition-all duration-200 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder-gray-400 dark:focus:bg-gray-900">
        </div>
        <div class="space-y-1">
            <label class="ml-1 text-xs font-bold uppercase tracking-tighter text-gray-500">Industry</label>
            <input type="text" wire:model.defer="industry" placeholder="e.g. Constructii"
                class="w-full rounded-xl border-gray-200 px-4 py-2.5 shadow-sm transition-all duration-200 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder-gray-400 dark:focus:bg-gray-900">
        </div>
        <div class="space-y-1">
            <label class="ml-1 text-xs font-bold uppercase tracking-tighter text-gray-500">Result Cap</label>
            <select wire:model.defer="limit"
                class="w-full rounded-xl border-gray-200 px-4 py-2.5 shadow-sm transition-all duration-200 focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:focus:bg-gray-900">
                <option value="20">20 Leads</option>
                <option value="50">50 Leads</option>
                <option value="100">100 Leads</option>
            </select>
        </div>
        <div class="flex items-end">
            <button wire:click="search" wire:loading.attr="disabled"
                class="w-full transform rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 px-6 py-3 font-black text-white shadow-lg shadow-blue-500/25 transition-all duration-200 hover:-translate-y-0.5 hover:from-blue-700 hover:to-indigo-800 focus:outline-none focus:ring-4 focus:ring-blue-500/20 active:translate-y-0 disabled:opacity-50">
                <div class="flex items-center justify-center space-x-2">
                    <svg wire:loading wire:target="search" class="h-5 w-5 animate-spin text-white"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                        </path>
                    </svg>
                    <span wire:loading.remove wire:target="search">START HUNT</span>
                    <span wire:loading wire:target="search">SCRAPING...</span>
                </div>
            </button>
        </div>
    </div>

    <!-- Results List -->
    <div class="space-y-4">
        @forelse ($firms as $firm)
            <div wire:key="firm-{{ $firm->id }}"
                class="{{ $selectedFirmId === $firm->id ? 'border-blue-500 ring-4 ring-blue-500/5 shadow-xl' : 'border-gray-200/60 dark:border-gray-800' }} group flex flex-col overflow-hidden rounded-2xl border bg-white transition-all duration-300 hover:border-blue-400 dark:bg-gray-900 dark:hover:border-blue-500/50">
                <!-- clickable main card area -->
                <div wire:click="toggleFirm({{ $firm->id }})" class="relative cursor-pointer p-6">
                    <!-- Progress Bar for Expansion -->
                    <div wire:loading
                        wire:target="toggleFirm({{ $firm->id }}), enrichStep1, enrichStep2, enrichStep3, enrichStep4"
                        class="absolute left-0 top-0 h-1 animate-[loading_2s_ease-in-out_infinite] bg-blue-500"
                        style="width: 100%"></div>

                    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="mb-3 flex items-center gap-3">
                                <h3 onclick="navigator.clipboard.writeText('{{ $firm->name }}'); this.classList.add('text-green-500'); setTimeout(() => this.classList.remove('text-green-500'), 1000);"
                                    class="{{ $firm->status === 'closed' ? 'line-through opacity-50 decoration-2' : '' }} cursor-pointer truncate text-xl font-black text-gray-900 transition-colors hover:text-blue-600 dark:text-white"
                                    title="Click to copy firm name">
                                    {{ $firm->name }}
                                </h3>
                                @if ($firm->status === 'closed')
                                    <span
                                        class="flex-shrink-0 rounded-lg border border-red-200 bg-red-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-tighter text-red-700 dark:border-red-900/40 dark:bg-red-900/30">RADIATĂ
                                        / CLOSED</span>
                                @endif
                                <span
                                    class="{{ $firm->has_website ? 'bg-green-50 text-green-700 border-green-200' : 'bg-orange-50 text-orange-700 border-orange-200' }} flex-shrink-0 rounded-lg border px-3 py-1 text-[10px] font-black uppercase tracking-widest">
                                    {{ $firm->has_website ? 'Website: YES' : 'NO SITE' }}
                                </span>
                                @if ($firm->cui)
                                    <div class="flex flex-wrap gap-2">
                                        <a href="https://targetare.ro/{{ $firm->cui }}/{{ Str::slug($firm->name) }}"
                                            target="_blank"
                                            class="flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-indigo-700 transition-colors hover:bg-indigo-100">
                                            Targetare.ro
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14">
                                                </path>
                                            </svg>
                                        </a>
                                        <a href="https://www.anaf.ro/IndicatoriFiscali/index.jsp" target="_blank"
                                            class="flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-red-700 transition-colors hover:bg-red-100">
                                            ANAF Verify
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                                                </path>
                                            </svg>
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="mb-4 flex flex-wrap gap-2">
                                <span
                                    onclick="navigator.clipboard.writeText('{{ $firm->cui }}'); this.textContent='CUI COPIED!'; this.classList.add('text-green-600', 'border-green-300', 'bg-green-50'); setTimeout(() => { this.textContent='CUI: {{ $firm->cui }}'; this.classList.remove('text-green-600', 'border-green-300', 'bg-green-50'); }, 1000);"
                                    class="cursor-pointer rounded-md border border-gray-200 bg-gray-50 px-3 py-1 font-mono text-[11px] font-bold text-gray-500 transition-all hover:border-blue-300 hover:bg-blue-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                                    title="Click to copy CUI">
                                    CUI: {{ $firm->cui ?: ($isEnriching ? 'Resolving...' : '?') }}
                                </span>
                                @if ($firm->reg_com)
                                    <span
                                        onclick="navigator.clipboard.writeText('{{ $firm->reg_com }}'); this.textContent='RC COPIED!'; this.classList.add('text-green-600', 'border-green-300', 'bg-green-50'); setTimeout(() => { this.textContent='RC: {{ $firm->reg_com }}'; this.classList.remove('text-green-600', 'border-green-300', 'bg-green-50'); }, 1000);"
                                        class="cursor-pointer rounded-md border border-gray-200 bg-gray-50 px-3 py-1 font-mono text-[11px] font-bold text-gray-500 transition-all hover:border-blue-300 hover:bg-blue-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                                        title="Click to copy Registration Number">
                                        RC: {{ $firm->reg_com }}
                                    </span>
                                @endif
                                @if ($firm->caen)
                                    <span
                                        class="rounded-md border border-blue-100 bg-blue-50 px-3 py-1 text-[11px] font-bold text-blue-600 dark:border-blue-900/30 dark:bg-blue-900/20 dark:text-blue-400">
                                        {{ $firm->caen }}
                                    </span>
                                @endif
                                @if ($firm->founded_at)
                                    <span
                                        class="rounded-md border border-purple-100 bg-purple-50 px-3 py-1 text-[11px] font-bold text-purple-600 dark:border-purple-900/30 dark:bg-purple-900/20 dark:text-purple-400">
                                        EST. {{ $firm->founded_at }}
                                    </span>
                                @endif
                                @if (!empty($firm->legal_records))
                                    <span
                                        class="rounded-md border border-red-100 bg-red-50 px-3 py-1 text-[11px] font-bold text-red-600 dark:border-red-900/30 dark:bg-red-900/20 dark:text-red-400">
                                        ⚖️ {{ count($firm->legal_records) }} Litigation(s)
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 text-sm font-medium text-gray-500 dark:text-gray-400">
                                <svg class="h-4 w-4 flex-shrink-0 text-blue-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                    </path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <p class="truncate">{{ $firm->location }}</p>
                            </div>
                        </div>

                        <div
                            class="flex flex-row items-center justify-between gap-6 border-t border-gray-100 pt-6 lg:flex-col lg:items-end lg:justify-center lg:border-l lg:border-t-0 lg:pl-10 lg:pt-0 dark:border-gray-800">
                            <div class="text-center lg:text-right">
                                <div class="mb-1 text-[10px] font-black uppercase tracking-widest text-gray-400">Lead
                                    Potential</div>
                                <div
                                    class="{{ $firm->status === 'closed' ? 'text-gray-300' : ($firm->score >= 7 ? 'text-blue-600' : 'text-gray-400') }} text-4xl font-black">
                                    {{ $firm->status === 'closed' ? '0' : $firm->score }}<span
                                        class="text-sm font-normal text-gray-400">/10</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-4">
                                <div class="flex -space-x-1">
                                    <div title="Email Available"
                                        class="{{ !empty($firm->email) ? 'bg-blue-100 text-blue-600' : 'bg-gray-100 text-gray-300' }} flex h-10 w-10 items-center justify-center rounded-full border-2 border-white shadow-sm dark:border-gray-900">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z">
                                            </path>
                                            <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"></path>
                                        </svg>
                                    </div>
                                    <div title="Phone Available"
                                        class="{{ !empty($firm->phone) ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-300' }} flex h-10 w-10 items-center justify-center rounded-full border-2 border-white shadow-sm dark:border-gray-900">
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z">
                                            </path>
                                        </svg>
                                    </div>
                                </div>
                                <svg class="{{ $selectedFirmId === $firm->id ? 'rotate-180 text-blue-600' : '' }} h-6 w-6 text-gray-400 transition-all duration-300 group-hover:text-blue-500"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Expanded Details Section -->
                @if ($selectedFirmId === $firm->id)
                    <div class="animate-[slideDown_0.3s_ease-out] space-y-8 border-t border-blue-100/50 bg-blue-50/30 p-8 dark:border-blue-900/20 dark:bg-blue-900/5"
                        wire:init="enrichStep1({{ $firm->id }})">

                        <!-- Real-time enrichment feedback -->
                        @if ($isEnriching)
                            <div
                                class="flex animate-pulse items-center justify-center gap-4 rounded-2xl border border-blue-100 bg-white/50 py-4 dark:border-blue-900/30 dark:bg-gray-800/50">
                                <svg class="h-5 w-5 animate-spin text-blue-600" xmlns="http://www.w3.org/2000/svg"
                                    fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10"
                                        stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                    </path>
                                </svg>
                                <span class="text-xs font-black uppercase tracking-widest text-blue-600">Enriching
                                    Intelligence Dossier... Live results appearing below</span>
                            </div>
                        @endif

                        <div
                            class="mb-4 flex items-center justify-between rounded-2xl border border-blue-200 bg-blue-50/50 p-4">
                            <div>
                                <h2 onclick="navigator.clipboard.writeText('{{ $firm->name }}'); this.classList.add('text-green-600'); setTimeout(() => this.classList.remove('text-green-600'), 1000);"
                                    class="cursor-pointer text-2xl font-black tracking-tight text-blue-900 dark:text-blue-100"
                                    title="Click to copy name">
                                    {{ $firm->name }}
                                </h2>
                                <p class="text-[10px] font-bold uppercase tracking-[0.3em] text-blue-400">Official
                                    Designation</p>
                            </div>
                            <button wire:click="enrichStep1({{ $firm->id }})" wire:loading.attr="disabled"
                                class="flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-[10px] font-black uppercase tracking-widest text-white shadow-lg shadow-blue-500/20 transition-all hover:bg-blue-700 active:scale-95 disabled:opacity-50">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                                    </path>
                                </svg>
                                <span>Force Re-Index</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-12 md:grid-cols-2">
                            <!-- Left Column: Intelligence Dossier -->
                            <div class="space-y-8">
                                <div>
                                    <div class="mb-4 flex items-center justify-between">
                                        <h4
                                            class="flex items-center gap-2 text-[10px] font-black uppercase tracking-[0.2em] text-blue-600 dark:text-blue-400">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                                </path>
                                            </svg>
                                            REPRESENTATIVES & ROLES
                                        </h4>
                                        <a href="https://www.google.com/search?q={{ urlencode($firm->name . ' CUI ' . $firm->cui . ' administrator linkedin') }}"
                                            target="_blank"
                                            class="group/link flex items-center gap-1 text-[10px] font-black uppercase tracking-widest text-indigo-600 underline hover:text-indigo-800 dark:text-indigo-400">
                                            Deep Web Outreach
                                            <svg class="h-3 w-3 transform transition-transform group-hover/link:translate-x-0.5"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                    d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                            </svg>
                                        </a>
                                    </div>
                                    <div
                                        class="space-y-4 rounded-2xl border border-blue-100/50 bg-white p-5 shadow-sm dark:border-blue-900/30 dark:bg-gray-800/80">
                                        @if (!empty($firm->representatives_json))
                                            <div class="space-y-3">
                                                @foreach ($firm->representatives_json as $rep)
                                                    <div
                                                        class="flex items-center justify-between border-b border-gray-50 pb-2 last:border-0 last:pb-0 dark:border-gray-700/50">
                                                        <div>
                                                            <p
                                                                class="text-sm font-bold leading-tight text-gray-900 dark:text-gray-100">
                                                                {{ $rep['name'] }}</p>
                                                            <div class="mt-1 flex flex-wrap gap-x-2 gap-y-1">
                                                                <span
                                                                    class="text-[10px] font-black uppercase tracking-tighter text-blue-500">
                                                                    {{ $rep['role'] }}
                                                                </span>
                                                                @if (!empty($rep['birth_date']))
                                                                    <span class="text-[9px] text-gray-400">
                                                                        Born: {{ $rep['birth_date'] }}
                                                                        ({{ $rep['birth_city'] }})
                                                                    </span>
                                                                @endif
                                                                @if (!empty($rep['city']))
                                                                    <span class="text-[9px] italic text-gray-400">
                                                                        Resides: {{ $rep['city'] }},
                                                                        {{ $rep['county'] }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <a href="https://www.google.com/search?q={{ urlencode($rep['name'] . ' ' . $firm->name) }}"
                                                            target="_blank"
                                                            class="rounded-lg bg-gray-50 p-1.5 transition-colors hover:bg-blue-50 dark:bg-gray-700">
                                                            <svg class="h-3.5 w-3.5 text-gray-400 hover:text-blue-500"
                                                                fill="currentColor" viewBox="0 0 24 24">
                                                                <path
                                                                    d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z" />
                                                            </svg>
                                                        </a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @elseif ($isEnriching)
                                            <p class="animate-pulse text-[11px] italic text-gray-400">Discovering legal
                                                structure...</p>
                                        @else
                                            <p class="text-[11px] italic text-gray-500">No representative records found
                                                for this entity.</p>
                                        @endif

                                        {{-- Official Metadata Grid --}}
                                        <div
                                            class="mt-5 grid grid-cols-2 gap-4 border-t border-gray-50 pt-4 dark:border-gray-700">
                                            @if ($firm->legal_form)
                                                <div>
                                                    <p
                                                        class="text-[9px] font-black uppercase tracking-widest text-gray-400">
                                                        Legal Form</p>
                                                    <p class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                                        {{ $firm->legal_form }}</p>
                                                </div>
                                            @endif
                                            @if ($firm->euid)
                                                <div>
                                                    <p
                                                        class="text-[9px] font-black uppercase tracking-widest text-gray-400">
                                                        EUID</p>
                                                    <p
                                                        class="font-mono text-xs font-bold text-gray-700 dark:text-gray-300">
                                                        {{ $firm->euid }}</p>
                                                </div>
                                            @endif
                                            @if ($firm->onrc_metadata && !empty($firm->onrc_metadata['zip_code']))
                                                <div>
                                                    <p
                                                        class="text-[9px] font-black uppercase tracking-widest text-gray-400">
                                                        ZIP / Sector</p>
                                                    <p class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                                        {{ $firm->onrc_metadata['zip_code'] ?? 'N/A' }}
                                                        {{ !empty($firm->onrc_metadata['sector']) ? '(Sector ' . $firm->onrc_metadata['sector'] . ')' : '' }}
                                                    </p>
                                                </div>
                                            @endif
                                            @if ($firm->parent_country)
                                                <div>
                                                    <p
                                                        class="text-[9px] font-black uppercase tracking-widest text-gray-400">
                                                        Parent Country</p>
                                                    <p class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                                        {{ $firm->parent_country }}</p>
                                                </div>
                                            @endif
                                        </div>

                                        @if ($firm->onrc_metadata && !empty($firm->onrc_metadata['street']))
                                            <div class="mt-4 rounded-xl bg-gray-50 p-3 dark:bg-gray-900/40">
                                                <p
                                                    class="text-[9px] font-black uppercase tracking-widest text-gray-400">
                                                    Detailed Address</p>
                                                <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                                                    Str. {{ $firm->onrc_metadata['street'] }},
                                                    {{ $firm->onrc_metadata['street_nr'] }}
                                                    @if (!empty($firm->onrc_metadata['block']))
                                                        / Bl. {{ $firm->onrc_metadata['block'] }}
                                                    @endif
                                                    @if (!empty($firm->onrc_metadata['scara']))
                                                        / Sc. {{ $firm->onrc_metadata['scara'] }}
                                                    @endif
                                                    @if (!empty($firm->onrc_metadata['apartament']))
                                                        / Ap. {{ $firm->onrc_metadata['apartament'] }}
                                                    @endif
                                                </p>
                                            </div>
                                        @endif

                                        {{-- Contact Info Section --}}
                                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            @if (!empty($firm->phone))
                                                <div
                                                    class="rounded-xl border border-green-100 bg-green-50/50 p-3 dark:border-green-800/30 dark:bg-green-900/10">
                                                    <span
                                                        class="text-[9px] font-black uppercase tracking-widest text-green-600/70 dark:text-green-400/70">
                                                        Phone</span>
                                                    <a href="tel:{{ $firm->phone }}"
                                                        class="mt-1 flex items-center gap-2 text-lg font-black text-green-700 transition-colors hover:text-green-500 dark:text-green-400">
                                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                                            <path
                                                                d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z">
                                                            </path>
                                                        </svg>
                                                        <span
                                                            onclick="event.preventDefault(); navigator.clipboard.writeText('{{ $firm->phone }}'); this.textContent='Copied!'; setTimeout(() => this.textContent='{{ $firm->phone }}', 1000);"
                                                            class="cursor-pointer"
                                                            title="Click to copy">{{ $firm->phone }}</span>
                                                    </a>
                                                </div>
                                            @endif

                                            @if (!empty($firm->email))
                                                <div
                                                    class="rounded-xl border border-blue-100 bg-blue-50/50 p-3 dark:border-blue-800/30 dark:bg-blue-900/10">
                                                    <span
                                                        class="text-[9px] font-black uppercase tracking-widest text-blue-600/70 dark:text-blue-400/70">
                                                        Email</span>
                                                    <a href="mailto:{{ $firm->email }}"
                                                        class="mt-1 flex items-center gap-2 text-sm font-black text-blue-700 transition-colors hover:text-blue-500 dark:text-blue-400">
                                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                                            <path
                                                                d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z">
                                                            </path>
                                                            <path
                                                                d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z">
                                                            </path>
                                                        </svg>
                                                        <span
                                                            onclick="event.preventDefault(); navigator.clipboard.writeText('{{ $firm->email }}'); this.textContent='Copied!'; setTimeout(() => this.textContent='{{ $firm->email }}', 1000);"
                                                            class="cursor-pointer truncate"
                                                            title="Click to copy">{{ $firm->email }}</span>
                                                    </a>
                                                </div>
                                            @endif
                                        </div>

                                        @if (empty($firm->phone) && empty($firm->email))
                                            <div
                                                class="mt-4 rounded-xl border border-gray-100 bg-gray-50/50 p-3 dark:border-gray-800 dark:bg-gray-900/20">
                                                @if ($isEnriching)
                                                    <p class="animate-pulse text-center text-xs italic text-blue-400">
                                                        Discovering contact info...</p>
                                                @else
                                                    <p class="text-center text-xs italic text-gray-400">No contact
                                                        information found yet. Try Force Re-Index.</p>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div>
                                    <h4
                                        class="mb-4 flex items-center gap-2 text-[10px] font-black uppercase tracking-[0.2em] text-blue-600 dark:text-blue-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                            </path>
                                        </svg>
                                        OBJECT OF ACTIVITY
                                    </h4>
                                    <p
                                        class="rounded-2xl border border-blue-100/50 bg-white p-5 text-sm font-medium leading-relaxed text-gray-700 shadow-sm dark:border-blue-900/30 dark:bg-gray-800/80 dark:text-gray-300">
                                        {{ $firm->activity_description ?: 'Discovering official CAEN description...' }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap gap-3 pt-2">
                                    @if ($firm->cui)
                                        <form action="https://mfinante.gov.ro/apps/infocodfiscal.html" method="POST"
                                            target="_blank" class="flex-1">
                                            <input type="hidden" name="pagina" value="domenii">
                                            <input type="hidden" name="cod" value="{{ $firm->cui }}">
                                            <input type="hidden" name="B1" value="VIZUALIZARE">
                                            <button type="submit"
                                                class="inline-flex w-full items-center justify-center rounded-xl border-2 border-transparent bg-blue-600 px-6 py-3 text-xs font-black text-white shadow-lg shadow-blue-500/20 transition-all hover:bg-blue-700">
                                                ANAF Agent Live
                                                <svg class="ml-2 h-4 w-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14">
                                                    </path>
                                                </svg>
                                            </button>
                                        </form>
                                        <a href="https://targetare.ro/{{ $firm->cui }}/{{ Str::slug($firm->name) }}"
                                            target="_blank"
                                            class="inline-flex flex-1 items-center justify-center rounded-xl border-2 border-indigo-200 bg-indigo-50 px-6 py-3 text-xs font-black text-indigo-700 shadow-sm transition-all hover:border-indigo-300 hover:bg-indigo-100 dark:border-indigo-900/30 dark:bg-indigo-900/20 dark:text-indigo-300 dark:hover:bg-indigo-900/30">
                                            Targetare.ro Mirror
                                            <svg class="ml-2 h-4 w-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14">
                                                </path>
                                            </svg>
                                        </a>
                                    @endif
                                </div>

                                {{-- Error Debugging Panel --}}
                                @if (!empty($firm->enrichment_errors))
                                    <div
                                        class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/30 dark:bg-amber-900/10">
                                        <div class="mb-2 flex items-center gap-2">
                                            <svg class="h-5 w-5 text-amber-600" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                                </path>
                                            </svg>
                                            <h5
                                                class="text-xs font-black uppercase tracking-widest text-amber-700 dark:text-amber-400">
                                                Enrichment Errors</h5>
                                        </div>
                                        <div class="space-y-1 text-xs">
                                            @foreach ($firm->enrichment_errors as $source => $error)
                                                <div class="flex items-start gap-2">
                                                    <span
                                                        class="font-bold text-amber-600 dark:text-amber-500">{{ ucfirst($source) }}:</span>
                                                    <span
                                                        class="text-amber-700 dark:text-amber-400">{{ $error }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($firm->legal_records))
                                    <div class="mt-6 space-y-4">
                                        <h4
                                            class="flex items-center gap-2 text-[10px] font-black uppercase tracking-[0.2em] text-red-600 dark:text-red-400">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3">
                                                </path>
                                            </svg>
                                            LEGAL INTELLIGENCE (COURT RECORDS)
                                        </h4>
                                        <div class="space-y-2">
                                            @foreach (array_slice($firm->legal_records, 0, 5) as $record)
                                                <div
                                                    class="rounded-xl border border-red-100/50 bg-white p-3 shadow-sm dark:border-red-900/20 dark:bg-gray-800/80">
                                                    <p class="text-xs font-bold text-gray-900 dark:text-gray-100">
                                                        {{ $record['title'] }}</p>
                                                    <div class="mt-1 flex items-center gap-3">
                                                        <span
                                                            class="text-[9px] font-bold uppercase tracking-widest text-red-600">{{ $record['status'] }}</span>
                                                        <span
                                                            class="text-[9px] font-medium text-gray-400">{{ $record['date'] }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                            @if (count($firm->legal_records) > 5)
                                                <p class="text-[10px] italic text-gray-400">+
                                                    {{ count($firm->legal_records) - 5 }} more records found on
                                                    Targetare.ro
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <!-- Right Column: Financial Intelligence -->
                            <div class="space-y-8">
                                <div>
                                    <h4
                                        class="mb-4 flex items-center gap-2 text-[10px] font-black uppercase tracking-[0.2em] text-blue-600 dark:text-blue-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                            </path>
                                        </svg>
                                        FINANCIAL TABLE
                                    </h4>
                                    <div
                                        class="overflow-hidden rounded-2xl border border-blue-100/50 bg-white shadow-sm dark:border-blue-900/30 dark:bg-gray-800/80">
                                        @if (!empty($firm->financial_summary) && is_array($firm->financial_summary))
                                            <div class="relative">
                                                <table class="w-full text-left text-[11px]">
                                                    <thead>
                                                        <tr
                                                            class="border-b border-blue-100/30 bg-blue-50/50 dark:border-gray-800 dark:bg-gray-900">
                                                            <th
                                                                class="px-4 py-3 font-black uppercase tracking-tighter text-blue-900 dark:text-blue-300">
                                                                Year</th>
                                                            <th
                                                                class="px-4 py-3 text-right font-black uppercase tracking-tighter text-blue-900 dark:text-blue-300">
                                                                Turnover</th>
                                                            <th
                                                                class="px-4 py-3 text-right font-black uppercase tracking-tighter text-blue-900 dark:text-blue-300">
                                                                Profit</th>
                                                            <th
                                                                class="px-4 py-3 text-right font-black uppercase tracking-tighter text-blue-900 dark:text-blue-300">
                                                                Staff</th>
                                                            @if (collect($firm->financial_summary)->contains(fn($f) => isset($f['debt'])))
                                                                <th
                                                                    class="px-4 py-3 text-right font-black uppercase tracking-tighter text-blue-900 dark:text-blue-300">
                                                                    Debt</th>
                                                                <th
                                                                    class="px-4 py-3 text-right font-black uppercase tracking-tighter text-blue-900 dark:text-blue-300">
                                                                    Assets</th>
                                                                <th
                                                                    class="px-4 py-3 text-right font-black uppercase tracking-tighter text-blue-900 dark:text-blue-300">
                                                                    Liq</th>
                                                            @endif
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                                        @foreach ($firm->financial_summary as $fin)
                                                            <tr
                                                                class="transition-colors hover:bg-blue-50/20 dark:hover:bg-blue-400/5">
                                                                <td
                                                                    class="px-4 py-3 font-black text-gray-500 dark:text-gray-400">
                                                                    {{ $fin['year'] }}</td>
                                                                <td
                                                                    class="whitespace-nowrap px-4 py-3 text-right font-bold text-gray-900 dark:text-gray-100">
                                                                    {{ $fin['turnover'] }}</td>
                                                                <td
                                                                    class="{{ str_contains($fin['profit'] ?? '', '-') ? 'text-red-500' : 'text-green-600' }} whitespace-nowrap px-4 py-3 text-right font-black">
                                                                    {{ $fin['profit'] ?? '0' }}
                                                                </td>
                                                                <td
                                                                    class="whitespace-nowrap px-4 py-3 text-right font-bold text-gray-600 dark:text-gray-400">
                                                                    {{ $fin['employees'] ?? '?' }}
                                                                </td>
                                                                @if (isset($fin['debt']))
                                                                    <td
                                                                        class="whitespace-nowrap px-4 py-3 text-right text-[10px] font-medium text-gray-400">
                                                                        {{ $fin['debt'] }}</td>
                                                                    <td
                                                                        class="whitespace-nowrap px-4 py-3 text-right text-[10px] font-medium text-gray-400">
                                                                        {{ $fin['assets'] }}</td>
                                                                    <td
                                                                        class="whitespace-nowrap px-4 py-3 text-right text-[10px] font-medium text-gray-400">
                                                                        {{ $fin['liquidity'] }}</td>
                                                                @endif
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @elseif ($isEnriching)
                                            <div class="relative bg-gray-50/50 p-8 text-center dark:bg-gray-900/50">
                                                <div wire:loading wire:target="enrichStep3"
                                                    class="absolute inset-0 flex items-center justify-center bg-white/40 dark:bg-gray-800/40">
                                                    <div
                                                        class="h-4 w-4 animate-spin rounded-full border-2 border-blue-600 border-t-transparent">
                                                    </div>
                                                </div>
                                                <p class="animate-pulse text-xs italic text-gray-400">Scanning
                                                    financial mirrors...
                                                </p>
                                            </div>
                                        @else
                                            <div class="bg-gray-50/50 p-8 text-center dark:bg-gray-900/50">
                                                <p class="text-xs italic text-gray-500">No official financial
                                                    statements found for this entity.</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div
                                    class="rounded-2xl bg-gradient-to-br from-indigo-600 to-blue-700 p-5 shadow-xl shadow-blue-500/20">
                                    <div class="flex gap-4">
                                        <div class="rounded-xl bg-white/20 p-2.5">
                                            <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                                </path>
                                            </svg>
                                        </div>
                                        <div>
                                            <p
                                                class="mb-1 text-[9px] font-black uppercase tracking-[0.2em] text-blue-100">
                                                Live Intelligence Feed</p>
                                            <p class="text-[11px] font-medium leading-snug text-white opacity-90">
                                                Each enrichment step hits a different data source. Refreshing the
                                                dossier will attempt to find missing contact names or phone numbers.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Representatives Section -->
                        <div class="mt-8 border-t border-blue-100/50 pt-8">
                            <h4
                                class="mb-6 flex items-center gap-2 text-[10px] font-black uppercase tracking-[0.2em] text-blue-600 dark:text-blue-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                                    </path>
                                </svg>
                                OFFICIAL REPRESENTATIVES (ONRC GROUND TRUTH)
                            </h4>

                            @if (!empty($firm->representatives_json))
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($firm->representatives_json as $rep)
                                        <div
                                            class="group/rep relative overflow-hidden rounded-2xl border border-blue-100 bg-white p-5 transition-all hover:border-blue-400 hover:shadow-lg dark:border-blue-900/30 dark:bg-gray-800/80">
                                            <div class="mb-3 flex items-start justify-between">
                                                <div>
                                                    <p
                                                        class="text-xs font-black uppercase tracking-tight text-blue-600 dark:text-blue-400">
                                                        {{ $rep['role'] }}</p>
                                                    <h5 class="text-lg font-black text-gray-900 dark:text-white">
                                                        {{ $rep['name'] }}</h5>
                                                </div>
                                                <div class="rounded-full bg-blue-50 p-2 dark:bg-blue-900/30">
                                                    <svg class="h-5 w-5 text-blue-500" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                                        </path>
                                                    </svg>
                                                </div>
                                            </div>

                                            <div class="space-y-3">
                                                @if (!empty($rep['birth_date']))
                                                    <div class="flex items-center gap-2 text-[11px]">
                                                        <span
                                                            class="font-black uppercase tracking-tighter text-gray-400">Born:</span>
                                                        <span
                                                            class="font-bold text-gray-700 dark:text-gray-300">{{ $rep['birth_date'] }}</span>
                                                        @if (!empty($rep['birth_city']))
                                                            <span class="text-gray-400">in
                                                                {{ $rep['birth_city'] }}</span>
                                                        @endif
                                                    </div>
                                                @endif

                                                @if (!empty($rep['city']))
                                                    <div class="flex items-start gap-2 text-[11px]">
                                                        <span
                                                            class="font-black uppercase tracking-tighter text-gray-400">Residence:</span>
                                                        <span
                                                            class="font-bold text-gray-700 dark:text-gray-300">{{ $rep['city'] }}{{ !empty($rep['county']) ? ', ' . $rep['county'] : '' }}</span>
                                                    </div>
                                                @endif

                                                @if (!empty($rep['country']) && $rep['country'] !== 'România')
                                                    <div class="flex items-center gap-2 text-[11px]">
                                                        <span
                                                            class="font-black uppercase tracking-tighter text-gray-400">Nationality:</span>
                                                        <span
                                                            class="rounded bg-blue-50 px-1.5 py-0.5 font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">{{ $rep['country'] }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div
                                    class="rounded-2xl border-2 border-dashed border-blue-100 bg-blue-50/20 p-10 text-center dark:border-blue-900/20">
                                    <p class="text-sm italic text-gray-400">Retrieving official representative names
                                        from ONRC datasets...</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div
                class="rounded-3xl border-2 border-dashed border-gray-200 bg-gray-50 py-24 text-center dark:border-gray-800 dark:bg-gray-900/30">
                <div class="mx-auto max-w-xs text-center">
                    <svg class="mx-auto mb-6 h-16 w-16 text-gray-300 dark:text-gray-700" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <h3 class="mb-2 text-xl font-black text-gray-900 dark:text-white">The Hunt Begins!</h3>
                    <p class="text-sm leading-relaxed text-gray-500">Enter a firm name or niche industry above.</p>
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-10">
        {{ $firms->links() }}
    </div>

    <style>
        @keyframes loading {
            0% {
                transform: translateX(-100%);
            }

            100% {
                transform: translateX(100%);
            }
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</div>
