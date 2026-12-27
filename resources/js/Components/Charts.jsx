import { useState } from 'react';
import { Link } from '@inertiajs/react';
import { BarChart3 } from 'lucide-react';
import EmptyState from '@/Components/EmptyState';
import { cn } from '@/lib/utils';

/** Colours told apart by colour-blind readers too, in the order they are used. */
export const chartColors = { green: '#059669', blue: '#2563eb', pink: '#db2777', amber: '#d97706', violet: '#7c3aed', gray: '#94a3b8' };

/** A clean round maximum for the y-axis, e.g. 7 → 8, 23 → 40. */
export function niceMax(value) {
    if (value <= 4) return 4;
    const magnitude = 10 ** Math.floor(Math.log10(value));
    const step = [1, 2, 2.5, 5, 10].map((s) => s * magnitude).find((s) => s * 4 >= value);
    return step * 4;
}

/**
 * Horizontal bars with the number at the end. A row can link to a page (`href`)
 * or act as a button (`onClick`), and can show an `icon` before its label.
 */
export function BarList({ items, empty, hideZero = false }) {
    const shown = hideZero ? items.filter((item) => item.total > 0) : items;
    const max = Math.max(...items.map((item) => item.total), 1);

    if (!shown.length || shown.every((item) => item.total === 0)) {
        return <EmptyState icon={BarChart3} title={empty} />;
    }

    return (
        <ul className="space-y-4 p-4 sm:p-6">
            {shown.map((item) => {
                const row = (
                    <>
                        <span className="flex items-center justify-between gap-3 text-sm">
                            <span className="flex min-w-0 items-center gap-2">
                                {item.icon}
                                <span className={cn('truncate font-medium text-slate-700 group-hover:text-brand-700', item.labelClass)} title={item.label}>
                                    {item.label}
                                </span>
                            </span>
                            <span className="font-semibold text-slate-900 tabular-nums">{item.total.toLocaleString()}</span>
                        </span>
                        <span className="mt-1.5 block h-2 overflow-hidden rounded-full bg-slate-100">
                            <span className={cn('block h-full rounded-full', item.barClass ?? 'bg-brand-500')} style={{ width: `${(item.total / max) * 100}%` }} />
                        </span>
                    </>
                );

                return (
                    <li key={item.value}>
                        {item.href && (
                            <Link href={item.href} className="group block">
                                {row}
                            </Link>
                        )}
                        {item.onClick && (
                            <button type="button" onClick={item.onClick} aria-pressed={item.active} className="group block w-full text-left">
                                {row}
                            </button>
                        )}
                        {!item.href && !item.onClick && row}
                    </li>
                );
            })}
        </ul>
    );
}

/** y-axis numbers and gridlines around a plot of fixed height. */
function Plot({ max, labels, children }) {
    const ticks = [max, max * 0.75, max / 2, max / 4, 0];

    return (
        <div className="flex gap-2">
            <div className="flex h-56 flex-col justify-between text-right text-[11px] text-slate-500 tabular-nums" aria-hidden="true">
                {ticks.map((tick) => (
                    <span key={tick} className="flex h-0 items-center justify-end">
                        {tick.toLocaleString()}
                    </span>
                ))}
            </div>
            <div className="min-w-0 flex-1">
                <div className="relative h-56">
                    <div className="pointer-events-none absolute inset-0 flex flex-col justify-between" aria-hidden="true">
                        {ticks.map((tick) => (
                            <div key={tick} className="h-px bg-slate-100" />
                        ))}
                    </div>
                    {children}
                </div>
                {labels}
            </div>
        </div>
    );
}

function Tooltip({ left, title, children }) {
    return (
        <div
            className="pointer-events-none absolute top-0 z-10 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs whitespace-nowrap text-white shadow-lg"
            style={{ left: `${left}%`, transform: `translateX(-${left}%)` }}
        >
            <p className="text-slate-300">{title}</p>
            {children}
        </div>
    );
}

/** Lines over time. `series`: [{ key, label, color }]; `points`: rows with `key`, `label`, `tooltip` and a number per series. */
export function LineChart({ points, series, label }) {
    const [active, setActive] = useState(null);
    const max = niceMax(Math.max(...points.flatMap((point) => series.map((s) => point[s.key])), 0));
    const last = points.length - 1;
    const x = (index) => (last > 0 ? (index / last) * 100 : 50);
    const y = (value) => 100 - (value / max) * 100;
    const labelEvery = Math.ceil(points.length / 5);

    const follow = (event) => {
        const box = event.currentTarget.getBoundingClientRect();
        const position = (event.clientX - box.left) / box.width;
        setActive(Math.min(last, Math.max(0, Math.round(position * last))));
    };

    const onKeyDown = (event) => {
        const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (!step) return;
        event.preventDefault();
        setActive((current) => Math.min(last, Math.max(0, (current ?? last) + step)));
    };

    const point = points[active];

    return (
        <Plot
            max={max}
            labels={
                <div className="relative mt-3 h-4 text-[11px] text-slate-500" aria-hidden="true">
                    {points.map(
                        (item, index) =>
                            (last - index) % labelEvery === 0 && (
                                <span
                                    key={item.key}
                                    className="absolute whitespace-nowrap"
                                    style={{ left: `${x(index)}%`, transform: `translateX(-${index === last ? 100 : index === 0 ? 0 : 50}%)` }}
                                >
                                    {item.label}
                                </span>
                            ),
                    )}
                </div>
            }
        >
            <div
                className="absolute inset-0 rounded focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:outline-none"
                role="img"
                aria-label={label}
                tabIndex={0}
                onPointerMove={follow}
                onPointerDown={follow}
                onPointerLeave={() => setActive(null)}
                onBlur={() => setActive(null)}
                onKeyDown={onKeyDown}
            >
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" className="h-full w-full overflow-visible" aria-hidden="true">
                    {series.map((s) => (
                        <polyline
                            key={s.key}
                            points={points.map((item, index) => `${x(index)},${y(item[s.key])}`).join(' ')}
                            fill="none"
                            stroke={s.color}
                            strokeWidth="2"
                            strokeLinejoin="round"
                            strokeLinecap="round"
                            vectorEffect="non-scaling-stroke"
                        />
                    ))}
                </svg>

                {point && (
                    <>
                        <div className="pointer-events-none absolute inset-y-0 w-px bg-slate-300" style={{ left: `${x(active)}%` }} />
                        {series.map((s) => (
                            <span
                                key={s.key}
                                className="pointer-events-none absolute h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white"
                                style={{ left: `${x(active)}%`, top: `${y(point[s.key])}%`, backgroundColor: s.color }}
                            />
                        ))}
                        <Tooltip left={x(active)} title={point.tooltip}>
                            {series.map((s) => (
                                <p key={s.key} className="flex items-center gap-1.5">
                                    <span className="h-0.5 w-3 rounded" style={{ backgroundColor: s.color }} />
                                    <span className="font-semibold tabular-nums">{point[s.key].toLocaleString()}</span> {s.label.toLowerCase()}
                                </p>
                            ))}
                        </Tooltip>
                    </>
                )}
            </div>
        </Plot>
    );
}

/** One column per point. `points`: [{ key, label, tooltip, value }]. */
export function ColumnChart({ points, noun, label }) {
    const [active, setActive] = useState(null);
    const max = niceMax(Math.max(...points.map((point) => point.value), 0));

    return (
        <Plot
            max={max}
            labels={
                <div className="mt-3 flex gap-0.5 text-[11px] text-slate-500" aria-hidden="true">
                    {points.map((point) => (
                        <span key={point.key} className="min-w-0 flex-1 text-center">
                            {point.label}
                        </span>
                    ))}
                </div>
            }
        >
            <ul className="absolute inset-0 flex items-end gap-0.5" aria-label={label}>
                {points.map((point, index) => (
                    <li
                        key={point.key}
                        className="flex h-full min-w-0 flex-1 items-end justify-center"
                        onPointerEnter={() => setActive(index)}
                        onPointerLeave={() => setActive(null)}
                    >
                        <span className="sr-only">
                            {point.tooltip}: {point.value} {noun}
                        </span>
                        <span
                            className={cn('w-full max-w-8 rounded-t transition-colors', active === index ? 'bg-brand-700' : 'bg-brand-600')}
                            style={{ height: `${(point.value / max) * 100}%`, minHeight: point.value ? 3 : 0 }}
                        />
                    </li>
                ))}
            </ul>
            {active !== null && (
                <Tooltip left={((active + 0.5) / points.length) * 100} title={points[active].tooltip}>
                    <p className="font-semibold tabular-nums">
                        {points[active].value.toLocaleString()} {noun}
                    </p>
                </Tooltip>
            )}
        </Plot>
    );
}

const DONUT_RADIUS = 40;
const DONUT_LENGTH = 2 * Math.PI * DONUT_RADIUS;

/** Parts of a whole with a legend. `items`: [{ value, label, total, color, onClick?, active? }]. */
export function DonutChart({ items, caption, empty }) {
    const [hovered, setHovered] = useState(null);
    const total = items.reduce((sum, item) => sum + item.total, 0);

    if (total === 0) {
        return <EmptyState icon={BarChart3} title={empty} />;
    }

    const percent = (item) => Math.round((item.total / total) * 100);
    const visible = items.filter((item) => item.total > 0);
    const gap = visible.length > 1 ? 1.5 : 0;
    const highlighted = items.find((item) => item.value === hovered);

    return (
        <div className="p-4 sm:p-6">
            <div className="relative mx-auto h-44 w-44">
                <svg viewBox="0 0 100 100" className="h-full w-full -rotate-90" aria-hidden="true">
                    {visible.map((item, index) => {
                        const start = visible.slice(0, index).reduce((sum, previous) => sum + previous.total, 0) / total;
                        const length = Math.max((item.total / total) * DONUT_LENGTH - gap, 0.5);

                        return (
                            <circle
                                key={item.value}
                                cx="50"
                                cy="50"
                                r={DONUT_RADIUS}
                                fill="none"
                                stroke={item.color}
                                strokeWidth="13"
                                strokeDasharray={`${length} ${DONUT_LENGTH - length}`}
                                strokeDashoffset={-start * DONUT_LENGTH}
                                className={cn('transition-opacity', item.onClick && 'cursor-pointer', hovered && hovered !== item.value && 'opacity-40')}
                                onPointerEnter={() => setHovered(item.value)}
                                onPointerLeave={() => setHovered(null)}
                                onClick={item.onClick}
                            />
                        );
                    })}
                </svg>
                <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-8 text-center">
                    <span className="text-2xl font-bold text-slate-900 tabular-nums">{(highlighted?.total ?? total).toLocaleString()}</span>
                    <span className="max-w-full truncate text-xs text-slate-500">{highlighted?.label ?? caption}</span>
                </div>
            </div>

            <ul className="mt-5 space-y-1">
                {items.map((item) => {
                    const Row = item.onClick ? 'button' : 'div';

                    return (
                        <li key={item.value}>
                            <Row
                                {...(item.onClick && { type: 'button', onClick: item.onClick, 'aria-pressed': item.active })}
                                onPointerEnter={() => setHovered(item.value)}
                                onPointerLeave={() => setHovered(null)}
                                className={cn(
                                    'flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left text-sm',
                                    item.onClick && 'hover:bg-brand-50',
                                    item.active && 'bg-brand-50 ring-1 ring-brand-200',
                                )}
                            >
                                <span className="h-2.5 w-2.5 shrink-0 rounded-full" style={{ backgroundColor: item.color }} />
                                <span className="min-w-0 flex-1 truncate text-slate-700">{item.label}</span>
                                <span className="font-semibold text-slate-900 tabular-nums">{item.total.toLocaleString()}</span>
                                <span className="w-10 text-right text-xs text-slate-500 tabular-nums">{percent(item)}%</span>
                            </Row>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}
