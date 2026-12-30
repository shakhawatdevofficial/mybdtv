import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { ListFooter } from '@/components/panel/list-footer';
import { RowActions } from '@/components/panel/row-actions';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Switch } from '@/components/ui/switch';
import { PanelLayout } from '@/layouts/panel-layout';
import { taka } from '@/lib/taka';
import { useRowActions } from '@/lib/use-row-actions';
import type { CouponData, Paginated } from '@/types';

const URL = '/admin/coupons';

export default function CouponsIndex({ coupons }: { coupons: Paginated<CouponData & { used_count: number }> }) {
    const { savingId, saveChange, askToDelete, itemToDelete, confirmProps } = useRowActions<CouponData>(URL);

    return (
        <PanelLayout
            title="Coupons"
            description="Discount codes that customers enter at checkout."
            action={
                <Link href={`${URL}/create`} className={buttonClass()}>
                    <Plus className="size-4" />
                    Add coupon
                </Link>
            }
        >
            <Card>
                {coupons.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">No coupons yet. Add the first one to give a discount.</p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="px-4 py-3 font-medium sm:pl-6">Code</th>
                                    <th className="hidden px-4 py-3 font-medium sm:table-cell">Discount</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Packages</th>
                                    <th className="px-4 py-3 font-medium">Used</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Ends</th>
                                    <th className="px-4 py-3 font-medium">Active</th>
                                    <th className="py-3 pr-2 sm:px-6">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {coupons.data.map((coupon) => {
                                    const discount = coupon.type === 'percent' ? `${coupon.value}%` : taka(coupon.value);

                                    return (
                                        <tr key={coupon.id} className="transition-colors hover:bg-slate-50">
                                            <td className="px-4 py-3 sm:pl-6">
                                                <p className="max-w-28 truncate font-semibold sm:max-w-56">{coupon.code}</p>
                                                <p className="text-slate-500 sm:hidden">{discount} off</p>
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                                                {discount}
                                                {coupon.max_discount && <span className="text-slate-500">, up to {taka(coupon.max_discount)}</span>}
                                            </td>
                                            <td className="hidden max-w-56 truncate px-4 py-3 text-slate-600 lg:table-cell">
                                                {coupon.packages.map((item) => item.name).join(', ') || 'All'}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap tabular-nums">
                                                {coupon.used_count}
                                                {coupon.usage_limit && <span className="text-slate-500"> / {coupon.usage_limit}</span>}
                                            </td>
                                            <td className={`hidden px-4 py-3 whitespace-nowrap md:table-cell ${coupon.is_expired ? 'text-red-600' : 'text-slate-600'}`}>
                                                {coupon.is_expired ? `Expired ${coupon.ends_label}` : (coupon.ends_label ?? 'Never')}
                                            </td>
                                            <td className="px-4 py-3">
                                                <Switch
                                                    isOn={coupon.is_active}
                                                    label={`${coupon.code} is active`}
                                                    disabled={savingId === coupon.id}
                                                    onChange={(isOn) => saveChange(coupon, { is_active: isOn })}
                                                />
                                            </td>
                                            <td className="py-3 pr-2 text-right whitespace-nowrap sm:px-6">
                                                <RowActions name={coupon.code} editUrl={`${URL}/${coupon.id}/edit`} onDelete={() => askToDelete(coupon)} />
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
                <ListFooter meta={coupons.meta} />
            </Card>

            <ConfirmDialog
                {...confirmProps}
                title={`Delete ${itemToDelete?.code}?`}
                description="Nobody can use this coupon any more. Orders that already used it keep their discount."
                confirmLabel="Delete coupon"
            />
        </PanelLayout>
    );
}
