/**
 * NK Barokah Admin Dashboard - Alpine.js State & Controller
 * Registered via Alpine.data('adminDashboard', (config) => ({ ... }))
 */
document.addEventListener('alpine:init', () => {
    Alpine.data('adminDashboard', (config = {}) => ({
        isOwner: config.isOwner !== undefined ? Boolean(config.isOwner) : true,
        locale: config.locale || 'en',
        i18n: config.i18n || {},
        allBookings: config.allBookings || [],
        clientsList: config.clientsList || [],
        packagesList: config.packagesList || [],
        addonsList: config.addonsList || [],
        addonCategories: Object.entries(config.addonCategories || {}).map(([key, label]) => ({ key, label })),
        crewWagesList: config.crewWagesList || [],
        liveMetrics: config.metrics || {},
        liveSyncUrl: config.liveSyncUrl || '',
        syncSignature: config.initialSyncSignature || '',
        _syncInFlight: false,
        _lastSyncCheckAt: 0,
        _syncTimer: null,
        wageSearch: '',
        wageFilter: 'all',
        wageFilterOpen: false,
        crewWageModal: {
            open: false,
            bookingDropdownOpen: false,
            bookingSearch: '',
            booking_id: '',
            booking_code: '',
            booking_label: '',
            wage_type_name: '',
            unit: 'm²',
            length_m: '',
            width_m: '',
            meters: '',
            rate_per_meter: 0,
            display_rate: '',
            notes: ''
        },
        openCrewWageModal(booking = null) {
            this.crewWageModal = {
                open: true,
                bookingDropdownOpen: false,
                bookingSearch: '',
                booking_id: booking ? booking.id : '',
                booking_code: booking ? booking.code : '',
                booking_label: booking ? booking.name : '',
                wage_type_name: '',
                unit: 'm²',
                length_m: '',
                width_m: '',
                meters: '',
                rate_per_meter: 0,
                display_rate: '',
                notes: ''
            };
        },
        closeCrewWageModal() {
            this.crewWageModal.open = false;
            this.crewWageModal.bookingDropdownOpen = false;
        },
        selectWageBooking(b) {
            this.crewWageModal.booking_id = b.id;
            this.crewWageModal.booking_code = b.code;
            this.crewWageModal.booking_label = b.name;
            this.crewWageModal.bookingDropdownOpen = false;
            this.crewWageModal.bookingSearch = '';
        },
        recalcWageModalArea() {
            const p = parseFloat(String(this.crewWageModal.length_m).replace(',', '.'));
            const l = parseFloat(String(this.crewWageModal.width_m).replace(',', '.'));
            if (!isNaN(p) && p > 0 && !isNaN(l) && l > 0) {
                this.crewWageModal.meters = String(Math.round(p * l * 100) / 100);
            }
        },
        formatCrewWageRateInput(e) {
            const clean = e.target.value.replace(/\D/g, '');
            if (!clean) {
                this.crewWageModal.rate_per_meter = 0;
                this.crewWageModal.display_rate = '';
                e.target.value = '';
                return;
            }
            const num = parseInt(clean, 10) || 0;
            this.crewWageModal.rate_per_meter = num;
            this.crewWageModal.display_rate = new Intl.NumberFormat('id-ID').format(num);
            e.target.value = this.crewWageModal.display_rate;
        },
        get crewWagePreviewMeters() {
            const m = parseFloat(String(this.crewWageModal.meters).replace(',', '.'));
            return (!isNaN(m) && m > 0) ? m : 0;
        },
        get crewWagePreviewSubtotal() {
            return Math.round(this.crewWagePreviewMeters * (this.crewWageModal.rate_per_meter || 0));
        },
        get filteredEligibleWageBookings() {
            const eligible = (this.allBookings || []).filter(b => b.raw_status !== 'rejected');
            const q = (this.crewWageModal.bookingSearch || '').trim().toLowerCase();
            if (!q) return eligible;
            return eligible.filter(b =>
                (b.name || '').toLowerCase().includes(q)
                || (b.code || '').toLowerCase().includes(q)
                || (b.service || '').toLowerCase().includes(q)
            );
        },
        get filteredCrewWages() {
            const q = (this.wageSearch || '').trim().toLowerCase();
            return (this.crewWagesList || []).filter(w => {
                if (this.wageFilter === 'paid' && !w.is_paid) return false;
                if (this.wageFilter === 'unpaid' && w.is_paid) return false;
                if (!q) return true;
                return (w.client_name || '').toLowerCase().includes(q)
                    || (w.invoice_code || '').toLowerCase().includes(q)
                    || (w.wage_type_name || '').toLowerCase().includes(q)
                    || (w.notes || '').toLowerCase().includes(q);
            });
        },
        openBookingById(bookingId) {
            const target = (this.allBookings || []).find(b => String(b.id) === String(bookingId));
            if (target) {
                this.openDetail(target);
            }
        },

        // Cash Flow & Financial Report State
        cashFlowTransactions: config.cashFlowTransactions || [],
        cashFlowExcelBaseUrl: config.cashFlowExcelBaseUrl || '/admin/finance/export-excel',
        cashFlowExpenseCategories: config.cashFlowExpenseCategories || [],
        cashFlowIncomeCategories: config.cashFlowIncomeCategories || [],
        cfPeriod: 'all',
        cfPeriodOpen: false,
        cfStartDate: '',
        cfEndDate: '',
        cfSearch: '',
        cfType: 'all',
        cfTypeOpen: false,
        cfSource: 'all',
        cfSourceOpen: false,
        cashFlowModal: {
            open: false,
            type: 'expense',
            transaction_date: config.todayIso || '',
            category: '',
            categoryDropdownOpen: false,
            isCustomCategory: false,
            description: '',
            amount: 0,
            display_amount: '',
            payment_method: 'transfer',
            booking_id: '',
            booking_code: '',
            booking_label: '',
            bookingDropdownOpen: false,
            bookingSearch: '',
            notes: ''
        },
        openCashFlowModal(defaultType = 'expense') {
            this.cashFlowModal = {
                open: true,
                type: defaultType === 'income' ? 'income' : 'expense',
                transaction_date: this.todayIso || '',
                category: '',
                categoryDropdownOpen: false,
                isCustomCategory: false,
                description: '',
                amount: 0,
                display_amount: '',
                payment_method: 'transfer',
                booking_id: '',
                booking_code: '',
                booking_label: '',
                bookingDropdownOpen: false,
                bookingSearch: '',
                notes: ''
            };
        },
        closeCashFlowModal() {
            this.closeDatePicker(false);
            this.cashFlowModal.open = false;
            this.cashFlowModal.categoryDropdownOpen = false;
            this.cashFlowModal.bookingDropdownOpen = false;
        },
        setCashFlowModalType(nextType) {
            this.cashFlowModal.type = nextType === 'income' ? 'income' : 'expense';
            this.cashFlowModal.category = '';
            this.cashFlowModal.isCustomCategory = false;
            this.cashFlowModal.categoryDropdownOpen = false;
        },
        selectCashFlowCategory(cat) {
            this.cashFlowModal.category = cat;
            this.cashFlowModal.isCustomCategory = false;
            this.cashFlowModal.categoryDropdownOpen = false;
        },
        selectCustomCashFlowCategory() {
            this.cashFlowModal.category = '';
            this.cashFlowModal.isCustomCategory = true;
            this.cashFlowModal.categoryDropdownOpen = false;
        },
        formatCashFlowAmountInput(e) {
            const clean = e.target.value.replace(/\D/g, '');
            if (!clean) {
                this.cashFlowModal.amount = 0;
                this.cashFlowModal.display_amount = '';
                e.target.value = '';
                return;
            }
            const num = parseInt(clean, 10) || 0;
            this.cashFlowModal.amount = num;
            this.cashFlowModal.display_amount = new Intl.NumberFormat('id-ID').format(num);
            e.target.value = this.cashFlowModal.display_amount;
        },
        selectCashFlowBooking(b) {
            this.cashFlowModal.booking_id = String(b.id);
            this.cashFlowModal.booking_code = b.code;
            this.cashFlowModal.booking_label = b.name;
            this.cashFlowModal.bookingDropdownOpen = false;
            this.cashFlowModal.bookingSearch = '';
        },
        get cashFlowCategoryPresets() {
            return this.cashFlowModal.type === 'income'
                ? this.cashFlowIncomeCategories
                : this.cashFlowExpenseCategories;
        },
        get filteredCashFlowBookings() {
            const list = (this.allBookings || []).filter(b => b.raw_status !== 'rejected');
            const q = (this.cashFlowModal.bookingSearch || '').trim().toLowerCase();
            if (!q) return list.slice(0, 20);
            return list.filter(b =>
                (b.name || '').toLowerCase().includes(q)
                || (b.code || '').toLowerCase().includes(q)
            ).slice(0, 20);
        },
        formatRupiah(value) {
            const num = Math.round(Number(value) || 0);
            const prefix = num < 0 ? '-Rp ' : 'Rp ';
            return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(num));
        },
        get cashFlowPeriodBounds() {
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            const y = now.getFullYear();
            const m = now.getMonth() + 1;
            const lastDayOf = (yr, mo) => new Date(yr, mo, 0).getDate();

            if (this.cfPeriod === 'this_month') {
                return { start: `${y}-${pad(m)}-01`, end: `${y}-${pad(m)}-${pad(lastDayOf(y, m))}` };
            }
            if (this.cfPeriod === 'last_month') {
                const prevY = m === 1 ? y - 1 : y;
                const prevM = m === 1 ? 12 : m - 1;
                return { start: `${prevY}-${pad(prevM)}-01`, end: `${prevY}-${pad(prevM)}-${pad(lastDayOf(prevY, prevM))}` };
            }
            if (this.cfPeriod === 'this_year') {
                return { start: `${y}-01-01`, end: `${y}-12-31` };
            }
            if (this.cfPeriod === 'custom') {
                let s = this.cfStartDate || null;
                let e = this.cfEndDate || null;
                if (s && e && s > e) {
                    const tmp = s; s = e; e = tmp;
                }
                return { start: s, end: e };
            }
            return { start: null, end: null };
        },
        get periodCashFlowTransactions() {
            const { start, end } = this.cashFlowPeriodBounds;
            let running = 0;
            return (this.cashFlowTransactions || [])
                .filter(tx => {
                    if (start && tx.date < start) return false;
                    if (end && tx.date > end) return false;
                    return true;
                })
                .map(tx => {
                    const cin = Number(tx.cash_in) || 0;
                    const cout = Number(tx.cash_out) || 0;
                    running += (cin - cout);
                    return { ...tx, running_balance: running };
                });
        },
        get cashFlowStats() {
            const list = this.periodCashFlowTransactions;
            let totalIn = 0;
            let totalOut = 0;
            let inCount = 0;
            let outCount = 0;
            const catInMap = {};
            const catOutMap = {};

            list.forEach(tx => {
                const cin = Number(tx.cash_in) || 0;
                const cout = Number(tx.cash_out) || 0;
                if (cin > 0) {
                    totalIn += cin;
                    inCount++;
                    catInMap[tx.category] = (catInMap[tx.category] || 0) + cin;
                }
                if (cout > 0) {
                    totalOut += cout;
                    outCount++;
                    catOutMap[tx.category] = (catOutMap[tx.category] || 0) + cout;
                }
            });

            const toCatList = (map, sum) => Object.entries(map)
                .map(([name, total]) => ({
                    name,
                    total,
                    percent: sum > 0 ? Math.round((total / sum) * 1000) / 10 : 0
                }))
                .sort((a, b) => b.total - a.total);

            const net = totalIn - totalOut;
            const margin = totalIn > 0 ? Math.round((net / totalIn) * 1000) / 10 : 0;

            return {
                totalIn,
                totalOut,
                inCount,
                outCount,
                net,
                margin,
                categoriesIn: toCatList(catInMap, totalIn),
                categoriesOut: toCatList(catOutMap, totalOut)
            };
        },
        get filteredCashFlowUi() {
            const q = (this.cfSearch || '').trim().toLowerCase();
            return [...this.periodCashFlowTransactions]
                .reverse()
                .filter(tx => {
                    if (this.cfType !== 'all' && tx.type !== this.cfType) return false;
                    if (this.cfSource !== 'all' && tx.source !== this.cfSource) return false;
                    if (!q) return true;
                    return (tx.description || '').toLowerCase().includes(q)
                        || (tx.category || '').toLowerCase().includes(q)
                        || (tx.reference || '').toLowerCase().includes(q)
                        || (tx.notes || '').toLowerCase().includes(q);
                });
        },
        get cashFlowExcelUrl() {
            const params = new URLSearchParams();
            params.set('period', this.cfPeriod || 'all');
            if (this.cfPeriod === 'custom') {
                if (this.cfStartDate) params.set('start_date', this.cfStartDate);
                if (this.cfEndDate) params.set('end_date', this.cfEndDate);
            }
            return `${this.cashFlowExcelBaseUrl}?${params.toString()}`;
        },

        tStatus(key) {
            return (this.i18n.status && this.i18n.status[key]) || key;
        },
        tInvoiceStatus(key) {
            return (this.i18n.invoice_status && this.i18n.invoice_status[key]) || key;
        },
        tClientStatus(key) {
            return (this.i18n.client_status && this.i18n.client_status[key]) || key;
        },
        tSurveyFilter(key) {
            return (this.i18n.survey_filter && this.i18n.survey_filter[key]) || key;
        },
        tCalendarView(key) {
            return (this.i18n.calendar_views && this.i18n.calendar_views[key]) || key;
        },

        todayIso: config.todayIso || '',
        selectedDateIso: config.todayIso || '',
        scheduleQuery: '',
        stripOffset: 0,
        stripAnimating: false,
        stripTimer: null,

        bookingSearch: '',
        bookingFilter: 'all',
        bookingServiceFilter: 'all',
        statusMenuOpen: false,
        serviceMenuOpen: false,
        bookingPage: 1,
        bookingPerPage: 10,

        currentRealYear: config.currentRealYear,
        currentRealMonth: config.currentRealMonth,
        currentRealDay: config.currentRealDay,
        calYear: config.calYear,
        calMonth: config.calMonth,
        calendarView: 'Monthly View',
        calendarViewOpen: false,
        calendarMode: (config.isOwner !== undefined ? Boolean(config.isOwner) : true) ? 'events' : 'operations',
        calendarModeOpen: false,
        selectedDayModal: null,
        maxEventsPerDay: config.maxEventsPerDay ?? 1,
        addDaysToIso(isoStr, numDays) {
            if (!isoStr) return '';
            const parts = isoStr.split('-').map(Number);
            const dt = new Date(parts[0], parts[1] - 1, parts[2] + numDays);
            const y = dt.getFullYear();
            const m = String(dt.getMonth() + 1).padStart(2, '0');
            const d = String(dt.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },
        openDayModal(cell) {
            if (!cell || cell.blank) return;
            this.selectedDayModal = cell;
        },
        closeDayModal() {
            this.selectedDayModal = null;
        },
        monthNames: (config.i18n && config.i18n.months) || ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        monthShort: (config.i18n && config.i18n.months_short) || ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'],
        dayNamesShort: (config.i18n && config.i18n.days_short) || ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],

        clientSearch: '',
        clientFilter: 'all',
        clientMenuOpen: false,
        activeClient: null,
        clientPage: 1,
        clientPerPage: 10,

        serviceSubTab: new URLSearchParams(window.location.search).get('subtab') || 'packages',
        serviceSearch: '',
        packageStatusFilter: 'active',
        packageVisibilityFilter: 'all',
        packageVisibilityMenuOpen: false,
        addonStatusFilter: 'active',
        addonCategoryFilter: 'all',
        addonCategoryMenuOpen: false,

        get selectedPackageVisibilityLabel() {
            if (this.packageVisibilityFilter === 'public') {
                const base = this.locale === 'id' ? 'Publik' : 'Public';
                return `${base} (${this.packageVisibilityCount('public')})`;
            }
            if (this.packageVisibilityFilter === 'internal') {
                const base = this.locale === 'id' ? 'Khusus Vendor' : 'Vendor / Internal';
                return `${base} (${this.packageVisibilityCount('internal')})`;
            }
            const base = this.locale === 'id' ? 'Semua Tampilan' : 'All Visibility';
            return `${base} (${this.packageVisibilityCount('all')})`;
        },

        get selectedAddonCategoryFilterLabel() {
            if (this.addonCategoryFilter === 'all') {
                const base = this.locale === 'id' ? 'Semua Kategori' : 'All Categories';
                return `${base} (${this.addonCategoryCount('all')})`;
            }
            const found = (this.addonCategories || []).find(c => c.key === this.addonCategoryFilter);
            const label = found ? found.label : this.addonCategoryFilter;
            return `${label} (${this.addonCategoryCount(this.addonCategoryFilter)})`;
        },

        switchServiceSubTab(tab) {
            this.serviceSubTab = tab;
            this.packageStatusFilter = 'active';
            this.packageVisibilityFilter = 'all';
            this.packageVisibilityMenuOpen = false;
            this.addonStatusFilter = 'active';
            this.addonCategoryFilter = 'all';
            this.addonCategoryMenuOpen = false;
        },

        get packageCounts() {
            const list = this.packagesList || [];
            return {
                active: list.filter(p => p.is_active).length,
                archived: list.filter(p => !p.is_active).length,
            };
        },
        packageVisibilityCount(vis) {
            const list = (this.packagesList || []).filter(p =>
                this.packageStatusFilter === 'archived' ? !p.is_active : p.is_active
            );
            if (vis === 'public') return list.filter(p => p.is_public !== false).length;
            if (vis === 'internal') return list.filter(p => p.is_public === false).length;
            return list.length;
        },
        get filteredPackages() {
            const q = (this.serviceSearch || '').trim().toLowerCase();
            return (this.packagesList || []).filter(p => {
                if (this.packageStatusFilter === 'active' && !p.is_active) return false;
                if (this.packageStatusFilter === 'archived' && p.is_active) return false;
                if (this.packageVisibilityFilter === 'public' && p.is_public === false) return false;
                if (this.packageVisibilityFilter === 'internal' && p.is_public !== false) return false;
                if (!q) return true;
                return (p.name || '').toLowerCase().includes(q)
                    || (p.description || '').toLowerCase().includes(q);
            });
        },
        get addonCounts() {
            const list = this.addonsList || [];
            return {
                active: list.filter(a => a.is_active).length,
                archived: list.filter(a => !a.is_active).length,
            };
        },
        get filteredAddons() {
            const q = (this.serviceSearch || '').trim().toLowerCase();
            return (this.addonsList || []).filter(a => {
                if (this.addonStatusFilter === 'active' && !a.is_active) return false;
                if (this.addonStatusFilter === 'archived' && a.is_active) return false;
                if (this.addonCategoryFilter !== 'all' && (a.category || 'tenda') !== this.addonCategoryFilter) return false;
                if (!q) return true;
                return (a.name || '').toLowerCase().includes(q)
                    || (a.unit || '').toLowerCase().includes(q)
                    || (a.category_label || '').toLowerCase().includes(q);
            });
        },
        addonCategoryCount(categoryKey) {
            const list = (this.addonsList || []).filter(a =>
                this.addonStatusFilter === 'archived' ? !a.is_active : a.is_active
            );
            if (categoryKey === 'all') return list.length;
            return list.filter(a => (a.category || 'tenda') === categoryKey).length;
        },

        packageModal: {
            open: false,
            isEdit: false,
            id: null,
            name: '',
            base_price: '',
            display_price: '',
            description: '',
            is_public: true,
            action: config.packageStoreUrl
        },
        openPackageModal(pkg = null) {
            if (pkg) {
                const hasPrice = (pkg.price !== undefined && pkg.price !== null && pkg.price !== '');
                const price = hasPrice ? Math.round(Number(pkg.price)) : 0;
                this.packageModal = {
                    open: true,
                    isEdit: true,
                    id: pkg.id,
                    name: pkg.name || '',
                    base_price: hasPrice ? price : '',
                    display_price: hasPrice ? new Intl.NumberFormat('id-ID').format(price) : '',
                    description: (pkg.raw_description !== undefined && pkg.raw_description !== null && pkg.raw_description !== '') ? pkg.raw_description : (pkg.description || ''),
                    is_public: pkg.is_public !== undefined ? Boolean(pkg.is_public) : true,
                    action: '/admin/packages/' + pkg.id
                };
            } else {
                this.packageModal = {
                    open: true,
                    isEdit: false,
                    id: null,
                    name: '',
                    base_price: '',
                    display_price: '',
                    description: '',
                    is_public: true,
                    action: config.packageStoreUrl
                };
            }
        },
        formatPackagePriceInput(e) {
            const clean = e.target.value.replace(/\D/g, '');
            if (!clean) {
                this.packageModal.base_price = '';
                this.packageModal.display_price = '';
                e.target.value = '';
                return;
            }
            const num = parseInt(clean, 10);
            this.packageModal.base_price = num;
            this.packageModal.display_price = new Intl.NumberFormat('id-ID').format(num);
            e.target.value = this.packageModal.display_price;
        },
        get canSubmitPackage() {
            const p = this.packageModal;
            return Boolean(String(p.name || '').trim())
                && p.base_price !== ''
                && p.base_price !== null
                && p.base_price !== undefined
                && Number(p.base_price) >= 0;
        },
        closePackageModal() {
            this.packageModal.open = false;
        },

        paymentModal: {
            open: false,
            actionUrl: '',
            code: '',
            customerName: '',
            grandTotal: 0,
            amountPaid: 0,
            remainingBalance: 0,
            paymentAmount: 0,
            paymentDisplay: '',
            formError: ''
        },
        openPaymentModal(detail) {
            if (!detail || !detail.settle_url) return;
            const rem = Math.max(0, Math.round(Number(detail.remaining_balance || 0)));
            this.paymentModal = {
                open: true,
                actionUrl: detail.settle_url,
                code: detail.code || '',
                customerName: detail.name || '',
                grandTotal: Math.max(0, Math.round(Number(detail.grand_total || 0))),
                amountPaid: Math.max(0, Math.round(Number(detail.amount_paid || 0))),
                remainingBalance: rem,
                paymentAmount: rem,
                paymentDisplay: rem > 0 ? new Intl.NumberFormat('id-ID').format(rem) : '',
                formError: ''
            };
        },
        closePaymentModal() {
            this.paymentModal.open = false;
        },
        setPaymentModalFull() {
            const rem = this.paymentModal.remainingBalance || 0;
            this.paymentModal.paymentAmount = rem;
            this.paymentModal.paymentDisplay = rem > 0 ? new Intl.NumberFormat('id-ID').format(rem) : '';
            this.paymentModal.formError = '';
        },
        formatPaymentModalInput(e) {
            const clean = (e.target.value || '').replace(/\D/g, '');
            this.paymentModal.formError = '';
            if (!clean) {
                this.paymentModal.paymentAmount = 0;
                this.paymentModal.paymentDisplay = '';
                e.target.value = '';
                return;
            }
            const maxRem = this.paymentModal.remainingBalance || 0;
            const num = Math.min(maxRem > 0 ? maxRem : Number.MAX_SAFE_INTEGER, parseInt(clean, 10));
            this.paymentModal.paymentAmount = num;
            this.paymentModal.paymentDisplay = new Intl.NumberFormat('id-ID').format(num);
            e.target.value = this.paymentModal.paymentDisplay;
        },
        get paymentModalNewRemaining() {
            return Math.max(0, (this.paymentModal.remainingBalance || 0) - (this.paymentModal.paymentAmount || 0));
        },
        get paymentModalIsFull() {
            return (this.paymentModal.paymentAmount || 0) >= (this.paymentModal.remainingBalance || 0) && (this.paymentModal.remainingBalance || 0) > 0;
        },
        validatePaymentModalSubmit(e) {
            if (!this.paymentModal.paymentAmount || this.paymentModal.paymentAmount <= 0) {
                e.preventDefault();
                this.paymentModal.formError = this.locale === 'id'
                    ? 'Masukkan nominal pembayaran lebih dari Rp 0.'
                    : 'Please enter a payment amount greater than Rp 0.';
                return false;
            }
            return true;
        },

        manualBookingModal: {
            open: false,
            submitting: false,
            submission_token: '',
            action: config.bookingStoreUrl || '/admin/bookings',
            event_type: '',
            customer_name: '',
            child_name: '',
            customer_phone: '',
            customer_email: '',
            job_source: '',
            event_date: config.todayIso || '',
            event_end_date: config.todayIso || '',
            package_mode: 'catalog',
            package_id: '',
            custom_package_name: '',
            custom_package_price: 0,
            custom_package_price_display: '',
            custom_package_details: '',
            tent_color_theme: '',
            custom_tent_size: '',
            venue_address: '',
            address_landmark: '',
            survey_requested: false,
            survey_date: '',
            survey_time_slot: '',
            operational_notes: '',
            transport_fee: 0,
            transport_display: '',
            discount_percent: 0,
            owner_discount: 0,
            owner_discount_display: '',
            payment_type: '',
            nominal_dp: 0,
            nominal_dp_display: '',
            status: '',
            addons: [],
            openMenu: null,
            addonSearch: '',
            formError: ''
        },
        _manualBookingInitialized: false,
        generateSubmissionToken() {
            if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
                return crypto.randomUUID();
            }
            return 'nkb-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
        },
        openManualBookingModal() {
            if (!this._manualBookingInitialized) {
                this.resetManualBookingDraft(true);
                return;
            }
            this.manualBookingModal.open = true;
            this.manualBookingModal.submitting = false;
            if (!this.manualBookingModal.submission_token) {
                this.manualBookingModal.submission_token = this.generateSubmissionToken();
            }
            this.manualBookingModal.openMenu = null;
        },
        resetManualBookingDraft(keepOpen = true) {
            const defaultDate = this.addDaysToIso(this.todayIso, 3);
            this._manualBookingInitialized = true;
            this.manualBookingModal = {
                open: Boolean(keepOpen),
                submitting: false,
                submission_token: this.generateSubmissionToken(),
                action: config.bookingStoreUrl || '/admin/bookings',
                event_type: '',
                customer_name: '',
                child_name: '',
                customer_phone: '',
                customer_email: '',
                job_source: '',
                event_date: defaultDate,
                event_end_date: defaultDate,
                package_mode: 'catalog',
                package_id: '',
                custom_package_name: '',
                custom_package_price: 0,
                custom_package_price_display: '',
                custom_package_details: '',
                tent_color_theme: '',
                custom_tent_size: '',
                venue_address: '',
                address_landmark: '',
                survey_requested: false,
                survey_date: '',
                survey_time_slot: '',
                operational_notes: '',
                transport_fee: 0,
                transport_display: '',
                discount_percent: 0,
                owner_discount: 0,
                owner_discount_display: '',
                payment_type: '',
                nominal_dp: 0,
                nominal_dp_display: '',
                status: '',
                addons: [],
                openMenu: null,
                addonSearch: '',
                formError: ''
            };
        },
        selectManualPaymentType(type) {
            const m = this.manualBookingModal;
            m.payment_type = type;
            m.openMenu = null;
            m.formError = '';
            if (type === 'tempo') {
                m.nominal_dp = 0;
                m.nominal_dp_display = '';
            } else if (type === 'dp' && !m.nominal_dp) {
                const minDp = Math.round(Number(config.minDpAmount || 1000000));
                m.nominal_dp = minDp;
                m.nominal_dp_display = minDp > 0 ? new Intl.NumberFormat('id-ID').format(minDp) : '';
            }
        },
        get hasManualBookingDraft() {
            const m = this.manualBookingModal;
            return Boolean(
                m.event_type
                || m.package_id
                || m.payment_type
                || m.status
                || (m.customer_name && m.customer_name.trim())
                || (m.customer_phone && m.customer_phone.trim())
                || (m.customer_email && m.customer_email.trim())
                || (m.venue_address && m.venue_address.trim())
                || (m.custom_package_name && m.custom_package_name.trim())
                || (m.custom_package_details && m.custom_package_details.trim())
                || (m.operational_notes && m.operational_notes.trim())
                || (m.addons && m.addons.length > 0)
            );
        },
        handleManualBackdropClick() {
            if (this.manualBookingModal.submitting) return;
            if (this.isDatePickerBlockingBackdrop()) return;
            if (this.hasManualBookingDraft) {
                this.manualBookingModal.openMenu = null;
                return;
            }
            this.closeManualBookingModal();
        },
        closeManualBookingModal() {
            if (this.manualBookingModal.submitting) return;
            this.closeDatePicker(false);
            this.manualBookingModal.open = false;
            this.manualBookingModal.openMenu = null;
        },
        toggleManualMenu(name) {
            this.manualBookingModal.openMenu = this.manualBookingModal.openMenu === name ? null : name;
            if (name && name.startsWith('addon-')) {
                this.manualBookingModal.addonSearch = '';
            }
        },
        get selectedManualPackageObj() {
            return (this.packagesList || []).find(p => String(p.id) === String(this.manualBookingModal.package_id)) || null;
        },
        getAddonById(id) {
            return (this.addonsList || []).find(a => String(a.id) === String(id)) || null;
        },
        filteredManualAddons() {
            const list = this.activeManualAddons;
            const q = (this.manualBookingModal.addonSearch || '').trim().toLowerCase();
            if (!q) return list;
            return list.filter(item =>
                (item.name || '').toLowerCase().includes(q) ||
                (item.unit || '').toLowerCase().includes(q) ||
                (item.price_formatted || '').toLowerCase().includes(q)
            );
        },
        onManualEventTypeChange() {
            const m = this.manualBookingModal;
            m.formError = '';
            if (m.event_type === 'sewa_alat') {
                m.package_id = '';
                m.survey_requested = false;
                if (m.addons.length === 0) {
                    this.addManualAddonRow();
                }
            }
        },
        syncManualEndDate() {
            const m = this.manualBookingModal;
            if (m.event_date && (!m.event_end_date || m.event_end_date < m.event_date)) {
                m.event_end_date = m.event_date;
            }
        },
        addManualAddonRow() {
            this.manualBookingModal.addons.push({
                uid: Date.now() + '-' + Math.random().toString(36).slice(2, 6),
                id: '',
                qty: 1
            });
        },
        removeManualAddonRow(index) {
            this.manualBookingModal.addons.splice(index, 1);
        },
        formatPhoneNumber(raw) {
            let digits = String(raw || '').replace(/\D/g, '');
            if (digits.startsWith('62') && digits.length >= 10) {
                digits = '0' + digits.slice(2);
            }
            digits = digits.slice(0, 15);
            return digits.replace(/(\d{4})(?=\d)/g, '$1-');
        },
        handleManualPhoneInput(e) {
            const formatted = this.formatPhoneNumber(e.target.value);
            this.manualBookingModal.customer_phone = formatted;
            e.target.value = formatted;
        },
        handleEditPhoneInput(e) {
            const formatted = this.formatPhoneNumber(e.target.value);
            this.editBookingModal.customer_phone = formatted;
            e.target.value = formatted;
        },
        formatManualMoney(field, displayField, e) {
            const clean = (e.target.value || '').replace(/\D/g, '');
            if (!clean) {
                this.manualBookingModal[field] = 0;
                this.manualBookingModal[displayField] = '';
                e.target.value = '';
                return;
            }
            const num = parseInt(clean, 10);
            this.manualBookingModal[field] = num;
            this.manualBookingModal[displayField] = new Intl.NumberFormat('id-ID').format(num);
            e.target.value = this.manualBookingModal[displayField];
        },
        get activeManualPackages() {
            return (this.packagesList || []).filter(p => p.is_active);
        },
        get activeManualAddons() {
            return (this.addonsList || []).filter(a => a.is_active);
        },
        get manualDurationDays() {
            const start = this.manualBookingModal.event_date;
            const end = this.manualBookingModal.event_end_date || start;
            if (!start || !end || end < start) return 1;
            const s = new Date(start + 'T00:00:00');
            const e = new Date(end + 'T00:00:00');
            return Math.max(1, Math.round((e - s) / 86400000) + 1);
        },
        get manualPackagePrice() {
            if (this.manualBookingModal.event_type === 'sewa_alat') return 0;
            if (this.manualBookingModal.package_mode === 'custom') {
                return Math.max(0, Number(this.manualBookingModal.custom_package_price || 0));
            }
            const pkg = (this.packagesList || []).find(p => String(p.id) === String(this.manualBookingModal.package_id));
            return pkg ? Number(pkg.price || 0) : 0;
        },
        get manualExtraDayCharge() {
            const stdDays = Number(config.standardDays || 2);
            const rate = Number(config.extraDayRate || 0.15);
            const extraDays = Math.max(0, this.manualDurationDays - stdDays);
            return Math.round(extraDays * rate * this.manualPackagePrice);
        },
        get manualAddonsTotal() {
            return (this.manualBookingModal.addons || []).reduce((sum, row) => {
                const addon = (this.addonsList || []).find(a => String(a.id) === String(row.id));
                const qty = Math.max(0, parseInt(row.qty, 10) || 0);
                return sum + (addon ? Number(addon.price || 0) * qty : 0);
            }, 0);
        },
        get manualGrandTotal() {
            const gross = this.manualPackagePrice + this.manualExtraDayCharge + this.manualAddonsTotal + Number(this.manualBookingModal.transport_fee || 0);
            const pct = Math.max(0, Math.min(100, Number(this.manualBookingModal.discount_percent || 0)));
            const vendorDisc = pct > 0 ? Math.round((pct / 100) * gross) : 0;
            const afterVendor = Math.max(0, gross - vendorDisc);
            const ownerDisc = Math.min(afterVendor, Math.max(0, Number(this.manualBookingModal.owner_discount || 0)));
            return Math.max(0, afterVendor - ownerDisc);
        },
        get manualAmountPaid() {
            if (!this.manualBookingModal.payment_type || this.manualBookingModal.payment_type === 'tempo') return 0;
            if (this.manualBookingModal.payment_type === 'lunas') return this.manualGrandTotal;
            return Math.min(this.manualGrandTotal, Math.max(0, Number(this.manualBookingModal.nominal_dp || 0)));
        },
        get manualRemaining() {
            return Math.max(0, this.manualGrandTotal - this.manualAmountPaid);
        },
        get manualDateConflictCount() {
            const start = this.manualBookingModal.event_date;
            const end = this.manualBookingModal.event_end_date || start;
            if (!start) return 0;
            return (this.allBookings || []).filter(b => {
                if (b.raw_status === 'rejected' || b.raw_status === 'completed') return false;
                const bStart = b.event_date_iso;
                const bEnd = b.event_end_date_iso || bStart;
                return bStart <= end && bEnd >= start;
            }).length;
        },
        get canSubmitManualBooking() {
            const m = this.manualBookingModal;
            if (!m.event_type) return false;
            if (!String(m.customer_name || '').trim()) return false;
            if (String(m.customer_phone || '').replace(/\D/g, '').length < 8) return false;
            if (!m.event_date) return false;
            if (m.event_end_date && m.event_end_date < m.event_date) return false;
            if (m.survey_requested && (!m.survey_date || !m.survey_time_slot)) return false;

            const addons = m.addons || [];
            if (addons.some(r => !r.id || Number(r.qty) < 1)) return false;

            if (m.event_type === 'sewa_alat') {
                if (addons.length === 0) return false;
            } else if (m.package_mode === 'custom') {
                if (!String(m.custom_package_name || '').trim()) return false;
                if (Number(m.custom_package_price || 0) <= 0) return false;
            } else {
                if (!m.package_id) return false;
            }

            if (!m.payment_type) return false;
            if (!m.status) return false;

            return true;
        },
        validateManualBookingSubmit(e) {
            const m = this.manualBookingModal;
            if (m.submitting) {
                e.preventDefault();
                return false;
            }
            m.formError = '';
            const fail = (idMsg, enMsg) => {
                e.preventDefault();
                m.formError = this.locale === 'id' ? idMsg : enMsg;
                const scroller = e.target?.querySelector('.overflow-y-auto');
                if (scroller) scroller.scrollTo({ top: 0, behavior: 'smooth' });
                return false;
            };
            if (!m.event_type) {
                return fail(
                    'Silakan pilih jenis acara terlebih dahulu.',
                    'Please select an event type first.'
                );
            }
            if (!m.event_date) {
                return fail(
                    'Silakan pilih tanggal mulai acara terlebih dahulu.',
                    'Please select an event start date first.'
                );
            }
            if (m.event_end_date && m.event_end_date < m.event_date) {
                return fail(
                    'Tanggal selesai acara tidak boleh lebih awal dari tanggal mulai.',
                    'Event end date cannot be earlier than the start date.'
                );
            }
            if (m.survey_requested && !m.survey_time_slot) {
                return fail(
                    'Silakan pilih waktu survei lokasi terlebih dahulu.',
                    'Please select a survey time slot first.'
                );
            }
            if (m.event_type === 'sewa_alat') {
                const validRows = (m.addons || []).filter(r => r.id && Number(r.qty) > 0);
                if (validRows.length === 0) {
                    return fail(
                        'Tambahkan minimal 1 item alat untuk pesanan Sewa Alat Lepas.',
                        'Please add at least 1 equipment item for Equipment Rental Only.'
                    );
                }
            } else if (m.package_mode === 'custom') {
                if (!String(m.custom_package_name || '').trim()) {
                    return fail(
                        'Isi nama paket custom / khusus vendor terlebih dahulu.',
                        'Please enter the custom package name.'
                    );
                }
            } else if (!m.package_id) {
                return fail(
                    'Silakan pilih paket tenda terlebih dahulu.',
                    'Please select a tent package first.'
                );
            }
            if (!m.payment_type) {
                return fail(
                    'Silakan pilih tipe pembayaran terlebih dahulu.',
                    'Please select a payment type first.'
                );
            }
            if (!m.status) {
                return fail(
                    'Silakan pilih status awal pesanan terlebih dahulu.',
                    'Please select an initial booking status first.'
                );
            }
            if (!m.submission_token) {
                m.submission_token = this.generateSubmissionToken();
            }
            this.closeDatePicker(false);
            m.openMenu = null;
            m.submitting = true;
            return true;
        },

        editBookingModal: {
            open: false,
            submitting: false,
            id: null,
            code: '',
            action: '',
            event_type: 'pernikahan',
            customer_name: '',
            child_name: '',
            customer_phone: '',
            customer_email: '',
            event_date: '',
            event_end_date: '',
            package_mode: 'catalog',
            package_id: '',
            custom_package_name: '',
            custom_package_price: 0,
            custom_package_price_display: '',
            custom_package_details: '',
            venue_address: '',
            address_landmark: '',
            addon_total: 0,
            transport_fee: 0,
            discount_percent: 0,
            discount_amount: 0,
            owner_discount: 0,
            amount_paid: 0,
            openMenu: null,
            formError: ''
        },
        openEditBookingModal(item) {
            if (!item) return;
            const addonsSum = (item.addons || []).reduce((acc, a) => {
                const num = Number(String(a.subtotal || '0').replace(/[^\d]/g, '')) || 0;
                return acc + num;
            }, 0);
            const isCustom = Boolean(item.is_custom_package) && item.event_type !== 'sewa_alat';
            const customPrice = isCustom ? Math.round(Number(item.package_price || 0)) : 0;
            this.editBookingModal = {
                open: true,
                submitting: false,
                id: item.id,
                code: item.code || '',
                action: item.update_url || ('/admin/bookings/' + item.id),
                event_type: item.event_type || 'pernikahan',
                customer_name: item.name || '',
                child_name: item.child_name || '',
                customer_phone: this.formatPhoneNumber(item.phone || ''),
                customer_email: (item.email && item.email !== '-') ? item.email : '',
                event_date: item.event_date_iso || '',
                event_end_date: item.event_end_date_iso || item.event_date_iso || '',
                package_mode: isCustom ? 'custom' : 'catalog',
                package_id: (item.event_type === 'sewa_alat' || isCustom) ? '' : String(item.package_id || ''),
                custom_package_name: isCustom ? (item.service || '') : '',
                custom_package_price: customPrice,
                custom_package_price_display: isCustom ? new Intl.NumberFormat('id-ID').format(customPrice) : '',
                custom_package_details: isCustom ? (item.custom_package_details || '') : '',
                venue_address: (item.venue_address && item.venue_address !== '-') ? item.venue_address : '',
                address_landmark: (item.address_landmark && item.address_landmark !== '-') ? item.address_landmark : '',
                addon_total: addonsSum,
                transport_fee: Number(item.transport_fee || 0),
                discount_percent: Number(item.discount_percent || 0),
                discount_amount: Number(item.discount_amount || 0),
                owner_discount: Number(item.owner_discount || 0),
                amount_paid: Number(item.amount_paid || 0),
                openMenu: null,
                formError: ''
            };
        },
        formatEditMoney(field, displayField, e) {
            const clean = (e.target.value || '').replace(/\D/g, '');
            if (!clean) {
                this.editBookingModal[field] = 0;
                this.editBookingModal[displayField] = '';
                e.target.value = '';
                return;
            }
            const num = parseInt(clean, 10);
            this.editBookingModal[field] = num;
            this.editBookingModal[displayField] = new Intl.NumberFormat('id-ID').format(num);
            e.target.value = this.editBookingModal[displayField];
        },
        closeEditBookingModal() {
            if (this.editBookingModal.submitting) return;
            this.closeDatePicker(false);
            this.editBookingModal.open = false;
            this.editBookingModal.openMenu = null;
        },
        toggleEditMenu(name) {
            this.editBookingModal.openMenu = this.editBookingModal.openMenu === name ? null : name;
        },
        syncEditEndDate() {
            const m = this.editBookingModal;
            if (!m.event_end_date || m.event_end_date < m.event_date) {
                m.event_end_date = m.event_date;
            }
        },
        onEditEventTypeChange() {
            const m = this.editBookingModal;
            m.formError = '';
            if (m.event_type === 'sewa_alat') {
                m.package_id = '';
            } else if (m.package_mode === 'catalog' && !m.package_id) {
                const activePkgs = this.activeManualPackages;
                if (activePkgs.length > 0) m.package_id = String(activePkgs[0].id);
            }
        },
        get selectedEditPackageObj() {
            return (this.packagesList || []).find(p => String(p.id) === String(this.editBookingModal.package_id)) || null;
        },
        get editDurationDays() {
            const start = this.editBookingModal.event_date;
            const end = this.editBookingModal.event_end_date || start;
            if (!start || !end || end < start) return 1;
            const s = new Date(start + 'T00:00:00');
            const e = new Date(end + 'T00:00:00');
            return Math.max(1, Math.round((e - s) / 86400000) + 1);
        },
        get editPackagePrice() {
            if (this.editBookingModal.event_type === 'sewa_alat') return 0;
            if (this.editBookingModal.package_mode === 'custom') {
                return Math.max(0, Number(this.editBookingModal.custom_package_price || 0));
            }
            const pkg = this.selectedEditPackageObj;
            return pkg ? Number(pkg.price || 0) : 0;
        },
        get editExtraDayCharge() {
            const stdDays = Number(config.standardDays || 2);
            const rate = Number(config.extraDayRate || 0.15);
            const extraDays = Math.max(0, this.editDurationDays - stdDays);
            return Math.round(extraDays * rate * this.editPackagePrice);
        },
        get editGrandTotal() {
            const m = this.editBookingModal;
            const subtotal = this.editPackagePrice + this.editExtraDayCharge + Number(m.addon_total || 0) + Number(m.transport_fee || 0);
            let vendorDisc = Number(m.discount_amount || 0);
            if (Number(m.discount_percent || 0) > 0) {
                vendorDisc = Math.min(subtotal, Math.round((Number(m.discount_percent) / 100) * subtotal));
            } else {
                vendorDisc = Math.min(vendorDisc, subtotal);
            }
            const ownerDisc = Math.min(Number(m.owner_discount || 0), Math.max(0, subtotal - vendorDisc));
            return Math.max(0, subtotal - vendorDisc - ownerDisc);
        },
        get editRemaining() {
            return Math.max(0, this.editGrandTotal - Number(this.editBookingModal.amount_paid || 0));
        },
        get editDateConflictCount() {
            const m = this.editBookingModal;
            const start = m.event_date;
            const end = m.event_end_date || start;
            if (!start) return 0;
            return (this.allBookings || []).filter(b => {
                if (String(b.id) === String(m.id)) return false;
                if (b.raw_status === 'rejected' || b.raw_status === 'completed') return false;
                const bStart = b.event_date_iso;
                const bEnd = b.event_end_date_iso || bStart;
                return bStart <= end && bEnd >= start;
            }).length;
        },
        validateEditBookingSubmit(e) {
            const m = this.editBookingModal;
            if (m.submitting) {
                e.preventDefault();
                return false;
            }
            m.formError = '';
            if (m.event_type === 'sewa_alat') {
                this.closeDatePicker(false);
                m.openMenu = null;
                m.submitting = true;
                return true;
            }
            if (m.package_mode === 'custom') {
                if (!String(m.custom_package_name || '').trim()) {
                    e.preventDefault();
                    m.formError = this.locale === 'id'
                        ? 'Isi nama paket custom / khusus vendor terlebih dahulu.'
                        : 'Please enter the custom package name.';
                    return false;
                }
                this.closeDatePicker(false);
                m.openMenu = null;
                m.submitting = true;
                return true;
            }
            if (!m.package_id) {
                e.preventDefault();
                m.formError = this.locale === 'id'
                    ? 'Silakan pilih paket tenda terlebih dahulu.'
                    : 'Please select a tent package first.';
                return false;
            }
            this.closeDatePicker(false);
            m.openMenu = null;
            m.submitting = true;
            return true;
        },

        addonUnitPresets: ['unit', 'pcs', 'set', 'meter', 'hari', 'paket'],
        addonModal: {
            open: false,
            isEdit: false,
            id: null,
            name: '',
            category: '',
            categoryMenuOpen: false,
            unit: '',
            unitMenuOpen: false,
            isCustomUnit: false,
            unit_price: '',
            display_price: '',
            formError: '',
            action: config.addonStoreUrl
        },
        get selectedAddonCategoryLabel() {
            if (!this.addonModal.category) return '';
            const found = (this.addonCategories || []).find(c => c.key === this.addonModal.category);
            return found ? found.label : this.addonModal.category;
        },
        selectAddonCategory(key) {
            this.addonModal.category = key;
            this.addonModal.categoryMenuOpen = false;
            this.addonModal.formError = '';
        },
        selectAddonUnit(u) {
            this.addonModal.unit = u;
            this.addonModal.isCustomUnit = false;
            this.addonModal.unitMenuOpen = false;
            this.addonModal.formError = '';
        },
        selectCustomAddonUnit() {
            this.addonModal.unit = '';
            this.addonModal.isCustomUnit = true;
            this.addonModal.unitMenuOpen = false;
            this.addonModal.formError = '';
        },
        get canSubmitAddon() {
            const a = this.addonModal;
            return Boolean(String(a.name || '').trim())
                && Boolean(a.category)
                && Boolean(String(a.unit || '').trim())
                && a.unit_price !== ''
                && a.unit_price !== null
                && a.unit_price !== undefined
                && Number(a.unit_price) >= 0;
        },
        validateAddonModalSubmit(e) {
            this.addonModal.formError = '';
            if (!this.addonModal.category) {
                e.preventDefault();
                this.addonModal.formError = this.locale === 'id'
                    ? 'Silakan pilih kategori item terlebih dahulu.'
                    : 'Please select a category first.';
                return false;
            }
            if (!String(this.addonModal.unit || '').trim()) {
                e.preventDefault();
                this.addonModal.formError = this.locale === 'id'
                    ? 'Silakan pilih atau isi satuan unit terlebih dahulu.'
                    : 'Please select or enter a unit measurement first.';
                return false;
            }
            return true;
        },
        openAddonModal(addon = null) {
            if (addon) {
                const price = addon.price ? Math.round(Number(addon.price)) : 0;
                const unitVal = addon.unit || 'unit';
                const isPreset = this.addonUnitPresets.includes(unitVal);
                this.addonModal = {
                    open: true,
                    isEdit: true,
                    id: addon.id,
                    name: addon.name || '',
                    category: addon.category || 'tenda',
                    categoryMenuOpen: false,
                    unit: unitVal,
                    unitMenuOpen: false,
                    isCustomUnit: !isPreset,
                    unit_price: price || '',
                    display_price: price > 0 ? new Intl.NumberFormat('id-ID').format(price) : '',
                    formError: '',
                    action: '/admin/addons/' + addon.id
                };
            } else {
                this.addonModal = {
                    open: true,
                    isEdit: false,
                    id: null,
                    name: '',
                    category: '',
                    categoryMenuOpen: false,
                    unit: '',
                    unitMenuOpen: false,
                    isCustomUnit: false,
                    unit_price: '',
                    display_price: '',
                    formError: '',
                    action: config.addonStoreUrl
                };
            }
        },
        formatAddonPriceInput(e) {
            const clean = e.target.value.replace(/\D/g, '');
            if (!clean) {
                this.addonModal.unit_price = '';
                this.addonModal.display_price = '';
                e.target.value = '';
                return;
            }
            const num = parseInt(clean, 10);
            this.addonModal.unit_price = num;
            this.addonModal.display_price = new Intl.NumberFormat('id-ID').format(num);
            e.target.value = this.addonModal.display_price;
        },
        closeAddonModal() {
            this.addonModal.open = false;
            this.addonModal.categoryMenuOpen = false;
            this.addonModal.unitMenuOpen = false;
        },

        invoiceSearch: '',
        invoiceFilter: 'all',
        invoiceMenuOpen: false,
        invoicePage: 1,
        invoicePerPage: 10,

        previousTab: 'dashboard',
        detailLoading: false,
        pageLoading: true,

        triggerPageLoading(duration = 650) {
            this.pageLoading = true;
            setTimeout(() => {
                this.pageLoading = false;
            }, duration);
        },

        bookingTableLoading: false,
        _bTimer: null,
        triggerBookingPagination() {
            this.bookingTableLoading = true;
            clearTimeout(this._bTimer);
            this._bTimer = setTimeout(() => {
                this.bookingTableLoading = false;
            }, 260);
        },

        clientTableLoading: false,
        _cTimer: null,
        triggerClientPagination() {
            this.clientTableLoading = true;
            clearTimeout(this._cTimer);
            this._cTimer = setTimeout(() => {
                this.clientTableLoading = false;
            }, 260);
        },

        invoiceTableLoading: false,
        _iTimer: null,
        triggerInvoicePagination() {
            this.invoiceTableLoading = true;
            clearTimeout(this._iTimer);
            this._iTimer = setTimeout(() => {
                this.invoiceTableLoading = false;
            }, 260);
        },

        init() {
            setTimeout(() => {
                this.pageLoading = false;
            }, 250);

            this.$watch('bookingSearch', () => { this.bookingPage = 1; });
            this.$watch('bookingFilter', () => { this.bookingPage = 1; });
            this.$watch('bookingServiceFilter', () => { this.bookingPage = 1; });
            this.$watch('bookingPerPage', () => { this.bookingPage = 1; this.triggerBookingPagination(); });
            this.$watch('bookingPage', () => { this.triggerBookingPagination(); });

            this.$watch('clientSearch', () => { this.clientPage = 1; });
            this.$watch('clientFilter', () => { this.clientPage = 1; });
            this.$watch('clientPerPage', () => { this.clientPage = 1; this.triggerClientPagination(); });
            this.$watch('clientPage', () => { this.triggerClientPagination(); });

            this.$watch('invoiceSearch', () => { this.invoicePage = 1; });
            this.$watch('invoiceFilter', () => { this.invoicePage = 1; });
            this.$watch('invoicePerPage', () => { this.invoicePage = 1; this.triggerInvoicePagination(); });
            this.$watch('invoicePage', () => { this.triggerInvoicePagination(); });

            // Auto open booking detail if query parameter is present (e.g. ?booking_id=12)
            const urlParams = new URLSearchParams(window.location.search);
            const targetId = urlParams.get('booking_id') || urlParams.get('id');
            if (targetId) {
                this.pageLoading = false;
                const found = this.allBookings.find(b => String(b.id) === String(targetId) || b.code === targetId);
                if (found) {
                    this.$nextTick(() => {
                        this.openDetail(found);
                    });
                }
            }

            this.startLiveSync();
        },

        startLiveSync() {
            if (!this.liveSyncUrl) return;

            const POLL_INTERVAL_MS = 15000;
            this._lastSyncCheckAt = Date.now();

            this._syncTimer = setInterval(() => {
                if (document.visibilityState === 'visible' && navigator.onLine !== false) {
                    this.pollLiveSync();
                }
            }, POLL_INTERVAL_MS);

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible' && navigator.onLine !== false) {
                    if (Date.now() - this._lastSyncCheckAt >= 3000) {
                        this.pollLiveSync();
                    }
                }
            });

            window.addEventListener('online', () => {
                this.pollLiveSync();
            });
        },

        async pollLiveSync() {
            if (this._syncInFlight || !this.liveSyncUrl) return;
            this._syncInFlight = true;
            this._lastSyncCheckAt = Date.now();

            try {
                const sep = this.liveSyncUrl.includes('?') ? '&' : '?';
                const url = `${this.liveSyncUrl}${sep}sig=${encodeURIComponent(this.syncSignature || '')}`;
                const res = await fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (res.status === 401 || res.status === 419 || res.status === 403) {
                    if (this._syncTimer) {
                        clearInterval(this._syncTimer);
                        this._syncTimer = null;
                    }
                    const targetUrl = res.status === 403 ? '/admin/login' : '/admin/login?expired=1';
                    window.location.href = targetUrl;
                    return;
                }

                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.changed) return;

                if (data.signature) {
                    this.syncSignature = data.signature;
                }

                const incomingBookings = Array.isArray(data.allBookings) ? data.allBookings : this.allBookings;

                this.allBookings = incomingBookings;
                if (Array.isArray(data.clientsList)) {
                    this.clientsList = data.clientsList;
                }
                if (Array.isArray(data.crewWagesList)) {
                    this.crewWagesList = data.crewWagesList;
                }
                if (Array.isArray(data.cashFlowTransactions)) {
                    this.cashFlowTransactions = data.cashFlowTransactions;
                }
                if (data.metrics && typeof data.metrics === 'object') {
                    this.liveMetrics = data.metrics;
                }

                // Silently keep currently viewed booking detail up to date
                if (this.activeDetail && this.activeDetail.id) {
                    const refreshedDetail = incomingBookings.find(b => String(b.id) === String(this.activeDetail.id));
                    if (refreshedDetail) {
                        this.activeDetail = refreshedDetail;
                    }
                }

                // Update reactive notification bell store
                if (data.notifications && window.Alpine && Alpine.store('notifs')) {
                    Alpine.store('notifs').update(data.notifications);
                }

                // Keep Spotlight Search (Ctrl+K) in sync
                window.dispatchEvent(new CustomEvent('admin-live-synced', {
                    detail: {
                        allBookings: this.allBookings,
                        clientsList: this.clientsList
                    }
                }));
            } catch (err) {
                // Silent fail on transient network blips; next interval will retry
            } finally {
                this._syncInFlight = false;
            }
        },
        activeDetail: null,
        confirmModal: {
            open: false,
            title: '',
            message: '',
            subtext: '',
            actionUrl: '',
            btnText: '',
            btnClass: 'bg-brand-600 hover:bg-brand-700 text-white',
            iconType: 'check',
            method: 'POST'
        },

        parseIsoDate(iso) {
            const [y, m, d] = (iso || this.todayIso).split('-').map(Number);
            return new Date(y, (m || 1) - 1, d || 1);
        },

        toLocalIso(dateObj) {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },

        get scheduleMonthLabel() {
            const d = this.parseIsoDate(this.selectedDateIso);
            return `${this.monthNames[d.getMonth()]} ${d.getFullYear()}`;
        },

        get selectedDatePretty() {
            const d = this.parseIsoDate(this.selectedDateIso);
            return `${this.monthShort[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`;
        },

        shiftScheduleDay(delta) {
            if (this.stripAnimating) return;
            this.stripAnimating = true;
            this.stripOffset = -delta;
            clearTimeout(this.stripTimer);
            this.stripTimer = setTimeout(() => {
                const d = this.parseIsoDate(this.selectedDateIso);
                d.setDate(d.getDate() + delta);
                this.stripAnimating = false;
                this.stripOffset = 0;
                this.selectedDateIso = this.toLocalIso(d);
            }, 240);
        },

        shiftScheduleMonth(delta) {
            const d = this.parseIsoDate(this.selectedDateIso);
            const targetMonth = d.getMonth() + delta;
            const targetYear = d.getFullYear() + Math.floor(targetMonth / 12);
            const normMonth = ((targetMonth % 12) + 12) % 12;
            const maxDay = new Date(targetYear, normMonth + 1, 0).getDate();
            const clampedDay = Math.min(d.getDate(), maxDay);
            this.selectedDateIso = this.toLocalIso(new Date(targetYear, normMonth, clampedDay));
        },

        selectScheduleDate(iso, offsetFromCenter) {
            if (offsetFromCenter === 0) return;
            if (Math.abs(offsetFromCenter) === 1) {
                this.shiftScheduleDay(offsetFromCenter);
                return;
            }
            this.selectedDateIso = iso;
        },

        get scheduleDaysStrip() {
            const base = this.parseIsoDate(this.selectedDateIso);
            const dayNames = this.dayNamesShort;
            const list = [];
            // 7 slots (-3..+3) so sliding -1 or +1 reveals the incoming day seamlessly with zero flicker
            for (let i = -3; i <= 3; i++) {
                const d = new Date(base.getFullYear(), base.getMonth(), base.getDate() + i);
                const iso = this.toLocalIso(d);
                const hasEvent = this.allBookings.some(b => {
                    if (b.raw_status === 'rejected') return false;
                    if (!this.isOwner) {
                        return b.setup_date_iso === iso || b.teardown_date_iso === iso;
                    }
                    const start = b.event_date_iso;
                    const end = b.event_end_date_iso || start;
                    return iso >= start && iso <= end;
                });
                list.push({ day: dayNames[d.getDay()], num: d.getDate(), iso, hasEvent, offset: i });
            }
            return list;
        },

        get stripTrackStyle() {
            // Base position hides slot -3 (-14.2857% of 7-slot track = 1 slot). Shifting adds stripOffset * 14.2857%
            const pct = (-1 + this.stripOffset) * (100 / 7);
            const trans = this.stripAnimating ? 'transform 240ms cubic-bezier(0.22, 1, 0.36, 1)' : 'none';
            return `width: 140%; transform: translateX(${pct}%); transition: ${trans};`;
        },

        get dashboardScheduleList() {
            const q = (this.scheduleQuery || this.$store.nav.search || '').toLowerCase();
            const activeList = this.allBookings.filter(b => b.raw_status !== 'rejected');
            if (q) {
                return activeList.filter(b => b.name.toLowerCase().includes(q) || b.service.toLowerCase().includes(q) || b.code.toLowerCase().includes(q));
            }
            return activeList.filter(b => {
                const start = b.event_date_iso;
                const end = b.event_end_date_iso || start;
                return this.selectedDateIso >= start && this.selectedDateIso <= end;
            });
        },

        get upcomingList() {
            const today = this.todayIso;
            return this.allBookings
                .filter(b => {
                    if (b.raw_status === 'rejected' || b.raw_status === 'completed') return false;
                    return b.event_date_iso > today;
                })
                .sort((a, b) => a.event_date_iso.localeCompare(b.event_date_iso) || a.id - b.id)
                .slice(0, 5);
        },

        formatRelativeFieldDate(targetIso) {
            if (!targetIso || !this.todayIso) return '';
            const today = this.parseIsoDate(this.todayIso);
            const target = this.parseIsoDate(targetIso);
            const diffDays = Math.round((target - today) / 86400000);
            const isId = this.locale === 'id';
            if (diffDays === 0) return isId ? 'Hari Ini' : 'Today';
            if (diffDays === 1) return isId ? 'Besok' : 'Tomorrow';
            if (diffDays > 1) return isId ? `${diffDays} hari lagi` : `In ${diffDays} days`;
            if (diffDays === -1) return isId ? 'Kemarin' : 'Yesterday';
            return isId ? `${Math.abs(diffDays)} hari lalu` : `${Math.abs(diffDays)} days ago`;
        },

        buildFieldTasks() {
            const tasks = [];
            const setupLabel = (this.i18n.ops_badges && this.i18n.ops_badges.setup) || 'Setup';
            const teardownLabel = (this.i18n.ops_badges && this.i18n.ops_badges.teardown) || 'Teardown';
            for (const b of this.allBookings) {
                if (b.raw_status === 'rejected') continue;

                if (b.setup_date_iso) {
                    tasks.push({
                        key: `setup-${b.id}`,
                        taskType: 'setup',
                        taskLabel: setupLabel,
                        taskDateIso: b.setup_date_iso,
                        taskDateFormatted: b.setup_date_formatted || b.setup_date_iso,
                        relativeLabel: this.formatRelativeFieldDate(b.setup_date_iso),
                        booking: b,
                    });
                }

                if (b.teardown_date_iso) {
                    tasks.push({
                        key: `teardown-${b.id}`,
                        taskType: 'teardown',
                        taskLabel: teardownLabel,
                        taskDateIso: b.teardown_date_iso,
                        taskDateFormatted: b.teardown_date_formatted || b.teardown_date_iso,
                        relativeLabel: this.formatRelativeFieldDate(b.teardown_date_iso),
                        booking: b,
                    });
                }
            }
            return tasks;
        },

        get fieldScheduleList() {
            const q = (this.scheduleQuery || this.$store.nav.search || '').toLowerCase();
            const tasks = this.buildFieldTasks();
            if (q) {
                return tasks.filter(t =>
                    (t.booking.name || '').toLowerCase().includes(q)
                    || (t.booking.service || '').toLowerCase().includes(q)
                    || (t.booking.code || '').toLowerCase().includes(q)
                    || (t.booking.venue_address || '').toLowerCase().includes(q)
                    || t.taskLabel.toLowerCase().includes(q)
                );
            }
            return tasks
                .filter(t => t.taskDateIso === this.selectedDateIso)
                .sort((a, b) => (a.taskType === 'setup' ? 0 : 1) - (b.taskType === 'setup' ? 0 : 1));
        },

        get upcomingFieldList() {
            const today = this.todayIso;
            return this.buildFieldTasks()
                .filter(t => t.booking.raw_status !== 'completed' && t.taskDateIso > today)
                .sort((a, b) => a.taskDateIso.localeCompare(b.taskDateIso) || (a.taskType === 'setup' ? 0 : 1) - (b.taskType === 'setup' ? 0 : 1))
                .slice(0, 5);
        },

        get pendingSurveysList() {
            return this.allBookings
                .filter(b => b.survey_requested && b.survey_status !== 'completed' && b.raw_status !== 'rejected')
                .sort((a, b) => {
                    const da = a.survey_date || '9999-12-31';
                    const db = b.survey_date || '9999-12-31';
                    return da.localeCompare(db) || a.id - b.id;
                });
        },

        get outstandingList() {
            return this.allBookings.filter(b => b.raw_status !== 'rejected' && b.remaining_balance > 0);
        },

        get availableServices() {
            return [...new Set(this.allBookings.map(b => b.service))];
        },

        get filteredBookings() {
            const q = (this.bookingSearch || this.$store.nav.search || '').toLowerCase();
            return this.allBookings.filter(item => {
                const matchSearch = !q 
                    || item.name.toLowerCase().includes(q) 
                    || item.code.toLowerCase().includes(q) 
                    || item.service.toLowerCase().includes(q)
                    || (item.job_source && item.job_source.toLowerCase().includes(q))
                    || (item.tent_color_theme && item.tent_color_theme.toLowerCase().includes(q))
                    || (item.venue_address && item.venue_address.toLowerCase().includes(q));
                let matchStatus = true;
                if (this.bookingFilter !== 'all') {
                    if (this.isOwner) {
                        matchStatus = item.bookingStatus === this.bookingFilter;
                    } else if (this.bookingFilter === 'Scheduled') {
                        matchStatus = Boolean(item.survey_requested) && item.survey_status !== 'completed';
                    } else if (this.bookingFilter === 'Done') {
                        matchStatus = Boolean(item.survey_requested) && item.survey_status === 'completed';
                    } else if (this.bookingFilter === 'No Survey') {
                        matchStatus = !item.survey_requested;
                    }
                }
                const matchService = this.bookingServiceFilter === 'all' || item.service === this.bookingServiceFilter;
                return matchSearch && matchStatus && matchService;
            });
        },

        get totalBookingPages() {
            return Math.max(1, Math.ceil(this.filteredBookings.length / this.bookingPerPage));
        },
        get paginatedBookings() {
            const total = this.totalBookingPages;
            if (this.bookingPage > total) this.bookingPage = total;
            if (this.bookingPage < 1) this.bookingPage = 1;
            const start = (this.bookingPage - 1) * this.bookingPerPage;
            return this.filteredBookings.slice(start, start + this.bookingPerPage);
        },
        get bookingFrom() {
            if (this.filteredBookings.length === 0) return 0;
            return (this.bookingPage - 1) * this.bookingPerPage + 1;
        },
        get bookingTo() {
            return Math.min(this.bookingPage * this.bookingPerPage, this.filteredBookings.length);
        },
        get bookingPaginationRange() {
            const current = this.bookingPage;
            const total = this.totalBookingPages;
            if (total <= 7) {
                return Array.from({ length: total }, (_, i) => i + 1);
            }
            if (current <= 3) {
                return [1, 2, 3, 4, '...', total];
            }
            if (current >= total - 2) {
                return [1, '...', total - 3, total - 2, total - 1, total];
            }
            return [1, '...', current - 1, current, current + 1, '...', total];
        },

        get filteredClients() {
            const q = (this.clientSearch || this.$store.nav.search || '').toLowerCase();
            return this.clientsList.filter(c => {
                const matchSearch = !q
                    || (c.name || '').toLowerCase().includes(q)
                    || (c.email || '').toLowerCase().includes(q)
                    || (c.phone || '').toLowerCase().includes(q)
                    || (c.job_source || '').toLowerCase().includes(q);
                const matchStatus = this.clientFilter === 'all' || c.status === this.clientFilter;
                return matchSearch && matchStatus;
            });
        },

        get totalClientPages() {
            return Math.max(1, Math.ceil(this.filteredClients.length / this.clientPerPage));
        },
        get paginatedClients() {
            const total = this.totalClientPages;
            if (this.clientPage > total) this.clientPage = total;
            if (this.clientPage < 1) this.clientPage = 1;
            const start = (this.clientPage - 1) * this.clientPerPage;
            return this.filteredClients.slice(start, start + this.clientPerPage);
        },
        get clientFrom() {
            if (this.filteredClients.length === 0) return 0;
            return (this.clientPage - 1) * this.clientPerPage + 1;
        },
        get clientTo() {
            return Math.min(this.clientPage * this.clientPerPage, this.filteredClients.length);
        },
        get clientPaginationRange() {
            const current = this.clientPage;
            const total = this.totalClientPages;
            if (total <= 7) {
                return Array.from({ length: total }, (_, i) => i + 1);
            }
            if (current <= 3) {
                return [1, 2, 3, 4, '...', total];
            }
            if (current >= total - 2) {
                return [1, '...', total - 3, total - 2, total - 1, total];
            }
            return [1, '...', current - 1, current, current + 1, '...', total];
        },

        get filteredInvoices() {
            const q = (this.invoiceSearch || this.$store.nav.search || '').toLowerCase();
            return this.allBookings.filter(inv => {
                const matchSearch = !q || inv.name.toLowerCase().includes(q) || inv.code.toLowerCase().includes(q) || inv.service.toLowerCase().includes(q);
                const matchStatus = this.invoiceFilter === 'all' || inv.invoiceStatus === this.invoiceFilter;
                return matchSearch && matchStatus;
            });
        },

        get totalInvoicePages() {
            return Math.max(1, Math.ceil(this.filteredInvoices.length / this.invoicePerPage));
        },
        get paginatedInvoices() {
            const total = this.totalInvoicePages;
            if (this.invoicePage > total) this.invoicePage = total;
            if (this.invoicePage < 1) this.invoicePage = 1;
            const start = (this.invoicePage - 1) * this.invoicePerPage;
            return this.filteredInvoices.slice(start, start + this.invoicePerPage);
        },
        get invoiceFrom() {
            if (this.filteredInvoices.length === 0) return 0;
            return (this.invoicePage - 1) * this.invoicePerPage + 1;
        },
        get invoiceTo() {
            return Math.min(this.invoicePage * this.invoicePerPage, this.filteredInvoices.length);
        },
        get invoicePaginationRange() {
            const current = this.invoicePage;
            const total = this.totalInvoicePages;
            if (total <= 7) {
                return Array.from({ length: total }, (_, i) => i + 1);
            }
            if (current <= 3) {
                return [1, 2, 3, 4, '...', total];
            }
            if (current >= total - 2) {
                return [1, '...', total - 3, total - 2, total - 1, total];
            }
            return [1, '...', current - 1, current, current + 1, '...', total];
        },

        get calHeaderLabel() {
            return `${this.monthNames[this.calMonth - 1]} ${this.calYear}`;
        },
        get calRangeLabel() {
            const lastDay = new Date(this.calYear, this.calMonth, 0).getDate();
            return `${this.monthShort[this.calMonth - 1]} 1, ${this.calYear} - ${this.monthShort[this.calMonth - 1]} ${lastDay}, ${this.calYear}`;
        },
        get calendarCells() {
            const firstWeekday = new Date(this.calYear, this.calMonth - 1, 1).getDay();
            const daysInMonth = new Date(this.calYear, this.calMonth, 0).getDate();
            const todayIso = this.todayIso;
            const isId = this.locale === 'id';
            const dayNames = isId
                ? ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
                : ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            const setupLbl = (this.i18n.ops_badges && this.i18n.ops_badges.setup) || 'Setup';
            const teardownLbl = (this.i18n.ops_badges && this.i18n.ops_badges.teardown) || 'Teardown';
            const surveyLbl = (this.i18n.ops_badges && this.i18n.ops_badges.survey) || 'Site Survey';
            const surveyDoneLbl = (this.i18n.ops_badges && this.i18n.ops_badges.survey_done) || 'Survey Done';
            const cells = [];

            for (let b = 0; b < firstWeekday; b++) {
                cells.push({ blank: true, key: 'b-' + b });
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const iso = `${this.calYear}-${String(this.calMonth).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const dateObj = new Date(this.calYear, this.calMonth - 1, d);
                const dayName = dayNames[dateObj.getDay()];
                const dateFull = `${dayName}, ${this.monthShort[this.calMonth - 1]} ${d}, ${this.calYear}`;

                const events = this.allBookings.filter(ev => {
                    const start = ev.event_date_iso;
                    const end = ev.event_end_date_iso || start;
                    return iso >= start && iso <= end;
                });
                const nonRejectedCount = events.filter(e => e.raw_status !== 'rejected').length;

                // Field Operations: Tent Setup (H-2) and Teardown (H+1) — confirmed & completed only
                const operations = [];
                this.allBookings.forEach(b => {
                    if (b.raw_status === 'rejected' || b.raw_status === 'pending_verification') return;
                    const start = b.event_date_iso;
                    const end = b.event_end_date_iso || start;
                    const setupDate = b.setup_date_iso || this.addDaysToIso(start, -2);
                    const teardownDate = this.addDaysToIso(end, 1);

                    // 1. Setup / Loading H-2
                    if (iso === setupDate) {
                        operations.push({
                            id: b.id + '-setup',
                            type: 'setup',
                            statusLabel: setupLbl,
                            badgeClass: 'bg-[#EAF3FF] text-blue-700',
                            badgeDot: 'bg-blue-600',
                            chipClass: 'bg-[#EAF3FF] hover:bg-[#DCEBFF] text-blue-800',
                            chipTitle: '#' + b.code + ' · ' + b.shortName + ' (' + setupLbl + ')',
                            chipSubtitle: setupLbl + ': ' + b.service + (b.effective_tent_size && b.effective_tent_size !== '-' ? ' (' + b.effective_tent_size + ')' : '') + (b.tent_color_theme && b.tent_color_theme !== '-' && b.tent_color_theme !== 'Standard / Natural' ? ' · ' + b.tent_color_theme : ''),
                            instruction: isId ? 'Muat armada dan pemasangan tenda di lokasi acara.' : 'Fleet loading and tent installation at venue.',
                            booking: b
                        });
                    }

                    // 2. Teardown / Return H+1
                    if (iso === teardownDate) {
                        operations.push({
                            id: b.id + '-teardown',
                            type: 'teardown',
                            statusLabel: teardownLbl,
                            badgeClass: 'bg-[#FEF3C7] text-amber-800',
                            badgeDot: 'bg-amber-500',
                            chipClass: 'bg-[#FEF3C7] hover:bg-[#FDE68A] text-amber-900',
                            chipTitle: '#' + b.code + ' · ' + b.shortName + ' (' + teardownLbl + ')',
                            chipSubtitle: teardownLbl + ': ' + b.service + (b.effective_tent_size && b.effective_tent_size !== '-' ? ' (' + b.effective_tent_size + ')' : ''),
                            instruction: isId ? 'Pembongkaran tenda dan pengembalian alat ke gudang.' : 'Tent dismantling and returning equipment to warehouse.',
                            booking: b
                        });
                    }

                    // 3. Site Survey
                    if (b.survey_requested && b.survey_date && iso === b.survey_date) {
                        const isDone = b.survey_status === 'completed';
                        operations.push({
                            id: b.id + '-survey',
                            type: 'survey',
                            statusLabel: isDone ? surveyDoneLbl : surveyLbl,
                            badgeClass: isDone ? 'bg-[#ECFDF5] text-emerald-800 border border-emerald-200' : 'bg-[#F3E8FF] text-purple-900 border border-purple-200',
                            badgeDot: isDone ? 'bg-emerald-500' : 'bg-purple-600',
                            chipClass: isDone ? 'bg-[#ECFDF5] hover:bg-[#D1FAE5] text-emerald-900 border border-emerald-200/80' : 'bg-[#F3E8FF] hover:bg-[#E9D5FF] text-purple-950 border border-purple-200/80',
                            chipTitle: '#' + b.code + ' · ' + b.shortName + ' (' + (isId ? 'Survei' : 'Survey') + ')',
                            chipSubtitle: (b.survey_time_slot_label || (isId ? 'Survei' : 'Survey')) + ': ' + b.service,
                            instruction: (isId ? 'Cek lokasi & pengukuran venue. ' : 'Venue inspection & measurements. ') + (b.survey_notes ? (isId ? 'Catatan: ' : 'Notes: ') + b.survey_notes : (isId ? 'Kontak: ' : 'Contact: ') + b.phone),
                            booking: b
                        });
                    }
                });

                cells.push({
                    blank: false,
                    key: 'd-' + d,
                    day: d,
                    iso: iso,
                    dateFull: dateFull,
                    isToday: iso === todayIso,
                    events,
                    operations,
                    nonRejectedCount,
                    hasConflict: nonRejectedCount > this.maxEventsPerDay
                });
            }
            return cells;
        },
        get monthBookings() {
            const monthStart = `${this.calYear}-${String(this.calMonth).padStart(2, '0')}-01`;
            const lastDay = new Date(this.calYear, this.calMonth, 0).getDate();
            const monthEnd = `${this.calYear}-${String(this.calMonth).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
            return this.allBookings.filter(ev => {
                const start = ev.event_date_iso;
                const end = ev.event_end_date_iso || start;
                return (start <= monthEnd && end >= monthStart);
            }).sort((a, b) => a.event_date_iso.localeCompare(b.event_date_iso));
        },
        get monthOperations() {
            const monthStart = `${this.calYear}-${String(this.calMonth).padStart(2, '0')}-01`;
            const lastDay = new Date(this.calYear, this.calMonth, 0).getDate();
            const monthEnd = `${this.calYear}-${String(this.calMonth).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
            const isId = this.locale === 'id';
            const setupLbl = (this.i18n.ops_badges && this.i18n.ops_badges.setup) || 'Setup';
            const teardownLbl = (this.i18n.ops_badges && this.i18n.ops_badges.teardown) || 'Teardown';
            const surveyLbl = (this.i18n.ops_badges && this.i18n.ops_badges.survey) || 'Site Survey';
            const surveyDoneLbl = (this.i18n.ops_badges && this.i18n.ops_badges.survey_done) || 'Survey Done';
            const ops = [];

            this.allBookings.forEach(b => {
                if (b.raw_status === 'rejected' || b.raw_status === 'pending_verification') return;
                const start = b.event_date_iso;
                const end = b.event_end_date_iso || start;
                const setupDate = b.setup_date_iso || this.addDaysToIso(start, -2);
                const teardownDate = this.addDaysToIso(end, 1);

                if (setupDate >= monthStart && setupDate <= monthEnd) {
                    ops.push({
                        key: b.id + '-setup',
                        date_iso: setupDate,
                        day: parseInt(setupDate.split('-')[2], 10),
                        month: parseInt(setupDate.split('-')[1], 10),
                        type: 'setup',
                        statusLabel: setupLbl,
                        badgeClass: 'bg-[#EAF3FF] text-blue-700',
                        badgeDot: 'bg-blue-600',
                        instruction: isId ? 'Muat armada dan pemasangan tenda di lokasi acara.' : 'Fleet loading and tent installation at venue.',
                        booking: b
                    });
                }
                if (teardownDate >= monthStart && teardownDate <= monthEnd) {
                    ops.push({
                        key: b.id + '-teardown',
                        date_iso: teardownDate,
                        day: parseInt(teardownDate.split('-')[2], 10),
                        month: parseInt(teardownDate.split('-')[1], 10),
                        type: 'teardown',
                        statusLabel: teardownLbl,
                        badgeClass: 'bg-[#FEF3C7] text-amber-800',
                        badgeDot: 'bg-amber-500',
                        instruction: isId ? 'Pembongkaran tenda dan pengembalian alat ke gudang.' : 'Tent dismantling and returning equipment to warehouse.',
                        booking: b
                    });
                }
                if (b.survey_requested && b.survey_date && b.survey_date >= monthStart && b.survey_date <= monthEnd) {
                    const isDone = b.survey_status === 'completed';
                    ops.push({
                        key: b.id + '-survey',
                        date_iso: b.survey_date,
                        day: parseInt(b.survey_date.split('-')[2], 10),
                        month: parseInt(b.survey_date.split('-')[1], 10),
                        type: 'survey',
                        statusLabel: isDone ? surveyDoneLbl : surveyLbl,
                        badgeClass: isDone ? 'bg-[#ECFDF5] text-emerald-800 border border-emerald-200' : 'bg-[#F3E8FF] text-purple-900 border border-purple-200',
                        badgeDot: isDone ? 'bg-emerald-500' : 'bg-purple-600',
                        instruction: (b.survey_time_slot_label || (isId ? 'Survei' : 'Survey')) + (isId ? ': Cek lokasi & pengukuran venue. ' : ': Venue inspection & measurements. ') + (b.survey_notes ? (isId ? 'Catatan: ' : 'Notes: ') + b.survey_notes : ''),
                        booking: b
                    });
                }
            });

            return ops.sort((a, b) => a.date_iso.localeCompare(b.date_iso));
        },
        prevCalMonth() {
            if (this.calMonth === 1) { this.calMonth = 12; this.calYear--; }
            else { this.calMonth--; }
        },
        nextCalMonth() {
            if (this.calMonth === 12) { this.calMonth = 1; this.calYear++; }
            else { this.calMonth++; }
        },
        goToTodayCalendar() {
            this.calYear = this.currentRealYear;
            this.calMonth = this.currentRealMonth;
        },
        get calendarExportPdfUrl() {
            return `/admin/calendar/export?year=${this.calYear}&month=${this.calMonth}&mode=${this.calendarMode}`;
        },

        openDetail(item) {
            if (this.$store.nav.tab !== 'booking_detail') {
                this.previousTab = this.$store.nav.tab;
            }
            this.detailLoading = true;
            this.activeDetail = item;
            this.$store.nav.setTab('booking_detail');
            try {
                const url = new URL(window.location);
                url.searchParams.set('tab', 'booking_detail');
                url.searchParams.set('booking_id', item.id);
                window.history.replaceState({}, '', url);
            } catch (e) {}
            window.scrollTo({ top: 0, behavior: 'smooth' });
            setTimeout(() => {
                this.detailLoading = false;
            }, 450);
        },
        closeDetail() {
            this.activeDetail = null;
            const fallbackTab = (this.previousTab && this.previousTab !== 'booking_detail') ? this.previousTab : 'dashboard';
            this.$store.nav.setTab(fallbackTab);
            try {
                const cleanUrl = new URL(window.location);
                cleanUrl.searchParams.delete('booking_id');
                cleanUrl.searchParams.delete('id');
                window.history.replaceState({}, '', cleanUrl);
            } catch (e) {}
        },
        get activeClientBookings() {
            if (!this.activeClient) return [];
            const ids = Array.isArray(this.activeClient.bookingIds)
                ? this.activeClient.bookingIds.map(String)
                : [];
            if (ids.length > 0) {
                return (this.allBookings || []).filter(b => ids.includes(String(b.id)));
            }
            const targetName = String(this.activeClient.name || '').trim().toLowerCase();
            const targetPhone = String(this.activeClient.phone || '').replace(/\D/g, '');
            return (this.allBookings || []).filter(b => {
                const bName = String(b.name || '').trim().toLowerCase();
                const bPhone = String(b.phone || '').replace(/\D/g, '');
                return bName === targetName && (!targetPhone || !bPhone || bPhone === targetPhone);
            });
        },
        openClientProfile(clientOrBooking) {
            if (!clientOrBooking) return;
            if (this.$store.nav.tab !== 'client_profile') {
                this.previousTab = this.$store.nav.tab;
            }
            const targetId = clientOrBooking.id != null ? String(clientOrBooking.id) : null;
            const targetName = String(clientOrBooking.name || '').trim().toLowerCase();
            const targetPhone = String(clientOrBooking.phone || '').replace(/\D/g, '');

            const found = this.clientsList.find(c => {
                if (clientOrBooking.client_key && c.client_key) {
                    return c.client_key === clientOrBooking.client_key;
                }
                if (targetId && Array.isArray(c.bookingIds) && c.bookingIds.map(String).includes(targetId)) {
                    return true;
                }
                const cName = String(c.name || '').trim().toLowerCase();
                const cPhone = String(c.phone || '').replace(/\D/g, '');
                return cName === targetName && cPhone === targetPhone;
            });

            this.activeClient = found || {
                id: clientOrBooking.id,
                name: clientOrBooking.name,
                job_source: clientOrBooking.job_source || '',
                email: clientOrBooking.email || '-',
                phone: clientOrBooking.phone || '-',
                status: 'Active',
                totalBookings: 1,
                totalSpentFormatted: clientOrBooking.grand_total_formatted || 'Rp 0',
                lastEvent: clientOrBooking.date_short || '-',
                package: clientOrBooking.service || '-',
                avatar: clientOrBooking.avatar,
                whatsapp_url: clientOrBooking.whatsapp_url || '#',
                bookingIds: clientOrBooking.id != null ? [clientOrBooking.id] : []
            };
            this.$store.nav.setTab('client_profile');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        triggerConfirm(title, message, subtext, actionUrl, btnText, btnClass = 'bg-brand-600 hover:bg-brand-700 text-white', iconType = 'check', method = 'POST') {
            this.confirmModal = { open: true, title, message, subtext, actionUrl, btnText, btnClass, iconType, method };
        },

        // =====================================================================
        // CUSTOM NK BAROKAH DATE PICKER (LOCATION-AGNOSTIC, ZERO UTC DRIFT)
        // =====================================================================
        datePicker: {
            open: false,
            id: '',
            value: '',
            minIso: '',
            maxIso: '',
            rangeStart: '',
            rangeEnd: '',
            showBookings: false,
            excludeBookingId: null,
            nullable: false,
            view: 'days',
            viewYear: Number(config.currentRealYear || new Date().getFullYear()),
            viewMonth: Number(config.currentRealMonth || (new Date().getMonth() + 1)),
            yearPageStart: Math.floor(Number(config.currentRealYear || new Date().getFullYear()) / 12) * 12,
            top: 0,
            left: 0,
            width: 320,
            mobileCentered: false,
            triggerEl: null,
            onSelect: null,
            _justClosedAt: 0,
        },
        parseIsoParts(iso) {
            if (!iso || typeof iso !== 'string') return null;
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso.trim());
            if (!m) return null;
            const year = Number(m[1]);
            const month = Number(m[2]);
            const day = Number(m[3]);
            if (month < 1 || month > 12 || day < 1 || day > 31) return null;
            return { year, month, day };
        },
        toIsoDate(year, month, day) {
            return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        },
        formatPickerDate(iso, placeholder = '', compact = false) {
            const parts = this.parseIsoParts(iso);
            if (!parts) {
                return placeholder || (this.locale === 'id' ? 'Pilih tanggal' : 'Select date');
            }
            const monthShortLabel = this.monthShort[parts.month - 1] || '';
            const prettyMonth = monthShortLabel
                ? monthShortLabel.charAt(0).toUpperCase() + monthShortLabel.slice(1).toLowerCase()
                : String(parts.month);
            if (compact) {
                return `${parts.day} ${prettyMonth} ${parts.year}`;
            }
            const dowIdx = new Date(parts.year, parts.month - 1, parts.day).getDay();
            const dow = this.dayNamesShort[dowIdx] || '';
            return `${dow}, ${parts.day} ${prettyMonth} ${parts.year}`;
        },
        isDatePickerBlockingBackdrop() {
            return this.datePicker.open || (Date.now() - (this.datePicker._justClosedAt || 0) < 200);
        },
        openDatePicker(triggerEl, opts = {}) {
            const targetId = opts.id || 'default';
            if (this.datePicker.open && this.datePicker.id === targetId) {
                this.closeDatePicker(false);
                return;
            }
            if (this.manualBookingModal) this.manualBookingModal.openMenu = null;
            if (this.editBookingModal) this.editBookingModal.openMenu = null;
            if (this.cashFlowModal) {
                this.cashFlowModal.categoryDropdownOpen = false;
                this.cashFlowModal.bookingDropdownOpen = false;
            }

            const baseIso = opts.value || opts.fallbackIso || this.todayIso;
            const parts = this.parseIsoParts(baseIso) || {
                year: Number(this.currentRealYear || new Date().getFullYear()),
                month: Number(this.currentRealMonth || (new Date().getMonth() + 1)),
                day: Number(this.currentRealDay || new Date().getDate()),
            };

            this.datePicker.id = targetId;
            this.datePicker.value = opts.value || '';
            this.datePicker.minIso = opts.minIso || '';
            this.datePicker.maxIso = opts.maxIso || '';
            this.datePicker.rangeStart = opts.rangeStart || '';
            this.datePicker.rangeEnd = opts.rangeEnd || '';
            this.datePicker.showBookings = Boolean(opts.showBookings);
            this.datePicker.excludeBookingId = opts.excludeBookingId ?? null;
            this.datePicker.nullable = Boolean(opts.nullable);
            this.datePicker.view = 'days';
            this.datePicker.viewYear = parts.year;
            this.datePicker.viewMonth = parts.month;
            this.datePicker.yearPageStart = Math.floor(parts.year / 12) * 12;
            this.datePicker.triggerEl = triggerEl || null;
            this.datePicker.onSelect = typeof opts.onSelect === 'function' ? opts.onSelect : null;
            this.positionDatePicker();
            this.datePicker.open = true;
        },
        positionDatePicker() {
            const vw = window.innerWidth || 1024;
            const vh = window.innerHeight || 768;
            const popW = Math.min(324, vw - 24);
            const popH = 384;
            this.datePicker.width = popW;

            const el = this.datePicker.triggerEl;
            if (!el || vw < 460) {
                this.datePicker.mobileCentered = true;
                this.datePicker.left = Math.max(12, Math.round((vw - popW) / 2));
                this.datePicker.top = Math.max(16, Math.round((vh - popH) / 2));
                return;
            }

            this.datePicker.mobileCentered = false;
            const rect = el.getBoundingClientRect();
            const spaceBelow = vh - rect.bottom - 12;
            const spaceAbove = rect.top - 12;

            let top;
            if (spaceBelow >= popH || spaceBelow >= spaceAbove) {
                top = Math.min(rect.bottom + 8, vh - popH - 12);
            } else {
                top = Math.max(12, rect.top - popH - 8);
            }
            const left = Math.max(12, Math.min(rect.left, vw - popW - 12));

            this.datePicker.top = Math.round(top);
            this.datePicker.left = Math.round(left);
        },
        closeDatePicker(restoreFocus = false) {
            if (!this.datePicker.open) return;
            const trigger = this.datePicker.triggerEl;
            this.datePicker.open = false;
            this.datePicker._justClosedAt = Date.now();
            if (restoreFocus && trigger && typeof trigger.focus === 'function') {
                this.$nextTick(() => trigger.focus());
            }
        },
        datePickerPrev() {
            const dp = this.datePicker;
            if (dp.view === 'years') {
                dp.yearPageStart -= 12;
                return;
            }
            if (dp.view === 'months') {
                dp.viewYear -= 1;
                return;
            }
            if (dp.viewMonth === 1) {
                dp.viewMonth = 12;
                dp.viewYear -= 1;
            } else {
                dp.viewMonth -= 1;
            }
        },
        datePickerNext() {
            const dp = this.datePicker;
            if (dp.view === 'years') {
                dp.yearPageStart += 12;
                return;
            }
            if (dp.view === 'months') {
                dp.viewYear += 1;
                return;
            }
            if (dp.viewMonth === 12) {
                dp.viewMonth = 1;
                dp.viewYear += 1;
            } else {
                dp.viewMonth += 1;
            }
        },
        datePickerToggleYears() {
            const dp = this.datePicker;
            if (dp.view === 'years') {
                dp.view = 'days';
            } else {
                dp.yearPageStart = Math.floor(dp.viewYear / 12) * 12;
                dp.view = 'years';
            }
        },
        get datePickerYearGrid() {
            const start = this.datePicker.yearPageStart || 2020;
            const years = [];
            for (let i = 0; i < 12; i++) years.push(start + i);
            return years;
        },
        get datePickerTodayDisabled() {
            const dp = this.datePicker;
            if (!this.todayIso) return true;
            if (dp.minIso && this.todayIso < dp.minIso) return true;
            if (dp.maxIso && this.todayIso > dp.maxIso) return true;
            return false;
        },
        get datePickerDays() {
            const dp = this.datePicker;
            const year = dp.viewYear || Number(this.currentRealYear || 2026);
            const month = dp.viewMonth || 1;
            const firstDow = new Date(year, month - 1, 1).getDay();
            const daysInMonth = new Date(year, month, 0).getDate();
            const prevMonthDays = new Date(year, month - 1, 0).getDate();

            const prevYear = month === 1 ? year - 1 : year;
            const prevMonth = month === 1 ? 12 : month - 1;
            const nextYear = month === 12 ? year + 1 : year;
            const nextMonth = month === 12 ? 1 : month + 1;

            const cells = [];
            for (let i = firstDow - 1; i >= 0; i--) {
                const d = prevMonthDays - i;
                cells.push({ iso: this.toIsoDate(prevYear, prevMonth, d), day: d, isCurrentMonth: false });
            }
            for (let d = 1; d <= daysInMonth; d++) {
                cells.push({ iso: this.toIsoDate(year, month, d), day: d, isCurrentMonth: true });
            }
            let nextDay = 1;
            while (cells.length < 42) {
                cells.push({ iso: this.toIsoDate(nextYear, nextMonth, nextDay), day: nextDay, isCurrentMonth: false });
                nextDay++;
            }

            const bookedSet = new Set();
            if (dp.showBookings && cells.length > 0) {
                const gridStart = cells[0].iso;
                const gridEnd = cells[cells.length - 1].iso;
                const excludeId = dp.excludeBookingId != null ? String(dp.excludeBookingId) : null;
                (this.allBookings || []).forEach(b => {
                    if (b.raw_status === 'rejected' || b.raw_status === 'completed') return;
                    if (excludeId && String(b.id) === excludeId) return;
                    const bStart = b.event_date_iso;
                    const bEnd = b.event_end_date_iso || bStart;
                    if (!bStart || bEnd < gridStart || bStart > gridEnd) return;
                    const clampedStart = bStart < gridStart ? gridStart : bStart;
                    const clampedEnd = bEnd > gridEnd ? gridEnd : bEnd;
                    let cur = clampedStart;
                    let guard = 0;
                    while (cur <= clampedEnd && guard < 45) {
                        bookedSet.add(cur);
                        cur = this.addDaysToIso(cur, 1);
                        guard++;
                    }
                });
            }

            const hasRangeSpan = Boolean(dp.rangeStart && dp.rangeEnd && dp.rangeEnd > dp.rangeStart);

            return cells.map(c => ({
                ...c,
                isToday: c.iso === this.todayIso,
                isSelected: Boolean(dp.value && c.iso === dp.value),
                isRangeStart: Boolean(dp.rangeStart && c.iso === dp.rangeStart),
                isRangeEnd: Boolean(dp.rangeEnd && c.iso === dp.rangeEnd),
                isInRange: hasRangeSpan && c.iso > dp.rangeStart && c.iso < dp.rangeEnd,
                hasRangeSpan,
                isDisabled: Boolean((dp.minIso && c.iso < dp.minIso) || (dp.maxIso && c.iso > dp.maxIso)),
                hasBooking: bookedSet.has(c.iso),
            }));
        },
        selectDatePickerDay(iso) {
            const dp = this.datePicker;
            if (!iso) return;
            if ((dp.minIso && iso < dp.minIso) || (dp.maxIso && iso > dp.maxIso)) return;
            dp.value = iso;
            if (typeof dp.onSelect === 'function') {
                dp.onSelect(iso);
            }
            this.closeDatePicker(true);
        },
        selectDatePickerToday() {
            if (this.datePickerTodayDisabled) return;
            this.selectDatePickerDay(this.todayIso);
        },
        clearDatePicker() {
            const dp = this.datePicker;
            dp.value = '';
            if (typeof dp.onSelect === 'function') {
                dp.onSelect('');
            }
            this.closeDatePicker(true);
        }
    }));
});
