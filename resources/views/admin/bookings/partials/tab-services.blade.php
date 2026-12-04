    <!-- ================================================================== -->
    <!-- TAB 5: SERVICES (REAL PACKAGES & ADD-ONS FROM MASTER DATA)         -->
    <!-- ================================================================== -->
    <div x-show="$store.nav.tab === 'services'"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="space-y-5"
         x-cloak>

        <!-- Top Toolbar -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="inline-flex items-center gap-1 bg-white p-1 rounded-full border border-[#E7EEEC] w-full sm:w-auto">
                    <button type="button" @click="switchServiceSubTab('packages')"
                            :class="serviceSubTab === 'packages' ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="flex-1 sm:flex-none px-4 py-2 rounded-full text-xs font-semibold transition cursor-pointer">
                        {{ __('admin.services.tab_packages') }} (<span x-text="packageCounts.active"></span>)
                    </button>
                    <button type="button" @click="switchServiceSubTab('addons')"
                            :class="serviceSubTab === 'addons' ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="flex-1 sm:flex-none px-4 py-2 rounded-full text-xs font-semibold transition cursor-pointer">
                        {{ __('admin.services.tab_addons') }} (<span x-text="addonCounts.active"></span>)
                    </button>
                </div>

                <div class="relative flex items-center bg-white rounded-full border border-[#E7EEEC] w-full sm:w-64">
                    <svg class="w-4 h-4 text-slate-400 absolute left-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.2-5.2m2.2-4.8a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" x-model="serviceSearch" placeholder="{{ __('admin.services.search_placeholder') }}"
                           class="w-full bg-transparent pl-10 pr-4 py-2.5 text-xs text-slate-700 placeholder-slate-400 focus:outline-none">
                </div>
            </div>

            <button type="button"
                    @click="serviceSubTab === 'packages' ? openPackageModal() : openAddonModal()"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition shadow-pill shrink-0 cursor-pointer active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span x-text="serviceSubTab === 'packages' ? '{{ __('admin.services.add_package') }}' : '{{ __('admin.services.add_addon') }}'"></span>
            </button>
        </div>

        <!-- ============================================================== -->
        <!-- SUB-TAB 1: WEDDING PACKAGES                                    -->
        <!-- ============================================================== -->
        <div x-show="serviceSubTab === 'packages'" class="space-y-4">
            <!-- Status + Visibility Filter Bar (Matches Equipment & Add-ons Toolbar Symmetry) -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <!-- Status Toggle -->
                <div class="inline-flex items-center gap-1.5 w-full sm:w-auto">
                    <button type="button" @click="packageStatusFilter = 'active'"
                            :class="packageStatusFilter === 'active' ? 'bg-brand-600 text-white border-brand-600 shadow-xs' : 'bg-white text-slate-600 border-[#E7EEEC] hover:border-brand-300'"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border text-xs font-semibold transition cursor-pointer">
                        <span>{{ __('admin.services.filter_active') }}</span>
                        <span class="text-[11px] opacity-80" x-text="'(' + packageCounts.active + ')'"></span>
                    </button>
                    <button type="button" @click="packageStatusFilter = 'archived'"
                            :class="packageStatusFilter === 'archived' ? 'bg-slate-800 text-white border-slate-800 shadow-xs' : 'bg-white text-slate-500 border-[#E7EEEC] hover:border-slate-300'"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border text-xs font-semibold transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        <span>{{ __('admin.services.filter_archived') }}</span>
                        <span class="text-[11px] opacity-80" x-text="'(' + packageCounts.archived + ')'"></span>
                    </button>
                </div>

                <!-- Visibility Dropdown -->
                <div class="relative w-full sm:w-60" @click.away="packageVisibilityMenuOpen = false">
                    <button type="button"
                            @click="packageVisibilityMenuOpen = !packageVisibilityMenuOpen"
                            :class="packageVisibilityFilter !== 'all' ? 'border-brand-300 text-brand-700' : 'border-[#E7EEEC] text-slate-700'"
                            class="w-full flex items-center justify-between gap-2 px-4 py-2 rounded-full bg-white border hover:border-brand-300 text-xs font-semibold transition cursor-pointer">
                        <span class="inline-flex items-center gap-2 min-w-0 truncate">
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            <span class="truncate" x-text="selectedPackageVisibilityLabel"></span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0"
                             :class="packageVisibilityMenuOpen ? 'rotate-180 text-brand-600' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="packageVisibilityMenuOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                         class="absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-[#E7EEEC] shadow-xl p-1.5 z-30 space-y-0.5"
                         x-cloak>
                        <button type="button"
                                @click="packageVisibilityFilter = 'all'; packageVisibilityMenuOpen = false"
                                :class="packageVisibilityFilter === 'all' ? 'bg-brand-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-[#F6F8F7] font-medium'"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs flex items-center justify-between transition cursor-pointer">
                            <span>{{ __('admin.services.filter_all_visibility') }}</span>
                            <span class="text-[11px] opacity-75" x-text="packageVisibilityCount('all')"></span>
                        </button>
                        <button type="button"
                                @click="packageVisibilityFilter = 'public'; packageVisibilityMenuOpen = false"
                                :class="packageVisibilityFilter === 'public' ? 'bg-brand-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-[#F6F8F7] font-medium'"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs flex items-center justify-between transition cursor-pointer">
                            <span>{{ __('admin.services.filter_public') }}</span>
                            <span class="text-[11px] opacity-75" x-text="packageVisibilityCount('public')"></span>
                        </button>
                        <button type="button"
                                @click="packageVisibilityFilter = 'internal'; packageVisibilityMenuOpen = false"
                                :class="packageVisibilityFilter === 'internal' ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-700 hover:bg-[#F6F8F7] font-medium'"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs flex items-center justify-between transition cursor-pointer">
                            <span>{{ __('admin.services.filter_internal') }}</span>
                            <span class="text-[11px] opacity-75" x-text="packageVisibilityCount('internal')"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Packages Grid -->
            <div x-show="filteredPackages.length > 0" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <template x-for="pkg in filteredPackages" :key="pkg.id">
                    <div :class="!pkg.is_active ? 'opacity-85 border-dashed border-slate-300' : 'border-[#EDF2F0] hover:border-brand-300'"
                         class="bg-white rounded-[28px] p-6 shadow-card border flex flex-col justify-between space-y-5 transition">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-brand-50 text-brand-600"
                                      x-text="'Booked ' + pkg.booked_count + 'x'"></span>

                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span x-show="!pkg.is_active"
                                          class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        {{ __('admin.services.archived_badge') }}
                                    </span>
                                    <span x-show="pkg.is_active && pkg.is_public"
                                          class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-[#E6F6EF] text-emerald-700">
                                        {{ __('admin.services.public_badge') }}
                                    </span>
                                    <span x-show="pkg.is_active && !pkg.is_public"
                                          class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200/70">
                                        {{ __('admin.services.internal_badge') }}
                                    </span>
                                </div>
                            </div>

                            <div>
                                <h3 class="text-[17px] font-bold text-slate-900" x-text="pkg.name"></h3>
                                <p class="text-2xl font-extrabold text-brand-600 tracking-tight mt-2" x-text="pkg.price_formatted"></p>
                            </div>

                            <p class="text-xs text-slate-500 leading-relaxed pt-2 border-t border-[#EFF4F2]" x-text="pkg.description"></p>
                        </div>

                        <!-- Explicit Action Bar: Edit · Archive/Restore · Delete (if unused) -->
                        <div class="flex items-center gap-2 pt-1">
                            <button type="button"
                                    @click="openPackageModal(pkg)"
                                    class="flex-1 py-2.5 px-3.5 rounded-full border border-[#E5ECE9] hover:bg-[#F6F8F7] hover:border-brand-300 hover:text-brand-700 text-xs font-semibold text-slate-700 text-center transition cursor-pointer active:scale-[0.99]">
                                {{ __('admin.services.edit_package') }}
                            </button>

                            <form :action="pkg.toggle_url" method="POST" class="shrink-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        :title="pkg.is_active ? '{{ __('admin.services.archive') }}' : '{{ __('admin.services.restore') }}'"
                                        :class="pkg.is_active ? 'bg-transparent border-[#E5ECE9] text-slate-600 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700' : 'border-emerald-200 bg-[#E6F6EF] text-emerald-700 hover:bg-emerald-100'"
                                        class="inline-flex items-center gap-1.5 py-2.5 px-3.5 rounded-full border text-xs font-semibold transition cursor-pointer active:scale-95">
                                    <template x-if="pkg.is_active">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                    </template>
                                    <template x-if="!pkg.is_active">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </template>
                                    <span x-text="pkg.is_active ? '{{ __('admin.services.archive') }}' : '{{ __('admin.services.restore') }}'"></span>
                                </button>
                            </form>

                            <button type="button"
                                    x-show="!pkg.is_active && pkg.can_delete"
                                    @click="triggerConfirm('{{ __('admin.services.delete_pkg_title') }}', '{{ __('admin.services.delete_pkg_msg', ['name' => '__NAME__']) }}'.replace('__NAME__', pkg.name), '{{ __('admin.services.delete_pkg_warn') }}', pkg.delete_url, '{{ __('admin.services.delete_confirm_btn') }}', 'bg-rose-600 hover:bg-rose-700 text-white', 'warning', 'DELETE')"
                                    title="{{ __('admin.services.delete') }}"
                                    class="w-9 h-9 rounded-full border border-rose-200/80 text-rose-500 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300 flex items-center justify-center transition shrink-0 cursor-pointer active:scale-95">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>

                            <span x-show="!pkg.is_active && !pkg.can_delete"
                                  title="{{ __('admin.services.delete_locked_hint') }}"
                                  class="w-9 h-9 rounded-full border border-[#E5ECE9] text-slate-400 flex items-center justify-center shrink-0 cursor-help">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            </span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Packages Empty State -->
            <div x-show="filteredPackages.length === 0"
                 class="bg-white rounded-[28px] p-10 border border-[#EDF2F0] text-center space-y-2">
                <p class="text-sm font-bold text-slate-800">{{ __('admin.services.empty_packages_title') }}</p>
                <p class="text-xs text-slate-500">{{ __('admin.services.empty_packages_desc') }}</p>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- SUB-TAB 2: EQUIPMENT & ADD-ONS                                 -->
        <!-- ============================================================== -->
        <div x-show="serviceSubTab === 'addons'" class="space-y-4" x-cloak>
            <!-- Status + Category Filter Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <!-- Status Toggle -->
                <div class="inline-flex items-center gap-1.5 w-full sm:w-auto">
                    <button type="button" @click="addonStatusFilter = 'active'"
                            :class="addonStatusFilter === 'active' ? 'bg-brand-600 text-white border-brand-600 shadow-xs' : 'bg-white text-slate-600 border-[#E7EEEC] hover:border-brand-300'"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border text-xs font-semibold transition cursor-pointer">
                        <span>{{ __('admin.services.filter_active') }}</span>
                        <span class="text-[11px] opacity-80" x-text="'(' + addonCounts.active + ')'"></span>
                    </button>
                    <button type="button" @click="addonStatusFilter = 'archived'"
                            :class="addonStatusFilter === 'archived' ? 'bg-slate-800 text-white border-slate-800 shadow-xs' : 'bg-white text-slate-500 border-[#E7EEEC] hover:border-slate-300'"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border text-xs font-semibold transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        <span>{{ __('admin.services.filter_archived') }}</span>
                        <span class="text-[11px] opacity-80" x-text="'(' + addonCounts.archived + ')'"></span>
                    </button>
                </div>

                <!-- Official Category Dropdown (Compact on Mobile & Desktop, 100% synced with Public Booking Form) -->
                <div class="relative w-full sm:w-60" @click.away="addonCategoryMenuOpen = false">
                    <button type="button"
                            @click="addonCategoryMenuOpen = !addonCategoryMenuOpen"
                            :class="addonCategoryFilter !== 'all' ? 'border-brand-300 text-brand-700' : 'border-[#E7EEEC] text-slate-700'"
                            class="w-full flex items-center justify-between gap-2 px-4 py-2 rounded-full bg-white border hover:border-brand-300 text-xs font-semibold transition cursor-pointer">
                        <span class="inline-flex items-center gap-2 min-w-0 truncate">
                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            <span class="truncate" x-text="selectedAddonCategoryFilterLabel"></span>
                        </span>
                        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150 shrink-0"
                             :class="addonCategoryMenuOpen ? 'rotate-180 text-brand-600' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="addonCategoryMenuOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                         class="absolute left-0 right-0 mt-1.5 bg-white rounded-2xl border border-[#E7EEEC] shadow-xl p-1.5 z-30 space-y-0.5"
                         x-cloak>
                        <button type="button"
                                @click="addonCategoryFilter = 'all'; addonCategoryMenuOpen = false"
                                :class="addonCategoryFilter === 'all' ? 'bg-brand-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-[#F6F8F7] font-medium'"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs flex items-center justify-between transition cursor-pointer">
                            <span>{{ __('admin.services.filter_all_categories') }}</span>
                            <span class="text-[11px] opacity-75" x-text="addonCategoryCount('all')"></span>
                        </button>
                        <template x-for="cat in addonCategories" :key="cat.key">
                            <button type="button"
                                    @click="addonCategoryFilter = cat.key; addonCategoryMenuOpen = false"
                                    :class="addonCategoryFilter === cat.key ? 'bg-brand-50 text-brand-700 font-bold' : 'text-slate-700 hover:bg-[#F6F8F7] font-medium'"
                                    class="w-full px-3 py-2 rounded-xl text-left text-xs flex items-center justify-between transition cursor-pointer">
                                <span x-text="cat.label"></span>
                                <span class="text-[11px] opacity-75" x-text="addonCategoryCount(cat.key)"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Add-ons Grid -->
            <div x-show="filteredAddons.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <template x-for="addon in filteredAddons" :key="addon.id">
                    <div :class="!addon.is_active ? 'opacity-85 border-dashed border-slate-300' : 'border-[#EDF2F0] hover:border-brand-300'"
                         class="bg-white rounded-[24px] p-5 shadow-card border transition flex flex-col justify-between gap-4">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-brand-600 bg-brand-50 px-2.5 py-0.5 rounded-full"
                                          x-text="addon.category_label"></span>
                                    <span x-show="!addon.is_active"
                                          class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                        {{ __('admin.services.archived_badge') }}
                                    </span>
                                </div>
                                <span class="text-[10px] font-semibold text-slate-400"
                                      x-text="addon.used_count > 0 ? addon.used_count + '× · ' + addon.unit : 'Unit: ' + addon.unit"></span>
                            </div>

                            <div>
                                <h3 class="text-sm font-bold text-slate-900 leading-snug" x-text="addon.name"></h3>
                                <div class="mt-1.5 flex items-baseline gap-1">
                                    <span class="text-base font-extrabold text-brand-600" x-text="addon.price_formatted"></span>
                                    <span class="text-[11px] text-slate-400" x-text="'/ ' + addon.unit"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Explicit Action Bar: Edit · Archive/Restore · Delete (if unused) -->
                        <div class="pt-3 border-t border-[#EFF4F2] flex items-center gap-2">
                            <button type="button"
                                    @click="openAddonModal(addon)"
                                    class="flex-1 py-2 px-3 rounded-full border border-[#E5ECE9] hover:bg-[#F6F8F7] hover:border-brand-300 hover:text-brand-700 text-xs font-semibold text-slate-700 text-center transition cursor-pointer active:scale-[0.99]">
                                {{ __('admin.services.edit_addon') }}
                            </button>

                            <form :action="addon.toggle_url" method="POST" class="shrink-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        :title="addon.is_active ? '{{ __('admin.services.archive') }}' : '{{ __('admin.services.restore') }}'"
                                        :class="addon.is_active ? 'bg-transparent border-[#E5ECE9] text-slate-600 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700' : 'border-emerald-200 bg-[#E6F6EF] text-emerald-700 hover:bg-emerald-100'"
                                        class="inline-flex items-center gap-1.5 py-2 px-3 rounded-full border text-xs font-semibold transition cursor-pointer active:scale-95">
                                    <template x-if="addon.is_active">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                    </template>
                                    <template x-if="!addon.is_active">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    </template>
                                    <span x-text="addon.is_active ? '{{ __('admin.services.archive') }}' : '{{ __('admin.services.restore') }}'"></span>
                                </button>
                            </form>

                            <button type="button"
                                    x-show="!addon.is_active && addon.can_delete"
                                    @click="triggerConfirm('{{ __('admin.services.delete_addon_title') }}', '{{ __('admin.services.delete_addon_msg', ['name' => '__NAME__']) }}'.replace('__NAME__', addon.name), '{{ __('admin.services.delete_addon_warn') }}', addon.delete_url, '{{ __('admin.services.delete_confirm_btn') }}', 'bg-rose-600 hover:bg-rose-700 text-white', 'warning', 'DELETE')"
                                    title="{{ __('admin.services.delete') }}"
                                    class="w-8 h-8 rounded-full border border-rose-200/80 text-rose-500 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300 flex items-center justify-center transition shrink-0 cursor-pointer active:scale-95">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>

                            <span x-show="!addon.is_active && !addon.can_delete"
                                  title="{{ __('admin.services.delete_locked_hint') }}"
                                  class="w-8 h-8 rounded-full border border-[#E5ECE9] text-slate-400 flex items-center justify-center shrink-0 cursor-help">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            </span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Add-ons Empty State -->
            <div x-show="filteredAddons.length === 0"
                 class="bg-white rounded-[24px] p-10 border border-[#EDF2F0] text-center space-y-2">
                <p class="text-sm font-bold text-slate-800">{{ __('admin.services.empty_addons_title') }}</p>
                <p class="text-xs text-slate-500">{{ __('admin.services.empty_addons_desc') }}</p>
            </div>
        </div>
    </div>

