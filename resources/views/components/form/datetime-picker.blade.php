@props([
    'name',
    'id' => null,
    'value' => null,
    'placeholder' => 'dd-mm-yyyy hh:mm AM',
    'required' => false,
    'disabled' => false,
    'min' => null,
    'max' => null,
    'class' => '',
])

@php
    $inputId = $id ?? $name;
    $inputValue = $value ?? old($name, request($name));
@endphp

<input
    type="text"
    name="{{ $name }}"
    id="{{ $inputId }}"
    value="{{ $inputValue }}"
    placeholder="{{ $placeholder }}"
    class="{{ trim('orbo-datetime-picker form-control ' . $class) }}"
    data-datetime-picker
    autocomplete="off"
    @if($required) required @endif
    @if($disabled) disabled @endif
    @if($min) min="{{ $min }}" @endif
    @if($max) max="{{ $max }}" @endif
    {{ $attributes }}
>

@once
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<style>
.orbo-datetime-picker,
.orbo-datetime-picker-display,
.flatpickr-input.orbo-datetime-picker-display,
input[data-datetime-picker] {
    height: 38px;
    border-radius: 10px;
    border: 1px solid var(--orb-border, #E7EAF3);
    font-size: 13px;
    font-weight: 600;
    padding: 0 36px 0 12px !important;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236366F1' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='4' width='18' height='18' rx='2' ry='2'/%3E%3Cline x1='16' y1='2' x2='16' y2='6'/%3E%3Cline x1='8' y1='2' x2='8' y2='6'/%3E%3Cline x1='3' y1='10' x2='21' y2='10'/%3E%3C/svg%3E") !important;
    background-repeat: no-repeat !important;
    background-position: right 14px center !important;
    background-size: 16px 16px !important;
    color: var(--orb-text, #101828) !important;
    cursor: pointer !important;
}

.orbo-datetime-picker:focus,
.orbo-datetime-picker-display:focus,
.flatpickr-input.orbo-datetime-picker-display:focus,
input[data-datetime-picker]:focus {
    border-color: var(--orb-primary, #4B00E8) !important;
    box-shadow: 0 0 0 3px rgba(75, 0, 232, .1) !important;
    outline: none !important;
}

.orbo-datetime-picker-calendar .flatpickr-time {
    border-top: 1px solid #EEF2F6 !important;
    background: #F8FAFC !important;
    border-bottom-left-radius: 14px;
    border-bottom-right-radius: 14px;
}

.orbo-datetime-picker-calendar .flatpickr-time input:hover,
.orbo-datetime-picker-calendar .flatpickr-time .flatpickr-am-pm:hover,
.orbo-datetime-picker-calendar .flatpickr-time input:focus,
.orbo-datetime-picker-calendar .flatpickr-time .flatpickr-am-pm:focus {
    background: rgba(75, 0, 232, 0.08) !important;
    color: var(--orb-primary, #4B00E8) !important;
}
</style>
@endpush

@push('scripts')
<script>
if (typeof flatpickr === 'undefined') {
    const fpScript = document.createElement('script');
    fpScript.src = 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js';
    fpScript.onload = function () {
        if (typeof window.initOrboDateTimePickers === 'function') {
            window.initOrboDateTimePickers();
        }
    };
    document.head.appendChild(fpScript);
}
</script>
<script>
(function () {
    let activeDateTimeInstance = null;

    function syncDateTimeWidth(input, instance) {
        if (!instance || !instance.calendarContainer) return;

        const targetField = instance.altInput || input;
        const fieldRect = targetField.getBoundingClientRect();
        const fieldWidth = Math.round(fieldRect.width);
        const viewportWidth = document.documentElement.clientWidth || window.innerWidth;

        if (fieldWidth > 0) {
            const calendarWidth = Math.min(Math.max(fieldWidth, 260), viewportWidth - 24);
            instance.calendarContainer.style.setProperty('width', `${calendarWidth}px`, 'important');
        }
    }

    function parseOrboDateTime(dateStr, format) {
        if (typeof dateStr === 'string') {
            const trimmed = dateStr.trim();
            const isoMatch = trimmed.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{1,2}):(\d{2})(?::(\d{2}))?)?$/);
            if (isoMatch) {
                const y = parseInt(isoMatch[1], 10);
                const m = parseInt(isoMatch[2], 10);
                const d = parseInt(isoMatch[3], 10);
                const hh = isoMatch[4] !== undefined ? parseInt(isoMatch[4], 10) : 0;
                const mm = isoMatch[5] !== undefined ? parseInt(isoMatch[5], 10) : 0;
                const ss = isoMatch[6] !== undefined ? parseInt(isoMatch[6], 10) : 0;
                if (hh < 0 || hh > 23 || mm < 0 || mm > 59 || ss < 0 || ss > 59) {
                    return undefined;
                }
                const parsed = new Date(y, m - 1, d, hh, mm, ss);
                if (
                    parsed.getFullYear() === y &&
                    parsed.getMonth() === m - 1 &&
                    parsed.getDate() === d &&
                    parsed.getHours() === hh &&
                    parsed.getMinutes() === mm &&
                    parsed.getSeconds() === ss
                ) {
                    return parsed;
                }
                return undefined;
            }
            const dmyMatch = trimmed.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})(?:\s+(\d{1,2}):(\d{2})(?:\s*(AM|PM))?)?$/i);
            if (dmyMatch) {
                const d = parseInt(dmyMatch[1], 10);
                const m = parseInt(dmyMatch[2], 10);
                const y = parseInt(dmyMatch[3], 10);
                const hasTime = dmyMatch[4] !== undefined;
                let hh = hasTime ? parseInt(dmyMatch[4], 10) : 0;
                const mm = dmyMatch[5] !== undefined ? parseInt(dmyMatch[5], 10) : 0;
                const ampm = dmyMatch[6] ? dmyMatch[6].toUpperCase() : null;
                if (mm < 0 || mm > 59) {
                    return undefined;
                }
                if (ampm) {
                    if (!hasTime || hh < 1 || hh > 12) {
                        return undefined;
                    }
                    if (ampm === 'PM' && hh < 12) hh += 12;
                    if (ampm === 'AM' && hh === 12) hh = 0;
                } else if (hasTime && (hh < 0 || hh > 23)) {
                    return undefined;
                }
                const parsed = new Date(y, m - 1, d, hh, mm, 0);
                if (
                    parsed.getFullYear() === y &&
                    parsed.getMonth() === m - 1 &&
                    parsed.getDate() === d &&
                    parsed.getHours() === hh &&
                    parsed.getMinutes() === mm
                ) {
                    return parsed;
                }
                return undefined;
            }
        }
        return flatpickr.parseDate(dateStr, format);
    }

    function initOrboDateTimePickers(root = document) {
        if (typeof flatpickr === 'undefined') return;

        const scope = root || document;
        const inputs = scope.querySelectorAll ? scope.querySelectorAll('[data-datetime-picker]') : [];

        inputs.forEach(function (input) {
            if (input._flatpickr) return;

            flatpickr(input, {
                enableTime: true,
                time_24hr: false,
                dateFormat: 'Y-m-d H:i',
                altInput: true,
                altFormat: 'd-m-Y h:i K',
                allowInput: true,
                parseDate: parseOrboDateTime,
                disableMobile: true,
                monthSelectorType: 'static',
                locale: {
                    weekdays: {
                        shorthand: ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'],
                        longhand: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                    }
                },
                onReady: function (selectedDates, dateStr, instance) {
                    if (instance.altInput) {
                        instance.altInput.classList.add('orbo-datetime-picker-display');
                    }
                    if (instance.calendarContainer) {
                        instance.calendarContainer._flatpickr = instance;
                        instance.calendarContainer.classList.add('orbo-date-picker-calendar', 'orbo-datetime-picker-calendar');
                    }
                    syncDateTimeWidth(input, instance);
                },
                onOpen: function (selectedDates, dateStr, instance) {
                    activeDateTimeInstance = instance;
                    syncDateTimeWidth(input, instance);
                },
                onClose: function () {
                    activeDateTimeInstance = null;
                }
            });
        });
    }

    window.initOrboDateTimePickers = initOrboDateTimePickers;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initOrboDateTimePickers();
        });
    } else {
        initOrboDateTimePickers();
    }

    window.addEventListener('resize', function () {
        document.querySelectorAll('[data-datetime-picker]').forEach(function (input) {
            if (input._flatpickr) {
                syncDateTimeWidth(input, input._flatpickr);
            }
        });
    });

    window.addEventListener('scroll', function (e) {
        if (!activeDateTimeInstance || !activeDateTimeInstance.isOpen) return;
        if (activeDateTimeInstance.calendarContainer && activeDateTimeInstance.calendarContainer.contains(e.target)) {
            return;
        }
        activeDateTimeInstance.close();
    }, { capture: true, passive: true });

    if (window.jQuery) {
        $(document).on('shown.bs.modal', function (e) {
            initOrboDateTimePickers(e.target);
        });
    }
})();
</script>
@endpush
@endonce

