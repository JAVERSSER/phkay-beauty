import { useEffect, useLayoutEffect, useRef, useState } from 'react';

/** Space between the button and the bubble, and the bubble and the screen. */
const gap = 10;
const margin = 8;

type Target = { element: HTMLElement; label: string };

function findTarget(node: EventTarget | null): Target | null {
    const element =
        node instanceof Element
            ? node.closest<HTMLElement>('[data-tooltip]')
            : null;

    const label = element?.dataset.tooltip?.trim();

    return element && label ? { element, label } : null;
}

/**
 * Shows a bubble with the name of a button while the mouse is on it. It is on
 * the page once. Phones and tablets do not get it.
 *
 * Only elements with data-tooltip get a bubble: the icons in the shop header
 * and the profile button in the admin sidebar.
 */
export function ButtonTooltip() {
    const [target, setTarget] = useState<Target | null>(null);
    const bubble = useRef<HTMLDivElement>(null);
    const arrow = useRef<HTMLSpanElement>(null);

    useEffect(() => {
        const laptop = window.matchMedia('(hover: hover) and (pointer: fine)');
        let hovered: HTMLElement | null = null;

        const enter = (event: PointerEvent) => {
            const next =
                laptop.matches && event.pointerType === 'mouse'
                    ? findTarget(event.target)
                    : null;

            // Moving inside one button must not bring back a closed bubble.
            if (next?.element !== hovered) {
                hovered = next?.element ?? null;
                setTarget(next);
            }
        };
        const hide = () => setTarget(null);
        const leave = () => {
            hovered = null;
            hide();
        };
        const hideOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                hide();
            }
        };

        const controller = new AbortController();
        const options = { capture: true, signal: controller.signal };

        document.addEventListener('pointerover', enter, options);
        document.addEventListener('pointerdown', hide, options);
        document.addEventListener('keydown', hideOnEscape, options);
        document.documentElement.addEventListener('pointerleave', leave, {
            signal: controller.signal,
        });

        return () => controller.abort();
    }, []);

    useLayoutEffect(() => {
        if (!target || !bubble.current || !arrow.current) {
            return;
        }

        const bubbleNode = bubble.current;
        const arrowNode = arrow.current;
        const place = () => {
            const button = target.element.getBoundingClientRect();
            const { offsetWidth: width, offsetHeight: height } = bubbleNode;
            const center = button.left + button.width / 2;
            const left = Math.max(
                margin,
                Math.min(
                    center - width / 2,
                    document.documentElement.clientWidth - width - margin,
                ),
            );
            const above = button.top - gap - height;
            const fitsAbove = above >= margin;

            bubbleNode.style.left = `${left}px`;
            bubbleNode.style.top = `${fitsAbove ? above : button.bottom + gap}px`;
            arrowNode.style.left = `${center - left}px`;
            arrowNode.style.top = fitsAbove ? '100%' : '0';
        };

        place();

        // Stay on the button when the page moves. The slideshow scrolls by
        // itself, so scrolling must not close the bubble.
        const controller = new AbortController();
        const options = { capture: true, signal: controller.signal };

        window.addEventListener('scroll', place, options);
        window.addEventListener('resize', place, options);

        return () => controller.abort();
    }, [target]);

    if (!target) {
        return null;
    }

    // Screen readers already read the name from the button itself.
    return (
        <div
            ref={bubble}
            aria-hidden="true"
            data-slot="button-tooltip"
            className="pointer-events-none fixed top-0 left-0 z-[100] w-max max-w-64 rounded-xl bg-neutral-950 px-3.5 py-2 text-sm font-medium text-white dark:bg-white dark:text-neutral-950"
        >
            <span className="line-clamp-2">{target.label}</span>
            <span
                ref={arrow}
                className="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rotate-45 rounded-[2px] bg-inherit"
            />
        </div>
    );
}
