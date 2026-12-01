                <!-- Crew Wages (Internal - Owner Only, Never Shown on Client Invoice) -->
                <div class="bg-white rounded-[28px] p-5 sm:p-7 shadow-card border border-[#EDF2F0] space-y-4"
                     x-data="{
                         addingWage: false,
                         wageTypeName: '',
                         wageUnit: 'm²',
                         lengthM: '',
                         widthM: '',
                         meters: '',
                         rawRate: 0,
                         displayRate: '',
                         wageNotes: '',
                         recalcAreaFromDims() {
                             const p = parseFloat(String(this.lengthM).replace(',', '.'));
                             const l = parseFloat(String(this.widthM).replace(',', '.'));
                             if (!isNaN(p) && p > 0 && !isNaN(l) && l > 0) {
                                 const area = Math.round(p * l * 100) / 100;
                                 this.meters = String(area);
                             }
                         },
                         formatRateField(e) {
                             const clean = e.target.value.replace(/\D/g, '');
                             if (!clean) {
                                 this.rawRate = 0;
                                 this.displayRate = '';
                                 e.target.value = '';
                                 return;
                             }
                             this.rawRate = parseInt(clean, 10) || 0;
                             this.displayRate = new Intl.NumberFormat('id-ID').format(this.rawRate);
                             e.target.value = this.displayRate;
                         },
                         get previewMeters() {
                             const m = parseFloat(String(this.meters).replace(',', '.'));
                             return (!isNaN(m) && m > 0) ? m : 0;
                         },
                         get previewSubtotal() {
                             return Math.round(this.previewMeters * (this.rawRate || 0));
                         },
                         resetWageForm() {
                             this.addingWage = false;
                             this.wageTypeName = '';
                             this.wageUnit = 'm²';
                             this.lengthM = '';
                             this.widthM = '';
                             this.meters = '';
                             this.rawRate = 0;
                             this.displayRate = '';
                             this.wageNotes = '';
                         }
                     }"
                     x-init="$watch('activeDetail', () => { resetWageForm(); })">

                    <!-- Card Header -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="text-lg font-bold text-slate-900 tracking-tight">{{ __('admin.crew_wages.card_title') }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500 border border-slate-200/70">
                                {{ __('admin.crew_wages.internal_badge') }}
                            </span>
                        </div>

                        <template x-if="activeDetail?.raw_status !== 'rejected'">
                            <button type="button" @click="addingWage = !addingWage"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold transition cursor-pointer active:scale-95">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span x-text="addingWage ? '{{ __('admin.detail.cancel') }}' : '{{ __('admin.crew_wages.add_btn') }}'"></span>
                            </button>
                        </template>
                    </div>

                    <!-- Inline Add Crew Wage Form (Direct Custom Input) -->
                    <div x-show="addingWage && activeDetail?.raw_status !== 'rejected'" x-cloak
                         class="p-4 rounded-2xl bg-[#F8FAFA] border border-brand-200 shadow-xs space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                            <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">{{ __('admin.crew_wages.form_title') }}</span>
                            <button type="button" @click="resetWageForm()" class="text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer">
                                {{ __('admin.nav.close') }}
                            </button>
                        </div>

                        <form :action="activeDetail?.crew_wages_store_url" method="POST" class="space-y-3 text-xs">
                            @csrf

                            <!-- Type Name + Unit -->
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div class="sm:col-span-3 space-y-1">
                                    <label class="font-bold text-slate-700">{{ __('admin.crew_wages.select_type') }} <span class="text-rose-500">*</span></label>
                                    <input type="text" name="wage_type_name" x-model="wageTypeName" required maxlength="100"
                                           placeholder="{{ __('admin.crew_wages.custom_type_ph') }}"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:border-brand-600">
                                </div>
                                <div class="space-y-1">
                                    <label class="font-bold text-slate-700">{{ __('admin.crew_wages.unit_label') }}</label>
                                    <input type="text" name="unit" x-model="wageUnit" maxlength="30"
                                           placeholder="m²"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:border-brand-600">
                                </div>
                            </div>

                            <!-- Optional P x L Quick Calculator + Total Meters + Rate / Meter -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div class="space-y-1">
                                    <label class="font-semibold text-slate-500 text-[11px]">{{ __('admin.crew_wages.length_label') }}</label>
                                    <input type="number" step="0.1" min="0" name="length_m" x-model="lengthM"
                                           @input="recalcAreaFromDims()"
                                           placeholder="6"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-semibold text-slate-800 focus:outline-none focus:border-brand-600">
                                </div>
                                <div class="space-y-1">
                                    <label class="font-semibold text-slate-500 text-[11px]">{{ __('admin.crew_wages.width_label') }}</label>
                                    <input type="number" step="0.1" min="0" name="width_m" x-model="widthM"
                                           @input="recalcAreaFromDims()"
                                           placeholder="8"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-semibold text-slate-800 focus:outline-none focus:border-brand-600">
                                </div>
                                <div class="space-y-1">
                                    <label class="font-bold text-slate-700">{{ __('admin.crew_wages.meters_label') }} (<span x-text="wageUnit || 'm²'"></span>) <span class="text-rose-500">*</span></label>
                                    <input type="number" step="0.1" min="0.1" required name="meters" x-model="meters"
                                           placeholder="48"
                                           class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-brand-600">
                                </div>
                                <div class="space-y-1">
                                    <label class="font-bold text-slate-700">{{ __('admin.crew_wages.rate_label') }} <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 select-none">Rp</span>
                                        <input type="text" inputmode="numeric" :value="displayRate" @input="formatRateField($event)"
                                               placeholder="15.000"
                                               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-brand-600">
                                        <input type="hidden" name="rate_per_meter" :value="rawRate">
                                    </div>
                                </div>
                            </div>

                            <!-- Optional Notes -->
                            <div class="space-y-1">
                                <label class="font-semibold text-slate-600 text-[11px]">{{ __('admin.crew_wages.notes_label') }}</label>
                                <input type="text" name="notes" x-model="wageNotes" maxlength="255"
                                       placeholder="{{ __('admin.crew_wages.notes_ph') }}"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-600">
                            </div>

                            <!-- Subtotal Live Preview -->
                            <div class="p-2.5 rounded-xl bg-white border border-[#EFF4F2] flex items-center justify-between text-xs">
                                <span class="text-slate-500 font-medium">
                                    {{ __('admin.crew_wages.subtotal_preview') }}
                                    <span class="font-mono text-[11px] text-slate-400 ml-1"
                                          x-show="previewMeters > 0"
                                          x-text="'(' + previewMeters + ' ' + (wageUnit || 'm²') + ' × Rp ' + new Intl.NumberFormat('id-ID').format(rawRate || 0) + ')'"></span>
                                </span>
                                <span class="font-mono font-bold text-brand-700"
                                      x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(previewSubtotal)"></span>
                            </div>

                            <!-- Submit & Cancel -->
                            <div class="flex items-center gap-2 pt-1">
                                <button type="submit"
                                        :disabled="!wageTypeName.trim() || previewMeters <= 0"
                                        class="flex-1 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 disabled:opacity-50 text-white font-bold text-xs tracking-wide transition shadow-2xs cursor-pointer active:scale-95">
                                    {{ __('admin.crew_wages.submit_btn') }}
                                </button>
                                <button type="button" @click="resetWageForm()"
                                        class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 font-medium text-xs cursor-pointer transition">
                                    {{ __('admin.detail.cancel') }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Wage Entries List -->
                    <div class="p-4 rounded-2xl bg-[#F8FAFA] border border-[#EFF4F2] space-y-3 text-xs">
                        <template x-if="!(activeDetail?.crew_wages && activeDetail.crew_wages.length > 0)">
                            <div class="py-4 text-center space-y-1">
                                <p class="font-semibold text-slate-600 text-xs">{{ __('admin.crew_wages.empty_title') }}</p>
                                <p class="text-[11px] text-slate-400">{{ __('admin.crew_wages.empty_hint') }}</p>
                            </div>
                        </template>

                        <template x-for="(wage, wIdx) in (activeDetail?.crew_wages || [])" :key="wage.id">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                                 :class="wIdx > 0 ? 'pt-3 border-t border-[#EBF1EF]' : ''">
                                <div class="flex-1 min-w-0 space-y-0.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="font-bold text-slate-900" x-text="wage.wage_type_name"></p>
                                        <span class="px-2 py-0.5 rounded-md bg-white border border-[#E5ECE9] font-mono text-[10px] font-semibold text-slate-600"
                                              x-text="(wage.dimension_label ? wage.dimension_label + ' = ' : '') + wage.meters_formatted"></span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">
                                        <span class="font-mono" x-text="wage.rate_formatted + ' / ' + wage.unit"></span>
                                        <template x-if="wage.notes">
                                            <span class="text-slate-400" x-text="' · ' + wage.notes"></span>
                                        </template>
                                    </p>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0">
                                    <!-- Paid / Unpaid 1-click toggle -->
                                    <form :action="wage.toggle_paid_url" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                :title="wage.is_paid ? '{{ __('admin.crew_wages.click_mark_unpaid') }}' : '{{ __('admin.crew_wages.click_mark_paid') }}'"
                                                :class="wage.is_paid
                                                    ? 'bg-[#E6F6EF] text-emerald-700 border-emerald-200/70 hover:bg-emerald-100'
                                                    : 'bg-amber-50 text-amber-700 border-amber-200/70 hover:bg-amber-100'"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-bold border transition cursor-pointer">
                                            <span x-text="wage.is_paid ? '✓ {{ __('admin.crew_wages.paid_badge') }}' : '{{ __('admin.crew_wages.unpaid_badge') }}'"></span>
                                        </button>
                                    </form>

                                    <span class="font-mono font-bold text-slate-900 text-xs sm:text-sm" x-text="wage.subtotal_formatted"></span>

                                    <button type="button"
                                            @click="triggerConfirm(
                                                '{{ __('admin.crew_wages.delete_title') }}',
                                                wage.wage_type_name + ' (' + wage.meters_formatted + ' · ' + wage.subtotal_formatted + ')',
                                                '{{ __('admin.crew_wages.internal_badge') }}',
                                                wage.delete_url,
                                                '{{ __('admin.crew_wages.delete_confirm_btn') }}',
                                                'bg-rose-600 hover:bg-rose-700 text-white',
                                                'warning',
                                                'DELETE'
                                            )"
                                            class="p-1.5 rounded-lg hover:bg-rose-50 text-slate-300 hover:text-rose-600 transition cursor-pointer active:scale-95">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <!-- Totals & Net Margin Footer -->
                        <template x-if="(activeDetail?.crew_wages && activeDetail.crew_wages.length > 0)">
                            <div class="pt-3 border-t border-[#DFE8E5] space-y-1.5">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-slate-700">{{ __('admin.crew_wages.total_wages') }}</span>
                                    <span class="font-mono font-extrabold text-slate-900 text-sm" x-text="activeDetail?.crew_wages_total_formatted"></span>
                                </div>
                                <div class="flex justify-between items-center text-[11px]">
                                    <span class="text-slate-500">{{ __('admin.crew_wages.paid_summary') }} / {{ __('admin.crew_wages.unpaid_summary') }}</span>
                                    <span class="font-mono font-semibold">
                                        <span class="text-emerald-700" x-text="activeDetail?.crew_wages_paid_formatted"></span>
                                        <span class="text-slate-300 mx-1">/</span>
                                        <span :class="(activeDetail?.crew_wages_unpaid_total || 0) > 0 ? 'text-amber-700' : 'text-slate-400'"
                                              x-text="activeDetail?.crew_wages_unpaid_formatted"></span>
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-1.5 border-t border-dashed border-[#E5ECE9]">
                                    <span class="text-slate-500 font-medium">{{ __('admin.crew_wages.net_after_wages') }}</span>
                                    <span class="font-mono font-bold text-brand-700" x-text="activeDetail?.net_after_wages_formatted"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
