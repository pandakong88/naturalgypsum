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
 * - Formats whole Rupiah with dot thousands separator (e.g. 50000 -> 50.000) instantly at 0ms.
 * - Locks local display while focused/typing so slow server responses NEVER erase user keystrokes.
 * - Preserves logical cursor position when editing digits in the middle.
 * - Auto-syncs when Livewire updates the value externally (e.g. Uang Pas, +50rb, Reset C, Penuh).
 */
window.moneyInput = function ($wire, path, initialValue = 0, debounceMs = 400) {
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
        timer: null,
        lastSent: null,

        init() {
            const wireVal = typeof $wire.get === 'function' ? $wire.get(path) : initialValue;
            const startVal = parseDigits(wireVal !== undefined && wireVal !== null ? wireVal : initialValue);
            this.raw = startVal;
            this.lastSent = startVal;
            this.display = formatThousands(startVal);

            this.$watch(
                () => (typeof $wire.get === 'function' ? $wire.get(path) : this.raw),
                (newVal) => {
                    if (this.focused || this.dirty) {
                        return;
                    }
                    const parsed = parseDigits(newVal);
                    if (parsed !== this.raw) {
                        this.raw = parsed;
                        this.lastSent = parsed;
                        this.display = formatThousands(parsed);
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
            el.value = formatted;

            let newPos = formatted.length;
            if (digitsRightOfCursor > 0) {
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
            }

            try {
                el.setSelectionRange(newPos, newPos);
            } catch (e) {}

            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.syncToWire();
            }, debounceMs);
        },

        onBlur() {
            this.focused = false;
            clearTimeout(this.timer);
            this.syncToWire();
            this.dirty = false;
            this.display = formatThousands(this.raw);
        },

        syncToWire() {
            if (this.lastSent === this.raw) {
                return;
            }
            this.lastSent = this.raw;
            $wire.set(path, this.raw);
        },
    };
};
