    <!-- ================================================================== -->
    <!-- TAB 6B: CREW WAGES (INTERNAL OWNER RECAP + NET REVENUE IMPACT)     -->
    <!-- ================================================================== -->
    <div x-show="$store.nav.tab === 'crew_wages'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="space-y-5"
         x-cloak>

        <!-- 4 Financial Summary Cards (Transparent Cash In - Crew Wages = Net Revenue) -->
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
            <!-- 1. Gross Collected Cash -->
            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-[#E6F6EF] text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.crew_wages.card_cash_in') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.crew_wages.card_cash_in') }}</span>
                    <span class="text-sm sm:text-lg font-extrabold text-slate-900 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="liveMetrics.total_collected_fmt || '{{ $metrics['total_collected_fmt'] }}'">{{ $metrics['total_collected_fmt'] }}</span>
                </div>
            </div>

            <!-- 2. Crew Wages Paid -->
            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.crew_wages.card_wages_paid') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.crew_wages.card_wages_paid') }}</span>
                    <span class="text-sm sm:text-lg font-extrabold text-rose-600 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="'-' + (liveMetrics.total_crew_wages_paid_fmt || '{{ $metrics['total_crew_wages_paid_fmt'] }}')">-{{ $metrics['total_crew_wages_paid_fmt'] }}</span>
                    <span class="text-[10px] text-slate-400 block mt-0.5 truncate"
                          x-text="'{{ __('admin.crew_wages.total_recorded') }}: ' + (liveMetrics.total_crew_wages_fmt || '{{ $metrics['total_crew_wages_fmt'] }}')">{{ __('admin.crew_wages.total_recorded') }}: {{ $metrics['total_crew_wages_fmt'] }}</span>
                </div>
            </div>

            <!-- 3. Unpaid Crew Wages -->
            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-[#FEF6E0] text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.crew_wages.card_wages_unpaid') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.crew_wages.card_wages_unpaid') }}</span>
                    <span class="text-sm sm:text-lg font-extrabold text-amber-600 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="liveMetrics.total_crew_wages_unpaid_fmt || '{{ $metrics['total_crew_wages_unpaid_fmt'] }}'">{{ $metrics['total_crew_wages_unpaid_fmt'] }}</span>
                    <span class="text-[10px] text-slate-400 block mt-0.5 truncate">{{ __('admin.crew_wages.unpaid_entries', ['count' => $metrics['unpaid_wages_count'] ?? 0]) }}</span>
                </div>
            </div>

            <!-- 4. Net Revenue (Cash In - Paid Wages) -->
            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.crew_wages.card_net_revenue') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.crew_wages.card_net_revenue') }}</span>
                    <span class="text-sm sm:text-lg font-extrabold text-brand-700 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="liveMetrics.net_revenue_fmt || '{{ $metrics['net_revenue_fmt'] }}'">{{ $metrics['net_revenue_fmt'] }}</span>
                    <span class="text-[10px] text-slate-400 block mt-0.5 truncate"
                          x-text="'{{ __('admin.crew_wages.after_all_wages') }}: ' + (liveMetrics.net_after_all_wages_fmt || '{{ $metrics['net_after_all_wages_fmt'] }}')">{{ __('admin.crew_wages.after_all_wages') }}: {{ $metrics['net_after_all_wages_fmt'] }}</span>
                </div>
            </div>
        </div>

        <!-- Toolbar: Search + Status Filter + Record Crew Wage CTA -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3 flex-1">
                <div class="relative flex items-center bg-white rounded-full border border-[#E7EEEC] w-full sm:w-72">
                    <svg class="w-4 h-4 text-slate-400 absolute left-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.2-5.2m2.2-4.8a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" x-model="wageSearch" placeholder="{{ __('admin.crew_wages.search_ph') }}"
                           class="w-full bg-transparent pl-10 pr-4 py-2.5 text-xs text-slate-700 placeholder-slate-400 focus:outline-none">
                </div>

                <div class="flex items-center gap-2.5 sm:contents">
                    <div class="relative flex-1 sm:flex-none" @click.away="wageFilterOpen = false">
                        <button type="button" @click="wageFilterOpen = !wageFilterOpen"
                                class="w-full sm:w-auto inline-flex items-center justify-between gap-3 bg-white hover:bg-[#FAFDFC] rounded-full border border-[#E7EEEC] px-4 py-2.5 text-xs font-medium text-slate-700 transition sm:min-w-[148px] cursor-pointer">
                            <span class="truncate" x-text="wageFilter === 'all' ? '{{ __('admin.crew_wages.all_status') }}' : (wageFilter === 'paid' ? '{{ __('admin.crew_wages.paid_badge') }}' : '{{ __('admin.crew_wages.unpaid_badge') }}')"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="wageFilterOpen" class="absolute left-0 mt-2 w-44 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-30" x-cloak>
                            <button type="button" @click="wageFilter = 'all'; wageFilterOpen = false"
                                    :class="wageFilter === 'all' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                    class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                                <span>{{ __('admin.crew_wages.all_status') }}</span>
                                <span x-show="wageFilter === 'all'" class="text-brand-600">✓</span>
                            </button>
                            <button type="button" @click="wageFilter = 'unpaid'; wageFilterOpen = false"
                                    :class="wageFilter === 'unpaid' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                    class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                                <span>{{ __('admin.crew_wages.unpaid_badge') }}</span>
                                <span x-show="wageFilter === 'unpaid'" class="text-brand-600">✓</span>
                            </button>
                            <button type="button" @click="wageFilter = 'paid'; wageFilterOpen = false"
                                    :class="wageFilter === 'paid' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                    class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                                <span>{{ __('admin.crew_wages.paid_badge') }}</span>
                                <span x-show="wageFilter === 'paid'" class="text-brand-600">✓</span>
                            </button>
                        </div>
                    </div>

                    <button type="button"
                            @click="openCrewWageModal()"
                            class="inline-flex items-center justify-center gap-1.5 px-4 sm:px-5 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition shadow-pill shrink-0 cursor-pointer active:scale-95 whitespace-nowrap sm:ml-auto">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                        <span>{{ __('admin.crew_wages.record_btn') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block bg-white rounded-[28px] shadow-card border border-[#EDF2F0] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs font-semibold text-slate-600 border-b border-[#EFF4F2]">
                            <th class="py-4 px-6">{{ __('admin.crew_wages.col_booking') }}</th>
                            <th class="py-4 px-5">{{ __('admin.crew_wages.col_type') }}</th>
                            <th class="py-4 px-5">{{ __('admin.crew_wages.col_area') }}</th>
                            <th class="py-4 px-5">{{ __('admin.crew_wages.col_rate') }}</th>
                            <th class="py-4 px-5">{{ __('admin.crew_wages.col_subtotal') }}</th>
                            <th class="py-4 px-5">{{ __('admin.crew_wages.col_status') }}</th>
                            <th class="py-4 px-6 text-right">{{ __('admin.crew_wages.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F4]">
                        <template x-for="w in filteredCrewWages" :key="w.id">
                            <tr class="hover:bg-[#F8FBFA] transition group">
                                <td class="py-4 px-6">
                                    <button type="button" @click="openBookingById(w.booking_id)" class="text-left group/link cursor-pointer">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold font-mono text-[#0284C7] group-hover/link:underline" x-text="'#' + w.invoice_code"></span>
                                            <span class="text-[11px] text-slate-400" x-text="w.event_date_short"></span>
                                        </div>
                                        <p class="text-[13px] font-semibold text-slate-800 mt-0.5" x-text="w.client_name"></p>
                                    </button>
                                </td>
                                <td class="py-4 px-5">
                                    <p class="text-[13px] font-bold text-slate-900" x-text="w.wage_type_name"></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5" x-show="w.notes" x-text="w.notes"></p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg bg-[#F6F8F7] border border-[#E5ECE9] font-mono text-xs font-semibold text-slate-700"
                                          x-text="(w.dimension_label ? w.dimension_label + ' = ' : '') + w.meters_formatted"></span>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap font-mono text-xs text-slate-600"
                                    x-text="w.rate_formatted + ' / ' + w.unit"></td>
                                <td class="py-4 px-5 whitespace-nowrap font-mono text-[13px] font-bold text-slate-900"
                                    x-text="w.subtotal_formatted"></td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <form :action="w.toggle_paid_url" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                :title="w.is_paid ? '{{ __('admin.crew_wages.click_mark_unpaid') }}' : '{{ __('admin.crew_wages.click_mark_paid') }}'"
                                                :class="w.is_paid
                                                    ? 'bg-[#E6F6EF] text-emerald-700 hover:bg-emerald-100'
                                                    : 'bg-[#FEF6E0] text-amber-700 hover:bg-amber-100'"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold transition cursor-pointer">
                                            <span class="w-1.5 h-1.5 rounded-full" :class="w.is_paid ? 'bg-emerald-500' : 'bg-amber-400'"></span>
                                            <span x-text="w.is_paid ? '{{ __('admin.crew_wages.paid_badge') }}' : '{{ __('admin.crew_wages.unpaid_badge') }}'"></span>
                                        </button>
                                    </form>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap text-right">
                                    <button type="button"
                                            @click="triggerConfirm(
                                                '{{ __('admin.crew_wages.delete_title') }}',
                                                w.wage_type_name + ' — ' + w.client_name + ' (' + w.subtotal_formatted + ')',
                                                '{{ __('admin.crew_wages.internal_badge') }}',
                                                w.delete_url,
                                                '{{ __('admin.crew_wages.delete_confirm_btn') }}',
                                                'bg-rose-600 hover:bg-rose-700 text-white',
                                                'warning',
                                                'DELETE'
                                            )"
                                            class="p-2 rounded-xl hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition cursor-pointer active:scale-95">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredCrewWages.length === 0">
                            <td colspan="7" class="py-12 text-center space-y-2">
                                <p class="text-xs font-semibold text-slate-600">{{ __('admin.crew_wages.empty_title') }}</p>
                                <p class="text-[11px] text-slate-400">{{ __('admin.crew_wages.empty_hint') }}</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden space-y-3">
            <template x-for="w in filteredCrewWages" :key="'mob-w-' + w.id">
                <div class="bg-white rounded-[24px] p-4 shadow-card border border-[#EDF2F0] space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <button type="button" @click="openBookingById(w.booking_id)" class="text-left min-w-0">
                            <span class="text-xs font-bold font-mono text-[#0284C7]" x-text="'#' + w.invoice_code"></span>
                            <p class="text-sm font-bold text-slate-900 truncate" x-text="w.client_name"></p>
                            <p class="text-[11px] text-slate-400" x-text="w.event_date_short"></p>
                        </button>
                        <form :action="w.toggle_paid_url" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    :class="w.is_paid ? 'bg-[#E6F6EF] text-emerald-700' : 'bg-[#FEF6E0] text-amber-700'"
                                    class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer shrink-0">
                                <span x-text="w.is_paid ? '✓ {{ __('admin.crew_wages.paid_badge') }}' : '{{ __('admin.crew_wages.unpaid_badge') }}'"></span>
                            </button>
                        </form>
                    </div>

                    <div class="p-3 rounded-2xl bg-[#F8FAFA] border border-[#EFF4F2] space-y-1 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-800" x-text="w.wage_type_name"></span>
                            <span class="font-mono text-[11px] text-slate-600" x-text="(w.dimension_label ? w.dimension_label + ' = ' : '') + w.meters_formatted"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-mono" x-text="w.rate_formatted + ' / ' + w.unit"></p>
                        <p class="text-[11px] text-slate-400" x-show="w.notes" x-text="w.notes"></p>
                    </div>

                    <div class="pt-1 flex items-center justify-between">
                        <span class="font-mono text-sm font-extrabold text-slate-900" x-text="w.subtotal_formatted"></span>
                        <button type="button"
                                @click="triggerConfirm(
                                    '{{ __('admin.crew_wages.delete_title') }}',
                                    w.wage_type_name + ' — ' + w.client_name + ' (' + w.subtotal_formatted + ')',
                                    '{{ __('admin.crew_wages.internal_badge') }}',
                                    w.delete_url,
                                    '{{ __('admin.crew_wages.delete_confirm_btn') }}',
                                    'bg-rose-600 hover:bg-rose-700 text-white',
                                    'warning',
                                    'DELETE'
                                )"
                                class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                            {{ __('admin.crew_wages.delete_confirm_btn') }}
                        </button>
                    </div>
                </div>
            </template>

            <div x-show="filteredCrewWages.length === 0" class="bg-white rounded-[24px] p-8 shadow-card border border-[#EDF2F0] text-center space-y-1">
                <p class="text-xs font-semibold text-slate-600">{{ __('admin.crew_wages.empty_title') }}</p>
                <p class="text-[11px] text-slate-400">{{ __('admin.crew_wages.empty_hint') }}</p>
            </div>
        </div>
    </div>
