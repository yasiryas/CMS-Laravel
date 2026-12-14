export type DropdownPosition = {
    side: 'above' | 'below';
    maxHeight: number;
};

export function getSelectDropdownPosition(trigger: DOMRect, viewportHeight: number): DropdownPosition {
    const maxHeight = 240;
    const viewportPadding = 12;
    const availableBelow = Math.max(0, viewportHeight - trigger.bottom - viewportPadding);
    const availableAbove = Math.max(0, trigger.top - viewportPadding);
    const side = availableBelow < maxHeight && availableAbove > availableBelow ? 'above' : 'below';
    const availableSpace = side === 'above' ? availableAbove : availableBelow;

    return {
        side,
        maxHeight: Math.min(maxHeight, availableSpace),
    };
}
