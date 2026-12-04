    <!-- ================================================================== -->
    <!-- CONFIRMATION MODAL (MODERN REPLACEMENT FOR NATIVE BROWSER ALERT)   -->
    <!-- ================================================================== -->
    <div x-show="confirmModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="confirmModal.open = false"
         x-cloak>
        <div class="bg-white rounded-[28px] max-w-md w-full p-6 shadow-2xl border border-[#EAF0EE] space-y-4"
             @click.away="confirmModal.open = false"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 border"
                         :class="confirmModal.iconType === 'warning' ? 'bg-rose-50 text-rose-600 border-rose-100' : 'bg-brand-50 text-brand-600 border-brand-100'">
                        <template x-if="confirmModal.iconType === 'warning'">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </template>
                        <template x-if="confirmModal.iconType !== 'warning'">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"/>
                            </svg>
                        </template>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="confirmModal.title"></h3>
                        <p class="text-[11px] text-slate-400">Owner Action Confirmation</p>
                    </div>
                </div>
                <button type="button" @click="confirmModal.open = false" class="p-1.5 rounded-full text-slate-400 hover:bg-slate-100">✕</button>
            </div>

            <div class="space-y-3">
                <p class="text-xs sm:text-sm font-semibold text-slate-800 leading-relaxed" x-text="confirmModal.message"></p>
                <div class="p-3.5 bg-[#F6F8F7] rounded-2xl border border-[#E8EFED] text-[11px] text-slate-600 leading-normal" x-show="confirmModal.subtext">
                    <span x-text="confirmModal.subtext"></span>
                </div>
            </div>

            <form :action="confirmModal.actionUrl" method="POST" class="flex items-center gap-2.5 pt-2">
                @csrf
                <template x-if="confirmModal.method === 'DELETE'">
                    <input type="hidden" name="_method" value="DELETE">
                </template>
                <button type="button" @click="confirmModal.open = false"
                        class="flex-1 py-2.5 px-4 rounded-full border border-[#DCE5E2] text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer">
                    Cancel
                </button>
                <button type="submit" :class="confirmModal.btnClass"
                        class="flex-1 py-2.5 px-4 rounded-full font-bold text-xs transition shadow-sm cursor-pointer active:scale-95">
                    <span x-text="confirmModal.btnText"></span>
                </button>
            </form>
        </div>
    </div>

    <!-- ================================================================== -->
    <!-- RECORD PAYMENT / PARTIAL INSTALLMENT OR FULL SETTLEMENT MODAL      -->
    <!-- ================================================================== -->
    <div x-show="paymentModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         @keydown.escape.window="closePaymentModal()"
         x-cloak>
        <div class="bg-white rounded-[28px] max-w-md w-full p-6 shadow-2xl border border-[#EAF0EE] space-y-4"
             @click.away="closePaymentModal()"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-brand-50 text-brand-600 border border-brand-100 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-900">{{ __('admin.payment_modal.title') }}</h3>
                        <p class="text-[11px] text-slate-500 truncate" x-text="'#' + paymentModal.code + ' · ' + paymentModal.customerName"></p>
                    </div>
                </div>
                <button type="button" @click="closePaymentModal()"
                        class="w-8 h-8 rounded-full bg-[#F4F7F6] hover:bg-[#EAEFEA] text-slate-500 flex items-center justify-center transition cursor-pointer shrink-0">✕</button>
            </div>

            <!-- Financial Snapshot -->
            <div class="grid grid-cols-3 gap-2 p-3 rounded-2xl bg-[#F6F8F7] border border-[#E8EFED] text-[11px]">
                <div>
                    <p class="text-slate-400 font-medium">{{ __('admin.detail.grand_total') }}</p>
                    <p class="font-bold font-mono text-slate-800 mt-0.5" x-text="formatRupiah(paymentModal.grandTotal)"></p>
                </div>
                <div>
                    <p class="text-slate-400 font-medium">{{ __('admin.detail.amount_paid') }}</p>
                    <p class="font-bold font-mono text-emerald-700 mt-0.5" x-text="formatRupiah(paymentModal.amountPaid)"></p>
                </div>
                <div class="text-right">
                    <p class="text-slate-400 font-medium">{{ __('admin.detail.remaining_balance') }}</p>
                    <p class="font-bold font-mono text-amber-700 mt-0.5" x-text="formatRupiah(paymentModal.remainingBalance)"></p>
                </div>
            </div>

            <form :action="paymentModal.actionUrl" method="POST" @submit="validatePaymentModalSubmit($event)" class="space-y-4">
                @csrf
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-bold text-slate-700">{{ __('admin.payment_modal.amount_label') }} <span class="text-rose-500">*</span></label>
                        <button type="button"
                                x-show="!paymentModalIsFull"
                                @click="setPaymentModalFull()"
                                class="text-[11px] font-bold text-brand-700 hover:underline cursor-pointer">
                            {{ __('admin.payment_modal.fill_full_btn') }}
                        </button>
                    </div>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 select-none pointer-events-none">Rp</span>
                        <input type="hidden" name="payment_amount" :value="paymentModal.paymentAmount">
                        <input type="text"
                               inputmode="numeric"
                               :value="paymentModal.paymentDisplay"
                               @input="formatPaymentModalInput($event)"
                               placeholder="0"
                               required
                               class="w-full pl-10 pr-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] text-slate-900 font-mono text-sm font-bold focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 transition">
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">{{ __('admin.payment_modal.amount_hint') }}</p>
                    <p x-show="paymentModal.formError" x-cloak class="text-[11px] text-rose-600 font-semibold mt-1" x-text="paymentModal.formError"></p>
                </div>

                <!-- Live Outcome Preview -->
                <div class="p-3 rounded-2xl border text-xs leading-relaxed"
                     :class="paymentModalIsFull ? 'bg-[#E6F6EF] border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800'">
                    <template x-if="paymentModalIsFull">
                        <p class="font-semibold">{{ __('admin.payment_modal.preview_full') }}</p>
                    </template>
                    <template x-if="!paymentModalIsFull">
                        <p class="font-semibold"
                           x-text="'{{ __('admin.payment_modal.preview_partial', ['remaining' => '__REM__']) }}'.replace('__REM__', formatRupiah(paymentModalNewRemaining))"></p>
                    </template>
                </div>

                <div class="flex items-center gap-2.5 pt-1">
                    <button type="button" @click="closePaymentModal()"
                            class="flex-1 py-2.5 px-4 rounded-full border border-[#DCE5E2] text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer">
                        {{ __('admin.detail.cancel') }}
                    </button>
                    <button type="submit"
                            class="flex-1 py-2.5 px-4 rounded-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition shadow-pill cursor-pointer active:scale-95">
                        <span x-text="paymentModalIsFull ? '{{ __('admin.payment_modal.submit_full') }}' : '{{ __('admin.payment_modal.submit_partial') }}'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================================== -->
    <!-- MODAL: ADD / EDIT WEDDING PACKAGE                                  -->
    <!-- ================================================================== -->
    <div x-show="packageModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
         @keydown.escape.window="closePackageModal()"
         x-cloak>
        <div class="relative bg-white rounded-[28px] max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-[#EDF2F0] space-y-5 transform transition-all"
             @click.away="closePackageModal()"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">

            <!-- Modal Header -->
            <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#EFF4F2]">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-brand-50 border border-brand-100 text-brand-700 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight"
                            x-text="packageModal.isEdit ? 'Edit Wedding Package' : 'Create New Package'"></h3>
                        <p class="text-xs text-slate-500 mt-0.5"
                           x-text="packageModal.isEdit ? 'Update package specifications and pricing' : 'Add a new package to the official service catalog'"></p>
                    </div>
                </div>
                <button type="button" @click="closePackageModal()"
                        class="w-8 h-8 rounded-full bg-[#F4F7F6] hover:bg-[#EAEFEA] text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Form -->
            <form :action="packageModal.action" method="POST" class="space-y-4">
                @csrf
                <template x-if="packageModal.isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Package Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="packageModal.name" required
                           placeholder="e.g. Tenda Set, Paket 1, Diamond Royal"
                           class="w-full px-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-medium focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Base Price (IDR) <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 select-none pointer-events-none">Rp</span>
                        <input type="text"
                               inputmode="numeric"
                               :value="packageModal.display_price"
                               @input="formatPackagePriceInput($event)"
                               @blur="if (packageModal.base_price !== '' && packageModal.base_price !== null && packageModal.base_price !== undefined) { packageModal.display_price = new Intl.NumberFormat('id-ID').format(packageModal.base_price); $el.value = packageModal.display_price; }"
                               required
                               placeholder="7.000.000"
                               class="w-full pl-11 pr-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-semibold font-mono focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 transition">
                        <input type="hidden" name="base_price" :value="packageModal.base_price">
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Standard rate charged for the base duration of this package.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Description & Inclusions</label>
                    <textarea name="description" x-model="packageModal.description" rows="4"
                              placeholder="Describe tent sizes, chairs, tables, decorations, lighting, stage, etc."
                              class="w-full px-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-medium focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 transition resize-none"></textarea>
                    <p class="text-[11px] text-slate-400 mt-1">Displayed to clients and staff during booking review.</p>
                </div>

                <!-- Visibility Toggle: Public vs Internal / Vendor Only -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">{{ __('admin.services.visibility_label') }}</label>
                    <input type="hidden" name="is_public" :value="packageModal.is_public ? 1 : 0">
                    <div class="grid grid-cols-2 gap-1.5 p-1 rounded-2xl bg-[#F4F7F6] border border-[#E5ECE9]">
                        <button type="button" @click="packageModal.is_public = true"
                                :class="packageModal.is_public ? 'bg-brand-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                class="py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                            {{ __('admin.services.visibility_public') }}
                        </button>
                        <button type="button" @click="packageModal.is_public = false"
                                :class="!packageModal.is_public ? 'bg-amber-600 text-white shadow-xs font-bold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                                class="py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                            {{ __('admin.services.visibility_internal') }}
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1"
                       x-text="packageModal.is_public ? '{{ __('admin.services.visibility_public_hint') }}' : '{{ __('admin.services.visibility_internal_hint') }}'"></p>
                </div>

                <p x-show="addonModal.formError" x-cloak
                   class="text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200/80 rounded-2xl px-3.5 py-2.5"
                   x-text="addonModal.formError"></p>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#EFF4F2]">
                    <button type="button" @click="closePackageModal()"
                            class="px-5 py-2.5 rounded-full border border-[#DCE5E2] text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition shadow-pill active:scale-95 cursor-pointer">
                        <span x-text="packageModal.isEdit ? 'Save Changes' : 'Create Package'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================================== -->
    <!-- MODAL: ADD / EDIT ADD-ON FACILITY                                  -->
    <!-- ================================================================== -->
    <div x-show="addonModal.open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
         @keydown.escape.window="closeAddonModal()"
         x-cloak>
        <div class="relative bg-white rounded-[28px] max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-[#EDF2F0] space-y-5 transform transition-all"
             @click.away="closeAddonModal()"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">

            <!-- Modal Header -->
            <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#EFF4F2]">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-brand-50 border border-brand-100 text-brand-700 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight"
                            x-text="addonModal.isEdit ? 'Edit Add-on Facility' : 'Create New Add-on'"></h3>
                        <p class="text-xs text-slate-500 mt-0.5"
                           x-text="addonModal.isEdit ? 'Update add-on name, unit, and rental rate' : 'Introduce a new extra facility or equipment for events'"></p>
                    </div>
                </div>
                <button type="button" @click="closeAddonModal()"
                        class="w-8 h-8 rounded-full bg-[#F4F7F6] hover:bg-[#EAEFEA] text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Form -->
            <form :action="addonModal.action" method="POST" @submit="validateAddonModalSubmit($event)" class="space-y-4">
                @csrf
                <template x-if="addonModal.isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Add-on Item Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="addonModal.name" required
                           placeholder="e.g. Kursi Futura + Cover, Panggung Pelaminan"
                           class="w-full px-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-medium focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 transition">
                </div>

                <!-- Category Selector (Synced with Public Booking Form Tabs) -->
                <div class="relative" @click.away="addonModal.categoryMenuOpen = false">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">{{ __('admin.services.category_label') }} <span class="text-rose-500">*</span></label>
                    <input type="hidden" name="category" :value="addonModal.category">
                    <button type="button"
                            @click="addonModal.categoryMenuOpen = !addonModal.categoryMenuOpen; addonModal.unitMenuOpen = false"
                            class="w-full px-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] hover:bg-white text-xs sm:text-sm font-medium flex items-center justify-between gap-2 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition cursor-pointer">
                        <span :class="addonModal.category ? 'text-slate-900' : 'text-slate-400'"
                              x-text="selectedAddonCategoryLabel || '{{ __('admin.services.category_placeholder') }}'"></span>
                        <svg class="w-4 h-4 text-slate-400 transition-transform duration-150 shrink-0"
                             :class="addonModal.categoryMenuOpen ? 'rotate-180 text-brand-600' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="addonModal.categoryMenuOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                         class="absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-[#E2EAE7] shadow-xl p-1.5 z-30 space-y-0.5 max-h-56 overflow-y-auto"
                         x-cloak>
                        <template x-for="cat in addonCategories" :key="cat.key">
                            <button type="button"
                                    @click="selectAddonCategory(cat.key)"
                                    :class="addonModal.category === cat.key ? 'bg-brand-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-[#F6F8F7] font-medium'"
                                    class="w-full px-3 py-2 rounded-xl text-left text-xs flex items-center justify-between transition cursor-pointer">
                                <span x-text="cat.label"></span>
                                <svg x-show="addonModal.category === cat.key" class="w-3.5 h-3.5 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1">{{ __('admin.services.category_hint') }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="relative" @click.away="addonModal.unitMenuOpen = false">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Unit Measurement <span class="text-rose-500">*</span></label>
                            <button type="button"
                                    x-show="addonModal.isCustomUnit"
                                    @click="addonModal.isCustomUnit = false; addonModal.unit = ''; addonModal.unitMenuOpen = true"
                                    class="text-[10px] font-bold text-brand-600 hover:underline cursor-pointer">
                                {{ __('admin.services.unit_preset_btn') }}
                            </button>
                        </div>

                        <!-- Preset Unit Dropdown -->
                        <template x-if="!addonModal.isCustomUnit">
                            <div class="relative">
                                <input type="hidden" name="unit" :value="addonModal.unit">
                                <button type="button"
                                        @click="addonModal.unitMenuOpen = !addonModal.unitMenuOpen; addonModal.categoryMenuOpen = false"
                                        class="w-full px-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] hover:bg-white text-xs sm:text-sm font-medium flex items-center justify-between gap-2 focus:outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 transition cursor-pointer">
                                    <span :class="addonModal.unit ? 'text-slate-900' : 'text-slate-400'"
                                          x-text="addonModal.unit || '{{ __('admin.services.unit_placeholder') }}'"></span>
                                    <svg class="w-4 h-4 text-slate-400 transition-transform duration-150 shrink-0"
                                         :class="addonModal.unitMenuOpen ? 'rotate-180 text-brand-600' : ''"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="addonModal.unitMenuOpen"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                     class="absolute left-0 right-0 bottom-full mb-1.5 bg-white rounded-2xl border border-[#E2EAE7] shadow-xl p-1.5 z-40 space-y-0.5 max-h-56 overflow-y-auto"
                                     x-cloak>
                                    <template x-for="u in addonUnitPresets" :key="u">
                                        <button type="button"
                                                @click="selectAddonUnit(u)"
                                                :class="addonModal.unit === u ? 'bg-brand-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-[#F6F8F7] font-medium'"
                                                class="w-full px-3 py-2 rounded-xl text-left text-xs flex items-center justify-between transition cursor-pointer">
                                            <span x-text="u"></span>
                                            <svg x-show="addonModal.unit === u" class="w-3.5 h-3.5 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                    </template>
                                    <div class="border-t border-[#EFF4F2] my-1 pt-1">
                                        <button type="button"
                                                @click="selectCustomAddonUnit()"
                                                class="w-full px-3 py-2 rounded-xl text-left text-xs font-semibold text-brand-600 hover:bg-brand-50 transition cursor-pointer">
                                            {{ __('admin.services.unit_custom_option') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Custom Unit Fallback Input -->
                        <template x-if="addonModal.isCustomUnit">
                            <input type="text" name="unit" x-model="addonModal.unit" required
                                   placeholder="{{ __('admin.services.unit_custom_ph') }}"
                                   class="w-full px-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-medium focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 transition">
                        </template>
                        <p class="text-[10px] text-slate-400 mt-1">E.g., "pcs", "set", "unit", "meter", "hari".</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">Unit Price (IDR) <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 select-none pointer-events-none">Rp</span>
                            <input type="text"
                                   inputmode="numeric"
                                   :value="addonModal.display_price"
                                   @input="formatAddonPriceInput($event)"
                                   @blur="if (addonModal.unit_price) { addonModal.display_price = new Intl.NumberFormat('id-ID').format(addonModal.unit_price); $el.value = addonModal.display_price; }"
                                   required
                                   placeholder="15.000"
                                   class="w-full pl-11 pr-4 py-2.5 rounded-2xl border border-[#E2EAE7] bg-[#FBFDFD] text-slate-900 placeholder:text-slate-400 text-xs sm:text-sm font-semibold font-mono focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/20 transition">
                            <input type="hidden" name="unit_price" :value="addonModal.unit_price">
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">Cost per individual unit.</p>
                    </div>
                </div>

                <p x-show="addonModal.formError" x-cloak
                   class="text-xs font-semibold text-rose-600 bg-rose-50 border border-rose-200/80 rounded-2xl px-3.5 py-2.5"
                   x-text="addonModal.formError"></p>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-[#EFF4F2]">
                    <button type="button" @click="closeAddonModal()"
                            class="px-5 py-2.5 rounded-full border border-[#DCE5E2] text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition shadow-pill active:scale-95 cursor-pointer">
                        <span x-text="addonModal.isEdit ? 'Save Changes' : 'Create Add-on'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
