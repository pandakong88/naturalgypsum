@props([
    'startModel' => 'startDate',
    'endModel' => 'endDate',
    'placeholder' => 'Pilih Rentang Tanggal',
    'size' => 'sm',
    'showPresets' => true,
])

<div
    wire:ignore
    x-data="dateRangePicker($wire, @js($startModel), @js($endModel), @js($placeholder))"
    @keydown.escape.window="close()"
    {{ $attributes->merge(['class' => 'position-relative']) }}
>
    <!-- Single Touch-Friendly Trigger Button -->
    <button
        type="button"
        x-ref="trigger"
        @click="toggle()"
        :class="{
            'drp-trigger-active': hasValue,
            'drp-trigger-md': @js($size === 'md'),
        }"
        class="drp-trigger"
        aria-haspopup="dialog"
        :aria-expanded="open"
    >
        <i class="bi bi-calendar-range flex-shrink-0" :class="hasValue ? 'text-primary' : 'text-secondary'"></i>
        <span class="drp-trigger-text" :class="!hasValue && 'text-muted'" x-text="displayLabel"></span>
        <span
            x-show="hasValue"
            x-cloak
            @click.stop="clear()"
            class="drp-clear-btn"
            title="Hapus filter tanggal"
            role="button"
            aria-label="Hapus filter tanggal"
        >
            <i class="bi bi-x"></i>
        </span>
        <i class="bi bi-chevron-down small text-muted flex-shrink-0" style="font-size: 0.7rem;"></i>
    </button>

    <!-- Teleported Visual Calendar Popover / Mobile Sheet -->
    <template x-teleport="body">
        <div x-show="open" x-cloak>
            <!-- Dimmed Backdrop (Mobile Sheet or Click-Outside Capture) -->
            <div
                @click="close()"
                :class="isMobileSheet ? 'drp-backdrop' : ''"
                :style="!isMobileSheet ? 'position: fixed; inset: 0; z-index: 1055;' : ''"
            ></div>

            <!-- Calendar Panel -->
            <div
                class="drp-popover"
                :class="{ 'drp-popover-mobile': isMobileSheet }"
                :style="popoverStyle"
                @click.stop
                role="dialog"
                aria-label="Pemilih Rentang Tanggal"
            >
                @if ($showPresets)
                    <div class="drp-presets">
                        <button type="button" class="drp-preset-chip" @click="applyPreset('today')">Hari Ini</button>
                        <button type="button" class="drp-preset-chip" @click="applyPreset('7days')">7 Hari</button>
                        <button type="button" class="drp-preset-chip" @click="applyPreset('month')">Bulan Ini</button>
                        <button type="button" class="drp-preset-chip" @click="applyPreset('last_month')">Bulan Lalu</button>
                    </div>
                @endif

                <div class="drp-hint" x-text="statusHint"></div>

                <!-- Month Navigator -->
                <div class="drp-nav">
                    <button type="button" class="drp-nav-btn" @click="prevMonth()" aria-label="Bulan Sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <span class="drp-month-label" x-text="monthTitle"></span>
                    <button type="button" class="drp-nav-btn" @click="nextMonth()" aria-label="Bulan Berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>

                <!-- Weekday Headers -->
                <div class="drp-grid">
                    <template x-for="dayName in daysHeader" :key="dayName">
                        <div class="drp-weekday" x-text="dayName"></div>
                    </template>

                    <!-- Calendar Days -->
                    <template x-for="cell in calendarCells" :key="cell.key">
                        <div>
                            <template x-if="!cell.empty">
                                <button
                                    type="button"
                                    class="drp-day w-100"
                                    :class="getDayClasses(cell)"
                                    @click="selectDay(cell.iso)"
                                    @mouseenter="hoverDate = cell.iso"
                                    @mouseleave="hoverDate = ''"
                                    x-text="cell.day"
                                ></button>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- Action Footer -->
                <div class="drp-footer">
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-danger py-1 px-2"
                        style="font-size: 0.76rem;"
                        @click="clear()"
                        x-show="hasValue || draftStart"
                    >
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                    </button>
                    <div class="d-flex gap-1 ms-auto">
                        <button
                            type="button"
                            class="btn btn-sm btn-primary py-1 px-2"
                            style="font-size: 0.76rem;"
                            x-show="draftStart && !draftEnd"
                            @click="applySingleDraft()"
                        >
                            Pilih 1 Hari Ini
                        </button>
                        <button
                            type="button"
                            class="btn btn-sm btn-light border py-1 px-2"
                            style="font-size: 0.76rem;"
                            @click="close()"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
