import { useEffect, useId, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { Check, ChevronDown, Search, X } from 'lucide-react';
import { cn } from '@/lib/utils';

const DROPDOWN_MAX_HEIGHT = 320;

/**
 * A Select2-style select: opens a dropdown with a search box, filters while
 * typing and works with the keyboard. Drop-in for a controlled <select>:
 * onChange receives { target: { value } }.
 *
 * `placeholder` is shown when nothing is chosen and, with `clearable`, is
 * offered as the first option to reset the value.
 */
export default function SearchSelect({
    id,
    value,
    onChange,
    options = [],
    placeholder = 'Select…',
    clearable = false,
    disabled = false,
    invalid = false,
    searchPlaceholder = 'Type to search…',
    className,
    'aria-label': ariaLabel,
    icon: Icon,
}) {
    const generatedId = useId();
    const listId = `${id ?? generatedId}-list`;
    const triggerRef = useRef(null);
    const panelRef = useRef(null);
    const searchRef = useRef(null);
    const listRef = useRef(null);
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [highlight, setHighlight] = useState(0);
    const [position, setPosition] = useState(null);

    const selected = options.find((option) => String(option.value) === String(value ?? ''));

    const items = useMemo(() => {
        const term = query.trim().toLowerCase();
        const matches = term ? options.filter((option) => String(option.label).toLowerCase().includes(term)) : options;
        return clearable && !term ? [{ value: '', label: placeholder, isPlaceholder: true }, ...matches] : matches;
    }, [options, query, clearable, placeholder]);

    const place = () => {
        const rect = triggerRef.current?.getBoundingClientRect();
        if (!rect) return;
        const below = window.innerHeight - rect.bottom;
        const openUp = below < DROPDOWN_MAX_HEIGHT && rect.top > below;
        setPosition({
            left: rect.left,
            width: rect.width,
            ...(openUp ? { bottom: window.innerHeight - rect.top + 4 } : { top: rect.bottom + 4 }),
        });
    };

    const openMenu = (initialQuery = '') => {
        if (disabled) return;
        place();
        setQuery(initialQuery);
        setOpen(true);
    };

    const close = (refocus = true) => {
        setOpen(false);
        if (refocus) triggerRef.current?.focus();
    };

    const choose = (option) => {
        if (String(option.value) !== String(value ?? '')) {
            onChange?.({ target: { value: String(option.value) } });
        }
        close();
    };

    // Start on the chosen option (or the first match while searching).
    useEffect(() => {
        if (!open) return;
        const index = query ? 0 : items.findIndex((item) => String(item.value) === String(value ?? ''));
        setHighlight(Math.max(index, 0));
    }, [open, query]); // eslint-disable-line react-hooks/exhaustive-deps

    useLayoutEffect(() => {
        if (open) searchRef.current?.focus();
    }, [open]);

    // Keep the highlighted option in view.
    useEffect(() => {
        listRef.current?.querySelector(`[data-index="${highlight}"]`)?.scrollIntoView({ block: 'nearest' });
    }, [highlight, open]);

    // Close on outside click; follow the trigger on scroll and resize.
    useEffect(() => {
        if (!open) return undefined;

        const onPointerDown = (e) => {
            if (!panelRef.current?.contains(e.target) && !triggerRef.current?.contains(e.target)) close(false);
        };
        const onMove = (e) => {
            if (!panelRef.current?.contains(e.target)) place();
        };

        document.addEventListener('mousedown', onPointerDown);
        document.addEventListener('touchstart', onPointerDown);
        window.addEventListener('scroll', onMove, true);
        window.addEventListener('resize', onMove);

        return () => {
            document.removeEventListener('mousedown', onPointerDown);
            document.removeEventListener('touchstart', onPointerDown);
            window.removeEventListener('scroll', onMove, true);
            window.removeEventListener('resize', onMove);
        };
    }, [open]); // eslint-disable-line react-hooks/exhaustive-deps

    const onTriggerKeyDown = (e) => {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
            e.preventDefault();
            openMenu();
        } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
            e.preventDefault();
            openMenu(e.key);
        }
    };

    const onSearchKeyDown = (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setHighlight((index) => Math.min(index + 1, items.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setHighlight((index) => Math.max(index - 1, 0));
        } else if (e.key === 'Home' || e.key === 'End') {
            e.preventDefault();
            setHighlight(e.key === 'Home' ? 0 : items.length - 1);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (items[highlight]) choose(items[highlight]);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            close();
        } else if (e.key === 'Tab') {
            close(false);
        }
    };

    // Render inside the website theme so brand colours match.
    const portalTarget = typeof document === 'undefined' ? null : (triggerRef.current?.closest('.theme-site') ?? document.body);

    return (
        <>
            <button
                ref={triggerRef}
                id={id}
                type="button"
                role="combobox"
                aria-label={ariaLabel}
                aria-haspopup="listbox"
                aria-expanded={open}
                aria-controls={open ? listId : undefined}
                aria-invalid={invalid || undefined}
                disabled={disabled}
                onClick={() => (open ? close() : openMenu())}
                onKeyDown={onTriggerKeyDown}
                className={cn(
                    'flex w-full items-center gap-2 text-left',
                    className,
                    open && 'border-brand-500 ring-2 ring-brand-500/30',
                    disabled && 'cursor-not-allowed',
                )}
            >
                {Icon && <Icon className="h-4 w-4 shrink-0 text-slate-400" />}
                <span className={cn('min-w-0 flex-1 truncate', !selected && 'text-slate-400')}>{selected ? selected.label : placeholder}</span>
                <ChevronDown className={cn('h-4 w-4 shrink-0 text-slate-400 transition-transform', open && 'rotate-180')} />
            </button>

            {open &&
                position &&
                portalTarget &&
                createPortal(
                    <div
                        ref={panelRef}
                        style={{ position: 'fixed', left: position.left, top: position.top, bottom: position.bottom, width: Math.max(position.width, 220) }}
                        className="animate-toast-in z-[70] overflow-hidden rounded-xl border border-slate-200 bg-white text-left shadow-xl"
                    >
                        <div className="relative border-b border-slate-100 p-2">
                            <Search className="pointer-events-none absolute top-1/2 left-4.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <input
                                ref={searchRef}
                                type="text"
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                onKeyDown={onSearchKeyDown}
                                placeholder={searchPlaceholder}
                                aria-label="Search options"
                                aria-controls={listId}
                                aria-activedescendant={items[highlight] ? `${listId}-${highlight}` : undefined}
                                autoComplete="off"
                                className="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 pr-8 pl-8 text-sm text-slate-800 placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-2 focus:ring-brand-500/30 focus:outline-none"
                            />
                            {query && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setQuery('');
                                        searchRef.current?.focus();
                                    }}
                                    className="absolute top-1/2 right-4 -translate-y-1/2 rounded p-0.5 text-slate-400 hover:text-slate-600"
                                    aria-label="Clear search"
                                >
                                    <X className="h-3.5 w-3.5" />
                                </button>
                            )}
                        </div>

                        <ul ref={listRef} id={listId} role="listbox" className="max-h-64 overflow-y-auto overscroll-contain py-1">
                            {items.length ? (
                                items.map((item, index) => {
                                    const isSelected = String(item.value) === String(value ?? '');

                                    return (
                                        <li
                                            key={`${item.value}-${index}`}
                                            id={`${listId}-${index}`}
                                            data-index={index}
                                            role="option"
                                            aria-selected={isSelected}
                                            onMouseEnter={() => setHighlight(index)}
                                            onMouseDown={(e) => e.preventDefault()}
                                            onClick={() => choose(item)}
                                            className={cn(
                                                'flex cursor-pointer items-center gap-2 px-3 py-2 text-sm',
                                                index === highlight ? 'bg-brand-600 text-white' : 'text-slate-700',
                                                item.isPlaceholder && index !== highlight && 'text-slate-400',
                                            )}
                                        >
                                            <span className="min-w-0 flex-1 truncate">
                                                <Highlighted text={String(item.label)} term={query} active={index === highlight} />
                                            </span>
                                            {isSelected && <Check className="h-4 w-4 shrink-0" />}
                                        </li>
                                    );
                                })
                            ) : (
                                <li className="px-3 py-6 text-center text-sm text-slate-500">No results found</li>
                            )}
                        </ul>
                    </div>,
                    portalTarget,
                )}
        </>
    );
}

/** The option text with the searched part in bold. */
function Highlighted({ text, term, active }) {
    const start = term.trim() ? text.toLowerCase().indexOf(term.trim().toLowerCase()) : -1;
    if (start < 0) return text;
    const end = start + term.trim().length;

    return (
        <>
            {text.slice(0, start)}
            <mark className={cn('rounded-sm bg-transparent font-semibold underline underline-offset-2', active ? 'text-white' : 'text-brand-700')}>
                {text.slice(start, end)}
            </mark>
            {text.slice(end)}
        </>
    );
}
