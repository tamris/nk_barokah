    <!-- ================================================================== -->
    <!-- MODAL: RECORD CREW WAGE (UPAH BORONGAN PER METER PER BOOKING)      -->
    <!-- ================================================================== -->
    <div x-show="crewWageModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
         @keydown.escape.window="crewWageModal.bookingDropdownOpen ? (crewWageModal.bookingDropdownOpen = false) : closeCrewWageModal()"
         x-cloak>
        <div class="relative bg-white rounded-t-[28px] sm:rounded-[28px] max-w-lg w-full max-h-[92dvh] flex flex-col overflow-hidden shadow-2xl border border-[#EDF2F0] transform transition-all"
             @click.away="if (!crewWageModal.wage_type_name.trim() && !crewWageModal.meters && !crewWageModal.notes.trim()) closeCrewWageModal()"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95 sm:translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95 sm:translate-y-2">

            <!-- Sticky Modal Header -->
            <div class="px-5 sm:px-6 py-4 border-b border-[#EFF4F2] flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-brand-50 border border-brand-100 text-brand-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-[15px] sm:text-base font-bold text-slate-900 tracking-tight truncate">{{ __('admin.crew_wages.form_title') }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ __('admin.crew_wages.internal_badge') }}</p>
                    </div>
                </div>
                <button type="button" @click="closeCrewWageModal()"
                        class="w-8 h-8 rounded-full bg-[#F4F7F6] hover:bg-[#EAEFEA] text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Form -->
            <form :action="crewWageModal.booking_id ? ('/admin/bookings/' + crewWageModal.booking_id + '/crew-wages') : '#'" method="POST"
                  @submit="if (!crewWageModal.booking_id || !crewWageModal.wage_type_name.trim() || crewWagePreviewMeters <= 0) { $event.preventDefault(); }"
                  class="flex flex-col flex-1 min-h-0">
                @csrf

                <!-- Scrollable Body -->
                <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-4">

                    <!-- Searchable Booking Selector (Custom Rounded Dropdown) -->
                    <div class="relative" @click.away="crewWageModal.bookingDropdownOpen = false">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            {{ __('admin.crew_wages.select_booking') }} <span class="text-rose-500">*</span>
                        </label>
                        <button type="button"
                                @click="crewWageModal.bookingDropdownOpen = !crewWageModal.bookingDropdownOpen"
                                :class="crewWageModal.bookingDropdownOpen ? 'border-brand-500 ring-2 ring-brand-500/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                class="w-full h-11 px-3.5 rounded-xl border text-left text-xs sm:text-sm flex items-center justify-between gap-2 transition cursor-pointer">
                            <div class="min-w-0 truncate">
                                <template x-if="crewWageModal.booking_id">
                                    <span class="font-semibold text-slate-900">
                                        <span class="font-mono text-[#0284C7]" x-text="'#' + crewWageModal.booking_code"></span>
                                        <span class="mx-1.5 text-slate-300">·</span>
                                        <span x-text="crewWageModal.booking_label"></span>
                                    </span>
                                </template>
                                <template x-if="!crewWageModal.booking_id">
                                    <span class="text-slate-400">{{ __('admin.crew_wages.select_booking_ph') }}</span>
                                </template>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                 :class="crewWageModal.bookingDropdownOpen ? 'rotate-180 text-brand-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="crewWageModal.bookingDropdownOpen" x-cloak
                             class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-[#EDF2F0] p-2 z-50 space-y-1.5">
                            <div class="relative px-1 pt-1">
                                <svg class="w-3.5 h-3.5 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <input type="text" x-model="crewWageModal.bookingSearch" @click.stop
                                       placeholder="{{ __('admin.crew_wages.search_booking_ph') }}"
                                       class="w-full pl-8 pr-3 py-2 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-brand-500 transition">
                            </div>

                            <div class="max-h-48 overflow-y-auto space-y-1 pr-0.5">
                                <template x-for="b in filteredEligibleWageBookings" :key="b.id">
                                    <button type="button" @click="selectWageBooking(b)"
                                            :class="String(crewWageModal.booking_id) === String(b.id) ? 'bg-brand-50 border-brand-200 text-brand-900' : 'bg-white hover:bg-[#F8FAFA] border-transparent text-slate-800'"
                                            class="w-full text-left p-2.5 rounded-xl border transition flex items-center justify-between gap-2 cursor-pointer">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold truncate">
                                                <span class="font-mono text-[#0284C7]" x-text="'#' + b.code"></span>
                                                <span class="mx-1 text-slate-300">·</span>
                                                <span x-text="b.name"></span>
                                            </p>
                                            <p class="text-[10px] text-slate-400 truncate mt-0.5" x-text="b.service + ' · ' + b.date_short"></p>
                                        </div>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[#F4F7F6] text-slate-600 shrink-0" x-text="tStatus(b.bookingStatus)"></span>
                                    </button>
                                </template>
                                <template x-if="filteredEligibleWageBookings.length === 0">
                                    <p class="py-4 text-center text-xs text-slate-400">{{ __('admin.crew_wages.no_bookings_match') }}</p>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Tent / Wage Type + Unit (Always Side-by-Side) -->
                    <div class="grid grid-cols-12 gap-2.5">
                        <div class="col-span-8 sm:col-span-9">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                {{ __('admin.crew_wages.select_type') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="wage_type_name" x-model="crewWageModal.wage_type_name" required maxlength="100"
                                   placeholder="{{ __('admin.crew_wages.custom_type_ph') }}"
                                   class="w-full h-11 px-3.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-medium focus:outline-none focus:border-brand-500 focus:bg-white transition">
                        </div>
                        <div class="col-span-4 sm:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.crew_wages.unit_label') }}</label>
                            <input type="text" name="unit" x-model="crewWageModal.unit" maxlength="30"
                                   placeholder="m²"
                                   class="w-full h-11 px-3 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-medium text-center focus:outline-none focus:border-brand-500 focus:bg-white transition">
                        </div>
                    </div>

                    <!-- Calculation Card: Optional P × L Helper + Total & Rate -->
                    <div class="p-3.5 rounded-2xl bg-[#F8FAFA] border border-[#E7EEEC] space-y-3">
                        <!-- Row 1: Length × Width Quick Area Calculator -->
                        <div class="grid grid-cols-[1fr_auto_1fr] items-end gap-2">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">{{ __('admin.crew_wages.length_label') }}</label>
                                <input type="number" step="0.1" min="0" inputmode="decimal" name="length_m" x-model="crewWageModal.length_m"
                                       @input="recalcWageModalArea()"
                                       placeholder="6"
                                       class="w-full h-10 px-3 rounded-xl border border-[#E5ECE9] bg-white text-xs sm:text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-500 transition">
                            </div>
                            <span class="h-10 flex items-center justify-center text-slate-400 font-bold text-sm select-none px-0.5">×</span>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 mb-1">{{ __('admin.crew_wages.width_label') }}</label>
                                <input type="number" step="0.1" min="0" inputmode="decimal" name="width_m" x-model="crewWageModal.width_m"
                                       @input="recalcWageModalArea()"
                                       placeholder="8"
                                       class="w-full h-10 px-3 rounded-xl border border-[#E5ECE9] bg-white text-xs sm:text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-500 transition">
                            </div>
                        </div>

                        <div class="border-t border-[#E7EEEC]"></div>

                        <!-- Row 2: Total Meters & Rate / Meter -->
                        <div class="grid grid-cols-12 gap-2.5">
                            <div class="col-span-5">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5 truncate">
                                    {{ __('admin.crew_wages.meters_label') }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.1" min="0.1" inputmode="decimal" required name="meters" x-model="crewWageModal.meters"
                                           placeholder="48"
                                           class="w-full h-10 pl-3 pr-9 rounded-xl border border-[#E5ECE9] bg-white text-xs sm:text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-brand-500 transition">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400 select-none pointer-events-none"
                                          x-text="crewWageModal.unit || 'm²'"></span>
                                </div>
                            </div>
                            <div class="col-span-7">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5 truncate">
                                    {{ __('admin.crew_wages.rate_label') }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 select-none pointer-events-none">Rp</span>
                                    <input type="text" inputmode="numeric" :value="crewWageModal.display_rate" @input="formatCrewWageRateInput($event)" required
                                           placeholder="15.000"
                                           class="w-full h-10 pl-9 pr-3 rounded-xl border border-[#E5ECE9] bg-white text-xs sm:text-sm font-mono font-bold text-slate-900 tabular-nums focus:outline-none focus:border-brand-500 transition">
                                    <input type="hidden" name="rate_per_meter" :value="crewWageModal.rate_per_meter">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Optional Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.crew_wages.notes_label') }}</label>
                        <input type="text" name="notes" x-model="crewWageModal.notes" maxlength="255"
                               placeholder="{{ __('admin.crew_wages.notes_ph') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm focus:outline-none focus:border-brand-500 focus:bg-white transition">
                    </div>

                    <!-- Live Subtotal Preview (Clean Single-Line Currency) -->
                    <div class="px-4 py-3 rounded-2xl bg-[#F8FAFA] border border-[#E7EEEC] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-600">{{ __('admin.crew_wages.subtotal_preview') }}</p>
                            <p class="font-mono text-[11px] text-slate-400 mt-0.5 truncate"
                               x-show="crewWagePreviewMeters > 0"
                               x-text="crewWagePreviewMeters + ' ' + (crewWageModal.unit || 'm²') + ' × Rp ' + new Intl.NumberFormat('id-ID').format(crewWageModal.rate_per_meter || 0)"></p>
                        </div>
                        <span class="font-mono font-extrabold text-brand-700 text-base sm:text-lg whitespace-nowrap shrink-0 tabular-nums"
                              x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(crewWagePreviewSubtotal)"></span>
                    </div>
                </div>

                <!-- Sticky Footer -->
                <div class="px-5 sm:px-6 py-3.5 border-t border-[#EFF4F2] grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5 shrink-0">
                    <button type="button" @click="closeCrewWageModal()"
                            class="h-10 px-5 rounded-full border border-[#DCE5E2] text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer flex items-center justify-center">
                        {{ __('admin.detail.cancel') }}
                    </button>
                    <button type="submit"
                            :disabled="!crewWageModal.booking_id || !crewWageModal.wage_type_name.trim() || crewWagePreviewMeters <= 0"
                            class="h-10 px-6 rounded-full bg-brand-600 hover:bg-brand-700 disabled:opacity-50 text-white font-bold text-xs transition shadow-pill active:scale-95 cursor-pointer flex items-center justify-center whitespace-nowrap">
                        {{ __('admin.crew_wages.submit_btn') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
