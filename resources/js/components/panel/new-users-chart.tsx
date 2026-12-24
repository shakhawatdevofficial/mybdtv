import { useState } from 'react';

interface NewUsersChartProps {
    days: { date: string; total: number }[];
}

const MAX_TICKS = 4;

/** Round the axis up to an even number, so every tick is a whole count of users. */
function axisTicks(highest: number) {
    const roughStep = Math.max(highest, 1) / MAX_TICKS;
    const magnitude = 10 ** Math.floor(Math.log10(roughStep));
    const step = Math.max(1, ([1, 2, 5, 10].find((factor) => factor * magnitude >= roughStep) ?? 10) * magnitude);
    const count = Math.max(2, Math.ceil(highest / step));

    return Array.from({ length: count + 1 }, (_, index) => index * step);
}

function dayLabel(date: string) {
    return new Date(`${date}T00:00:00Z`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' });
}

export function NewUsersChart({ days }: NewUsersChartProps) {
    const [activeIndex, setActiveIndex] = useState<number | null>(null);
    const ticks = axisTicks(Math.max(...days.map((day) => day.total)));
    const top = ticks[ticks.length - 1];
    const active = activeIndex === null ? null : days[activeIndex];

    return (
        <div className="flex gap-3">
            <div aria-hidden="true" className="relative h-56 w-8 shrink-0 text-right text-xs text-slate-500 tabular-nums">
                {ticks.map((tick) => (
                    <span key={tick} className="absolute right-0 translate-y-1/2" style={{ bottom: `${(tick / top) * 100}%` }}>
                        {tick.toLocaleString('en-US')}
                    </span>
                ))}
            </div>
            <div className="min-w-0 flex-1">
                <div className="relative h-56" onPointerLeave={() => setActiveIndex(null)}>
                    {ticks.map((tick) => (
                        <div
                            key={tick}
                            className={`absolute inset-x-0 border-t ${tick === 0 ? 'border-slate-300' : 'border-slate-100'}`}
                            style={{ bottom: `${(tick / top) * 100}%` }}
                        />
                    ))}
                    <ul aria-label="New accounts per day" className="absolute inset-0 flex">
                        {days.map((day, index) => (
                            <li
                                key={day.date}
                                tabIndex={0}
                                aria-label={`${dayLabel(day.date)}: ${day.total}`}
                                onPointerEnter={() => setActiveIndex(index)}
                                onFocus={() => setActiveIndex(index)}
                                onBlur={() => setActiveIndex(null)}
                                className={`flex h-full flex-1 items-end justify-center rounded-md px-px transition-colors ${activeIndex === index ? 'bg-slate-100/80' : ''}`}
                            >
                                <div
                                    className="w-full max-w-5 origin-bottom animate-grow rounded-t bg-accent-600"
                                    style={{ height: `${(day.total / top) * 100}%`, animationDelay: `${index * 25}ms` }}
                                />
                            </li>
                        ))}
                    </ul>
                    {active && activeIndex !== null && (
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg bg-slate-900 px-3 py-2 text-center text-xs whitespace-nowrap text-white shadow-lg transition-[left] duration-150"
                            style={{ left: `clamp(3rem, ${((activeIndex + 0.5) / days.length) * 100}%, calc(100% - 3rem))` }}
                        >
                            <p className="text-slate-300">{dayLabel(active.date)}</p>
                            <p className="mt-0.5 font-semibold">
                                {active.total.toLocaleString('en-US')} new
                            </p>
                        </div>
                    )}
                </div>
                <div aria-hidden="true" className="mt-2 flex text-xs text-slate-500">
                    {days.map((day, index) => (
                        <span key={day.date} className="flex-1 text-center whitespace-nowrap">
                            {(days.length - 1 - index) % 3 === 0 && <span className="-mx-6">{dayLabel(day.date)}</span>}
                        </span>
                    ))}
                </div>
            </div>
        </div>
    );
}
