import { Link, useForm } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';
import { PackageCheckboxes, type PackageOption } from '@/components/panel/package-checkboxes';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input, Select } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/switch-field';
import type { CouponData, SelectOption } from '@/types';

const URL = '/admin/coupons';

export interface CouponOptions {
    types: SelectOption[];
    packages: PackageOption[];
}

interface CouponFormProps extends CouponOptions {
    coupon?: CouponData;
}

export function CouponForm({ coupon, types, packages }: CouponFormProps) {
    const { data, setData, post, put, processing, errors } = useForm({
        code: coupon?.code ?? '',
        type: coupon?.type ?? 'percent',
        value: (coupon?.value ?? '').toString(),
        max_discount: (coupon?.max_discount ?? '').toString(),
        min_amount: (coupon?.min_amount ?? '').toString(),
        usage_limit: (coupon?.usage_limit ?? '').toString(),
        per_user_limit: (coupon ? (coupon.per_user_limit ?? '') : 1).toString(),
        starts_at: coupon?.starts_at ?? '',
        ends_at: coupon?.ends_at ?? '',
        is_active: coupon?.is_active ?? true,
        packages: coupon?.packages.map((item) => item.id) ?? [],
    });
    const isPercent = data.type === 'percent';

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();

        if (coupon) {
            put(`${URL}/${coupon.id}`);
        } else {
            post(URL);
        }
    };

    return (
        <Card className="max-w-3xl">
            <form onSubmit={submit} className="p-5 sm:p-6">
                <div className="grid gap-5 sm:grid-cols-2">
                    <Input
                        label="Code"
                        required
                        maxLength={30}
                        autoComplete="off"
                        value={data.code}
                        onChange={(event) => setData('code', event.target.value.toUpperCase())}
                        hint="Letters, numbers, - and _. Capital or small makes no difference."
                        error={errors.code}
                    />
                    <Select
                        label="Discount type"
                        options={types}
                        value={data.type}
                        onChange={(event) => setData('type', event.target.value as CouponData['type'])}
                        error={errors.type}
                    />
                    <Input
                        label={isPercent ? 'Discount (%)' : 'Discount (৳)'}
                        type="number"
                        required
                        min={1}
                        max={isPercent ? 100 : 1000000}
                        value={data.value}
                        onChange={(event) => setData('value', event.target.value)}
                        error={errors.value}
                    />
                    {isPercent && (
                        <Input
                            label="Largest discount (৳)"
                            type="number"
                            min={1}
                            max={1000000}
                            value={data.max_discount}
                            onChange={(event) => setData('max_discount', event.target.value)}
                            hint="Empty means no limit."
                            error={errors.max_discount}
                        />
                    )}
                    <Input
                        label="Smallest order (৳)"
                        type="number"
                        min={1}
                        max={1000000}
                        value={data.min_amount}
                        onChange={(event) => setData('min_amount', event.target.value)}
                        hint="Empty means any order."
                        error={errors.min_amount}
                    />
                    <Input
                        label="Total uses"
                        type="number"
                        min={1}
                        max={1000000}
                        value={data.usage_limit}
                        onChange={(event) => setData('usage_limit', event.target.value)}
                        hint="By all customers together. Empty means no limit."
                        error={errors.usage_limit}
                    />
                    <Input
                        label="Uses per customer"
                        type="number"
                        min={1}
                        max={1000}
                        value={data.per_user_limit}
                        onChange={(event) => setData('per_user_limit', event.target.value)}
                        hint="Empty means no limit. Set one for a 100% coupon."
                        error={errors.per_user_limit}
                    />
                    <Input
                        label="Starts"
                        type="datetime-local"
                        value={data.starts_at}
                        onChange={(event) => setData('starts_at', event.target.value)}
                        hint="Empty means right away."
                        error={errors.starts_at}
                    />
                    <Input
                        label="Ends"
                        type="datetime-local"
                        value={data.ends_at}
                        onChange={(event) => setData('ends_at', event.target.value)}
                        hint="Empty means it never expires."
                        error={errors.ends_at}
                    />
                    {packages.length > 0 && (
                        <div className="sm:col-span-2">
                            <PackageCheckboxes
                                packages={packages}
                                chosen={data.packages}
                                onChange={(chosen) => setData('packages', chosen)}
                                hint="Choose none to allow every package."
                            />
                        </div>
                    )}
                    <div className="sm:col-span-2">
                        <SwitchField
                            label="Active"
                            description="Customers can use this coupon."
                            isOn={data.is_active}
                            onChange={(isOn) => setData('is_active', isOn)}
                        />
                    </div>
                </div>
                <div className="mt-6 flex gap-3">
                    <Button disabled={processing}>{processing ? 'Saving…' : coupon ? 'Save changes' : 'Add coupon'}</Button>
                    <Link href={URL} className={buttonClass('secondary')}>
                        Cancel
                    </Link>
                </div>
            </form>
        </Card>
    );
}
