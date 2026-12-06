    <!-- ================================================================== -->
    <!-- MODAL: ADD MANUAL BOOKING (OWNER-ONLY — WA / WALK-IN ORDERS)       -->
    <!-- ================================================================== -->
    <div x-show="manualBookingModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-start sm:items-center justify-center p-3 sm:p-4"
         @keydown.escape.window="if (manualBookingModal.submitting) return; datePicker.open ? closeDatePicker(true) : (manualBookingModal.openMenu ? (manualBookingModal.openMenu = null) : closeManualBookingModal())"
         @pageshow.window="manualBookingModal.submitting = false"
         x-cloak>

        <div class="relative bg-white rounded-[28px] max-w-3xl w-full shadow-2xl border border-[#EDF2F0] my-4 flex flex-col max-h-[92vh] overflow-hidden"
             @click.away="handleManualBackdropClick()"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">

            <!-- Sticky Modal Header -->
            <div class="px-5 sm:px-7 py-4 border-b border-[#EFF4F2] flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-brand-50 border border-brand-100 text-brand-700 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">{{ __('admin.manual_booking.title') }}</h3>
                </div>
                <button type="button" @click="closeManualBookingModal()"
                        :disabled="manualBookingModal.submitting"
                        class="w-8 h-8 rounded-full bg-[#F4F7F6] hover:bg-[#EAEFEA] disabled:opacity-40 disabled:cursor-not-allowed text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Scrollable Form Body -->
            <form :action="manualBookingModal.action" method="POST" enctype="multipart/form-data"
                  @submit="validateManualBookingSubmit($event)"
                  class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="submission_token" :value="manualBookingModal.submission_token">

                <div class="flex-1 overflow-y-auto px-5 sm:px-7 py-5 space-y-6">

                    <!-- Inline Form Error -->
                    <div x-show="manualBookingModal.formError" x-cloak
                         class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span x-text="manualBookingModal.formError"></span>
                    </div>

                    <!-- SECTION 1: CLIENT & EVENT TYPE -->
                    <div class="space-y-3.5">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-brand-700">{{ __('admin.manual_booking.section_client') }}</h4>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <!-- Custom Dropdown: Event Type -->
                            <div class="relative" @click.away="if (manualBookingModal.openMenu === 'event_type') manualBookingModal.openMenu = null">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.event_type') }} <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="event_type" :value="manualBookingModal.event_type">
                                <button type="button" @click="toggleManualMenu('event_type')"
                                        :class="manualBookingModal.openMenu === 'event_type' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition cursor-pointer text-left">
                                    <span class="truncate"
                                          :class="manualBookingModal.event_type ? 'text-slate-800' : 'text-slate-400'"
                                          x-text="{
                                        pernikahan: '{{ __('admin.manual_booking.type_pernikahan') }}',
                                        lamaran: '{{ __('admin.manual_booking.type_lamaran') }}',
                                        khitanan: '{{ __('admin.manual_booking.type_khitanan') }}',
                                        tasyakuran: '{{ __('admin.manual_booking.type_tasyakuran') }}',
                                        instansi: '{{ __('admin.manual_booking.type_instansi') }}',
                                        sewa_alat: '{{ __('admin.manual_booking.type_sewa_alat') }}'
                                    }[manualBookingModal.event_type] || '{{ __('admin.manual_booking.event_type_ph') }}'"></span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                         :class="manualBookingModal.openMenu === 'event_type' ? 'rotate-180 text-brand-600' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="manualBookingModal.openMenu === 'event_type'" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-50">
                                    @php
                                        $manualEventTypes = [
                                            'pernikahan' => __('admin.manual_booking.type_pernikahan'),
                                            'lamaran'    => __('admin.manual_booking.type_lamaran'),
                                            'khitanan'   => __('admin.manual_booking.type_khitanan'),
                                            'tasyakuran' => __('admin.manual_booking.type_tasyakuran'),
                                            'instansi'   => __('admin.manual_booking.type_instansi'),
                                            'sewa_alat'  => __('admin.manual_booking.type_sewa_alat'),
                                        ];
                                    @endphp
                                    @foreach($manualEventTypes as $val => $lbl)
                                        <button type="button"
                                                @click="manualBookingModal.event_type = '{{ $val }}'; onManualEventTypeChange(); manualBookingModal.openMenu = null"
                                                :class="manualBookingModal.event_type === '{{ $val }}' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                                class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                            <span class="truncate">{{ $lbl }}</span>
                                            <span x-show="manualBookingModal.event_type === '{{ $val }}'" class="text-brand-600 font-bold shrink-0">✓</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.job_source') }}</label>
                                <input type="text" name="job_source" x-model="manualBookingModal.job_source"
                                       placeholder="{{ __('admin.manual_booking.job_source_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.customer_name') }} <span class="text-rose-500">*</span></label>
                                <input type="text" name="customer_name" x-model="manualBookingModal.customer_name" required
                                       placeholder="{{ __('admin.manual_booking.customer_name_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 uppercase focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.customer_phone') }} <span class="text-rose-500">*</span></label>
                                <input type="tel" inputmode="numeric" name="customer_phone"
                                       :value="manualBookingModal.customer_phone"
                                       @input="handleManualPhoneInput($event)"
                                       required maxlength="20"
                                       placeholder="0812-3456-7890"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm font-mono text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.customer_email') }}</label>
                                <input type="email" name="customer_email" x-model="manualBookingModal.customer_email" maxlength="100"
                                       placeholder="{{ __('admin.manual_booking.customer_email_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>

                            <div x-show="manualBookingModal.event_type === 'khitanan'" x-cloak class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.child_name') }}</label>
                                <input type="text" name="child_name" x-model="manualBookingModal.child_name"
                                       placeholder="{{ __('admin.manual_booking.child_name_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: SCHEDULE & LOCATION -->
                    <div class="space-y-3.5 pt-4 border-t border-[#EFF4F2]">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-[11px] font-bold uppercase tracking-wider text-brand-700">{{ __('admin.manual_booking.section_schedule') }}</h4>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#F4F7F6] text-slate-600 text-[11px] font-semibold">
                                {{ __('admin.manual_booking.duration_label') }}: <strong x-text="manualDurationDays"></strong> {{ __('admin.manual_booking.days_suffix') }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="manual-event-date-btn" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.event_start') }} <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="event_date" :value="manualBookingModal.event_date" required>
                                <button id="manual-event-date-btn" type="button"
                                        @click="openDatePicker($el, {
                                            id: 'manual-event-start',
                                            value: manualBookingModal.event_date,
                                            rangeStart: manualBookingModal.event_date,
                                            rangeEnd: manualBookingModal.event_end_date || manualBookingModal.event_date,
                                            showBookings: true,
                                            onSelect: (iso) => { manualBookingModal.event_date = iso; syncManualEndDate(); }
                                        })"
                                        aria-haspopup="dialog"
                                        :aria-expanded="datePicker.open && datePicker.id === 'manual-event-start' ? 'true' : 'false'"
                                        :class="datePicker.open && datePicker.id === 'manual-event-start' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition cursor-pointer text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                    <span class="inline-flex items-center gap-2.5 min-w-0">
                                        <svg class="w-4 h-4 shrink-0 transition-colors"
                                             :class="manualBookingModal.event_date ? 'text-brand-600' : 'text-slate-400'"
                                             aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span class="truncate tabular-nums"
                                              :class="manualBookingModal.event_date ? 'text-slate-800 font-semibold' : 'text-slate-400'"
                                              x-text="formatPickerDate(manualBookingModal.event_date)"></span>
                                    </span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                         :class="datePicker.open && datePicker.id === 'manual-event-start' ? 'rotate-180 text-brand-600' : ''"
                                         aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                            </div>

                            <div>
                                <label for="manual-event-end-btn" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.event_end') }}</label>
                                <input type="hidden" name="event_end_date" :value="manualBookingModal.event_end_date">
                                <button id="manual-event-end-btn" type="button"
                                        @click="openDatePicker($el, {
                                            id: 'manual-event-end',
                                            value: manualBookingModal.event_end_date || manualBookingModal.event_date,
                                            fallbackIso: manualBookingModal.event_date,
                                            minIso: manualBookingModal.event_date || '',
                                            rangeStart: manualBookingModal.event_date,
                                            rangeEnd: manualBookingModal.event_end_date || manualBookingModal.event_date,
                                            showBookings: true,
                                            onSelect: (iso) => { manualBookingModal.event_end_date = iso; }
                                        })"
                                        aria-haspopup="dialog"
                                        :aria-expanded="datePicker.open && datePicker.id === 'manual-event-end' ? 'true' : 'false'"
                                        :class="datePicker.open && datePicker.id === 'manual-event-end' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition cursor-pointer text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                    <span class="inline-flex items-center gap-2.5 min-w-0">
                                        <svg class="w-4 h-4 shrink-0 transition-colors"
                                             :class="manualBookingModal.event_end_date ? 'text-brand-600' : 'text-slate-400'"
                                             aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span class="truncate tabular-nums"
                                              :class="manualBookingModal.event_end_date ? 'text-slate-800 font-semibold' : 'text-slate-400'"
                                              x-text="formatPickerDate(manualBookingModal.event_end_date)"></span>
                                    </span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                         :class="datePicker.open && datePicker.id === 'manual-event-end' ? 'rotate-180 text-brand-600' : ''"
                                         aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Live Date Conflict Notice (Non-blocking for Owner) -->
                        <div x-show="manualDateConflictCount > 0" x-cloak
                             class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 flex items-start gap-2">
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span x-text="'{{ __('admin.manual_booking.date_conflict_warn', ['count' => '__CNT__']) }}'.replace('__CNT__', manualDateConflictCount)"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.venue_address') }}</label>
                                <input type="text" name="venue_address" x-model="manualBookingModal.venue_address"
                                       placeholder="{{ __('admin.manual_booking.venue_address_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.landmark') }}</label>
                                <input type="text" name="address_landmark" x-model="manualBookingModal.address_landmark"
                                       placeholder="{{ __('admin.manual_booking.landmark_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>
                        </div>

                        <!-- Optional Site Survey Toggle -->
                        <div x-show="manualBookingModal.event_type !== 'sewa_alat'" class="p-3.5 rounded-2xl bg-[#F8FAFA] border border-[#E8EFED] space-y-3">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="checkbox" name="survey_requested" value="1" x-model="manualBookingModal.survey_requested"
                                       class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                <span class="text-xs font-semibold text-slate-700">{{ __('admin.manual_booking.request_survey') }}</span>
                            </label>

                            <div x-show="manualBookingModal.survey_requested" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label for="manual-survey-date-btn" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('admin.manual_booking.survey_date') }} <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="survey_date" :value="manualBookingModal.survey_date">
                                    <button id="manual-survey-date-btn" type="button"
                                            @click="openDatePicker($el, {
                                                id: 'manual-survey-date',
                                                value: manualBookingModal.survey_date,
                                                fallbackIso: manualBookingModal.event_date || todayIso,
                                                maxIso: manualBookingModal.event_date || '',
                                                nullable: true,
                                                onSelect: (iso) => { manualBookingModal.survey_date = iso; }
                                            })"
                                            aria-haspopup="dialog"
                                            :aria-expanded="datePicker.open && datePicker.id === 'manual-survey-date' ? 'true' : 'false'"
                                            :class="datePicker.open && datePicker.id === 'manual-survey-date' ? 'border-brand-600 ring-2 ring-brand-600/15' : 'border-[#E5ECE9] hover:border-brand-300'"
                                            class="w-full px-3 py-2 rounded-xl border bg-white text-xs font-medium flex items-center justify-between gap-2 transition cursor-pointer text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                        <span class="inline-flex items-center gap-2 min-w-0">
                                            <svg class="w-3.5 h-3.5 shrink-0"
                                                 :class="manualBookingModal.survey_date ? 'text-brand-600' : 'text-slate-400'"
                                                 aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span class="truncate tabular-nums"
                                                  :class="manualBookingModal.survey_date ? 'text-slate-800 font-semibold' : 'text-slate-400'"
                                                  x-text="formatPickerDate(manualBookingModal.survey_date, '', true)"></span>
                                        </span>
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200"
                                             :class="datePicker.open && datePicker.id === 'manual-survey-date' ? 'rotate-180 text-brand-600' : ''"
                                             aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                </div>

                                <!-- Custom Dropdown: Survey Time Slot -->
                                <div class="relative" @click.away="if (manualBookingModal.openMenu === 'survey_slot') manualBookingModal.openMenu = null">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('admin.manual_booking.survey_slot') }} <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="survey_time_slot" :value="manualBookingModal.survey_time_slot">
                                    <button type="button" @click="toggleManualMenu('survey_slot')"
                                            :class="manualBookingModal.openMenu === 'survey_slot' ? 'border-brand-600 ring-2 ring-brand-600/15' : 'border-[#E5ECE9] hover:border-brand-300'"
                                            class="w-full px-3 py-2 rounded-xl border bg-white text-xs font-medium flex items-center justify-between gap-2 transition cursor-pointer text-left">
                                        <span class="truncate"
                                              :class="manualBookingModal.survey_time_slot ? 'text-slate-800' : 'text-slate-400'"
                                              x-text="{
                                            morning: '{{ __('admin.survey_slots.morning') }}',
                                            afternoon: '{{ __('admin.survey_slots.afternoon') }}',
                                            flexible: '{{ __('admin.survey_slots.flexible') }}'
                                        }[manualBookingModal.survey_time_slot] || '{{ __('admin.manual_booking.survey_slot_ph') }}'"></span>
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200"
                                             :class="manualBookingModal.openMenu === 'survey_slot' ? 'rotate-180 text-brand-600' : ''"
                                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="manualBookingModal.openMenu === 'survey_slot'" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                         class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-50">
                                        @foreach(['morning' => __('admin.survey_slots.morning'), 'afternoon' => __('admin.survey_slots.afternoon'), 'flexible' => __('admin.survey_slots.flexible')] as $sVal => $sLbl)
                                            <button type="button"
                                                    @click="manualBookingModal.survey_time_slot = '{{ $sVal }}'; manualBookingModal.openMenu = null"
                                                    :class="manualBookingModal.survey_time_slot === '{{ $sVal }}' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                                    class="w-full text-left px-3.5 py-2 text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                                <span class="truncate">{{ $sLbl }}</span>
                                                <span x-show="manualBookingModal.survey_time_slot === '{{ $sVal }}'" class="text-brand-600 font-bold shrink-0">✓</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 3: PACKAGE, TENT & ADD-ONS -->
                    <div class="space-y-3.5 pt-4 border-t border-[#EFF4F2]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-brand-700">{{ __('admin.manual_booking.section_package') }}</h4>

                        <div x-show="manualBookingModal.event_type !== 'sewa_alat'" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <!-- Package Mode Switcher: Catalog vs Custom / Vendor Package -->
                            <div class="sm:col-span-2 space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold text-slate-700">
                                        {{ __('admin.manual_booking.package_label') }} <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-[#F4F7F6] border border-[#E5ECE9] sm:w-auto">
                                        <button type="button"
                                                @click="manualBookingModal.package_mode = 'catalog'; manualBookingModal.openMenu = null"
                                                :class="manualBookingModal.package_mode === 'catalog' ? 'bg-brand-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                                class="px-3 py-1.5 rounded-lg text-[11px] transition cursor-pointer whitespace-nowrap">
                                            {{ __('admin.manual_booking.pkg_mode_catalog') }}
                                        </button>
                                        <button type="button"
                                                @click="manualBookingModal.package_mode = 'custom'; manualBookingModal.openMenu = null"
                                                :class="manualBookingModal.package_mode === 'custom' ? 'bg-brand-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                                class="px-3 py-1.5 rounded-lg text-[11px] transition cursor-pointer whitespace-nowrap">
                                            {{ __('admin.manual_booking.pkg_mode_custom') }}
                                        </button>
                                    </div>
                                </div>
                                <input type="hidden" name="package_mode" :value="manualBookingModal.event_type === 'sewa_alat' ? 'catalog' : manualBookingModal.package_mode">

                                <!-- MODE A: FROM CATALOG (Includes Public + Internal/Vendor Packages) -->
                                <div x-show="manualBookingModal.package_mode === 'catalog'" class="relative" @click.away="if (manualBookingModal.openMenu === 'package') manualBookingModal.openMenu = null">
                                    <input type="hidden" name="package_id"
                                           :value="(manualBookingModal.event_type === 'sewa_alat' || manualBookingModal.package_mode === 'custom') ? '' : manualBookingModal.package_id"
                                           :disabled="manualBookingModal.event_type === 'sewa_alat' || manualBookingModal.package_mode === 'custom'">
                                    <button type="button" @click="toggleManualMenu('package')"
                                            :class="manualBookingModal.openMenu === 'package' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                            class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm flex items-center justify-between gap-2 transition cursor-pointer text-left">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <template x-if="selectedManualPackageObj">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="w-2 h-2 rounded-full shrink-0" :class="selectedManualPackageObj.is_public ? 'bg-brand-600' : 'bg-amber-500'"></span>
                                                    <span class="font-bold text-slate-900 truncate" x-text="selectedManualPackageObj.name"></span>
                                                    <span x-show="!selectedManualPackageObj.is_public"
                                                          class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 text-[10px] font-bold shrink-0">{{ __('admin.services.internal_badge') }}</span>
                                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-mono font-bold shrink-0"
                                                          x-text="selectedManualPackageObj.price_formatted"></span>
                                                </div>
                                            </template>
                                            <template x-if="!selectedManualPackageObj">
                                                <span class="text-slate-400 font-medium">{{ __('admin.manual_booking.select_package_ph') }}</span>
                                            </template>
                                        </div>
                                        <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                             :class="manualBookingModal.openMenu === 'package' ? 'rotate-180 text-brand-600' : ''"
                                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="manualBookingModal.openMenu === 'package'" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                         class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] p-1.5 z-50 max-h-60 overflow-y-auto space-y-1">
                                        <template x-for="pkg in activeManualPackages" :key="pkg.id">
                                            <button type="button"
                                                    @click="manualBookingModal.package_id = String(pkg.id); manualBookingModal.openMenu = null"
                                                    :class="String(manualBookingModal.package_id) === String(pkg.id) ? 'bg-brand-50 text-brand-800 border-brand-200' : 'bg-white hover:bg-[#F6F8F7] text-slate-800 border-transparent'"
                                                    class="w-full text-left px-3 py-2.5 rounded-xl border transition flex items-center justify-between gap-2 cursor-pointer">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <p class="text-xs font-bold truncate" x-text="pkg.name"></p>
                                                        <span x-show="!pkg.is_public"
                                                              class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 text-[9px] font-bold shrink-0">{{ __('admin.services.internal_badge') }}</span>
                                                    </div>
                                                    <p class="text-[10px] text-slate-500 truncate mt-0.5" x-text="pkg.description"></p>
                                                </div>
                                                <div class="flex items-center gap-2 shrink-0">
                                                    <span class="text-xs font-mono font-bold text-emerald-700" x-text="pkg.price_formatted"></span>
                                                    <span x-show="String(manualBookingModal.package_id) === String(pkg.id)" class="text-brand-600 font-bold text-xs">✓</span>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <!-- MODE B: CUSTOM / VENDOR PACKAGE (One-Off Name, Deal Price & Specs) -->
                                <div x-show="manualBookingModal.package_mode === 'custom'" x-cloak
                                     class="p-3.5 rounded-2xl bg-[#F8FAFA] border border-[#E5ECE9] space-y-3">
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                        <div class="sm:col-span-7">
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                                {{ __('admin.manual_booking.custom_pkg_name') }} <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="text" name="custom_package_name"
                                                   :disabled="manualBookingModal.event_type === 'sewa_alat' || manualBookingModal.package_mode !== 'custom'"
                                                   x-model="manualBookingModal.custom_package_name" maxlength="150"
                                                   placeholder="{{ __('admin.manual_booking.custom_pkg_name_ph') }}"
                                                   class="w-full h-10 rounded-xl border border-[#E5ECE9] bg-white px-3 text-xs sm:text-sm font-medium text-slate-900 placeholder-slate-400 focus:border-brand-500 focus:outline-none">
                                        </div>
                                        <div class="sm:col-span-5">
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                                {{ __('admin.manual_booking.custom_pkg_price') }} <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 select-none pointer-events-none">Rp</span>
                                                <input type="hidden" name="custom_package_price"
                                                       :disabled="manualBookingModal.event_type === 'sewa_alat' || manualBookingModal.package_mode !== 'custom'"
                                                       :value="manualBookingModal.custom_package_price">
                                                <input type="text" inputmode="numeric"
                                                       :disabled="manualBookingModal.event_type === 'sewa_alat' || manualBookingModal.package_mode !== 'custom'"
                                                       :value="manualBookingModal.custom_package_price_display"
                                                       @input="formatManualMoney('custom_package_price', 'custom_package_price_display', $event)"
                                                       placeholder="5.500.000"
                                                       class="w-full h-10 rounded-xl border border-[#E5ECE9] bg-white pl-9 pr-3 text-xs sm:text-sm font-mono font-bold text-slate-900 placeholder-slate-400 focus:border-brand-500 focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                                            {{ __('admin.manual_booking.custom_pkg_details') }}
                                        </label>
                                        <textarea name="custom_package_details" rows="2"
                                                  :disabled="manualBookingModal.event_type === 'sewa_alat' || manualBookingModal.package_mode !== 'custom'"
                                                  x-model="manualBookingModal.custom_package_details" maxlength="2000"
                                                  placeholder="{{ __('admin.manual_booking.custom_pkg_details_ph') }}"
                                                  class="w-full rounded-xl border border-[#E5ECE9] bg-white px-3 py-2 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:outline-none"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.tent_color') }}</label>
                                <input type="text" name="tent_color_theme" x-model="manualBookingModal.tent_color_theme"
                                       list="manualTentColors"
                                       placeholder="{{ __('admin.manual_booking.tent_color_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                                <datalist id="manualTentColors">
                                    <option value="Putih + Mocca"></option>
                                    <option value="Putih + Pink"></option>
                                    <option value="Putih + Sage Green"></option>
                                    <option value="Putih + Biru Navy"></option>
                                    <option value="Full Putih"></option>
                                    <option value="Kuning / Adat"></option>
                                    <option value="Full Hitam"></option>
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.tent_size') }}</label>
                                <input type="text" name="custom_tent_size" x-model="manualBookingModal.custom_tent_size"
                                       placeholder="{{ __('admin.manual_booking.tent_size_ph') }}"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>
                        </div>

                        <!-- Dynamic Add-on Rows (Searchable Custom Dropdown per Row) -->
                        <div class="p-3.5 rounded-2xl bg-[#F8FAFA] border border-[#E8EFED] space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-slate-800">
                                    {{ __('admin.manual_booking.addons_label') }}
                                    <span x-show="manualBookingModal.event_type === 'sewa_alat'" class="text-rose-500">*</span>
                                </p>
                                <button type="button" @click="addManualAddonRow()"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>{{ __('admin.manual_booking.add_item_btn') }}</span>
                                </button>
                            </div>

                            <div class="space-y-2" x-show="manualBookingModal.addons.length > 0">
                                <template x-for="(row, idx) in manualBookingModal.addons" :key="row.uid">
                                    <div class="flex items-center gap-2">
                                        <!-- Searchable Custom Add-on Dropdown -->
                                        <div class="flex-1 min-w-0 relative" @click.away="if (manualBookingModal.openMenu === 'addon-' + row.uid) manualBookingModal.openMenu = null">
                                            <input type="hidden" :name="'addons[' + idx + '][id]'" :value="row.id">
                                            <button type="button" @click="toggleManualMenu('addon-' + row.uid)"
                                                    :class="manualBookingModal.openMenu === 'addon-' + row.uid ? 'border-brand-600 ring-2 ring-brand-600/15' : 'border-[#E5ECE9] hover:border-brand-300'"
                                                    class="w-full px-3 py-2 rounded-xl border bg-white text-xs flex items-center justify-between gap-2 transition cursor-pointer text-left">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <template x-if="getAddonById(row.id)">
                                                        <div class="flex items-center gap-1.5 min-w-0">
                                                            <span class="font-semibold text-slate-800 truncate" x-text="getAddonById(row.id).name"></span>
                                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-mono font-bold shrink-0"
                                                                  x-text="getAddonById(row.id).price_formatted + '/' + getAddonById(row.id).unit"></span>
                                                        </div>
                                                    </template>
                                                    <template x-if="!getAddonById(row.id)">
                                                        <span class="text-slate-400 truncate">{{ __('admin.manual_booking.select_addon_ph') }}</span>
                                                    </template>
                                                </div>
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200"
                                                     :class="manualBookingModal.openMenu === 'addon-' + row.uid ? 'rotate-180 text-brand-600' : ''"
                                                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>

                                            <div x-show="manualBookingModal.openMenu === 'addon-' + row.uid" x-cloak
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                 class="absolute left-0 right-0 bottom-full mb-1.5 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] p-2 z-50 space-y-1.5">
                                                <div class="relative">
                                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                                    </svg>
                                                    <input type="text" x-model="manualBookingModal.addonSearch" @click.stop
                                                           placeholder="{{ __('admin.bookings.search_placeholder') }}"
                                                           class="w-full pl-8 pr-3 py-1.5 rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-brand-600">
                                                </div>
                                                <div class="max-h-48 overflow-y-auto space-y-0.5 pr-0.5">
                                                    <template x-for="addon in filteredManualAddons()" :key="addon.id">
                                                        <button type="button"
                                                                @click="row.id = String(addon.id); manualBookingModal.openMenu = null"
                                                                :class="String(row.id) === String(addon.id) ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                                                class="w-full text-left px-3 py-2 rounded-xl text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                                            <span class="truncate" x-text="addon.name"></span>
                                                            <span class="flex items-center gap-1.5 shrink-0">
                                                                <span class="text-[11px] font-mono text-emerald-700 font-semibold" x-text="addon.price_formatted + '/' + addon.unit"></span>
                                                                <span x-show="String(row.id) === String(addon.id)" class="text-brand-600 font-bold">✓</span>
                                                            </span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>

                                        <input type="number" min="1" :name="'addons[' + idx + '][qty]'" x-model.number="row.qty"
                                               class="w-20 rounded-xl border border-[#E5ECE9] bg-white px-2.5 py-2 text-xs font-bold text-center text-slate-800 focus:border-brand-500 focus:outline-none">
                                        <button type="button" @click="removeManualAddonRow(idx)"
                                                class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.operational_notes') }}</label>
                            <textarea name="operational_notes" rows="2" x-model="manualBookingModal.operational_notes"
                                      placeholder="{{ __('admin.manual_booking.operational_notes_ph') }}"
                                      class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none"></textarea>
                        </div>
                    </div>

                    <!-- SECTION 4: PAYMENT & INITIAL STATUS -->
                    <div class="space-y-3.5 pt-4 border-t border-[#EFF4F2]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-brand-700">{{ __('admin.manual_booking.section_payment') }}</h4>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.transport_fee') }}</label>
                                <input type="hidden" name="transport_fee" :value="manualBookingModal.transport_fee">
                                <input type="text" inputmode="numeric" :value="manualBookingModal.transport_display"
                                       @input="formatManualMoney('transport_fee', 'transport_display', $event)"
                                       placeholder="0"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.vendor_discount_pct') }}</label>
                                <div class="relative">
                                    <input type="number" step="0.5" min="0" max="100" name="discount_percent"
                                           x-model.number="manualBookingModal.discount_percent"
                                           placeholder="0"
                                           class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] pl-3.5 pr-8 py-2.5 text-xs sm:text-sm font-mono font-semibold text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 pointer-events-none">%</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.owner_discount') }}</label>
                                <input type="hidden" name="owner_discount" :value="manualBookingModal.owner_discount">
                                <input type="text" inputmode="numeric" :value="manualBookingModal.owner_discount_display"
                                       @input="formatManualMoney('owner_discount', 'owner_discount_display', $event)"
                                       placeholder="0"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">

                            <!-- Custom Dropdown: Payment Type (opens upward so footer never clips it) -->
                            <div class="relative" @click.away="if (manualBookingModal.openMenu === 'payment_type') manualBookingModal.openMenu = null">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.payment_type') }} <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="payment_type" :value="manualBookingModal.payment_type">
                                <button type="button" @click="toggleManualMenu('payment_type')"
                                        :class="manualBookingModal.openMenu === 'payment_type' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition cursor-pointer text-left">
                                    <span class="truncate"
                                          :class="manualBookingModal.payment_type ? 'text-slate-800' : 'text-slate-400'"
                                          x-text="{
                                        dp: '{{ __('admin.manual_booking.payment_dp') }}',
                                        tempo: '{{ __('admin.manual_booking.payment_tempo') }}',
                                        lunas: '{{ __('admin.manual_booking.payment_lunas') }}'
                                    }[manualBookingModal.payment_type] || '{{ __('admin.manual_booking.payment_type_ph') }}'"></span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                         :class="manualBookingModal.openMenu === 'payment_type' ? 'rotate-180 text-brand-600' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="manualBookingModal.openMenu === 'payment_type'" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     class="absolute left-0 right-0 bottom-full mb-1.5 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-50">
                                    <button type="button" @click="selectManualPaymentType('dp')"
                                            :class="manualBookingModal.payment_type === 'dp' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                            class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                        <span>{{ __('admin.manual_booking.payment_dp') }}</span>
                                        <span x-show="manualBookingModal.payment_type === 'dp'" class="text-brand-600 font-bold">✓</span>
                                    </button>
                                    <button type="button" @click="selectManualPaymentType('tempo')"
                                            :class="manualBookingModal.payment_type === 'tempo' ? 'bg-amber-50 text-amber-800 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                            class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                        <span>{{ __('admin.manual_booking.payment_tempo') }}</span>
                                        <span x-show="manualBookingModal.payment_type === 'tempo'" class="text-amber-600 font-bold">✓</span>
                                    </button>
                                    <button type="button" @click="selectManualPaymentType('lunas')"
                                            :class="manualBookingModal.payment_type === 'lunas' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                            class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                        <span>{{ __('admin.manual_booking.payment_lunas') }}</span>
                                        <span x-show="manualBookingModal.payment_type === 'lunas'" class="text-brand-600 font-bold">✓</span>
                                    </button>
                                </div>
                                <p x-show="manualBookingModal.payment_type === 'tempo'" x-cloak class="text-[10px] text-amber-700 mt-1 font-medium">
                                    {{ __('admin.manual_booking.payment_tempo_hint') }}
                                </p>
                            </div>

                            <!-- Custom Dropdown: Initial Booking Status (opens upward) -->
                            <div class="relative" @click.away="if (manualBookingModal.openMenu === 'status') manualBookingModal.openMenu = null">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.initial_status') }} <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="status" :value="manualBookingModal.status">
                                <button type="button" @click="toggleManualMenu('status')"
                                        :class="manualBookingModal.openMenu === 'status' ? 'border-brand-600 ring-2 ring-brand-600/15 bg-white' : 'border-[#E5ECE9] bg-[#F8FAFA] hover:border-brand-300'"
                                        class="w-full px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm font-medium flex items-center justify-between gap-2 transition cursor-pointer text-left">
                                    <span class="inline-flex items-center gap-2 truncate">
                                        <span x-show="manualBookingModal.status"
                                              class="w-2 h-2 rounded-full shrink-0"
                                              :class="manualBookingModal.status === 'confirmed' ? 'bg-emerald-500' : 'bg-blue-500'"></span>
                                        <span class="truncate"
                                              :class="manualBookingModal.status ? 'text-slate-800' : 'text-slate-400'"
                                              x-text="manualBookingModal.status === 'confirmed' ? '{{ __('admin.manual_booking.status_confirmed') }}' : (manualBookingModal.status === 'pending_verification' ? '{{ __('admin.manual_booking.status_pending') }}' : '{{ __('admin.manual_booking.initial_status_ph') }}')"></span>
                                    </span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                         :class="manualBookingModal.openMenu === 'status' ? 'rotate-180 text-brand-600' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="manualBookingModal.openMenu === 'status'" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     class="absolute left-0 right-0 bottom-full mb-1.5 bg-white rounded-2xl shadow-xl border border-[#EAF0EE] py-1.5 z-50">
                                    <button type="button" @click="manualBookingModal.status = 'confirmed'; manualBookingModal.openMenu = null"
                                            :class="manualBookingModal.status === 'confirmed' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                            class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                            <span>{{ __('admin.manual_booking.status_confirmed') }}</span>
                                        </span>
                                        <span x-show="manualBookingModal.status === 'confirmed'" class="text-brand-600 font-bold shrink-0">✓</span>
                                    </button>
                                    <button type="button" @click="manualBookingModal.status = 'pending_verification'; manualBookingModal.openMenu = null"
                                            :class="manualBookingModal.status === 'pending_verification' ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-[#F6F8F7]'"
                                            class="w-full text-left px-4 py-2 text-xs transition flex items-center justify-between gap-2 cursor-pointer">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>
                                            <span>{{ __('admin.manual_booking.status_pending') }}</span>
                                        </span>
                                        <span x-show="manualBookingModal.status === 'pending_verification'" class="text-brand-600 font-bold shrink-0">✓</span>
                                    </button>
                                </div>
                            </div>

                            <div x-show="manualBookingModal.payment_type === 'dp'">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.nominal_dp') }}</label>
                                <input type="hidden" name="nominal_dp" :value="manualBookingModal.nominal_dp">
                                <input type="text" inputmode="numeric" :value="manualBookingModal.nominal_dp_display"
                                       @input="formatManualMoney('nominal_dp', 'nominal_dp_display', $event)"
                                       placeholder="0"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none">
                            </div>

                            <div :class="manualBookingModal.payment_type !== 'dp' ? 'sm:col-span-2' : ''">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.manual_booking.payment_proof') }}</label>
                                <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                       class="w-full rounded-xl border border-[#E5ECE9] bg-[#F8FAFA] px-3 py-2 text-xs text-slate-600 file:mr-2.5 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Sticky Footer: Live Totals + Submit -->
                <div class="px-5 sm:px-7 py-4 border-t border-[#EFF4F2] bg-[#FAFDFC] shrink-0 space-y-3">
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider font-semibold text-slate-400">{{ __('admin.manual_booking.summary_total') }}</p>
                            <p class="text-sm font-extrabold text-slate-900" x-text="formatRupiah(manualGrandTotal)"></p>
                            <p x-show="manualExtraDayCharge > 0" class="text-[10px] text-amber-600 font-medium"
                               x-text="'{{ __('admin.manual_booking.extra_day_note', ['amount' => '__AMT__']) }}'.replace('__AMT__', formatRupiah(manualExtraDayCharge))"></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider font-semibold text-slate-400">{{ __('admin.manual_booking.summary_paid') }}</p>
                            <p class="text-sm font-bold text-emerald-700" x-text="formatRupiah(manualAmountPaid)"></p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] uppercase tracking-wider font-semibold text-slate-400">{{ __('admin.manual_booking.summary_remaining') }}</p>
                            <p class="text-sm font-bold" :class="manualRemaining > 0 ? 'text-amber-700' : 'text-emerald-700'" x-text="formatRupiah(manualRemaining)"></p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2.5">
                        <button type="button"
                                x-show="hasManualBookingDraft"
                                x-cloak
                                :disabled="manualBookingModal.submitting"
                                @click="resetManualBookingDraft(true)"
                                class="px-3.5 py-2 rounded-full text-rose-600 hover:bg-rose-50 disabled:opacity-40 disabled:cursor-not-allowed font-semibold text-xs transition cursor-pointer">
                            Reset
                        </button>
                        <div class="flex items-center justify-end gap-2.5 ml-auto">
                            <button type="button" @click="closeManualBookingModal()"
                                    :disabled="manualBookingModal.submitting"
                                    class="px-5 py-2.5 rounded-full border border-[#DCE5E2] text-slate-700 font-semibold text-xs hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer">
                                {{ __('admin.detail.cancel') }}
                            </button>
                            <button type="submit"
                                    :disabled="!canSubmitManualBooking || manualBookingModal.submitting"
                                    class="px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-brand-600 disabled:shadow-none text-white font-bold text-xs transition shadow-pill cursor-pointer active:scale-95 inline-flex items-center gap-2">
                                <svg x-show="manualBookingModal.submitting" x-cloak class="w-3.5 h-3.5 animate-spin shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="manualBookingModal.submitting ? (locale === 'id' ? 'Menyimpan Pesanan...' : 'Saving Booking...') : '{{ __('admin.manual_booking.submit_btn') }}'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Full-Screen Submitting Loading Overlay (Prevents Double-Click & Shows Progress) -->
    <div x-show="manualBookingModal.submitting || editBookingModal.submitting"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         role="status"
         aria-live="assertive"
         class="fixed inset-0 z-[90] bg-slate-950/55 backdrop-blur-xs flex items-center justify-center p-5">
        <div class="bg-white rounded-3xl max-w-xs w-full p-6 shadow-2xl border border-[#E5ECE9] text-center space-y-4">
            <div class="relative w-12 h-12 mx-auto">
                <div class="absolute inset-0 rounded-full border-[3px] border-brand-100"></div>
                <div class="absolute inset-0 rounded-full border-[3px] border-brand-600 border-t-transparent animate-spin"></div>
            </div>
            <div class="space-y-1">
                <p class="text-sm font-extrabold text-slate-900 tracking-tight"
                   x-text="manualBookingModal.submitting
                       ? (locale === 'id' ? 'Sedang Menyimpan Pesanan...' : 'Saving Manual Booking...')
                       : (locale === 'id' ? 'Menyimpan Perubahan...' : 'Saving Changes...')"></p>
                <p class="text-[11px] text-slate-500 leading-relaxed"
                   x-text="locale === 'id'
                       ? 'Mohon tunggu sebentar dan jangan tutup halaman atau klik tombol simpan lagi. Data pesanan & sinkronisasi sedang diproses.'
                       : 'Please wait a moment and do not close this page or click save again. Booking data & sync are being processed.'"></p>
            </div>
        </div>
    </div>
