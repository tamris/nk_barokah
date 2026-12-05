    <!-- ================================================================== -->
    <!-- TAB 7: SETTINGS & SYSTEM CONFIGURATION                             -->
    <!-- ================================================================== -->
    <div x-show="$store.nav.tab === 'settings'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="space-y-5"
         x-cloak>

        <!-- Slim Header Row -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-1">
            <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900">{{ __('admin.settings.title') }}</h1>

            <a href="{{ route('booking.create') }}" target="_blank"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-white hover:bg-[#EAF0EE] text-slate-700 text-xs font-semibold transition border border-[#E3ECE9] shrink-0 self-start sm:self-auto">
                <span>{{ __('admin.settings.open_client_form') }}</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

            <!-- FORM 1: OPERATIONAL RULES & EVENT POLICIES (Col Span 7) -->
            <div class="lg:col-span-7 bg-white rounded-[28px] p-5 sm:p-7 shadow-card border border-[#EDF2F0] flex flex-col">
                <div class="flex items-center gap-3 pb-4 border-b border-[#F0F4F2]">
                    <div class="w-9 h-9 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100 shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                    </div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ __('admin.settings.rules_title') }}</h2>
                </div>

                <form action="{{ route('admin.settings.update_rules') }}" method="POST" class="flex-1 flex flex-col justify-between gap-5 pt-5">
                    @csrf

                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Standard Package Duration -->
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-700">
                                    {{ __('admin.settings.fields.std_duration') }}
                                </label>
                                <div class="relative">
                                    <input type="number" name="standard_package_max_days" min="1" max="14" required
                                           value="{{ $settings['standard_package_max_days'] ?? 2 }}"
                                           class="w-full pl-4 pr-16 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">Days</span>
                                </div>
                            </div>

                            <!-- Extra Day Charge Rate -->
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-700">
                                    {{ __('admin.settings.fields.extra_day_rate') }}
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.5" name="extra_day_charge_rate" min="0" max="100" required
                                           value="{{ $settings['extra_day_charge_rate'] ?? 15 }}"
                                           class="w-full pl-4 pr-16 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">% / day</span>
                                </div>
                            </div>

                            <!-- Minimum Down Payment -->
                            <div x-data="{
                                rawAmount: {{ (int) ($settings['min_dp_amount'] ?? 1000000) }},
                                displayAmount: '{{ number_format((int) ($settings['min_dp_amount'] ?? 1000000), 0, ',', '.') }}',
                                formatInput(e) {
                                    const clean = e.target.value.replace(/\D/g, '');
                                    if (!clean) {
                                        this.rawAmount = 0;
                                        this.displayAmount = '';
                                        e.target.value = '';
                                        return;
                                    }
                                    const num = parseInt(clean, 10);
                                    this.rawAmount = num;
                                    this.displayAmount = new Intl.NumberFormat('id-ID').format(num);
                                    e.target.value = this.displayAmount;
                                }
                            }" class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-700">
                                    {{ __('admin.settings.fields.min_dp') }}
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-bold pointer-events-none select-none">Rp</span>
                                    <input type="text"
                                           inputmode="numeric"
                                           :value="displayAmount"
                                           value="{{ number_format((int) ($settings['min_dp_amount'] ?? 1000000), 0, ',', '.') }}"
                                           @input="formatInput($event)"
                                           @blur="if (rawAmount) { displayAmount = new Intl.NumberFormat('id-ID').format(rawAmount); $el.value = displayAmount; }"
                                           placeholder="1.000.000"
                                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold font-mono text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition">
                                    <input type="hidden" name="min_dp_amount" :value="rawAmount" value="{{ (int) ($settings['min_dp_amount'] ?? 1000000) }}">
                                </div>
                            </div>

                            <!-- Daily Event Capacity (Anti-Overbooking) -->
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-700">
                                    {{ __('admin.settings.fields.daily_capacity') }}
                                </label>
                                <div class="relative">
                                    <input type="number" name="max_events_per_day" min="1" max="10" required
                                           value="{{ $settings['max_events_per_day'] ?? 1 }}"
                                           class="w-full pl-4 pr-16 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">Events</span>
                                </div>
                            </div>
                        </div>

                        <!-- Customer Service WhatsApp -->
                        @php
                            $csWaDisplay = \App\Models\Booking::formatDisplayPhone($settings['admin_whatsapp'] ?? '6282255969313');
                        @endphp
                        <div class="space-y-1.5" x-data="{
                            waDisplay: '{{ $csWaDisplay }}',
                            formatWa(e) {
                                let d = (e.target.value || '').replace(/\D/g, '');
                                if (d.startsWith('62') && d.length >= 10) d = '0' + d.slice(2);
                                d = d.slice(0, 15);
                                this.waDisplay = d.replace(/(\d{4})(?=\d)/g, '$1-');
                                e.target.value = this.waDisplay;
                            }
                        }">
                            <label class="block text-xs font-semibold text-slate-700">
                                {{ __('admin.settings.fields.cs_whatsapp') }}
                            </label>
                            <input type="tel" inputmode="numeric" name="admin_whatsapp" required maxlength="20"
                                   :value="waDisplay"
                                   value="{{ $csWaDisplay }}"
                                   @input="formatWa($event)"
                                   placeholder="0822-5596-9313"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition">
                        </div>

                        <!-- Logistics Basecamp & Delivery Tiers -->
                        <div class="pt-4 border-t border-slate-100 space-y-3.5">
                            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Logistics Basecamp & Transport</p>

                            <!-- Warehouse Address -->
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-700">
                                    {{ __('admin.settings.fields.warehouse_addr') }}
                                </label>
                                <input type="text" name="warehouse_address" required
                                       value="{{ $settings['warehouse_address'] ?? 'Jl. K.H. Ahmad Dahlan, RT 04 / RW 01, Slawi Kulon, Kec. Slawi, Kab. Tegal' }}"
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition">
                            </div>

                            <!-- Warehouse Coordinates -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-semibold text-slate-700">Basecamp Latitude</label>
                                    <input type="text" name="warehouse_lat" required
                                           value="{{ $settings['warehouse_lat'] ?? '-6.9857806' }}"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-600">
                                </div>
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-semibold text-slate-700">Basecamp Longitude</label>
                                    <input type="text" name="warehouse_lng" required
                                           value="{{ $settings['warehouse_lng'] ?? '109.136971' }}"
                                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-600">
                                </div>
                            </div>

                            <!-- Free Distance, Tier Distance & Fee -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-semibold text-slate-700">Free Delivery (≤ km)</label>
                                    <div class="relative">
                                        <input type="number" min="0" step="1" name="free_distance_km" required
                                               value="{{ $settings['free_distance_km'] ?? 10 }}"
                                               class="w-full pl-4 pr-12 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-brand-600">
                                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">km</span>
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-semibold text-slate-700">Distance Tier Step</label>
                                    <div class="relative">
                                        <input type="number" min="1" step="1" name="distance_tier_km" required
                                               value="{{ $settings['distance_tier_km'] ?? 10 }}"
                                               class="w-full pl-4 pr-12 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-brand-600">
                                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">km</span>
                                    </div>
                                </div>
                                <div class="space-y-1.5" x-data="{
                                    rawTierFee: {{ (int) ($settings['transport_fee_per_tier'] ?? 300000) }},
                                    displayTierFee: '{{ number_format((int) ($settings['transport_fee_per_tier'] ?? 300000), 0, ',', '.') }}',
                                    formatTierFee(e) {
                                        const clean = e.target.value.replace(/\D/g, '');
                                        if (!clean) {
                                            this.rawTierFee = 0;
                                            this.displayTierFee = '';
                                            e.target.value = '';
                                            return;
                                        }
                                        const num = parseInt(clean, 10);
                                        this.rawTierFee = num;
                                        this.displayTierFee = new Intl.NumberFormat('id-ID').format(num);
                                        e.target.value = this.displayTierFee;
                                    }
                                }">
                                    <label class="block text-xs font-semibold text-slate-700">Fee per Tier</label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-bold pointer-events-none select-none">Rp</span>
                                        <input type="text"
                                               inputmode="numeric"
                                               :value="displayTierFee"
                                               value="{{ number_format((int) ($settings['transport_fee_per_tier'] ?? 300000), 0, ',', '.') }}"
                                               @input="formatTierFee($event)"
                                               @blur="if (rawTierFee) { displayTierFee = new Intl.NumberFormat('id-ID').format(rawTierFee); $el.value = displayTierFee; }"
                                               placeholder="300.000"
                                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition">
                                        <input type="hidden" name="transport_fee_per_tier" :value="rawTierFee" value="{{ (int) ($settings['transport_fee_per_tier'] ?? 300000) }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#F0F4F2] flex items-center justify-end">
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-pill cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ __('admin.settings.save_policy') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- FORM 2: OFFICIAL PAYMENT BANK ACCOUNTS (Col Span 5) -->
            <div class="lg:col-span-5 bg-white rounded-[28px] p-5 sm:p-7 shadow-card border border-[#EDF2F0] flex flex-col">
                <div class="flex items-center gap-3 pb-4 border-b border-[#F0F4F2]">
                    <div class="w-9 h-9 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100 shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ __('admin.settings.banks_title') }}</h2>
                </div>

                <form action="{{ route('admin.settings.update_banks') }}" method="POST" class="flex-1 flex flex-col justify-between gap-5 pt-5">
                    @csrf

                    <div class="space-y-4">
                        <!-- Bank BCA Section -->
                        <div class="p-4 rounded-2xl bg-[#F8FAFA] border border-[#EFF4F2] space-y-3">
                            <span class="block text-xs font-bold text-[#003B73] uppercase tracking-wider">Bank BCA (Primary)</span>
                            <div class="space-y-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('admin.settings.fields.account_number') }}</label>
                                    <input type="text" name="bca_account_number" required
                                           value="{{ $settings['bca_account_number'] ?? '3620648107' }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 bg-white transition">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('admin.settings.fields.account_holder') }}</label>
                                    <input type="text" name="bca_account_name" required
                                           value="{{ $settings['bca_account_name'] ?? 'EZZU RAKHMAT FIRDAUS' }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-semibold text-slate-900 uppercase focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 bg-white transition">
                                </div>
                            </div>
                        </div>

                        <!-- Bank BRI Section -->
                        <div class="p-4 rounded-2xl bg-[#F8FAFA] border border-[#EFF4F2] space-y-3">
                            <span class="block text-xs font-bold text-[#004D99] uppercase tracking-wider">Bank BRI (Alternative)</span>
                            <div class="space-y-2.5">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('admin.settings.fields.account_number') }}</label>
                                    <input type="text" name="bri_account_number" required
                                           value="{{ $settings['bri_account_number'] ?? '344301026581532' }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-mono font-bold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 bg-white transition">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">{{ __('admin.settings.fields.account_holder') }}</label>
                                    <input type="text" name="bri_account_name" required
                                           value="{{ $settings['bri_account_name'] ?? 'EZZU RAKHMAT FIRDAUS' }}"
                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-semibold text-slate-900 uppercase focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 bg-white transition">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#F0F4F2] flex items-center justify-end">
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-pill cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ __('admin.settings.save_banks') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- FORM 3: GOOGLE CLOUD INTEGRATION (SHEETS & CALENDAR) (Col Span 12) -->
            @php
                $hasGoogleConfig = !empty($settings['google_sheet_id']) || !empty($settings['google_calendar_id']);
            @endphp
            <div class="lg:col-span-12 bg-white rounded-[28px] p-5 sm:p-7 shadow-card border border-[#EDF2F0] space-y-5">
                <div class="flex items-center justify-between gap-3 pb-4 border-b border-[#F0F4F2]">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-sm border border-sky-100 shrink-0">
                            G
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-snug">{{ __('admin.settings.google_title') }}</h2>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold border shrink-0 {{ $hasGoogleConfig ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-slate-500 bg-slate-100 border-slate-200' }}">
                        {{ $hasGoogleConfig ? __('admin.settings.connected') : 'Not Set' }}
                    </span>
                </div>

                <form id="google-sync-all-form" action="{{ route('admin.settings.sync_all') }}" method="POST" class="hidden">
                    @csrf
                </form>

                <form action="{{ route('admin.settings.update_google') }}" method="POST" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700">
                                {{ __('admin.settings.fields.google_sheet_id') }}
                            </label>
                            <input type="text" name="google_sheet_id"
                                   value="{{ $settings['google_sheet_id'] ?? '' }}"
                                   placeholder="1RzvZTREK-1dNA99yYV8K59..."
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700">
                                {{ __('admin.settings.fields.google_calendar_id') }}
                            </label>
                            <input type="text" name="google_calendar_id"
                                   value="{{ $settings['google_calendar_id'] ?? '' }}"
                                   placeholder="primary atau email-calendar@gmail.com"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-mono font-semibold text-slate-900 focus:outline-none focus:border-brand-600 focus:ring-2 focus:ring-brand-600/15 transition">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#F0F4F2] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                        <button type="submit" form="google-sync-all-form"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-[#F6F8F7] hover:bg-[#EAF0EE] border border-[#DCE5E2] text-slate-700 text-xs font-bold transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>{{ __('admin.settings.sync_now') }}</span>
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-pill cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ __('admin.settings.save_google') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- FORM 4: SECURITY & ROLE PIN ACCESS (OWNER + FIELD COORDINATOR) -->
            <div class="lg:col-span-12 grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">

                <!-- 4A: OWNER PIN ACCESS -->
                <div class="bg-white rounded-[28px] p-6 sm:p-7 shadow-card border border-[#EDF2F0] flex flex-col">
                    <div class="pb-4 border-b border-[#F0F4F2]">
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">{{ __('admin.settings.owner_pin_title') }}</h2>
                    </div>

                    <form action="{{ route('admin.settings.update_pin') }}" method="POST" class="flex-1 flex flex-col justify-between gap-5 pt-5">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.settings.fields.new_owner_pin') }}</label>
                                <input type="password" name="pin" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="new-password"
                                       placeholder="••••••"
                                       class="w-full px-4 py-2.5 rounded-2xl border border-[#E5ECE9] bg-[#FAFDFC] focus:bg-white text-sm font-mono font-bold tracking-widest text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-600/15 focus:border-brand-500 transition">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.settings.fields.confirm_owner_pin') }}</label>
                                <input type="password" name="pin_confirmation" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="new-password"
                                       placeholder="••••••"
                                       class="w-full px-4 py-2.5 rounded-2xl border border-[#E5ECE9] bg-[#FAFDFC] focus:bg-white text-sm font-mono font-bold tracking-widest text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-600/15 focus:border-brand-500 transition">
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#F0F4F2] flex items-center justify-end">
                            <button type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('admin.settings.update_owner_pin') }}</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 4B: FIELD COORDINATOR ACCESS (1 SHARED ACCOUNT) -->
                @php
                    $staffActive = $staffAccount ? (bool) $staffAccount->is_active : true;
                    $staffDisplayName = $staffAccount?->name ?? 'Field Coordinator';
                @endphp
                <div class="bg-white rounded-[28px] p-6 sm:p-7 shadow-card border border-[#EDF2F0] flex flex-col"
                     x-data="{ staffEnabled: {{ $staffActive ? 'true' : 'false' }} }">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-[#F0F4F2]">
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">{{ __('admin.settings.staff_access_title') }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0"
                              :class="staffEnabled ? 'bg-teal-50 text-teal-800 border-teal-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                              x-text="staffEnabled ? '{{ __('admin.settings.fields.status_active') }}' : '{{ __('admin.settings.fields.status_disabled') }}'"></span>
                    </div>

                    <form action="{{ route('admin.settings.update_staff') }}" method="POST" class="flex-1 flex flex-col justify-between gap-4 pt-5">
                        @csrf
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.settings.fields.staff_display_name') }}</label>
                                    <input type="text" name="staff_name" required maxlength="100"
                                           value="{{ $staffDisplayName }}"
                                           placeholder="Field Coordinator"
                                           class="w-full px-4 py-2.5 rounded-2xl border border-[#E5ECE9] bg-[#FAFDFC] focus:bg-white text-xs sm:text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-600/15 focus:border-brand-500 transition">
                                </div>

                                <label class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-2xl border border-[#E5ECE9] bg-[#FAFDFC] cursor-pointer select-none">
                                    <span class="text-xs font-semibold text-slate-700">{{ __('admin.settings.fields.allow_login') }}</span>
                                    <input type="hidden" name="staff_is_active" :value="staffEnabled ? 1 : 0">
                                    <button type="button"
                                            @click="staffEnabled = !staffEnabled"
                                            :class="staffEnabled ? 'bg-brand-600' : 'bg-slate-300'"
                                            class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition-colors duration-200 cursor-pointer">
                                        <span :class="staffEnabled ? 'translate-x-4' : 'translate-x-0.5'"
                                              class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 mt-0.5"></span>
                                    </button>
                                </label>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        {{ $staffAccount ? __('admin.settings.fields.new_staff_pin') : __('admin.settings.fields.set_staff_pin') }}
                                    </label>
                                    <input type="password" name="staff_pin" {{ $staffAccount ? '' : 'required' }} maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="new-password"
                                           placeholder="••••••"
                                           class="w-full px-4 py-2.5 rounded-2xl border border-[#E5ECE9] bg-[#FAFDFC] focus:bg-white text-sm font-mono font-bold tracking-widest text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-600/15 focus:border-brand-500 transition">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('admin.settings.fields.confirm_staff_pin') }}</label>
                                    <input type="password" name="staff_pin_confirmation" {{ $staffAccount ? '' : 'required' }} maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="new-password"
                                           placeholder="••••••"
                                           class="w-full px-4 py-2.5 rounded-2xl border border-[#E5ECE9] bg-[#FAFDFC] focus:bg-white text-sm font-mono font-bold tracking-widest text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-600/15 focus:border-brand-500 transition">
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#F0F4F2] flex items-center justify-end">
                            <button type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition shadow-xs cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ __('admin.settings.save_staff_access') }}</span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>

        </div>

    </div>

