import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { activeOptions, FilterSelect, SearchBox } from '@/components/panel/list-filters';
import { ListFooter } from '@/components/panel/list-footer';
import { RowActions } from '@/components/panel/row-actions';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Switch } from '@/components/ui/switch';
import { Thumbnail } from '@/components/ui/thumbnail';
import { PanelLayout } from '@/layouts/panel-layout';
import { useListFilters } from '@/lib/use-list-filters';
import { useRowActions } from '@/lib/use-row-actions';
import type { ChannelData, Paginated, SelectOption } from '@/types';

const URL = '/admin/channels';

interface ChannelsIndexProps {
    channels: Paginated<ChannelData>;
    filters: { search: string; category: string; pricing: string; active: string };
    categories: SelectOption[];
    pricings: SelectOption[];
}

export default function ChannelsIndex({ channels, filters, categories, pricings }: ChannelsIndexProps) {
    const { values, setFilter, isLoading } = useListFilters(URL, filters, ['channels']);
    const { savingId, saveChange, askToDelete, itemToDelete, confirmProps } = useRowActions<ChannelData>(URL);
    const isFiltered = Object.values(filters).some((value) => value !== '');

    return (
        <PanelLayout
            title="Channels"
            description="Add TV channels, and choose who can watch them."
            action={
                <Link href={`${URL}/create`} className={buttonClass()}>
                    <Plus className="size-4" />
                    Add channel
                </Link>
            }
        >
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:px-6 lg:flex-row">
                    <SearchBox label="Search channels" value={values.search} onChange={(value) => setFilter('search', value)} />
                    <div className="grid gap-3 sm:grid-cols-3 lg:flex">
                        <FilterSelect
                            label="Filter by category"
                            allLabel="All categories"
                            value={values.category}
                            options={categories}
                            onChange={(value) => setFilter('category', value)}
                        />
                        <FilterSelect
                            label="Filter by pricing"
                            allLabel="Free and paid"
                            value={values.pricing}
                            options={pricings}
                            onChange={(value) => setFilter('pricing', value)}
                        />
                        <FilterSelect
                            label="Filter by status"
                            allLabel="Any status"
                            value={values.active}
                            options={activeOptions}
                            onChange={(value) => setFilter('active', value)}
                        />
                    </div>
                </div>

                {channels.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">
                        {isFiltered ? 'No channels match these filters.' : 'No channels yet. Add the first one.'}
                    </p>
                ) : (
                    <div aria-busy={isLoading} className={`overflow-x-auto transition-opacity duration-200 ${isLoading ? 'opacity-50' : ''}`}>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="hidden w-px px-4 py-3 font-medium sm:table-cell sm:pl-6">Order</th>
                                    <th className="px-4 py-3 font-medium">Channel</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Category</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Pricing</th>
                                    <th className="px-4 py-3 font-medium max-sm:hidden">Featured</th>
                                    <th className="px-4 py-3 font-medium">Active</th>
                                    <th className="py-3 pr-2 sm:px-6">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {channels.data.map((channel) => (
                                    <tr key={channel.id} className="transition-colors hover:bg-slate-50">
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums sm:table-cell sm:pl-6">{channel.sort_order}</td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-3">
                                                <Thumbnail url={channel.logo_url} />
                                                <p className="max-w-28 truncate font-semibold sm:max-w-64">{channel.name}</p>
                                            </div>
                                        </td>
                                        <td className="hidden max-w-48 truncate px-4 py-3 text-slate-600 lg:table-cell">{channel.category_name}</td>
                                        <td className="hidden px-4 py-3 md:table-cell">
                                            <span className="flex items-center gap-2">
                                                <Switch
                                                    isOn={channel.pricing === 'paid'}
                                                    label={`${channel.name} is paid`}
                                                    disabled={savingId === channel.id}
                                                    onChange={(isOn) => saveChange(channel, { pricing: isOn ? 'paid' : 'free' })}
                                                />
                                                <span className="text-slate-600">{channel.pricing_label}</span>
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 max-sm:hidden">
                                            <Switch
                                                isOn={channel.is_featured}
                                                label={`${channel.name} is featured`}
                                                disabled={savingId === channel.id}
                                                onChange={(isOn) => saveChange(channel, { is_featured: isOn })}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <Switch
                                                isOn={channel.is_active}
                                                label={`${channel.name} is active`}
                                                disabled={savingId === channel.id}
                                                onChange={(isOn) => saveChange(channel, { is_active: isOn })}
                                            />
                                        </td>
                                        <td className="py-3 pr-2 text-right whitespace-nowrap sm:px-6">
                                            <RowActions
                                                name={channel.name}
                                                editUrl={`${URL}/${channel.id}/edit`}
                                                onDelete={() => askToDelete(channel)}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <ListFooter meta={channels.meta} />
            </Card>

            <ConfirmDialog
                {...confirmProps}
                title={`Delete ${itemToDelete?.name}?`}
                description="The channel, its logo and its streaming URL will be deleted for good. To hide it for a while, switch it to inactive instead."
                confirmLabel="Delete channel"
            />
        </PanelLayout>
    );
}
