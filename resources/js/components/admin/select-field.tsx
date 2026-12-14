import { Check, ChevronDown } from 'lucide-react';
import { getSelectDropdownPosition } from '@/select-dropdown-position';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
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
};

export default function SelectField({ id, labelId, value, options, onChange }: SelectFieldProps) {
    const rootRef = useRef<HTMLDivElement>(null);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const optionRefs = useRef<Array<HTMLButtonElement | null>>([]);
    const [isOpen, setIsOpen] = useState(false);
    const [dropdownPosition, setDropdownPosition] = useState({ side: 'below' as const, maxHeight: 240 });
    const selectedIndex = options.findIndex((option) => String(option.value) === String(value));
    const [activeIndex, setActiveIndex] = useState(selectedIndex);
    const selectedOption = options[selectedIndex];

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
                setIsOpen(false);
            }
        }

        function closeOnScroll(): void {
            setIsOpen(false);
        }

        updatePosition();
        document.addEventListener('pointerdown', closeOnOutsidePointer);
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', closeOnScroll, true);

        return () => {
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

    function open(index = selectedIndex): void {
        const enabledIndex = options[index] && !options[index].disabled
            ? index
            : options.findIndex((option) => !option.disabled);

        setActiveIndex(enabledIndex);
        setIsOpen(true);
    }

    function close(): void {
        setIsOpen(false);
        setActiveIndex(selectedIndex);
    }

    function choose(index: number): void {
        const option = options[index];
        if (!option || option.disabled) {
            return;
        }

        onChange(String(option.value));
        setActiveIndex(index);
        setIsOpen(false);
        triggerRef.current?.focus();
    }

    function moveActive(direction: -1 | 1): void {
        const enabledIndices = options
            .map((option, index) => option.disabled ? -1 : index)
            .filter((index) => index >= 0);
        const currentPosition = enabledIndices.indexOf(activeIndex);
        const nextPosition = Math.max(0, Math.min(enabledIndices.length - 1, currentPosition + direction));

        if (enabledIndices[nextPosition] !== undefined) {
            setActiveIndex(enabledIndices[nextPosition]);
        }
    }

    function handleKeyDown(event: KeyboardEvent<HTMLButtonElement>): void {
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                if (isOpen) {
                    moveActive(1);
                } else {
                    open();
                }
                break;
            case 'ArrowUp':
                event.preventDefault();
                if (isOpen) {
                    moveActive(-1);
                } else {
                    const lastEnabledIndex = options.findLastIndex((option) => !option.disabled);
                    open(lastEnabledIndex);
                }
                break;
            case 'Home':
                event.preventDefault();
                open(options.findIndex((option) => !option.disabled));
                break;
            case 'End':
                event.preventDefault();
                open(options.findLastIndex((option) => !option.disabled));
                break;
            case 'Enter':
            case ' ':
                event.preventDefault();
                if (isOpen) {
                    choose(activeIndex);
                } else {
                    open();
                }
                break;
            case 'Escape':
                if (isOpen) {
                    event.preventDefault();
                    close();
                }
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
                aria-activedescendant={isOpen && activeIndex >= 0 ? `${id}-option-${activeIndex}` : undefined}
                disabled={options.length === 0}
                onClick={() => isOpen ? close() : open()}
                onKeyDown={handleKeyDown}
                className="flex h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-md border bg-background px-3.5 text-left text-sm text-foreground shadow-sm transition-colors hover:border-primary/40 focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span id={`${id}-value`} className="truncate">{selectedOption?.label ?? 'Pilih...'}</span>
                <ChevronDown aria-hidden="true" className="size-4 shrink-0 text-muted-foreground" />
            </button>
            <div
                id={`${id}-listbox`}
                role="listbox"
                aria-labelledby={labelId}
                hidden={!isOpen}
                style={{ maxHeight: `${dropdownPosition.maxHeight}px` }}
                className={`absolute left-0 z-50 max-h-60 w-full overflow-auto rounded-md border bg-surface p-1 shadow-xl ${dropdownPosition.side === 'above' ? 'bottom-full mb-1' : 'top-full mt-1'}`}
            >
                {options.map((option, index) => {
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
                            onClick={() => choose(index)}
                            className="flex w-full cursor-pointer items-center justify-between gap-3 rounded px-3 py-2 text-left text-sm text-foreground hover:bg-muted aria-disabled:cursor-not-allowed aria-disabled:text-muted-foreground aria-selected:bg-accent-soft aria-selected:text-accent-ink data-[active=true]:bg-muted"
                        >
                            <span className="truncate">{option.label}</span>
                            {isSelected ? <Check aria-hidden="true" className="size-4 shrink-0 text-primary" /> : null}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
