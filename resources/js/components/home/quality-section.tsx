import { Tv } from 'lucide-react';
import { useState } from 'react';
import { qualityPoints } from '@/data/home';

function QualityComparison() {
    const [position, setPosition] = useState(50);

    return (
        <div className="rounded-[28px] border border-emerald-200 bg-white p-2 shadow-[0_24px_50px_-12px_rgba(21,128,61,0.25)]">
            <div className="relative aspect-[615/346] overflow-hidden rounded-[20px] has-focus-visible:ring-2 has-focus-visible:ring-emerald-500">
                <img src="/images/home/quality-hd.webp" alt="Cricket match in True HD quality" className="size-full object-cover" />
                <img
                    src="/images/home/quality-sd.webp"
                    alt="The same match in standard definition"
                    className="absolute inset-0 size-full object-cover"
                    style={{ clipPath: `inset(0 ${100 - position}% 0 0)` }}
                />
                <span className="absolute top-3.5 left-3.5 flex h-[26px] items-center rounded-full bg-slate-900/70 px-3.5 text-[11px] font-bold text-white">
                    Standard SD Quality
                </span>
                <span className="absolute top-3.5 right-3.5 flex h-[26px] items-center rounded-full bg-green-500 px-3.5 text-[11px] font-bold text-white">
                    True HD Quality
                </span>
                <span className="absolute inset-y-0 w-0.5 -translate-x-1/2 bg-white" style={{ left: `${position}%` }}>
                    <span className="absolute top-1/2 left-1/2 flex size-11 -translate-1/2 items-center justify-center rounded-full bg-white text-slate-900 shadow-lg">
                        <svg viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden="true">
                            <path d="m8 7-5 5 5 5M16 7l5 5-5 5" strokeLinecap="round" strokeLinejoin="round" />
                        </svg>
                    </span>
                </span>
                <input
                    type="range"
                    min={0}
                    max={100}
                    value={position}
                    aria-label="Compare standard and True HD quality"
                    onChange={(event) => setPosition(Number(event.target.value))}
                    className="absolute inset-0 size-full cursor-ew-resize touch-pan-y opacity-0"
                />
            </div>
        </div>
    );
}

export function QualitySection() {
    return (
        <section
            id="quality"
            className="bg-[radial-gradient(circle_at_4%_92%,#ccf8e7_0%,transparent_24%),radial-gradient(circle_at_97%_18%,#d8fbea_0%,transparent_22%),linear-gradient(135deg,#f5fcf7,#fdfffe_45%,#ebf7ef)]"
        >
            <div className="mx-auto grid max-w-[1366px] items-center gap-8 px-4 py-14 lg:px-8 xl:min-h-[522px] xl:grid-cols-[303px_minmax(0,1fr)_302px] xl:py-[78px]">
                <div>
                    <p className="inline-flex h-7 items-center gap-2 rounded-full bg-linear-to-r from-green-500 to-green-700 px-4 text-xs font-semibold text-white shadow-md">
                        <Tv className="size-3.5" />
                        True HD Experience
                    </p>
                    <h2 className="mt-[17px] text-4xl leading-[41px] font-extrabold tracking-tight text-slate-900">
                        Experience <span className="text-green-700">True HD</span> <span className="text-slate-600">Quality</span>
                    </h2>
                    <p className="mt-4 text-sm leading-[22.75px] text-slate-600">
                        Upgrade from standard definition to crystal-clear True HD with vibrant colours, ultra-sharp detail, and immersive
                        sound.
                    </p>
                    <span className="mt-5 block h-1 w-14 rounded-full bg-green-500" />
                </div>
                <QualityComparison />
                <ul className="grid gap-3 sm:grid-cols-2 xl:ml-[7px] xl:grid-cols-1">
                    {qualityPoints.map(({ label, icon: Icon }) => (
                        <li
                            key={label}
                            className="flex h-[62px] items-center gap-3.5 rounded-2xl border border-emerald-100 bg-white px-4 text-sm font-semibold text-slate-800 shadow-sm"
                        >
                            <span className="flex size-9 items-center justify-center rounded-xl bg-[#dcfce9] text-green-700">
                                <Icon className="size-[18px]" />
                            </span>
                            {label}
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}
