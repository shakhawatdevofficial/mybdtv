import { useForm } from '@inertiajs/react';
import { type SyntheticEvent, useId } from 'react';
import { PackageCheckboxes, type PackageOption } from '@/components/panel/package-checkboxes';
import { Button } from '@/components/ui/button';
import { Modal } from '@/components/ui/modal';
import { SwitchField } from '@/components/ui/switch-field';

type Mode = 'add' | 'remove' | 'replace';

const modes: { value: Mode; label: string; description: string }[] = [
    { value: 'add', label: 'Add', description: 'Keep the packages they already have.' },
    { value: 'replace', label: 'Replace', description: 'Only the packages chosen below stay. Choose none to clear them.' },
    { value: 'remove', label: 'Remove', description: 'Take them out of the packages chosen below.' },
];

interface ChannelPackagesDialogProps {
    isOpen: boolean;
    onClose: () => void;
    onSaved: () => void;
    packages: PackageOption[];
    /** The chosen channels, or null for all that match the filters. */
    channels: number[] | null;
    count: number;
    /** The filters of the list, as part of the address. */
    query: string;
}

export function ChannelPackagesDialog({ isOpen, onClose, onSaved, packages, channels, count, query }: ChannelPackagesDialogProps) {
    const id = useId();
    const { data, setData, post, processing, errors, transform, reset, clearErrors } = useForm({ mode: 'add' as Mode, packages: [] as number[], make_paid: true });
    const error = Object.values(errors)[0];

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        transform((current) => ({ ...current, is_all: channels === null, channels: channels ?? [] }));
        post(`/admin/channels/packages${query}`, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                reset();
                onSaved();
            },
        });
    };

    const close = () => {
        clearErrors();
        onClose();
    };

    return (
        <Modal isOpen={isOpen} onClose={close} aria-labelledby={`${id}-title`}>
            <form onSubmit={submit} className="space-y-5 p-5 sm:p-6">
                <div>
                    <h2 id={`${id}-title`} className="text-lg font-semibold text-slate-900">
                        Set packages
                    </h2>
                    <p className="mt-0.5 text-sm text-slate-500">
                        For {count.toLocaleString('en-US')} {count === 1 ? 'channel' : 'channels'}.
                    </p>
                </div>
                <fieldset>
                    <legend className="sr-only">What to do</legend>
                    <div className="grid grid-cols-3 gap-1 rounded-lg bg-slate-100 p-1">
                        {modes.map((mode) => (
                            <label
                                key={mode.value}
                                className="cursor-pointer rounded-md py-2 text-center text-sm font-medium text-slate-600 transition-colors has-checked:bg-white has-checked:text-slate-900 has-checked:shadow-sm has-focus-visible:outline-2 has-focus-visible:outline-accent-500"
                            >
                                <input
                                    type="radio"
                                    name="mode"
                                    checked={data.mode === mode.value}
                                    onChange={() => setData('mode', mode.value)}
                                    className="sr-only"
                                />
                                {mode.label}
                            </label>
                        ))}
                    </div>
                    <p className="mt-2 text-sm text-slate-500">{modes.find((mode) => mode.value === data.mode)?.description}</p>
                </fieldset>
                <PackageCheckboxes packages={packages} chosen={data.packages} onChange={(chosen) => setData('packages', chosen)} error={error} />
                {data.mode !== 'remove' && (
                    <SwitchField
                        label="Also make them Paid"
                        description="Free channels are open to everyone, also without a package."
                        isOn={data.make_paid}
                        onChange={(isOn) => setData('make_paid', isOn)}
                    />
                )}
                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button type="button" variant="secondary" onClick={close}>
                        Cancel
                    </Button>
                    <Button disabled={processing || (data.mode !== 'replace' && data.packages.length === 0)}>{processing ? 'Saving…' : 'Save'}</Button>
                </div>
            </form>
        </Modal>
    );
}
