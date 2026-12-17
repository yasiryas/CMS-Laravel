import { Check, ChevronDown, Search, X } from 'lucide-react';
import { getSelectDropdownPosition } from '@/select-dropdown-position';
import { useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';

export type SelectOption = {
    value: string | number;
    label: string;
    disabled?: boolean;
};

type SelectFieldProps = {
    id: string;
    labelId: string;
    value: string | number;
    options: SelectOption[];
    onChange: (value: string) => void;
    placeholder?: string;
    searchable?: boolean;
};

export default function SelectField({ id, labelId, value, options, onChange, placeholder = 'Pilih...', searchable }: SelectFieldProps) {
    const showSearch = searchable ?? options.length > 7;
    const rootRef = useRef<HTMLDivElement>(null);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const searchRef = useRef<HTMLInputElement>(null);
    const optionRefs = useRef<Array<HTMLButtonElement | null>>([]);
    const [isOpen, setIsOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [dropdownPosition, setDropdownPosition] = useState({ side: 'below' as const, maxHeight: 280 });
    const selectedIndex = options.findIndex((option) => String(option.value) === String(value));
    const selectedOption = options[selectedIndex];

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return options;
        return options.filter((option) => option.label.toLowerCase().includes(q));
    }, [options, query]);

    const [activeIndex, setActiveIndex] = useState(-1);

    useLayoutEffect(() => {
        if (!isOpen) {
            return;
        }

        const trigger = triggerRef.current;
        if (!trigger) {
            return;
        }

        function updatePosition(): void {
            setDropdownPosition(getSelectDropdownPosition(trigger.getBoundingClientRect(), window.innerHeight));
        }

        function closeOnOutsidePointer(event: PointerEvent): void {
            if (event.target instanceof Node && !rootRef.current?.contains(event.target)) {
                close();
            }
        }

        function closeOnScroll(event: Event): void {
            if (event.target instanceof Node && rootRef.current?.contains(event.target)) return;
            setIsOpen(false);
            setQuery('');
        }

        updatePosition();
        const t = window.setTimeout(() => { if (showSearch) searchRef.current?.focus(); }, 0);
        document.addEventListener('pointerdown', closeOnOutsidePointer);
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', closeOnScroll, true);

        return () => {
            window.clearTimeout(t);
            document.removeEventListener('pointerdown', closeOnOutsidePointer);
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', closeOnScroll, true);
        };
    }, [isOpen]);

    useEffect(() => {
        if (isOpen && activeIndex >= 0) {
            optionRefs.current[activeIndex]?.scrollIntoView({ block: 'nearest' });
        }
    }, [activeIndex, isOpen]);

    function open(): void {
        const idx = options.findIndex((option) => String(option.value) === String(value) && !option.disabled);
        const fallback = options.findIndex((option) => !option.disabled);
        setActiveIndex(idx >= 0 ? idx : fallback);
        setQuery('');
        setIsOpen(true);
    }

    function close(): void {
        setIsOpen(false);
        setQuery('');
        setActiveIndex(-1);
    }

    function choose(option: SelectOption): void {
        if (option.disabled) return;
        onChange(String(option.value));
        setIsOpen(false);
        setQuery('');
        triggerRef.current?.focus();
    }

    function moveActive(direction: -1 | 1): void {
        const enabled = filtered.map((o, i) => (o.disabled ? -1 : i)).filter((i) => i >= 0);
        if (enabled.length === 0) return;
        const pos = enabled.indexOf(activeIndex);
        const next = pos === -1 ? (direction === 1 ? 0 : enabled.length - 1) : Math.max(0, Math.min(enabled.length - 1, pos + direction));
        setActiveIndex(enabled[next]);
    }

    function handleTriggerKeyDown(event: KeyboardEvent<HTMLButtonElement>): void {
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                if (isOpen) moveActive(1); else open();
                break;
            case 'ArrowUp':
                event.preventDefault();
                if (isOpen) moveActive(-1); else open();
                break;
            case 'Enter':
            case ' ':
                event.preventDefault();
                if (isOpen && activeIndex >= 0 && filtered[activeIndex]) choose(filtered[activeIndex]);
                else if (isOpen) close();
                else open();
                break;
            case 'Escape':
                if (isOpen) { event.preventDefault(); close(); }
                break;
            case 'Tab':
                close();
                break;
            default:
                if (showSearch && !isOpen && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                    event.preventDefault();
                    setQuery(event.key);
                    setActiveIndex(0);
                    setIsOpen(true);
                }
                break;
        }
    }

    function handleSearchKeyDown(event: KeyboardEvent<HTMLInputElement>): void {
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                moveActive(1);
                break;
            case 'ArrowUp':
                event.preventDefault();
                moveActive(-1);
                break;
            case 'Enter':
                event.preventDefault();
                if (activeIndex >= 0 && filtered[activeIndex]) choose(filtered[activeIndex]);
                break;
            case 'Escape':
                event.preventDefault();
                close();
                triggerRef.current?.focus();
                break;
            case 'Tab':
                close();
                break;
        }
    }

    return (
        <div ref={rootRef} className="relative">
            <button
                ref={triggerRef}
                id={id}
                type="button"
                role="combobox"
                aria-haspopup="listbox"
                aria-expanded={isOpen}
                aria-controls={`${id}-listbox`}
                aria-labelledby={`${labelId} ${id}-value`}
                disabled={options.length === 0}
                onClick={() => (isOpen ? close() : open())}
                onKeyDown={handleTriggerKeyDown}
                className="flex h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-md border bg-background px-3.5 text-left text-sm text-foreground shadow-sm transition-colors hover:border-primary/40 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span id={`${id}-value`} className={`truncate ${selectedOption ? '' : 'text-muted-foreground'}`}>{selectedOption?.label ?? placeholder}</span>
                <ChevronDown aria-hidden="true" className={`size-4 shrink-0 text-muted-foreground transition-transform ${isOpen ? 'rotate-180' : ''}`} />
            </button>

            {isOpen ? (
                <div
                    className={`absolute left-0 z-50 w-full rounded-md border bg-surface shadow-xl ${dropdownPosition.side === 'above' ? 'bottom-full mb-1' : 'top-full mt-1'}`}
                >
                    {showSearch ? (
                        <div className="border-b p-2">
                            <div className="relative">
                                <Search className="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                                <input
                                    ref={searchRef}
                                    type="text"
                                    value={query}
                                    onChange={(e) => {
                                        setQuery(e.target.value);
                                        setActiveIndex(0);
                                    }}
                                    onKeyDown={handleSearchKeyDown}
                                    className="h-9 w-full rounded-md border bg-background py-1.5 pl-8 pr-8 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                                    placeholder="Cari..."
                                    aria-label="Cari opsi"
                                />
                                {query ? (
                                    <button type="button" onClick={() => { setQuery(''); searchRef.current?.focus(); }} className="absolute right-2 top-1/2 -translate-y-1/2 rounded p-0.5 text-muted-foreground hover:text-foreground" aria-label="Hapus pencarian">
                                        <X className="size-3.5" />
                                    </button>
                                ) : null}
                            </div>
                        </div>
                    ) : null}
                    <div
                        id={`${id}-listbox`}
                        role="listbox"
                        aria-labelledby={labelId}
                        style={{ maxHeight: `${dropdownPosition.maxHeight}px` }}
                        className="overflow-auto p-1"
                    >
                        {filtered.length === 0 ? (
                            <p className="px-3 py-2 text-sm text-muted-foreground">Tidak ada hasil.</p>
                        ) : null}
                        {filtered.map((option, index) => {
                            const isSelected = String(option.value) === String(value);
                            return (
                                <button
                                    key={String(option.value)}
                                    ref={(element) => { optionRefs.current[index] = element; }}
                                    id={`${id}-option-${index}`}
                                    type="button"
                                    role="option"
                                    aria-selected={isSelected}
                                    aria-disabled={option.disabled || undefined}
                                    disabled={option.disabled}
                                    tabIndex={-1}
                                    data-active={activeIndex === index}
                                    onMouseDown={(event) => event.preventDefault()}
                                    onMouseEnter={() => setActiveIndex(index)}
                                    onClick={() => choose(option)}
                                    className="flex w-full cursor-pointer items-center justify-between gap-3 rounded px-3 py-2 text-left text-sm text-foreground hover:bg-muted aria-disabled:cursor-not-allowed aria-disabled:text-muted-foreground aria-selected:bg-accent-soft aria-selected:text-accent-ink data-[active=true]:bg-muted"
                                >
                                    <span className="truncate">{option.label}</span>
                                    {isSelected ? <Check aria-hidden="true" className="size-4 shrink-0 text-primary" /> : null}
                                </button>
                            );
                        })}
                    </div>
                </div>
            ) : null}
        </div>
    );
}
