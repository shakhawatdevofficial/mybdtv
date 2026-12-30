import { Link, useForm } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';
import { FeatureListField } from '@/components/panel/feature-list-field';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/switch-field';
import type { PackageData } from '@/types';

const URL = '/admin/packages';

interface PackageFormProps {
    /** The package to edit. A new one is added without it. */
    item?: PackageData;
    /** The order given to a new package. */
    nextOrder?: number;
}

export function PackageForm({ item, nextOrder }: PackageFormProps) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: item?.name ?? '',
        description: item?.description ?? '',
        price: (item?.price ?? '').toString(),
        months: (item?.months ?? 1).toString(),
        channel_count: (item?.channel_count ?? '').toString(),
        device_count: (item?.device_count ?? 1).toString(),
        features: item?.features ?? [''],
        is_active: item?.is_active ?? true,
        is_featured: item?.is_featured ?? false,
        sort_order: (item?.sort_order ?? nextOrder ?? '').toString(),
    });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();

        if (item) {
            put(`${URL}/${item.id}`);
        } else {
            post(URL);
        }
    };

    return (
        <Card className="max-w-3xl">
            <form onSubmit={submit} className="p-5 sm:p-6">
                <div className="grid gap-5 sm:grid-cols-2">
                    <Input
                        label="Package name"
                        required
                        maxLength={100}
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        error={errors.name}
                    />
                    <Input
                        label="Short description"
                        maxLength={255}
                        value={data.description}
                        onChange={(event) => setData('description', event.target.value)}
                        error={errors.description}
                    />
                    <Input
                        label="Price (৳)"
                        type="number"
                        required
                        min={0}
                        max={1000000}
                        value={data.price}
                        onChange={(event) => setData('price', event.target.value)}
                        hint="For the whole period."
                        error={errors.price}
                    />
                    <Input
                        label="Months"
                        type="number"
                        required
                        min={1}
                        max={60}
                        value={data.months}
                        onChange={(event) => setData('months', event.target.value)}
                        hint="How long the package lasts."
                        error={errors.months}
                    />
                    <Input
                        label="Channels"
                        type="number"
                        required
                        min={1}
                        max={100000}
                        value={data.channel_count}
                        onChange={(event) => setData('channel_count', event.target.value)}
                        hint="100 is shown as 100+ Channels."
                        error={errors.channel_count}
                    />
                    <Input
                        label="Devices"
                        type="number"
                        required
                        min={1}
                        max={100}
                        value={data.device_count}
                        onChange={(event) => setData('device_count', event.target.value)}
                        error={errors.device_count}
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
                    <div className="sm:col-span-2">
                        <FeatureListField
                            features={data.features}
                            onChange={(features) => setData('features', features)}
                            error={Object.entries(errors).find(([field]) => field.startsWith('features'))?.[1]}
                        />
                    </div>
                    <div className="grid gap-5 sm:col-span-2 sm:grid-cols-2">
                        <SwitchField
                            label="Active"
                            description="Show it on the home page."
                            isOn={data.is_active}
                            onChange={(isOn) => setData('is_active', isOn)}
                        />
                        <SwitchField
                            label="Most Popular"
                            description="Highlight it with a badge."
                            isOn={data.is_featured}
                            onChange={(isOn) => setData('is_featured', isOn)}
                        />
                    </div>
                </div>
                <div className="mt-6 flex gap-3">
                    <Button disabled={processing}>{processing ? 'Saving…' : item ? 'Save changes' : 'Add package'}</Button>
                    <Link href={URL} className={buttonClass('secondary')}>
                        Cancel
                    </Link>
                </div>
            </form>
        </Card>
    );
}
