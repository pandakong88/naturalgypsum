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
