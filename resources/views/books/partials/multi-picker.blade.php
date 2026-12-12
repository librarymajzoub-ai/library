@php
    $pickerOptions = collect($options ?? [])->map(fn ($option) => is_object($option) ? $option->name : (string) $option)->filter()->values();
    $pickerSelected = collect($selected ?? [])->map(fn ($value) => (string) $value)->all();
    $pickerId = $id ?? 'multi_picker';
@endphp

<div class="book-multi-picker" data-multi-picker>
    <button type="button" class="book-multi-picker-trigger" aria-expanded="false" aria-controls="{{ $pickerId }}_menu" data-multi-picker-trigger>
        <span data-multi-picker-summary>{{ $placeholder ?? 'Select one or more' }}</span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </button>

    <div id="{{ $pickerId }}_menu" class="book-multi-picker-menu" data-multi-picker-menu hidden>
        @if($pickerOptions->isNotEmpty())
            <label class="book-multi-picker-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" placeholder="Search {{ strtolower($label ?? 'options') }}" aria-label="Search {{ strtolower($label ?? 'options') }}" data-multi-picker-search>
            </label>
        @endif

        <div class="book-multi-picker-options" data-multi-picker-options>
            @forelse($pickerOptions as $index => $optionName)
                <label class="book-multi-picker-option" data-multi-picker-option data-search-text="{{ mb_strtolower($optionName) }}">
                    <input
                        id="{{ $pickerId }}_{{ $index }}"
                        type="checkbox"
                        name="{{ $name }}"
                        value="{{ $optionName }}"
                        @checked(in_array($optionName, $pickerSelected, true))>
                    <span>{{ $optionName }}</span>
                </label>
            @empty
                <div class="book-multi-picker-empty">No {{ strtolower($label ?? 'options') }} have been configured yet.</div>
            @endforelse
        </div>
        <div class="book-multi-picker-no-results" data-multi-picker-no-results hidden>No matching options.</div>
    </div>

    <div class="book-multi-picker-chips" data-multi-picker-chips aria-live="polite"></div>
</div>

@once
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pickers = [...document.querySelectorAll('[data-multi-picker]')];

            function refreshPicker(picker) {
                const checked = [...picker.querySelectorAll('input[type="checkbox"]:checked')];
                const summary = picker.querySelector('[data-multi-picker-summary]');
                const chips = picker.querySelector('[data-multi-picker-chips]');
                const placeholder = picker.querySelector('[data-multi-picker-trigger]')?.dataset.placeholder;

                summary.textContent = checked.length
                    ? `${checked.length} selected`
                    : (placeholder || 'Select one or more');
                chips.replaceChildren();

                checked.forEach(input => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'book-multi-picker-chip';
                    chip.dataset.removeValue = input.value;
                    chip.setAttribute('aria-label', `Remove ${input.value}`);
                    chip.append(document.createTextNode(input.value));
                    const icon = document.createElement('i');
                    icon.className = 'bi bi-x';
                    icon.setAttribute('aria-hidden', 'true');
                    chip.append(icon);
                    chips.append(chip);
                });
            }

            function closePicker(picker) {
                picker.querySelector('[data-multi-picker-menu]').hidden = true;
                picker.querySelector('[data-multi-picker-trigger]').setAttribute('aria-expanded', 'false');
            }

            pickers.forEach(picker => {
                const trigger = picker.querySelector('[data-multi-picker-trigger]');
                const menu = picker.querySelector('[data-multi-picker-menu]');
                const search = picker.querySelector('[data-multi-picker-search]');
                trigger.dataset.placeholder = trigger.querySelector('[data-multi-picker-summary]').textContent.trim();

                trigger.addEventListener('click', () => {
                    const willOpen = menu.hidden;
                    pickers.filter(item => item !== picker).forEach(closePicker);
                    menu.hidden = !willOpen;
                    trigger.setAttribute('aria-expanded', String(willOpen));
                    if (willOpen) search?.focus();
                });

                picker.addEventListener('change', event => {
                    if (event.target.matches('input[type="checkbox"]')) refreshPicker(picker);
                });

                picker.addEventListener('click', event => {
                    const chip = event.target.closest('[data-remove-value]');
                    if (!chip) return;
                    const input = [...picker.querySelectorAll('input[type="checkbox"]')]
                        .find(candidate => candidate.value === chip.dataset.removeValue);
                    if (input) {
                        input.checked = false;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                search?.addEventListener('input', () => {
                    const term = search.value.trim().toLocaleLowerCase();
                    const options = [...picker.querySelectorAll('[data-multi-picker-option]')];
                    let visible = 0;
                    options.forEach(option => {
                        const show = !term || option.dataset.searchText.includes(term);
                        option.hidden = !show;
                        if (show) visible++;
                    });
                    picker.querySelector('[data-multi-picker-no-results]').hidden = visible !== 0;
                });

                refreshPicker(picker);
            });

            document.addEventListener('click', event => {
                pickers.filter(picker => !picker.contains(event.target)).forEach(closePicker);
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') pickers.forEach(closePicker);
            });
        });
    </script>
@endonce
