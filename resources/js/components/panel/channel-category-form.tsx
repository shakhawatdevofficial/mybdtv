import { Link, useForm } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ImageField } from '@/components/ui/image-field';
import { Input } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/switch-field';
import type { ChannelCategoryData } from '@/types';

interface ChannelCategoryFormProps {
    category?: ChannelCategoryData;
    /** The order given to a new category. */
    nextOrder?: number;
}

export function ChannelCategoryForm({ category, nextOrder }: ChannelCategoryFormProps) {
    /* Files can only be sent with POST, so an update names its real method in the data. */
    const { data, setData, post, processing, errors } = useForm({
        _method: category ? 'put' : 'post',
        name: category?.name ?? '',
        sort_order: (category?.sort_order ?? nextOrder ?? '').toString(),
        is_active: category?.is_active ?? true,
        is_featured: category?.is_featured ?? false,
        image: null as File | null,
        remove_image: false,
    });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        post(category ? `/admin/channel-categories/${category.id}` : '/admin/channel-categories');
    };

    return (
        <Card className="max-w-3xl">
            <form onSubmit={submit} className="p-5 sm:p-6">
                <div className="grid gap-5 sm:grid-cols-2">
                    <Input
                        label="Category name"
                        required
                        maxLength={100}
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        error={errors.name}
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
                        <ImageField
                            label="Category image"
                            currentUrl={category?.image_url ?? null}
                            error={errors.image}
                            onChange={(image) => setData((current) => ({ ...current, image, remove_image: image === null }))}
                        />
                    </div>
                    <SwitchField
                        label="Active"
                        description="Viewers can see this category."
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
                    <Button disabled={processing}>{processing ? 'Saving…' : category ? 'Save changes' : 'Add category'}</Button>
                    <Link href="/admin/channel-categories" className={buttonClass('secondary')}>
                        Cancel
                    </Link>
                </div>
            </form>
        </Card>
    );
}
