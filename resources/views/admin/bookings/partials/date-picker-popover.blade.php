    <!-- ================================================================== -->
    <!-- SINGLETON CUSTOM DATE PICKER POPOVER (NK BAROKAH DESIGN SYSTEM)    -->
    <!-- ================================================================== -->
    <div x-show="datePicker.open"
         x-cloak
         data-nk-datepicker="1"
         @keydown.escape.window.stop="if (datePicker.open) closeDatePicker(true)"
         @resize.window="if (datePicker.open) positionDatePicker()"
         class="fixed inset-0 z-[75]"
         :class="datePicker.mobileCentered ? 'bg-slate-950/25 backdrop-blur-[1px]' : 'bg-transparent'"
         @click.stop="closeDatePicker(false)">

        <div data-nk-datepicker="1"
             role="dialog"
             :aria-label="locale === 'id' ? 'Pilih Tanggal' : 'Select Date'"
             @click.stop
             x-show="datePicker.open"
             x-transition:enter="transition ease-out duration-150 transform"
             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100 transform"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-1"
             :style="`top: ${datePicker.top}px; left: ${datePicker.left}px; width: ${datePicker.width}px;`"
             class="fixed z-[80] bg-white rounded-[24px] shadow-2xl border border-[#E5ECE9] p-4 select-none">

            <!-- Header: Prev | Month & Year Switcher | Next -->
            <div class="flex items-center justify-between gap-1.5 pb-3 border-b border-[#EFF4F2]">
                <button type="button"
                        @click="datePickerPrev()"
                        :aria-label="locale === 'id' ? 'Sebelumnya' : 'Previous'"
                        class="w-8 h-8 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] hover:bg-[#EFF4F2] hover:border-brand-200 text-slate-600 hover:text-brand-700 flex items-center justify-center transition active:scale-95 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                <div class="flex items-center justify-center gap-1 min-w-0">
                    <button type="button"
                            @click="datePicker.view = datePicker.view === 'months' ? 'days' : 'months'"
                            :class="datePicker.view === 'months' ? 'bg-brand-600 text-white shadow-xs' : 'bg-[#F8FAFA] hover:bg-brand-50 text-slate-800 hover:text-brand-700 border border-[#E5ECE9]'"
                            class="px-2.5 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer truncate focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <span class="truncate" x-text="monthNames[(datePicker.viewMonth || 1) - 1]"></span>
                        <svg class="w-3 h-3 opacity-70 shrink-0 transition-transform duration-150"
                             :class="datePicker.view === 'months' ? 'rotate-180' : ''"
                             aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <button type="button"
                            @click="datePickerToggleYears()"
                            :class="datePicker.view === 'years' ? 'bg-brand-600 text-white shadow-xs' : 'bg-[#F8FAFA] hover:bg-brand-50 text-slate-800 hover:text-brand-700 border border-[#E5ECE9]'"
                            class="px-2.5 py-1.5 rounded-xl text-xs font-bold tabular-nums transition flex items-center gap-1 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <span x-text="datePicker.view === 'years' ? `${datePicker.yearPageStart}–${datePicker.yearPageStart + 11}` : datePicker.viewYear"></span>
                        <svg class="w-3 h-3 opacity-70 shrink-0 transition-transform duration-150"
                             :class="datePicker.view === 'years' ? 'rotate-180' : ''"
                             aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>

                <button type="button"
                        @click="datePickerNext()"
                        :aria-label="locale === 'id' ? 'Berikutnya' : 'Next'"
                        class="w-8 h-8 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] hover:bg-[#EFF4F2] hover:border-brand-200 text-slate-600 hover:text-brand-700 flex items-center justify-center transition active:scale-95 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

            <!-- VIEW 1: DAYS GRID -->
            <div x-show="datePicker.view === 'days'" class="pt-3">
                <!-- Weekday labels -->
                <div class="grid grid-cols-7 mb-1.5 text-center">
                    <template x-for="(dow, idx) in dayNamesShort" :key="idx">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 py-1" x-text="dow"></span>
                    </template>
                </div>

                <!-- 42-cell Calendar Grid -->
                <div class="grid grid-cols-7 gap-y-1 text-center">
                    <template x-for="cell in datePickerDays" :key="cell.iso">
                        <div class="relative flex items-center justify-center h-9">
                            <!-- Range Background Strip -->
                            <template x-if="cell.isInRange">
                                <div class="absolute inset-y-0.5 inset-x-0 bg-brand-50"></div>
                            </template>
                            <template x-if="cell.isRangeStart && cell.hasRangeSpan">
                                <div class="absolute inset-y-0.5 right-0 left-1/2 bg-brand-50"></div>
                            </template>
                            <template x-if="cell.isRangeEnd && cell.hasRangeSpan">
                                <div class="absolute inset-y-0.5 left-0 right-1/2 bg-brand-50"></div>
                            </template>

                            <button type="button"
                                    :disabled="cell.isDisabled"
                                    @click="selectDatePickerDay(cell.iso)"
                                    :aria-pressed="cell.isSelected ? 'true' : 'false'"
                                    :aria-current="cell.isToday ? 'date' : false"
                                    class="relative z-10 w-8 h-8 rounded-xl text-xs tabular-nums flex flex-col items-center justify-center transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                    :class="{
                                        'bg-brand-600 text-white font-bold shadow-sm shadow-brand-600/25': cell.isSelected,
                                        'bg-brand-100 text-brand-800 font-bold border border-brand-300/80': !cell.isSelected && (cell.isRangeStart || cell.isRangeEnd),
                                        'text-brand-900 font-semibold hover:bg-brand-100/80 cursor-pointer': !cell.isSelected && !cell.isRangeStart && !cell.isRangeEnd && cell.isInRange && !cell.isDisabled,
                                        'ring-1 ring-brand-500/70 bg-brand-50/40 text-brand-700 font-bold hover:bg-brand-100/70 cursor-pointer': !cell.isSelected && !cell.isRangeStart && !cell.isRangeEnd && !cell.isInRange && cell.isToday && !cell.isDisabled,
                                        'text-slate-700 font-medium hover:bg-[#F4F7F6] hover:text-brand-700 cursor-pointer': !cell.isSelected && !cell.isRangeStart && !cell.isRangeEnd && !cell.isInRange && !cell.isToday && cell.isCurrentMonth && !cell.isDisabled,
                                        'text-slate-300 font-normal hover:bg-[#F4F7F6] hover:text-slate-500 cursor-pointer': !cell.isSelected && !cell.isRangeStart && !cell.isRangeEnd && !cell.isInRange && !cell.isToday && !cell.isCurrentMonth && !cell.isDisabled,
                                        'opacity-25 cursor-not-allowed text-slate-400': cell.isDisabled
                                    }">
                                <span class="leading-none" x-text="cell.day"></span>
                                <span x-show="cell.hasBooking"
                                      class="w-1 h-1 rounded-full mt-0.5"
                                      :class="cell.isSelected ? 'bg-amber-300' : 'bg-amber-500'"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <!-- VIEW 2: MONTHS GRID (FAST HISTORICAL NAVIGATION) -->
            <div x-show="datePicker.view === 'months'" class="pt-3 grid grid-cols-3 gap-2">
                <template x-for="(mName, idx) in monthShort" :key="idx">
                    <button type="button"
                            @click="datePicker.viewMonth = idx + 1; datePicker.view = 'days'"
                            :class="datePicker.viewMonth === (idx + 1) ? 'bg-brand-600 text-white font-bold shadow-sm' : 'bg-[#F8FAFA] hover:bg-brand-50 text-slate-700 hover:text-brand-700 font-semibold border border-[#E8EFED]'"
                            class="py-2.5 px-2 rounded-xl text-xs transition cursor-pointer active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            x-text="mName"></button>
                </template>
            </div>

            <!-- VIEW 3: YEARS GRID (JUMP TO ANY PAST / FUTURE YEAR IN 1 CLICK) -->
            <div x-show="datePicker.view === 'years'" class="pt-3 grid grid-cols-3 gap-2">
                <template x-for="yr in datePickerYearGrid" :key="yr">
                    <button type="button"
                            @click="datePicker.viewYear = yr; datePicker.view = 'months'"
                            :class="datePicker.viewYear === yr ? 'bg-brand-600 text-white font-bold shadow-sm' : (yr === currentRealYear ? 'bg-brand-50/70 text-brand-700 font-bold border border-brand-200 hover:bg-brand-100' : 'bg-[#F8FAFA] hover:bg-brand-50 text-slate-700 hover:text-brand-700 font-semibold border border-[#E8EFED]')"
                            class="py-2.5 px-2 rounded-xl text-xs tabular-nums transition cursor-pointer active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            x-text="yr"></button>
                </template>
            </div>

            <!-- Footer Actions -->
            <div class="pt-3 mt-3 border-t border-[#EFF4F2] flex items-center justify-between gap-2">
                <button type="button"
                        @click="selectDatePickerToday()"
                        :disabled="datePickerTodayDisabled"
                        class="px-3 py-1.5 rounded-full bg-brand-50 hover:bg-brand-100 disabled:opacity-40 disabled:cursor-not-allowed text-brand-700 text-[11px] font-bold transition cursor-pointer active:scale-95">
                    <span x-text="locale === 'id' ? 'Hari Ini' : 'Today'"></span>
                </button>

                <div class="flex items-center gap-2">
                    <span x-show="datePicker.showBookings && !(datePicker.nullable && datePicker.value)"
                          class="inline-flex items-center gap-1.5 text-[10px] font-medium text-slate-400">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span x-text="locale === 'id' ? 'Ada acara' : 'Booked'"></span>
                    </span>

                    <button type="button"
                            x-show="datePicker.nullable && datePicker.value"
                            @click="clearDatePicker()"
                            class="px-2.5 py-1.5 rounded-full text-rose-600 hover:bg-rose-50 text-[11px] font-semibold transition cursor-pointer">
                        <span x-text="locale === 'id' ? 'Hapus' : 'Clear'"></span>
                    </button>

                    <button type="button"
                            @click="closeDatePicker(true)"
                            class="px-3 py-1.5 rounded-full bg-[#F4F7F6] hover:bg-[#E8EFED] text-slate-600 text-[11px] font-semibold transition cursor-pointer">
                        <span x-text="locale === 'id' ? 'Tutup' : 'Close'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
