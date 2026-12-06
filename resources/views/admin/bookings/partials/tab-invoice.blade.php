    <!-- ================================================================== -->
    <!-- TAB 6: INVOICE SKELETON SHIMMER (1:1 DESKTOP & MOBILE PARITY)      -->
    <!-- ================================================================== -->
    <div x-show="$store.nav.tab === 'invoice' && pageLoading"
         class="space-y-5"
         {{ request('tab') === 'invoice' ? '' : 'x-cloak' }}>
        <!-- 2 Financial Summary Cards Shimmer (Matches Real Compact 2-Col) -->
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            @for($k = 0; $k < 2; $k++)
                <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-4">
                    <div class="flex items-center gap-2 sm:block shrink-0">
                        <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full shimmer-mask shrink-0"></div>
                        <div class="h-3 w-20 rounded shimmer-mask sm:hidden"></div>
                    </div>
                    <div class="space-y-2 min-w-0">
                        <div class="hidden sm:block h-3 w-24 rounded shimmer-mask"></div>
                        <div class="h-5 w-24 sm:w-32 rounded shimmer-mask"></div>
                    </div>
                </div>
            @endfor
        </div>

        <!-- Search Bar Shimmer -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="h-10 w-full sm:w-72 rounded-full shimmer-mask"></div>
            <div class="h-10 w-36 rounded-full shimmer-mask"></div>
        </div>

        <!-- Desktop Table Shimmer -->
        <div class="hidden md:block bg-white rounded-[28px] shadow-card border border-[#EDF2F0] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#EFF4F2] grid grid-cols-12 gap-4 items-center">
                <div class="col-span-2 h-3.5 w-20 rounded shimmer-mask"></div>
                <div class="col-span-3 h-3.5 w-20 rounded shimmer-mask"></div>
                <div class="col-span-2 h-3.5 w-20 rounded shimmer-mask"></div>
                <div class="col-span-2 h-3.5 w-20 rounded shimmer-mask"></div>
                <div class="col-span-2 h-3.5 w-20 rounded shimmer-mask"></div>
                <div class="col-span-1 h-3.5 w-14 rounded shimmer-mask ml-auto"></div>
            </div>
            <div class="divide-y divide-[#F1F5F4]">
                @for($i = 0; $i < 5; $i++)
                    <div class="px-6 py-4 grid grid-cols-12 gap-4 items-center">
                        <div class="col-span-2 h-4 w-24 rounded shimmer-mask"></div>
                        <div class="col-span-3 flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl shimmer-mask shrink-0"></div>
                            <div class="h-3.5 w-28 rounded shimmer-mask"></div>
                        </div>
                        <div class="col-span-2 h-3.5 w-24 rounded shimmer-mask"></div>
                        <div class="col-span-2 h-3.5 w-24 rounded shimmer-mask"></div>
                        <div class="col-span-2">
                            <div class="h-6 w-20 rounded-full shimmer-mask"></div>
                        </div>
                        <div class="col-span-1 flex justify-end">
                            <div class="h-8 w-8 rounded-lg shimmer-mask"></div>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="px-6 py-4 bg-[#FAFDFC] border-t border-[#EFF4F2] flex items-center justify-between">
                <div class="h-4 w-36 rounded shimmer-mask"></div>
                <div class="h-8 w-40 rounded-lg shimmer-mask"></div>
            </div>
        </div>

        <!-- Mobile Invoice Card Stack Shimmer -->
        <div class="md:hidden space-y-3">
            @for($i = 0; $i < 4; $i++)
                <div class="bg-white rounded-[24px] p-4 shadow-card border border-[#EDF2F0] space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1.5 min-w-0 flex-1">
                            <div class="h-3.5 w-24 rounded shimmer-mask"></div>
                            <div class="h-4 w-32 rounded shimmer-mask"></div>
                        </div>
                        <div class="h-6 w-16 rounded-full shimmer-mask shrink-0"></div>
                    </div>
                    <div class="pt-2.5 border-t border-[#F1F5F4] flex items-center justify-between gap-3">
                        <div class="h-3.5 w-24 rounded shimmer-mask"></div>
                        <div class="h-7 w-24 rounded-full shimmer-mask"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    <!-- ================================================================== -->
    <!-- TAB 6: INVOICE (3 FINANCIAL SUMMARY CARDS + REAL 6-COLUMN TABLE)   -->
    <!-- ================================================================== -->
    <div x-show="$store.nav.tab === 'invoice' && !pageLoading"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="space-y-5"
         x-cloak>

        <!-- 2 Core Invoice KPI Cards (Compact 2-Col on Mobile & Desktop) -->
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-[#E6F6EF] text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.invoice.total_collected') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.invoice.total_collected') }}</span>
                    <span class="text-sm sm:text-xl font-extrabold text-slate-900 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="liveMetrics.total_collected_fmt || '{{ $metrics['total_collected_fmt'] }}'">{{ $metrics['total_collected_fmt'] }}</span>
                </div>
            </div>

            <div class="bg-white rounded-[20px] sm:rounded-[24px] p-3.5 sm:p-5 shadow-card border border-[#EDF2F0] flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                <div class="flex items-center gap-2 sm:block shrink-0">
                    <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-full bg-[#FEF6E0] text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400 truncate sm:hidden">{{ __('admin.invoice.outstanding_balance') }}</span>
                </div>
                <div class="min-w-0">
                    <span class="hidden sm:block text-xs font-medium text-slate-400 truncate">{{ __('admin.invoice.outstanding_balance') }}</span>
                    <span class="text-sm sm:text-xl font-extrabold text-amber-600 font-mono tracking-tight sm:mt-0.5 block whitespace-nowrap tabular-nums"
                          x-text="liveMetrics.total_outstanding_fmt || '{{ $metrics['total_outstanding_fmt'] }}'">{{ $metrics['total_outstanding_fmt'] }}</span>
                </div>
            </div>
        </div>

        <!-- Clean Toolbar: Search + Status Filter -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
            <div class="relative flex items-center bg-white rounded-full border border-[#E7EEEC] w-full sm:w-72">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.2-5.2m2.2-4.8a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" x-model="invoiceSearch" placeholder="{{ __('admin.invoice.search_placeholder') }}"
                       class="w-full bg-transparent pl-9 pr-4 py-2.5 text-xs text-slate-700 placeholder-slate-400 focus:outline-none">
            </div>

            <div class="relative self-start sm:self-auto" @click.away="invoiceMenuOpen = false">
                <button type="button" @click="invoiceMenuOpen = !invoiceMenuOpen"
                        class="inline-flex items-center justify-between gap-4 bg-white hover:bg-[#FAFDFC] rounded-full border border-[#E7EEEC] px-4 py-2.5 text-xs font-medium text-slate-700 transition min-w-[148px] cursor-pointer">
                    <span x-text="invoiceFilter === 'all' ? '{{ __('admin.invoice.all_status') }}' : tInvoiceStatus(invoiceFilter)"></span>
                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="invoiceMenuOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="invoiceMenuOpen" class="absolute left-0 mt-2 w-44 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-30" x-cloak>
                    <template x-for="st in ['all', 'Paid', 'Sent', 'Draft', 'Overdue', 'Cancelled']" :key="st">
                        <button type="button" @click="invoiceFilter = st; invoiceMenuOpen = false"
                                :class="invoiceFilter === st ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-[#F6F8F7]'"
                                class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between cursor-pointer">
                            <span x-text="st === 'all' ? '{{ __('admin.invoice.all_status') }}' : tInvoiceStatus(st)"></span>
                            <span x-show="invoiceFilter === st" class="text-brand-600">✓</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <div class="hidden md:block bg-white rounded-[28px] shadow-card border border-[#EDF2F0] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-xs font-semibold text-slate-600 border-b border-[#EFF4F2]">
                            <th class="py-4 px-6">Invoice ID</th>
                            <th class="py-4 px-5">Client</th>
                            <th class="py-4 px-5">Amount & Balance</th>
                            <th class="py-4 px-5">Event Date</th>
                            <th class="py-4 px-5">Status</th>
                            <th class="py-4 px-6 text-right">Quick Actions</th>
                        </tr>
                    </thead>
                    <!-- Shimmer Rows during Pagination -->
                    <tbody x-show="invoiceTableLoading" class="divide-y divide-[#F1F5F4]" x-cloak>
                        <template x-for="i in Math.min(5, invoicePerPage)" :key="'inv-shim-' + i">
                            <tr>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <div class="h-4 w-20 rounded-md shimmer-mask"></div>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg shimmer-mask shrink-0"></div>
                                        <div class="h-4 w-32 rounded-md shimmer-mask"></div>
                                    </div>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <div class="h-4 w-28 rounded-md shimmer-mask"></div>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <div class="h-4 w-24 rounded-md shimmer-mask"></div>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <div class="h-6 w-16 rounded-full shimmer-mask"></div>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap text-right">
                                    <div class="h-6 w-24 rounded-full shimmer-mask ml-auto"></div>
                                </td>
                            </tr>
                        </template>
                    </tbody>

                    <!-- Real Data Rows -->
                    <tbody x-show="!invoiceTableLoading" class="divide-y divide-[#F1F5F4]">
                        <template x-for="inv in paginatedInvoices" :key="inv.id">
                            <tr @click="openDetail(inv)" class="hover:bg-[#F8FBFA] transition cursor-pointer group">
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="text-[13px] font-semibold font-mono text-[#0284C7] group-hover:underline" x-text="'#' + inv.code"></span>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <img :src="inv.avatar" :alt="inv.name" class="w-8 h-8 rounded-lg object-cover shrink-0">
                                        <div>
                                            <p class="text-[13px] font-medium text-slate-800" x-text="inv.name"></p>
                                            <p class="text-[11px] text-slate-400" x-text="inv.service"></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <p class="text-[13px] font-bold font-mono text-slate-900" x-text="inv.grand_total_formatted"></p>
                                    <p class="text-[11px] mt-0.5"
                                       :class="inv.invoiceStatus === 'Cancelled' ? 'text-rose-500 font-medium' : (inv.remaining_balance <= 0 ? 'text-emerald-600 font-semibold' : 'text-amber-600 font-medium')"
                                       x-text="inv.invoiceStatus === 'Cancelled'
                                            ? (inv.dp_forfeited ? ('DP Hangus · ' + inv.amount_paid_formatted) : tInvoiceStatus('Cancelled'))
                                            : (inv.remaining_balance <= 0 ? 'Settled (Paid in Full)' : 'Remaining: ' + inv.remaining_formatted)"></p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap text-[13px] font-medium text-slate-700" x-text="inv.date_short"></td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <span :class="{
                                            'bg-[#E6F6EF] text-emerald-700': inv.invoiceStatus === 'Paid',
                                            'bg-[#FEF6E0] text-amber-600': inv.invoiceStatus === 'Sent',
                                            'bg-[#F1F5F9] text-slate-500': inv.invoiceStatus === 'Draft',
                                            'bg-[#FEECEB] text-rose-600': inv.invoiceStatus === 'Overdue' || inv.invoiceStatus === 'Cancelled'
                                          }"
                                          class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full"
                                              :class="{
                                                'bg-emerald-500': inv.invoiceStatus === 'Paid',
                                                'bg-amber-400': inv.invoiceStatus === 'Sent',
                                                'bg-slate-400': inv.invoiceStatus === 'Draft',
                                                'bg-rose-500': inv.invoiceStatus === 'Overdue' || inv.invoiceStatus === 'Cancelled'
                                              }"></span>
                                        <span x-text="tInvoiceStatus(inv.invoiceStatus)"></span>
                                    </span>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap text-right" @click.stop>
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                x-show="(inv.raw_status === 'confirmed' || inv.raw_status === 'completed') && (inv.remaining_balance || 0) > 0"
                                                @click="openPaymentModal(inv)"
                                                class="px-3 py-1.5 rounded-full bg-brand-600 hover:bg-brand-700 text-[11px] font-semibold text-white transition cursor-pointer">
                                            {{ __('admin.payment_modal.quick_pay_btn') }}
                                        </button>
                                        <a :href="inv.receipt_url" target="_blank"
                                           class="px-3 py-1.5 rounded-full border border-[#E5ECE9] bg-white hover:bg-[#F6F8F7] text-[11px] font-semibold text-slate-600 transition">
                                            PDF
                                        </a>
                                        <a :href="inv.whatsapp_url" target="_blank" rel="noopener noreferrer"
                                           title="Chat WhatsApp"
                                           aria-label="Chat WhatsApp"
                                           class="w-8 h-8 rounded-full bg-[#E6F6EF] hover:bg-[#D5F0E4] text-emerald-700 inline-flex items-center justify-center transition shrink-0">
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredInvoices.length === 0">
                            <td colspan="6" class="py-12 text-center text-xs text-slate-400">
                                No invoices match your search or filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer with Interactive Pagination for Invoices -->
            <div class="px-6 py-4 bg-[#FAFDFC] border-t border-[#EFF4F2] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500 font-medium">
                <div class="flex items-center gap-3">
                    <span x-show="filteredInvoices.length > 0">
                        Showing <strong class="text-slate-900 font-semibold" x-text="invoiceFrom"></strong>–<strong class="text-slate-900 font-semibold" x-text="invoiceTo"></strong> of <strong class="text-slate-900 font-semibold" x-text="filteredInvoices.length"></strong> invoices
                        <span x-show="filteredInvoices.length !== allBookings.length" class="text-slate-400 text-[11px]" x-text="'(' + allBookings.length + ' total)'"></span>
                    </span>
                    <span x-show="filteredInvoices.length === 0">
                        0 invoices
                    </span>

                    <div class="hidden sm:flex items-center gap-1.5 pl-3 border-l border-slate-200">
                        <span class="text-slate-400 text-[11px]">Per page:</span>
                        <select x-model.number="invoicePerPage"
                                class="bg-white border border-[#E2EAE7] rounded-lg px-2 py-1 text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-600 cursor-pointer">
                            <option :value="10">10</option>
                            <option :value="20">20</option>
                            <option :value="50">50</option>
                        </select>
                    </div>
                </div>

                <!-- Pagination Buttons for Invoices -->
                <div x-show="totalInvoicePages > 1" class="flex items-center gap-1">
                    <button type="button"
                            @click="if (invoicePage > 1) { invoicePage--; }"
                            :disabled="invoicePage <= 1"
                            :class="invoicePage <= 1 ? 'opacity-35 cursor-not-allowed text-slate-300' : 'text-slate-600 hover:bg-white hover:text-brand-700 hover:border-slate-300'"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[#E2EAE7] bg-white transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>

                    <template x-for="(p, idx) in invoicePaginationRange" :key="'ip-' + idx + '-' + p">
                        <div>
                            <template x-if="p === '...'">
                                <span class="inline-flex items-center justify-center w-8 h-8 text-xs text-slate-400 select-none">…</span>
                            </template>
                            <template x-if="p !== '...'">
                                <button type="button"
                                        @click="invoicePage = p"
                                        :class="invoicePage === p 
                                            ? 'bg-brand-600 text-white font-bold border-brand-600 shadow-2xs' 
                                            : 'bg-white text-slate-600 hover:bg-slate-50 border-[#E2EAE7] hover:border-slate-300'"
                                        class="inline-flex items-center justify-center min-w-[32px] h-8 px-2 rounded-lg border text-xs font-semibold transition cursor-pointer"
                                        x-text="p">
                                </button>
                            </template>
                        </div>
                    </template>

                    <button type="button"
                            @click="if (invoicePage < totalInvoicePages) { invoicePage++; }"
                            :disabled="invoicePage >= totalInvoicePages"
                            :class="invoicePage >= totalInvoicePages ? 'opacity-35 cursor-not-allowed text-slate-300' : 'text-slate-600 hover:bg-white hover:text-brand-700 hover:border-slate-300'"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[#E2EAE7] bg-white transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="md:hidden space-y-2.5">
            <template x-for="inv in paginatedInvoices" :key="inv.id">
                <div @click="openDetail(inv)" class="bg-white rounded-[20px] p-4 shadow-card border border-[#EDF2F0] space-y-2.5 cursor-pointer">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-xs font-bold font-mono text-[#0284C7]" x-text="'#' + inv.code"></span>
                            <span class="text-[11px] text-slate-400 truncate" x-text="inv.date_short"></span>
                        </div>
                        <span :class="{
                                'bg-[#E6F6EF] text-emerald-700': inv.invoiceStatus === 'Paid',
                                'bg-[#FEF6E0] text-amber-600': inv.invoiceStatus === 'Sent',
                                'bg-[#F1F5F9] text-slate-500': inv.invoiceStatus === 'Draft',
                                'bg-[#FEECEB] text-rose-600': inv.invoiceStatus === 'Overdue' || inv.invoiceStatus === 'Cancelled'
                              }"
                              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full"
                                  :class="{
                                    'bg-emerald-500': inv.invoiceStatus === 'Paid',
                                    'bg-amber-400': inv.invoiceStatus === 'Sent',
                                    'bg-slate-400': inv.invoiceStatus === 'Draft',
                                    'bg-rose-500': inv.invoiceStatus === 'Overdue' || inv.invoiceStatus === 'Cancelled'
                                  }"></span>
                            <span x-text="tInvoiceStatus(inv.invoiceStatus)"></span>
                        </span>
                    </div>

                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate" x-text="inv.name"></p>
                        <p class="text-xs text-slate-500 truncate mt-0.5" x-text="inv.service"></p>
                    </div>

                    <div class="pt-2.5 border-t border-[#EFF4F2] flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold font-mono text-slate-900 tabular-nums" x-text="inv.grand_total_formatted"></p>
                            <p class="text-[10px] mt-0.5"
                               :class="inv.invoiceStatus === 'Cancelled' ? 'text-rose-500 font-medium' : (inv.remaining_balance <= 0 ? 'text-emerald-600 font-semibold' : 'text-amber-600 font-medium')"
                               x-text="inv.invoiceStatus === 'Cancelled'
                                    ? (inv.dp_forfeited ? ('DP Hangus · ' + inv.amount_paid_formatted) : tInvoiceStatus('Cancelled'))
                                    : (inv.remaining_balance <= 0 ? 'Paid 100%' : 'Due: ' + inv.remaining_formatted)"></p>
                        </div>
                        <div class="inline-flex items-center gap-1.5 shrink-0" @click.stop>
                            <a :href="inv.receipt_url" target="_blank"
                               class="px-3 py-1.5 rounded-full border border-[#E5ECE9] bg-[#F8FAFA] hover:bg-[#EEF4F2] text-[11px] font-semibold text-slate-700 transition">
                                PDF
                            </a>
                            <a :href="inv.whatsapp_url" target="_blank" rel="noopener noreferrer"
                               title="Chat WhatsApp"
                               aria-label="Chat WhatsApp"
                               class="w-8 h-8 rounded-full bg-[#E6F6EF] hover:bg-[#D5F0E4] text-emerald-700 inline-flex items-center justify-center transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12.031 2C6.508 2 2.016 6.492 2.016 12.016c0 1.766.461 3.49 1.337 5.012L2 22l5.102-1.338a9.98 9.98 0 0 0 4.929 1.303h.004c5.522 0 10.015-4.492 10.015-10.016 0-2.675-1.042-5.19-2.933-7.081A9.95 9.95 0 0 0 12.031 2Zm5.851 14.198c-.248.698-1.448 1.336-2.014 1.42-.517.077-1.188.109-1.919-.122-.443-.141-1.012-.329-1.741-.644-3.063-1.324-5.063-4.417-5.216-4.621-.153-.204-1.244-1.656-1.244-3.159 0-1.503.786-2.242 1.066-2.548.279-.306.61-.383.813-.383.204 0 .407.002.585.011.188.009.44-.071.688.526.254.611.864 2.114.94 2.267.076.153.127.331.025.535-.102.204-.153.331-.305.509-.153.178-.321.398-.458.535-.153.153-.312.319-.134.625.178.306.791 1.306 1.699 2.116 1.167 1.041 2.151 1.364 2.456 1.517.306.153.484.127.662-.077.178-.204.764-.892.967-1.198.204-.306.407-.255.687-.153.28.102 1.782.841 2.088.994.306.153.509.229.585.357.076.127.076.739-.172 1.437Z"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Mobile Pagination for Invoices -->
            <div x-show="totalInvoicePages > 1" class="flex items-center justify-between p-3.5 bg-white rounded-2xl shadow-card border border-[#EDF2F0]">
                <button type="button"
                        @click="if (invoicePage > 1) { invoicePage--; }"
                        :disabled="invoicePage <= 1"
                        :class="invoicePage <= 1 ? 'opacity-35 cursor-not-allowed text-slate-400' : 'text-brand-700 font-bold active:scale-95'"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs transition cursor-pointer">
                    ← Prev
                </button>
                <span class="text-xs text-slate-500 font-medium">
                    Page <strong class="text-slate-900" x-text="invoicePage"></strong> of <strong class="text-slate-900" x-text="totalInvoicePages"></strong>
                </span>
                <button type="button"
                        @click="if (invoicePage < totalInvoicePages) { invoicePage++; }"
                        :disabled="invoicePage >= totalInvoicePages"
                        :class="invoicePage >= totalInvoicePages ? 'opacity-35 cursor-not-allowed text-slate-400' : 'text-brand-700 font-bold active:scale-95'"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs transition cursor-pointer">
                    Next →
                </button>
            </div>
        </div>
    </div>

