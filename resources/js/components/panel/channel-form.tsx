import { Link, useForm } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';
import { PackageCheckboxes, type PackageOption } from '@/components/panel/package-checkboxes';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ImageField } from '@/components/ui/image-field';
import { Input, Select } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/switch-field';
import type { ChannelData, SelectOption } from '@/types';

/** The edit page is the only one that receives the streaming URL. */
export type EditableChannel = ChannelData & { stream_url: string };

interface ChannelFormProps {
    channel?: EditableChannel;
    categories: SelectOption[];
    pricings: SelectOption[];
    packages: PackageOption[];
    /** The order given to a new channel. */
    nextOrder?: number;
}

export function ChannelForm({ channel, categories, pricings, packages, nextOrder }: ChannelFormProps) {
    /* Files can only be sent with POST, so an update names its real method in the data. */
    const { data, setData, post, processing, errors } = useForm({
        _method: channel ? 'put' : 'post',
        name: channel?.name ?? '',
        channel_category_id: channel?.category_id.toString() ?? '',
        stream_url: channel?.stream_url ?? '',
        pricing: channel?.pricing ?? 'free',
        sort_order: (channel?.sort_order ?? nextOrder ?? '').toString(),
        /* A form cannot send an empty list, so this says that the packages belong to it. */
        has_packages: true,
        packages: channel?.packages?.map((item) => item.id) ?? [],
        is_active: channel?.is_active ?? true,
        is_featured: channel?.is_featured ?? false,
        logo: null as File | null,
        remove_logo: false,
    });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        post(channel ? `/admin/channels/${channel.id}` : '/admin/channels');
    };

    if (categories.length === 0) {
        return (
            <Card className="max-w-3xl">
                <div className="p-6 text-center">
                    <p className="text-sm text-slate-600">Every channel belongs to a category, and there are none yet.</p>
                    <Link href="/admin/channel-categories/create" className={`${buttonClass()} mt-4`}>
                        Add a category first
                    </Link>
                </div>
            </Card>
        );
    }

    return (
        <Card className="max-w-3xl">
            <form onSubmit={submit} className="p-5 sm:p-6">
                <div className="grid gap-5 sm:grid-cols-2">
                    <Input
                        label="Channel name"
                        required
                        maxLength={100}
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        error={errors.name}
                    />
                    <Select
                        label="Category"
                        required
                        value={data.channel_category_id}
                        onChange={(event) => setData('channel_category_id', event.target.value)}
                        options={[{ value: '', label: 'Choose a category' }, ...categories]}
                        error={errors.channel_category_id}
                    />
                    <Select
                        label="Pricing"
                        value={data.pricing}
                        onChange={(event) => setData('pricing', event.target.value as ChannelData['pricing'])}
                        options={pricings}
                        error={errors.pricing}
                    />
                    <Input
                        label="Order"
                        type="number"
                        min={1}
                        max={1000000}
                        value={data.sort_order}
                        onChange={(event) => setData('sort_order', event.target.value)}
                        hint="Filled in for you. Lower numbers come first."
                        error={errors.sort_order}
                    />
                    {packages.length > 0 && (
                        <div className="sm:col-span-2">
                            <PackageCheckboxes
                                packages={packages}
                                chosen={data.packages}
                                onChange={(chosen) => setData('packages', chosen)}
                                hint={
                                    data.pricing === 'free'
                                        ? 'This channel is Free, so everyone can watch it. Choose Paid to keep it for the packages.'
                                        : data.packages.length === 0
                                          ? 'Choose at least one package, or nobody can watch this paid channel.'
                                          : 'Only customers with these packages can watch this channel.'
                                }
                                error={errors.packages}
                            />
                        </div>
                    )}
                    <div className="sm:col-span-2">
                        <Input
                            label="Streaming URL"
                            type="url"
                            required
                            maxLength={2048}
                            autoComplete="off"
                            value={data.stream_url}
                            onChange={(event) => setData('stream_url', event.target.value)}
                            placeholder="https://example.com/live/channel.m3u8"
                            hint="Only admins can see this link."
                            error={errors.stream_url}
                        />
                    </div>
                    <div className="sm:col-span-2">
                        <ImageField
                            label="Channel logo"
                            currentUrl={channel?.logo_url ?? null}
                            error={errors.logo}
                            onChange={(logo) => setData((current) => ({ ...current, logo, remove_logo: logo === null }))}
                        />
                    </div>
                    <SwitchField
                        label="Active"
                        description="Viewers can see this channel."
                        isOn={data.is_active}
                        onChange={(isOn) => setData('is_active', isOn)}
                    />
                    <SwitchField
                        label="Featured"
                        description="Give it a highlighted place."
                        isOn={data.is_featured}
                        onChange={(isOn) => setData('is_featured', isOn)}
                    />
                </div>
                <div className="mt-6 flex gap-3">
                    <Button disabled={processing}>{processing ? 'Saving…' : channel ? 'Save changes' : 'Add channel'}</Button>
                    <Link href="/admin/channels" className={buttonClass('secondary')}>
                        Cancel
                    </Link>
                </div>
            </form>
        </Card>
    );
}
