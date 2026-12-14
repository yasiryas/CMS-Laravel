const triggerClasses = [
    'flex h-11 w-full items-center justify-between gap-3 rounded-xl border px-3.5 text-left text-sm text-foreground shadow-sm transition-colors',
    'focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20',
    'hover:border-primary/40 disabled:cursor-not-allowed disabled:opacity-60',
].join(' ');

const listboxClasses = 'absolute left-0 z-50 max-h-60 w-full overflow-auto rounded-xl border bg-surface p-1 shadow-xl';
const optionClasses = 'flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm aria-selected:bg-accent-soft aria-selected:text-accent-ink data-[active=true]:bg-muted';

function createIcon(pathData: string, className: string): SVGSVGElement {
    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');

    icon.setAttribute('viewBox', '0 0 24 24');
    icon.setAttribute('fill', 'none');
    icon.setAttribute('stroke', 'currentColor');
    icon.setAttribute('stroke-width', '1.75');
    icon.setAttribute('stroke-linecap', 'round');
    icon.setAttribute('stroke-linejoin', 'round');
    icon.setAttribute('aria-hidden', 'true');
    icon.setAttribute('class', className);
    path.setAttribute('d', pathData);
    icon.append(path);

    return icon;
}

function enhanceSelect(select: HTMLSelectElement): void {
    const root = select.closest<HTMLElement>('[data-select-dropdown-root]');
    const label = select.labels?.item(0);

    if (!root || !label || !label.id || !select.id) {
        throw new Error('Custom dropdowns require a labeled select with an id.');
    }

    if (select.dataset.selectDropdownEnhanced === 'true') {
        return;
    }

    const value = document.createElement('span');
    value.id = `${select.id}-value`;
    value.textContent = select.selectedOptions[0]?.label ?? '';

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.id = `${select.id}-trigger`;
    trigger.className = [
        triggerClasses,
        select.classList.contains('bg-background') ? 'bg-background' : 'bg-surface',
    ].join(' ');
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', `${select.id}-listbox`);
    trigger.setAttribute('aria-labelledby', `${label.id} ${value.id}`);
    trigger.disabled = select.disabled;
    trigger.append(value, createIcon('m7 10 5 5 5-5', 'h-4 w-4 shrink-0 text-muted-foreground'));

    const listbox = document.createElement('div');
    listbox.id = `${select.id}-listbox`;
    listbox.className = listboxClasses;
    listbox.setAttribute('role', 'listbox');
    listbox.setAttribute('aria-labelledby', label.id);
    listbox.hidden = true;

    const options = Array.from(select.options).map((option, index) => {
        const element = document.createElement('div');
        const labelElement = document.createElement('span');
        const indicator = createIcon('m5 13 4 4L19 7', 'h-4 w-4 shrink-0 text-primary');

        element.id = `${listbox.id}-option-${index}`;
        element.className = [
            optionClasses,
            option.disabled ? 'cursor-not-allowed text-muted-foreground' : 'cursor-pointer text-foreground',
        ].join(' ');
        element.setAttribute('role', 'option');
        element.setAttribute('aria-selected', String(option.selected));
        element.dataset.active = 'false';
        element.dataset.optionIndex = String(index);
        if (option.disabled) {
            element.setAttribute('aria-disabled', 'true');
        }

        labelElement.textContent = option.label;
        indicator.classList.toggle('invisible', !option.selected);
        element.append(labelElement, indicator);
        listbox.append(element);

        return { element, indicator, option, index };
    });

    let activeIndex = -1;

    function syncSelection(): void {
        const selectedOption = select.selectedOptions[0];
        value.textContent = selectedOption?.label ?? '';

        for (const row of options) {
            const selected = row.option === selectedOption;
            row.element.setAttribute('aria-selected', String(selected));
            row.indicator.classList.toggle('invisible', !selected);
        }
    }

    function setActive(index: number): void {
        const row = options[index];
        if (!row || row.option.disabled) {
            return;
        }

        activeIndex = index;
        for (const option of options) {
            option.element.dataset.active = String(option.index === index);
        }

        trigger.setAttribute('aria-activedescendant', row.element.id);
        row.element.scrollIntoView({ block: 'nearest' });
    }

    function positionListbox(): void {
        const position = getSelectDropdownPosition(trigger.getBoundingClientRect(), window.innerHeight);
        const opensAbove = position.side === 'above';

        listbox.classList.toggle('bottom-full', opensAbove);
        listbox.classList.toggle('mb-1', opensAbove);
        listbox.classList.toggle('top-full', !opensAbove);
        listbox.classList.toggle('mt-1', !opensAbove);
        listbox.style.maxHeight = `${position.maxHeight}px`;
    }

    function closeOnScroll(): void {
        close();
    }

    function close(restoreFocus = false): void {
        listbox.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');
        activeIndex = -1;
        window.removeEventListener('resize', positionListbox);
        window.removeEventListener('scroll', closeOnScroll, true);

        for (const row of options) {
            row.element.dataset.active = 'false';
        }

        if (restoreFocus) {
            trigger.focus();
        }
    }

    function open(index = select.selectedIndex): void {
        positionListbox();
        window.addEventListener('resize', positionListbox);
        window.addEventListener('scroll', closeOnScroll, true);
        listbox.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');

        const fallbackIndex = options.find((row) => !row.option.disabled)?.index ?? -1;
        setActive(options[index] && !options[index].option.disabled ? index : fallbackIndex);
    }

    function commit(index: number): void {
        const row = options[index];
        if (!row || row.option.disabled) {
            return;
        }

        select.value = row.option.value;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        close(true);
    }

    const enabledOptions = options.filter((row) => !row.option.disabled);

    function moveActive(direction: -1 | 1): void {
        const currentPosition = enabledOptions.findIndex((row) => row.index === activeIndex);
        const nextPosition = Math.max(0, Math.min(enabledOptions.length - 1, currentPosition + direction));

        if (enabledOptions[nextPosition]) {
            setActive(enabledOptions[nextPosition].index);
        }
    }

    for (const row of options) {
        row.element.addEventListener('pointermove', () => {
            if (!row.option.disabled) {
                setActive(row.index);
            }
        });
        row.element.addEventListener('click', () => commit(row.index));
    }

    trigger.addEventListener('click', () => {
        if (listbox.hidden) {
            open();
        } else {
            close();
        }
    });

    trigger.addEventListener('keydown', (event: KeyboardEvent) => {
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                if (listbox.hidden) {
                    open();
                } else {
                    moveActive(1);
                }
                break;
            case 'ArrowUp':
                event.preventDefault();
                if (listbox.hidden) {
                    open(enabledOptions[enabledOptions.length - 1]?.index ?? -1);
                } else {
                    moveActive(-1);
                }
                break;
            case 'Home':
                event.preventDefault();
                open(enabledOptions[0]?.index ?? -1);
                break;
            case 'End':
                event.preventDefault();
                open(enabledOptions[enabledOptions.length - 1]?.index ?? -1);
                break;
            case 'Enter':
            case ' ':
                event.preventDefault();
                if (listbox.hidden) {
                    open();
                } else {
                    commit(activeIndex);
                }
                break;
            case 'Escape':
                if (!listbox.hidden) {
                    event.preventDefault();
                    close(true);
                }
                break;
            case 'Tab':
                close();
                break;
        }
    });

    document.addEventListener('pointerdown', (event: PointerEvent) => {
        if (event.target instanceof Node && !root.contains(event.target)) {
            close();
        }
    });

    select.addEventListener('change', syncSelection);
    select.form?.addEventListener('reset', () => requestAnimationFrame(syncSelection));

    label.htmlFor = trigger.id;
    select.classList.add('sr-only');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    root.classList.add('relative');
    root.querySelector('[data-select-fallback-caret]')?.remove();
    root.insertBefore(trigger, select);
    root.append(listbox);
    select.dataset.selectDropdownEnhanced = 'true';
}

document.querySelectorAll<HTMLSelectElement>('[data-select-dropdown]').forEach(enhanceSelect);
import { getSelectDropdownPosition } from './select-dropdown-position';

