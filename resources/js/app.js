import 'bootstrap';

/**
 * Detect touch-first devices (phones & tablets) so we don't force virtual keyboard pop-ups.
 */
window.isTouchDevice = function () {
    return (
        (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) ||
        (navigator.maxTouchPoints > 0 && window.innerWidth <= 1366)
    );
};

/**
 * Reliable Android detection that STILL returns true when Android Chrome
 * (e.g. Samsung Galaxy Tab A9) has "Desktop Site" enabled or runs as a PWA.
 */
window.isAndroidDevice = function () {
    const ua = navigator.userAgent || '';
    if (/Android/i.test(ua)) {
        return true;
    }
    if (navigator.userAgentData && /Android/i.test(navigator.userAgentData.platform || '')) {
        return true;
    }
    if (/Linux/i.test(ua) && !/Windows|Macintosh|iPhone|iPad/i.test(ua) && (navigator.maxTouchPoints > 0 || 'ontouchstart' in window)) {
        return true;
    }
    return false;
};

/**
 * Trigger RawBT print reliably across Chrome Tab, Desktop Site mode, and Standalone PWA.
 */
window.triggerRawBtPrint = function (payload) {
    if (!payload) {
        return;
    }
    const isStandalone =
        (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
        window.navigator.standalone === true;

    const targetUrl = isStandalone && payload.direct_url
        ? payload.direct_url
        : (payload.intent_url || payload.direct_url);

    if (!targetUrl) {
        return;
    }

    const link = document.createElement('a');
    link.href = targetUrl;
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    setTimeout(() => link.remove(), 500);
};

/**
 * Lightweight, zero-glitch Indonesian Rupiah money input for Livewire 3 + Alpine.js.
 * - Formats whole Rupiah with dot thousands separator (e.g. 3500 -> 3.500) at 0ms.
 * - Syncs client-side Livewire state synchronously (live=false) on every keystroke so
 *   tapping Save immediately never loses digits, while debouncing server recalculation.
 * - Never lets Livewire morphs or stale in-flight responses erase digits on Android tablets.
 * - Auto-syncs when Livewire updates the value externally (Uang Pas, +50rb, Reset C, Penuh).
 */
window.moneyInput = function ($wire, path, initialValue = null, debounceMs = 750) {
    const parseDigits = (val) => {
        if (val === null || val === undefined || val === '') {
            return 0;
        }
        if (typeof val === 'number') {
            return Number.isFinite(val) ? Math.max(0, Math.round(val)) : 0;
        }
        const str = String(val).trim();
        if (str === '') {
            return 0;
        }
        if (/^-?\d+(\.\d+)?$/.test(str)) {
            return Math.max(0, Math.round(parseFloat(str)));
        }
        const digits = str.replace(/\D/g, '');
        return digits === '' ? 0 : parseInt(digits, 10);
    };

    const formatThousands = (num) => {
        if (!num || num <= 0) {
            return '';
        }
        return String(num).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };

    return {
        display: '',
        raw: 0,
        focused: false,
        dirty: false,
        pendingSync: 0,
        timer: null,
        lastSent: null,

        init() {
            const wireVal = typeof $wire.get === 'function' ? $wire.get(path) : initialValue;
            const startVal = parseDigits(wireVal !== undefined && wireVal !== null ? wireVal : initialValue);
            this.raw = startVal;
            this.lastSent = startVal;
            this.display = formatThousands(startVal);

            if (this.$el && this.$el.tagName === 'INPUT') {
                this.$el.value = this.display;
            }

            this.$watch(
                () => (typeof $wire.get === 'function' ? $wire.get(path) : this.raw),
                (newVal) => {
                    if (this.focused || this.dirty || this.pendingSync > 0) {
                        return;
                    }
                    const parsed = parseDigits(newVal);
                    if (parsed !== this.raw || (this.$el && this.$el.value !== formatThousands(parsed))) {
                        this.raw = parsed;
                        this.lastSent = parsed;
                        this.display = formatThousands(parsed);
                        if (this.$el && this.$el.tagName === 'INPUT') {
                            this.$el.value = this.display;
                        }
                    }
                }
            );
        },

        onFocus(el) {
            if (el.readOnly) {
                return;
            }
            this.focused = true;
            if (!window.isTouchDevice()) {
                this.$nextTick(() => el.select());
            }
        },

        onInput(el) {
            if (el.readOnly) {
                return;
            }
            this.focused = true;
            this.dirty = true;

            const oldVal = el.value;
            const selEnd = el.selectionEnd ?? oldVal.length;
            const digitsRightOfCursor = oldVal.slice(selEnd).replace(/\D/g, '').length;

            const digitsOnly = oldVal.replace(/\D/g, '');
            const num = digitsOnly === '' ? 0 : parseInt(digitsOnly, 10);
            const formatted = formatThousands(num);

            this.raw = num;
            this.display = formatted;

            if (el.value !== formatted) {
                el.value = formatted;

                if (digitsRightOfCursor > 0) {
                    let newPos = formatted.length;
                    let counted = 0;
                    for (let i = formatted.length - 1; i >= 0; i--) {
                        if (/\d/.test(formatted[i])) {
                            counted++;
                            if (counted === digitsRightOfCursor) {
                                newPos = i;
                                break;
                            }
                        }
                    }
                    try {
                        el.setSelectionRange(newPos, newPos);
                    } catch (e) {}
                }
            }

            // Update Livewire's client-side state synchronously (zero network roundtrip)
            try {
                $wire.set(path, num, false);
            } catch (e) {}

            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.syncToWire();
            }, debounceMs);
        },

        onBlur() {
            this.focused = false;
            clearTimeout(this.timer);
            const syncedPromise = this.syncToWire();
            if (!syncedPromise) {
                this.dirty = false;
            }
            this.display = formatThousands(this.raw);
            if (this.$el && this.$el.tagName === 'INPUT' && this.$el.value !== this.display) {
                this.$el.value = this.display;
            }
        },

        syncToWire() {
            if (this.lastSent === this.raw) {
                this.dirty = false;
                return null;
            }
            const valueToSend = this.raw;
            this.lastSent = valueToSend;
            this.pendingSync++;

            const req = $wire.set(path, valueToSend, true);
            return Promise.resolve(req).finally(() => {
                this.pendingSync = Math.max(0, this.pendingSync - 1);
                if (this.pendingSync === 0 && this.raw === valueToSend) {
                    this.dirty = false;
                }
            });
        },
    };
};

/**
 * Tablet- & Mobile-friendly visual Date Range Picker for Livewire 3 + Alpine.js.
 * Replaces blank native <input type="date"> pairs with a single clear trigger
 * and an Indonesian visual calendar with 1-tap presets.
 */
window.dateRangePicker = function ($wire, startProp = 'startDate', endProp = 'endDate', placeholder = 'Pilih Rentang Tanggal') {
    const MONTHS_FULL = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const MONTHS_SHORT = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    const DAYS_HEADER = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    const pad = (n) => String(n).padStart(2, '0');
    const toIso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    const parseIso = (str) => {
        if (!str || typeof str !== 'string') {
            return null;
        }
        const m = str.trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) {
            return null;
        }
        return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    };
    const normalizeIso = (str) => {
        const d = parseIso(str);
        return d ? toIso(d) : '';
    };
    const formatShort = (iso, includeYear = true) => {
        const d = parseIso(iso);
        if (!d) {
            return '';
        }
        return includeYear
            ? `${pad(d.getDate())} ${MONTHS_SHORT[d.getMonth()]} ${d.getFullYear()}`
            : `${pad(d.getDate())} ${MONTHS_SHORT[d.getMonth()]}`;
    };

    const todayDate = new Date();
    const todayIso = toIso(todayDate);

    return {
        open: false,
        isMobileSheet: false,
        popoverStyle: '',
        start: '',
        end: '',
        draftStart: '',
        draftEnd: '',
        hoverDate: '',
        viewYear: todayDate.getFullYear(),
        viewMonth: todayDate.getMonth(),
        daysHeader: DAYS_HEADER,
        monthsFull: MONTHS_FULL,
        placeholder,
        todayIso,

        init() {
            this.syncFromWire();

            this.$watch(
                () => `${$wire.get(startProp) ?? ''}|${$wire.get(endProp) ?? ''}`,
                () => {
                    this.syncFromWire();
                }
            );

            this._repositionHandler = () => {
                if (this.open) {
                    this.updatePosition();
                }
            };
            window.addEventListener('resize', this._repositionHandler, { passive: true });
            window.addEventListener('scroll', this._repositionHandler, { passive: true, capture: true });
        },

        destroy() {
            if (this._repositionHandler) {
                window.removeEventListener('resize', this._repositionHandler);
                window.removeEventListener('scroll', this._repositionHandler, true);
            }
        },

        syncFromWire() {
            const s = normalizeIso($wire.get(startProp));
            const e = normalizeIso($wire.get(endProp));
            this.start = s;
            this.end = e;
            if (!this.open) {
                this.draftStart = s;
                this.draftEnd = e;
            }
        },

        get hasValue() {
            return Boolean(this.start || this.end);
        },

        get displayLabel() {
            if (!this.start && !this.end) {
                return this.placeholder;
            }
            if (this.start && this.end) {
                if (this.start === this.end) {
                    return formatShort(this.start, true);
                }
                const ds = parseIso(this.start);
                const de = parseIso(this.end);
                const sameYear = ds && de && ds.getFullYear() === de.getFullYear();
                return `${formatShort(this.start, !sameYear)} – ${formatShort(this.end, true)}`;
            }
            if (this.start) {
                return `Mulai ${formatShort(this.start, true)}`;
            }
            return `s/d ${formatShort(this.end, true)}`;
        },

        get monthTitle() {
            return `${MONTHS_FULL[this.viewMonth]} ${this.viewYear}`;
        },

        get statusHint() {
            if (this.draftStart && !this.draftEnd) {
                return `Mulai ${formatShort(this.draftStart, true)} — pilih tanggal akhir`;
            }
            if (this.draftStart && this.draftEnd) {
                if (this.draftStart === this.draftEnd) {
                    return `Dipilih: ${formatShort(this.draftStart, true)}`;
                }
                return `${formatShort(this.draftStart, true)} — ${formatShort(this.draftEnd, true)}`;
            }
            return 'Ketuk tanggal mulai, lalu tanggal akhir';
        },

        get calendarCells() {
            const firstOfMonth = new Date(this.viewYear, this.viewMonth, 1);
            // Monday = 0 ... Sunday = 6
            const startOffset = (firstOfMonth.getDay() + 6) % 7;
            const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
            const cells = [];

            for (let i = 0; i < startOffset; i++) {
                cells.push({ empty: true, key: `e-${i}` });
            }

            for (let day = 1; day <= daysInMonth; day++) {
                const iso = `${this.viewYear}-${pad(this.viewMonth + 1)}-${pad(day)}`;
                cells.push({
                    empty: false,
                    day,
                    iso,
                    key: iso,
                    isToday: iso === this.todayIso,
                });
            }

            return cells;
        },

        toggle() {
            if (this.open) {
                this.close();
            } else {
                this.openPicker();
            }
        },

        openPicker() {
            this.syncFromWire();
            this.draftStart = this.start;
            this.draftEnd = this.end;
            this.hoverDate = '';

            const focusDate = parseIso(this.start) || parseIso(this.end) || new Date();
            this.viewYear = focusDate.getFullYear();
            this.viewMonth = focusDate.getMonth();

            this.open = true;
            this.$nextTick(() => this.updatePosition());
        },

        close() {
            this.open = false;
            this.hoverDate = '';
        },

        updatePosition() {
            this.isMobileSheet = window.innerWidth < 576;
            if (this.isMobileSheet) {
                this.popoverStyle = '';
                return;
            }

            const trigger = this.$refs.trigger;
            if (!trigger) {
                return;
            }

            const rect = trigger.getBoundingClientRect();
            const popWidth = 324;
            const popHeight = 395;
            const margin = 10;

            let left = rect.left;
            if (left + popWidth > window.innerWidth - margin) {
                left = Math.max(margin, rect.right - popWidth);
            }
            if (left < margin) {
                left = margin;
            }

            let top = rect.bottom + 6;
            if (top + popHeight > window.innerHeight - margin && rect.top - popHeight - 6 > margin) {
                top = rect.top - popHeight - 6;
            } else if (top + popHeight > window.innerHeight - margin) {
                top = Math.max(margin, window.innerHeight - popHeight - margin);
            }

            this.popoverStyle = `top: ${Math.round(top)}px; left: ${Math.round(left)}px; width: ${popWidth}px;`;
        },

        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },

        selectDay(iso) {
            if (!this.draftStart || (this.draftStart && this.draftEnd)) {
                this.draftStart = iso;
                this.draftEnd = '';
                this.hoverDate = '';
                return;
            }

            let s = this.draftStart;
            let e = iso;
            if (e < s) {
                [s, e] = [e, s];
            }
            this.draftStart = s;
            this.draftEnd = e;
            this.commitRange(s, e);
            this.close();
        },

        applySingleDraft() {
            if (!this.draftStart) {
                return;
            }
            this.draftEnd = this.draftStart;
            this.commitRange(this.draftStart, this.draftStart);
            this.close();
        },

        applyPreset(preset) {
            const now = new Date();
            let s = '';
            let e = '';

            if (preset === 'today') {
                s = toIso(now);
                e = s;
            } else if (preset === '7days') {
                const past = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6);
                s = toIso(past);
                e = toIso(now);
            } else if (preset === 'month') {
                const first = new Date(now.getFullYear(), now.getMonth(), 1);
                const last = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                s = toIso(first);
                e = toIso(last);
            } else if (preset === 'last_month') {
                const first = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                const last = new Date(now.getFullYear(), now.getMonth(), 0);
                s = toIso(first);
                e = toIso(last);
            } else if (preset === 'clear') {
                s = '';
                e = '';
            }

            this.draftStart = s;
            this.draftEnd = e;
            this.commitRange(s, e);
            this.close();
        },

        clear() {
            this.draftStart = '';
            this.draftEnd = '';
            this.commitRange('', '');
            this.close();
        },

        commitRange(newStart, newEnd) {
            const prevStart = normalizeIso($wire.get(startProp));
            const prevEnd = normalizeIso($wire.get(endProp));

            this.start = newStart;
            this.end = newEnd;

            const startChanged = prevStart !== newStart;
            const endChanged = prevEnd !== newEnd;

            if (!startChanged && !endChanged) {
                return;
            }

            if (startChanged && endChanged) {
                $wire.set(startProp, newStart, false);
                $wire.set(endProp, newEnd, true);
            } else if (startChanged) {
                $wire.set(startProp, newStart, true);
            } else {
                $wire.set(endProp, newEnd, true);
            }
        },

        getDayClasses(cell) {
            if (cell.empty) {
                return '';
            }

            const iso = cell.iso;
            let rangeStart = this.draftStart;
            let rangeEnd = this.draftEnd || (this.draftStart && this.hoverDate ? this.hoverDate : '');

            if (rangeStart && rangeEnd && rangeEnd < rangeStart) {
                [rangeStart, rangeEnd] = [rangeEnd, rangeStart];
            }

            const isEdge = iso === this.draftStart || (this.draftEnd && iso === this.draftEnd);
            const isInRange = rangeStart && rangeEnd && iso > rangeStart && iso < rangeEnd;
            const isHoverEnd = !this.draftEnd && this.draftStart && this.hoverDate && iso === this.hoverDate && iso !== this.draftStart;

            if (isEdge) {
                return 'drp-day-selected';
            }
            if (isHoverEnd) {
                return 'drp-day-hover-end';
            }
            if (isInRange) {
                return 'drp-day-in-range';
            }
            if (cell.isToday) {
                return 'drp-day-today';
            }
            return '';
        },
    };
};
