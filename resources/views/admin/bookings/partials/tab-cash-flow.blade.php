    <!-- ================================================================== -->
    <!-- TAB 6A: CASH FLOW (CLEAN 3-KPI SUMMARY + LEDGER + EXCEL EXPORT)    -->
    <!-- ================================================================== -->
    <div x-show="$store.nav.tab === 'cash_flow'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="space-y-4 sm:space-y-5"
         x-cloak>

        <!-- 3 Core Financial KPI Cards (2-up + Full-width Net on Mobile, 3-col on Desktop) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
            <!-- 1. Total Cash In -->
            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-[#E6F6EF] text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.cash_flow.card_in') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.cash_flow.card_in') }}</span>
                    <span class="text-sm sm:text-xl font-extrabold text-emerald-700 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="formatRupiah(cashFlowStats.totalIn)"></span>
                    <span class="text-[10px] text-slate-400 block mt-0.5 truncate"
                          x-text="cashFlowStats.inCount + ' {{ __('admin.cash_flow.tx_suffix') }}'"></span>
                </div>
            </div>

            <!-- 2. Total Cash Out -->
            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.cash_flow.card_out') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.cash_flow.card_out') }}</span>
                    <span class="text-sm sm:text-xl font-extrabold text-rose-600 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="formatRupiah(cashFlowStats.totalOut)"></span>
                    <span class="text-[10px] text-slate-400 block mt-0.5 truncate"
                          x-text="cashFlowStats.outCount + ' {{ __('admin.cash_flow.tx_suffix') }}'"></span>
                </div>
            </div>

            <!-- 3. Net Cash Flow (Spans 2 cols on mobile for crisp balance) -->
            <div class="col-span-2 sm:col-span-1 bg-white rounded-[20px] sm:rounded-[24px] p-4 sm:p-5 shadow-card border border-[#EDF2F0] flex items-center justify-between sm:justify-start gap-3 sm:gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-brand-50 text-brand-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                    <div class="min-w-0">
                        <span class="text-[11px] sm:text-xs font-medium text-slate-400 block truncate">{{ __('admin.cash_flow.card_net') }}</span>
                        <span class="text-base sm:text-xl font-extrabold font-mono tracking-tight mt-0.5 block whitespace-nowrap tabular-nums"
                              :class="cashFlowStats.net >= 0 ? 'text-brand-700' : 'text-rose-600'"
                              x-text="formatRupiah(cashFlowStats.net)"></span>
                        <span class="hidden sm:block text-[10px] text-slate-400 mt-0.5 truncate"
                              x-text="'{{ __('admin.cash_flow.margin_label') }}: ' + cashFlowStats.margin + '%'"></span>
                    </div>
                </div>
                <span class="sm:hidden px-2.5 py-1 rounded-full bg-brand-50 text-brand-700 text-[11px] font-bold font-mono shrink-0 whitespace-nowrap"
                      x-text="cashFlowStats.margin + '%'"></span>
            </div>
        </div>

        <!-- Unified Compact Toolbar: Search + Period + Type + Excel + Record -->
        <div class="space-y-2.5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <!-- Left: Search + Period Dropdown + Type Dropdown -->
                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1">
                    <div class="relative flex items-center bg-white rounded-full border border-[#E7EEEC] w-full sm:w-64">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.2-5.2m2.2-4.8a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" x-model="cfSearch" placeholder="{{ __('admin.cash_flow.search_ph') }}"
                               class="w-full bg-transparent pl-9 pr-4 py-2.5 text-xs text-slate-700 placeholder-slate-400 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-2 sm:flex items-center gap-2">
                        <!-- Period Dropdown -->
                        <div class="relative" @click.away="cfPeriodOpen = false">
                            <button type="button" @click="cfPeriodOpen = !cfPeriodOpen"
                                    class="w-full sm:w-auto inline-flex items-center justify-between gap-2.5 bg-white hover:bg-[#FAFDFC] rounded-full border border-[#E7EEEC] px-3.5 py-2.5 text-xs font-medium text-slate-700 transition sm:min-w-[136px] cursor-pointer">
                                <span class="truncate" x-text="{
                                    all: '{{ __('admin.cash_flow.period_all') }}',
                                    this_month: '{{ __('admin.cash_flow.period_this_month') }}',
                                    last_month: '{{ __('admin.cash_flow.period_last_month') }}',
                                    this_year: '{{ __('admin.cash_flow.period_this_year') }}',
                                    custom: '{{ __('admin.cash_flow.period_custom') }}'
                                }[cfPeriod] || '{{ __('admin.cash_flow.period_all') }}'"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="cfPeriodOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="cfPeriodOpen" class="absolute left-0 mt-2 w-44 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-30" x-cloak>
                                @php
                                    $cfPeriods = [
                                        ['key' => 'all',        'label' => __('admin.cash_flow.period_all')],
                                        ['key' => 'this_month', 'label' => __('admin.cash_flow.period_this_month')],
                                        ['key' => 'last_month', 'label' => __('admin.cash_flow.period_last_month')],
                                        ['key' => 'this_year',  'label' => __('admin.cash_flow.period_this_year')],
                                        ['key' => 'custom',     'label' => __('admin.cash_flow.period_custom')],
                                    ];
                                @endphp
                                @foreach($cfPeriods as $p)
                                    <button type="button" @click="cfPeriod = '{{ $p['key'] }}'; cfPeriodOpen = false"
                                            :class="cfPeriod === '{{ $p['key'] }}' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                            class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                                        <span>{{ $p['label'] }}</span>
                                        <span x-show="cfPeriod === '{{ $p['key'] }}'" class="text-brand-600">✓</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Type Dropdown -->
                        <div class="relative" @click.away="cfTypeOpen = false">
                            <button type="button" @click="cfTypeOpen = !cfTypeOpen"
                                    class="w-full sm:w-auto inline-flex items-center justify-between gap-2.5 bg-white hover:bg-[#FAFDFC] rounded-full border border-[#E7EEEC] px-3.5 py-2.5 text-xs font-medium text-slate-700 transition sm:min-w-[124px] cursor-pointer">
                                <span class="truncate" x-text="cfType === 'all' ? '{{ __('admin.cash_flow.all_types') }}' : (cfType === 'income' ? '{{ __('admin.cash_flow.type_income') }}' : '{{ __('admin.cash_flow.type_expense') }}')"></span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform" :class="cfTypeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="cfTypeOpen" class="absolute right-0 sm:left-0 mt-2 w-40 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-30" x-cloak>
                                <button type="button" @click="cfType = 'all'; cfTypeOpen = false"
                                        :class="cfType === 'all' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                        class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                                    <span>{{ __('admin.cash_flow.all_types') }}</span>
                                    <span x-show="cfType === 'all'" class="text-brand-600">✓</span>
                                </button>
                                <button type="button" @click="cfType = 'income'; cfTypeOpen = false"
                                        :class="cfType === 'income' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                        class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                                    <span>{{ __('admin.cash_flow.type_income') }}</span>
                                    <span x-show="cfType === 'income'" class="text-brand-600">✓</span>
                                </button>
                                <button type="button" @click="cfType = 'expense'; cfTypeOpen = false"
                                        :class="cfType === 'expense' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                        class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                                    <span>{{ __('admin.cash_flow.type_expense') }}</span>
                                    <span x-show="cfType === 'expense'" class="text-brand-600">✓</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Excel Export + Record Transaction -->
                <div class="grid grid-cols-2 sm:flex items-center gap-2 shrink-0">
                    <a :href="cashFlowExcelUrl"
                       class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#E6F6EF] hover:bg-[#D5F0E4] text-emerald-800 border border-emerald-200/70 text-xs font-bold transition active:scale-95 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>{{ __('admin.cash_flow.export_excel_btn') }}</span>
                    </a>

                    <button type="button"
                            @click="openCashFlowModal('expense')"
                            class="inline-flex items-center justify-center gap-1.5 px-4 sm:px-5 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-pill active:scale-95 cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>{{ __('admin.cash_flow.record_btn') }}</span>
                    </button>
                </div>
            </div>

            <!-- Inline Custom Date Range (Only Visible When Custom Range Selected) -->
            <div x-show="cfPeriod === 'custom'" x-cloak
                 class="bg-white rounded-2xl p-3 border border-[#EDF2F0] grid grid-cols-[1fr_auto_1fr] sm:inline-flex items-center gap-2">
                <button type="button"
                        @click="openDatePicker($el, {
                            id: 'cf-range-start',
                            value: cfStartDate,
                            maxIso: cfEndDate || '',
                            rangeStart: cfStartDate,
                            rangeEnd: cfEndDate,
                            nullable: true,
                            onSelect: (iso) => { cfStartDate = iso; }
                        })"
                        aria-haspopup="dialog"
                        :aria-expanded="datePicker.open && datePicker.id === 'cf-range-start' ? 'true' : 'false'"
                        :class="datePicker.open && datePicker.id === 'cf-range-start' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                        class="h-9 px-3 rounded-xl border text-xs font-semibold text-slate-800 inline-flex items-center justify-between gap-2 transition cursor-pointer min-w-[138px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-3.5 h-3.5 text-brand-600 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="truncate tabular-nums" :class="cfStartDate ? 'text-slate-800' : 'text-slate-400'"
                              x-text="formatPickerDate(cfStartDate, locale === 'id' ? 'Dari tanggal' : 'From date', true)"></span>
                    </span>
                </button>
                <span class="text-xs text-slate-400 text-center">–</span>
                <button type="button"
                        @click="openDatePicker($el, {
                            id: 'cf-range-end',
                            value: cfEndDate,
                            fallbackIso: cfStartDate || todayIso,
                            minIso: cfStartDate || '',
                            rangeStart: cfStartDate,
                            rangeEnd: cfEndDate,
                            nullable: true,
                            onSelect: (iso) => { cfEndDate = iso; }
                        })"
                        aria-haspopup="dialog"
                        :aria-expanded="datePicker.open && datePicker.id === 'cf-range-end' ? 'true' : 'false'"
                        :class="datePicker.open && datePicker.id === 'cf-range-end' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                        class="h-9 px-3 rounded-xl border text-xs font-semibold text-slate-800 inline-flex items-center justify-between gap-2 transition cursor-pointer min-w-[138px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="inline-flex items-center gap-1.5 min-w-0">
                        <svg class="w-3.5 h-3.5 text-brand-600 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="truncate tabular-nums" :class="cfEndDate ? 'text-slate-800' : 'text-slate-400'"
                              x-text="formatPickerDate(cfEndDate, locale === 'id' ? 'Sampai tanggal' : 'To date', true)"></span>
                    </span>
                </button>
            </div>
        </div>

        <!-- Desktop Ledger Table -->
        <div class="hidden md:block bg-white rounded-[28px] shadow-card border border-[#EDF2F0] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs font-semibold text-slate-600 border-b border-[#EFF4F2]">
                            <th class="py-4 px-5">{{ __('admin.cash_flow.col_date') }}</th>
                            <th class="py-4 px-4">{{ __('admin.cash_flow.col_category') }}</th>
                            <th class="py-4 px-4">{{ __('admin.cash_flow.col_desc') }}</th>
                            <th class="py-4 px-4 text-right">{{ __('admin.cash_flow.col_amount') }}</th>
                            <th class="py-4 px-4 text-right">{{ __('admin.cash_flow.col_balance') }}</th>
                            <th class="py-4 px-4 w-12"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1F5F4]">
                        <template x-for="tx in filteredCashFlowUi" :key="tx.uid">
                            <tr class="hover:bg-[#F8FBFA] transition group">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <p class="text-xs font-semibold text-slate-800" x-text="locale === 'id' ? tx.date_short_id : tx.date_short_en"></p>
                                    <template x-if="tx.booking_id">
                                        <button type="button" @click="openBookingById(tx.booking_id)"
                                                class="text-[11px] font-mono font-bold text-[#0284C7] hover:underline cursor-pointer mt-0.5 block"
                                                x-text="tx.reference"></button>
                                    </template>
                                    <template x-if="!tx.booking_id">
                                        <span class="text-[11px] font-mono text-slate-400 mt-0.5 block" x-text="tx.reference"></span>
                                    </template>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold"
                                          :class="tx.source === 'booking'
                                            ? 'bg-[#E6F6EF] text-emerald-700'
                                            : (tx.source === 'crew_wage' ? 'bg-amber-50 text-amber-700' : (tx.type === 'income' ? 'bg-[#E6F6EF] text-emerald-700' : 'bg-[#EEF4F2] text-slate-700'))"
                                          x-text="tx.category"></span>
                                </td>
                                <td class="py-3.5 px-4 max-w-md">
                                    <p class="text-xs font-medium text-slate-800 truncate" x-text="tx.description"></p>
                                    <p class="text-[11px] text-slate-400 truncate mt-0.5" x-show="tx.notes && tx.source !== 'booking'" x-text="tx.notes"></p>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-right font-mono text-xs font-bold tabular-nums"
                                    :class="tx.type === 'income' ? 'text-emerald-700' : 'text-rose-600'"
                                    x-text="(tx.type === 'income' ? '+' : '-') + formatRupiah(tx.amount)"></td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-right font-mono text-xs font-extrabold tabular-nums"
                                    :class="tx.running_balance >= 0 ? 'text-slate-900' : 'text-rose-600'"
                                    x-text="formatRupiah(tx.running_balance)"></td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-right">
                                    <template x-if="tx.deletable">
                                        <button type="button"
                                                @click="triggerConfirm(
                                                    '{{ __('admin.cash_flow.delete_title') }}',
                                                    tx.description + ' (' + tx.amount_formatted + ')',
                                                    tx.category,
                                                    tx.delete_url,
                                                    '{{ __('admin.cash_flow.delete_confirm_btn') }}',
                                                    'bg-rose-600 hover:bg-rose-700 text-white',
                                                    'warning',
                                                    'DELETE'
                                                )"
                                                class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </template>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredCashFlowUi.length === 0">
                            <td colspan="6" class="py-12 text-center">
                                <p class="text-xs font-semibold text-slate-500">{{ __('admin.cash_flow.empty_title') }}</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Ledger Cards -->
        <div class="md:hidden space-y-2.5">
            <template x-for="tx in filteredCashFlowUi" :key="'mob-cf-' + tx.uid">
                <div class="bg-white rounded-[20px] p-4 shadow-card border border-[#EDF2F0] space-y-2.5">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-semibold text-slate-400" x-text="locale === 'id' ? tx.date_short_id : tx.date_short_en"></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="tx.source === 'booking'
                                        ? 'bg-[#E6F6EF] text-emerald-700'
                                        : (tx.source === 'crew_wage' ? 'bg-amber-50 text-amber-700' : (tx.type === 'income' ? 'bg-[#E6F6EF] text-emerald-700' : 'bg-[#EEF4F2] text-slate-700'))"
                                      x-text="tx.category"></span>
                            </div>
                            <p class="text-xs font-semibold text-slate-800 mt-1.5 line-clamp-2" x-text="tx.description"></p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="font-mono text-sm font-extrabold whitespace-nowrap tabular-nums"
                               :class="tx.type === 'income' ? 'text-emerald-700' : 'text-rose-600'"
                               x-text="(tx.type === 'income' ? '+' : '-') + formatRupiah(tx.amount)"></p>
                            <p class="text-[10px] font-mono text-slate-400 mt-0.5 whitespace-nowrap"
                               x-text="formatRupiah(tx.running_balance)"></p>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-[#EFF4F2] flex items-center justify-between text-[11px]">
                        <template x-if="tx.booking_id">
                            <button type="button" @click="openBookingById(tx.booking_id)"
                                    class="font-mono font-bold text-[#0284C7]" x-text="tx.reference"></button>
                        </template>
                        <template x-if="!tx.booking_id">
                            <span class="font-mono text-slate-400" x-text="tx.reference"></span>
                        </template>

                        <template x-if="tx.deletable">
                            <button type="button"
                                    @click="triggerConfirm(
                                        '{{ __('admin.cash_flow.delete_title') }}',
                                        tx.description + ' (' + tx.amount_formatted + ')',
                                        tx.category,
                                        tx.delete_url,
                                        '{{ __('admin.cash_flow.delete_confirm_btn') }}',
                                        'bg-rose-600 hover:bg-rose-700 text-white',
                                        'warning',
                                        'DELETE'
                                    )"
                                    class="font-semibold text-rose-600 cursor-pointer">
                                {{ __('admin.cash_flow.delete_confirm_btn') }}
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="filteredCashFlowUi.length === 0" class="bg-white rounded-[22px] p-8 shadow-card border border-[#EDF2F0] text-center">
                <p class="text-xs font-semibold text-slate-500">{{ __('admin.cash_flow.empty_title') }}</p>
            </div>
        </div>
    </div>
