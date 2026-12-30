import { ArrowUp, Plus, X } from 'lucide-react';
import { type KeyboardEvent, useRef } from 'react';
import { Button } from '@/components/ui/button';

const MAX_FEATURES = 15;
const iconButtonClass =
    'flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 disabled:pointer-events-none disabled:opacity-30';

interface FeatureListFieldProps {
    features: string[];
    onChange: (features: string[]) => void;
    error?: string;
}

export function FeatureListField({ features, onChange, error }: FeatureListFieldProps) {
    const listRef = useRef<HTMLUListElement>(null);
    const isFull = features.length >= MAX_FEATURES;

    const focusRow = (index: number) => requestAnimationFrame(() => listRef.current?.querySelectorAll('input')[index]?.focus());

    const addAfter = (index: number) => {
        if (!isFull) {
            onChange(features.toSpliced(index + 1, 0, ''));
            focusRow(index + 1);
        }
    };

    const moveUp = (index: number) => onChange(features.toSpliced(index - 1, 2, features[index], features[index - 1]));

    const handleKeyDown = (event: KeyboardEvent, index: number) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            addAfter(index);
        }
    };

    return (
        <fieldset>
            <legend className="text-sm font-medium text-slate-700">Features</legend>
            <p className="mt-0.5 text-sm text-slate-500">Shown with a check mark on the home page and at checkout, for example “HD quality” or “No ads”.</p>
            <ul ref={listRef} className="mt-3 space-y-2">
                {features.map((feature, index) => (
                    <li key={index} className="flex animate-fade-up items-center gap-1">
                        <input
                            aria-label={`Feature ${index + 1}`}
                            maxLength={80}
                            autoComplete="off"
                            value={feature}
                            onChange={(event) => onChange(features.with(index, event.target.value))}
                            onKeyDown={(event) => handleKeyDown(event, index)}
                            className="mr-1 h-11 min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 transition-[border-color,box-shadow] duration-200 hover:border-slate-400 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 focus:outline-none"
                        />
                        <button type="button" aria-label={`Move feature ${index + 1} up`} disabled={index === 0} onClick={() => moveUp(index)} className={iconButtonClass}>
                            <ArrowUp className="size-4" />
                        </button>
                        <button type="button" aria-label={`Remove feature ${index + 1}`} onClick={() => onChange(features.toSpliced(index, 1))} className={iconButtonClass}>
                            <X className="size-4" />
                        </button>
                    </li>
                ))}
            </ul>
            {error && (
                <p role="alert" className="mt-2 animate-fade-up text-sm text-red-600">
                    {error}
                </p>
            )}
            <Button type="button" variant="secondary" disabled={isFull} onClick={() => addAfter(features.length - 1)} className="mt-3">
                <Plus className="size-4" />
                Add feature
            </Button>
        </fieldset>
    );
}
