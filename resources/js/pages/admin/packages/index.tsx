import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { RowActions } from '@/components/panel/row-actions';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Switch } from '@/components/ui/switch';
import { PanelLayout } from '@/layouts/panel-layout';
import { formatMonths } from '@/lib/format-months';
import { useRowActions } from '@/lib/use-row-actions';
import type { PackageData } from '@/types';

const URL = '/admin/packages';

export default function PackagesIndex({ packages }: { packages: PackageData[] }) {
    const { savingId, saveChange, askToDelete, itemToDelete, confirmProps } = useRowActions<PackageData>(URL);

    return (
        <PanelLayout
            title="Packages"
            description="Subscription packages. Active ones are shown on the home page."
            action={
                <Link href={`${URL}/create`} className={buttonClass()}>
                    <Plus className="size-4" />
                    Add package
                </Link>
            }
        >
            <Card>
                {packages.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">No packages yet. Add the first one to show it on the home page.</p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="hidden w-px px-4 py-3 font-medium sm:table-cell sm:pl-6">Order</th>
                                    <th className="px-4 py-3 font-medium">Package</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Price</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Channels</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Devices</th>
                                    <th className="px-4 py-3 font-medium max-sm:hidden">Most Popular</th>
                                    <th className="px-4 py-3 font-medium">Active</th>
                                    <th className="py-3 pr-2 sm:px-6">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {packages.map((item) => (
                                    <tr key={item.id} className="transition-colors hover:bg-slate-50">
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums sm:table-cell sm:pl-6">{item.sort_order}</td>
                                        <td className="px-4 py-3">
                                            <p className="max-w-32 truncate font-semibold sm:max-w-64">{item.name}</p>
                                            <p className="text-slate-500 tabular-nums md:hidden">
                                                ৳{item.price.toLocaleString('en-US')}, {formatMonths(item.months)}
                                            </p>
                                            <p className="hidden max-w-64 truncate text-slate-500 md:block">{item.description}</p>
                                        </td>
                                        <td className="hidden px-4 py-3 whitespace-nowrap tabular-nums md:table-cell">
                                            ৳{item.price.toLocaleString('en-US')} <span className="text-slate-500">/ {formatMonths(item.months)}</span>
                                        </td>
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums lg:table-cell">{item.channel_count}+</td>
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums lg:table-cell">{item.device_count}</td>
                                        <td className="px-4 py-3 max-sm:hidden">
                                            <Switch
                                                isOn={item.is_featured}
                                                label={`${item.name} is most popular`}
                                                disabled={savingId === item.id}
                                                onChange={(isOn) => saveChange(item, { is_featured: isOn })}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <Switch
                                                isOn={item.is_active}
                                                label={`${item.name} is active`}
                                                disabled={savingId === item.id}
                                                onChange={(isOn) => saveChange(item, { is_active: isOn })}
                                            />
                                        </td>
                                        <td className="py-3 pr-2 text-right whitespace-nowrap sm:px-6">
                                            <RowActions name={item.name} editUrl={`${URL}/${item.id}/edit`} onDelete={() => askToDelete(item)} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Card>

            <ConfirmDialog
                {...confirmProps}
                title={`Delete ${itemToDelete?.name}?`}
                description="The package will be deleted for good and leaves the home page. To only hide it, turn Active off."
                confirmLabel="Delete package"
            />
        </PanelLayout>
    );
}
