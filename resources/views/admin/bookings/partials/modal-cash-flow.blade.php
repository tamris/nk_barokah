    <!-- ================================================================== -->
    <!-- MODAL: RECORD MANUAL CASH FLOW ENTRY (OPERATIONAL IN / OUT)        -->
    <!-- ================================================================== -->
    <div x-show="cashFlowModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
         @keydown.escape.window="datePicker.open ? closeDatePicker(true) : (cashFlowModal.categoryDropdownOpen ? (cashFlowModal.categoryDropdownOpen = false) : (cashFlowModal.bookingDropdownOpen ? (cashFlowModal.bookingDropdownOpen = false) : closeCashFlowModal()))"
         x-cloak>
        <div class="relative bg-white rounded-t-[28px] sm:rounded-[28px] max-w-lg w-full max-h-[92dvh] flex flex-col overflow-hidden shadow-2xl border border-[#EDF2F0] transform transition-all"
             @click.away="if (!isDatePickerBlockingBackdrop() && !cashFlowModal.description.trim() && cashFlowModal.amount <= 0 && !cashFlowModal.notes.trim()) closeCashFlowModal()"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95 sm:translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95 sm:translate-y-2">

            <!-- Sticky Header -->
            <div class="px-5 sm:px-6 py-4 border-b border-[#EFF4F2] flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border transition"
                         :class="cashFlowModal.type === 'income' ? 'bg-[#E6F6EF] border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-600'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  :d="cashFlowModal.type === 'income' ? 'M7 11l5-5m0 0l5 5m-5-5v12' : 'M17 13l-5 5m0 0l-5-5m5 5V6'"/>
                        </svg>
                    </div>
                    <h3 class="text-[15px] sm:text-base font-bold text-slate-900 tracking-tight truncate">{{ __('admin.cash_flow.modal_title') }}</h3>
                </div>
                <button type="button" @click="closeCashFlowModal()"
                        class="w-8 h-8 rounded-full bg-[#F4F7F6] hover:bg-[#EAEFEA] text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Form -->
            <form action="{{ route('admin.cash_flow.store') }}" method="POST"
                  @submit="if (!cashFlowModal.category.trim() || !cashFlowModal.description.trim() || cashFlowModal.amount <= 0) { $event.preventDefault(); }"
                  class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="type" :value="cashFlowModal.type">
                <input type="hidden" name="payment_method" :value="cashFlowModal.payment_method">
                <input type="hidden" name="booking_id" :value="cashFlowModal.booking_id || ''">

                <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-4">

                    <!-- Type Toggle: Cash Out vs Cash In -->
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-[#F4F7F6] border border-[#EDF2F0]">
                        <button type="button"
                                @click="setCashFlowModalType('expense')"
                                :class="cashFlowModal.type === 'expense' ? 'bg-rose-600 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                class="h-9 rounded-xl text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                            <span>↓</span>
                            <span>{{ __('admin.cash_flow.type_expense') }}</span>
                        </button>
                        <button type="button"
                                @click="setCashFlowModalType('income')"
                                :class="cashFlowModal.type === 'income' ? 'bg-emerald-600 text-white shadow-sm font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                class="h-9 rounded-xl text-xs transition cursor-pointer flex items-center justify-center gap-1.5">
                            <span>↑</span>
                            <span>{{ __('admin.cash_flow.type_income') }}</span>
                        </button>
                    </div>

                    <!-- Date + Amount Side-by-Side -->
                    <div class="grid grid-cols-12 gap-2.5">
                        <div class="col-span-5">
                            <label for="cf-tx-date-btn" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                {{ __('admin.cash_flow.field_date') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="hidden" name="transaction_date" :value="cashFlowModal.transaction_date" required>
                            <button id="cf-tx-date-btn" type="button"
                                    @click="openDatePicker($el, {
                                        id: 'cf-transaction-date',
                                        value: cashFlowModal.transaction_date,
                                        onSelect: (iso) => { cashFlowModal.transaction_date = iso; }
                                    })"
                                    aria-haspopup="dialog"
                                    :aria-expanded="datePicker.open && datePicker.id === 'cf-transaction-date' ? 'true' : 'false'"
                                    :class="datePicker.open && datePicker.id === 'cf-transaction-date' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                    class="w-full h-11 px-3 rounded-xl border text-xs font-semibold text-slate-900 flex items-center justify-between gap-1.5 transition cursor-pointer text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                <span class="inline-flex items-center gap-1.5 min-w-0">
                                    <svg class="w-3.5 h-3.5 text-brand-600 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span class="truncate tabular-nums" x-text="formatPickerDate(cashFlowModal.transaction_date, '', true)"></span>
                                </span>
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200"
                                     :class="datePicker.open && datePicker.id === 'cf-transaction-date' ? 'rotate-180 text-brand-600' : ''"
                                     aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </div>
                        <div class="col-span-7">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                {{ __('admin.cash_flow.field_amount') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 select-none pointer-events-none">Rp</span>
                                <input type="text" inputmode="numeric" :value="cashFlowModal.display_amount" @input="formatCashFlowAmountInput($event)" required
                                       placeholder="250.000"
                                       class="w-full h-11 pl-10 pr-3.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-sm font-mono font-bold text-slate-900 tabular-nums focus:outline-none focus:border-brand-500 focus:bg-white transition">
                                <input type="hidden" name="amount" :value="cashFlowModal.amount">
                            </div>
                        </div>
                    </div>

                    <!-- Category Custom Dropdown (+ Optional Custom Input) -->
                    <div class="relative" @click.away="cashFlowModal.categoryDropdownOpen = false">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            {{ __('admin.cash_flow.field_category') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="category" :value="cashFlowModal.category" :disabled="cashFlowModal.isCustomCategory">

                        <button type="button"
                                @click="cashFlowModal.categoryDropdownOpen = !cashFlowModal.categoryDropdownOpen"
                                :class="cashFlowModal.categoryDropdownOpen ? 'border-brand-500 ring-2 ring-brand-500/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                class="w-full h-11 px-3.5 rounded-xl border text-left text-xs sm:text-sm flex items-center justify-between gap-2 transition cursor-pointer">
                            <span class="truncate"
                                  :class="(cashFlowModal.category || cashFlowModal.isCustomCategory) ? 'font-semibold text-slate-900' : 'text-slate-400'"
                                  x-text="cashFlowModal.isCustomCategory
                                    ? (cashFlowModal.category || '{{ __('admin.cash_flow.category_custom_opt') }}')
                                    : (cashFlowModal.category || '{{ __('admin.cash_flow.field_category_select') }}')"></span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                 :class="cashFlowModal.categoryDropdownOpen ? 'rotate-180 text-brand-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="cashFlowModal.categoryDropdownOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] p-1.5 z-50 max-h-56 overflow-y-auto space-y-0.5">
                            <template x-for="cat in cashFlowCategoryPresets" :key="cat">
                                <button type="button" @click="selectCashFlowCategory(cat)"
                                        :class="!cashFlowModal.isCustomCategory && cashFlowModal.category === cat ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                        class="w-full text-left px-3.5 py-2.5 rounded-xl text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                    <span class="truncate" x-text="cat"></span>
                                    <span x-show="!cashFlowModal.isCustomCategory && cashFlowModal.category === cat" class="text-brand-600 font-bold shrink-0">✓</span>
                                </button>
                            </template>

                            <div class="my-1 border-t border-[#EFF4F2]"></div>

                            <button type="button" @click="selectCustomCashFlowCategory(); $nextTick(() => $refs.customCategoryInput?.focus())"
                                    :class="cashFlowModal.isCustomCategory ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-brand-700 hover:bg-[#F6F8F7] font-semibold'"
                                    class="w-full text-left px-3.5 py-2.5 rounded-xl text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                <span>+ {{ __('admin.cash_flow.category_custom_opt') }}</span>
                                <span x-show="cashFlowModal.isCustomCategory" class="text-brand-600 font-bold shrink-0">✓</span>
                            </button>
                        </div>

                        <!-- Custom Category Text Input (Only Shown When Custom Selected) -->
                        <div x-show="cashFlowModal.isCustomCategory" x-cloak class="mt-2">
                            <input type="text" x-ref="customCategoryInput"
                                   name="category" :disabled="!cashFlowModal.isCustomCategory"
                                   x-model="cashFlowModal.category" :required="cashFlowModal.isCustomCategory" maxlength="80"
                                   placeholder="{{ __('admin.cash_flow.field_category_ph') }}"
                                   class="w-full h-10 px-3.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-xs sm:text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            {{ __('admin.cash_flow.field_desc') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="description" x-model="cashFlowModal.description" required maxlength="255"
                               placeholder="{{ __('admin.cash_flow.field_desc_ph') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-xs sm:text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                    </div>

                    <!-- Payment Method Pills -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.cash_flow.field_method') }}</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="cashFlowModal.payment_method = 'transfer'"
                                    :class="cashFlowModal.payment_method === 'transfer' ? 'bg-brand-50 border-brand-500 text-brand-700 font-bold' : 'bg-[#F8FAFA] border-[#E5ECE9] text-slate-600 font-medium'"
                                    class="h-10 rounded-xl border text-xs transition cursor-pointer">Transfer</button>
                            <button type="button" @click="cashFlowModal.payment_method = 'cash'"
                                    :class="cashFlowModal.payment_method === 'cash' ? 'bg-brand-50 border-brand-500 text-brand-700 font-bold' : 'bg-[#F8FAFA] border-[#E5ECE9] text-slate-600 font-medium'"
                                    class="h-10 rounded-xl border text-xs transition cursor-pointer">{{ __('admin.cash_flow.method_cash') }}</button>
                            <button type="button" @click="cashFlowModal.payment_method = 'qris'"
                                    :class="cashFlowModal.payment_method === 'qris' ? 'bg-brand-50 border-brand-500 text-brand-700 font-bold' : 'bg-[#F8FAFA] border-[#E5ECE9] text-slate-600 font-medium'"
                                    class="h-10 rounded-xl border text-xs transition cursor-pointer">QRIS</button>
                        </div>
                    </div>

                    <!-- Optional Linked Booking -->
                    <div class="relative" @click.away="cashFlowModal.bookingDropdownOpen = false">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.cash_flow.field_booking') }}</label>
                        <button type="button"
                                @click="cashFlowModal.bookingDropdownOpen = !cashFlowModal.bookingDropdownOpen"
                                class="w-full h-11 px-3.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300 text-left text-xs sm:text-sm flex items-center justify-between gap-2 transition cursor-pointer">
                            <div class="min-w-0 truncate">
                                <template x-if="cashFlowModal.booking_id">
                                    <span class="font-semibold text-slate-900">
                                        <span class="font-mono text-[#0284C7]" x-text="'#' + cashFlowModal.booking_code"></span>
                                        <span class="mx-1.5 text-slate-300">·</span>
                                        <span x-text="cashFlowModal.booking_label"></span>
                                    </span>
                                </template>
                                <template x-if="!cashFlowModal.booking_id">
                                    <span class="text-slate-400">{{ __('admin.cash_flow.field_booking_ph') }}</span>
                                </template>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span x-show="cashFlowModal.booking_id"
                                      @click.stop="cashFlowModal.booking_id = ''; cashFlowModal.booking_code = ''; cashFlowModal.booking_label = ''"
                                      class="text-xs text-slate-400 hover:text-rose-500 px-1 cursor-pointer">×</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </button>

                        <div x-show="cashFlowModal.bookingDropdownOpen" x-cloak
                             class="absolute left-0 right-0 bottom-full mb-1.5 bg-white rounded-2xl shadow-xl border border-[#EDF2F0] p-2 z-50 space-y-1.5">
                            <input type="text" x-model="cashFlowModal.bookingSearch" @click.stop
                                   placeholder="{{ __('admin.crew_wages.search_booking_ph') }}"
                                   class="w-full px-3 py-2 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-500">
                            <div class="max-h-40 overflow-y-auto space-y-1">
                                <template x-for="b in filteredCashFlowBookings" :key="'cf-b-' + b.id">
                                    <button type="button" @click="selectCashFlowBooking(b)"
                                            class="w-full text-left p-2 rounded-xl hover:bg-[#F8FAFA] text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                        <span class="truncate font-semibold text-slate-800">
                                            <span class="font-mono text-[#0284C7]" x-text="'#' + b.code"></span> · <span x-text="b.name"></span>
                                        </span>
                                        <span class="text-[10px] text-slate-400 shrink-0" x-text="b.date_short"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Optional Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.cash_flow.field_notes') }}</label>
                        <input type="text" name="notes" x-model="cashFlowModal.notes" maxlength="500"
                               placeholder="{{ __('admin.cash_flow.field_notes_ph') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                    </div>
                </div>

                <!-- Sticky Footer -->
                <div class="px-5 sm:px-6 py-3.5 border-t border-[#EFF4F2] grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5 shrink-0">
                    <button type="button" @click="closeCashFlowModal()"
                            class="h-10 px-5 rounded-full border border-[#DCE5E2] text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer flex items-center justify-center">
                        {{ __('admin.detail.cancel') }}
                    </button>
                    <button type="submit"
                            :disabled="!cashFlowModal.category.trim() || !cashFlowModal.description.trim() || cashFlowModal.amount <= 0"
                            :class="cashFlowModal.type === 'income' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-brand-600 hover:bg-brand-700'"
                            class="h-10 px-6 rounded-full disabled:opacity-50 text-white font-bold text-xs transition shadow-pill active:scale-95 cursor-pointer flex items-center justify-center whitespace-nowrap">
                        {{ __('admin.cash_flow.submit_btn') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
