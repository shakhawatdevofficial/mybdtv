import { useState } from 'react';
import { ChannelPackagesDialog } from '@/components/panel/channel-packages-dialog';
import { ListActions } from '@/components/panel/list-actions';
import { activeOptions, FilterSelect, SearchBox } from '@/components/panel/list-filters';
import { ListFooter } from '@/components/panel/list-footer';
import type { PackageOption } from '@/components/panel/package-checkboxes';
import { RowActions } from '@/components/panel/row-actions';
import { Button } from '@/components/ui/button';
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
    filters: { search: string; category: string; pricing: string; package: string; active: string };
    categories: SelectOption[];
    pricings: SelectOption[];
    packages: PackageOption[];
}

export default function ChannelsIndex({ channels, filters, categories, pricings, packages }: ChannelsIndexProps) {
    const { values, setFilter, isLoading } = useListFilters(URL, filters, ['channels']);
    const { savingId, saveChange, askToDelete, itemToDelete, confirmProps } = useRowActions<ChannelData>(URL);
    const [chosen, setChosen] = useState<number[]>([]);
    const [isAll, setIsAll] = useState(false);
    const [isDialogOpen, setIsDialogOpen] = useState(false);
    const pageIds = channels.data.map((channel) => channel.id);
    const isPageChosen = isAll || pageIds.every((id) => chosen.includes(id));
    const chosenCount = isAll ? channels.meta.total : chosen.length;
    const query = new URLSearchParams(Object.entries(filters).filter(([, value]) => value !== '')).toString();

    const clearChoice = () => {
        setChosen([]);
        setIsAll(false);
    };

    /* What was chosen may not be in the list any more after another filter. */
    const changeFilter = (name: keyof typeof filters, value: string) => {
        clearChoice();
        setFilter(name, value);
    };

    const choosePage = (isChosen: boolean) => {
        setIsAll(false);
        setChosen(isChosen ? [...new Set([...chosen, ...pageIds])] : isAll ? [] : chosen.filter((id) => !pageIds.includes(id)));
    };

    /* Leaving one out of "all" keeps the others of this page. */
    const chooseOne = (id: number, isChosen: boolean) => {
        const current = isAll ? pageIds : chosen;
        setIsAll(false);
        setChosen(isChosen ? [...current, id] : current.filter((chosenId) => chosenId !== id));
    };

    const isFiltered = Object.values(filters).some((value) => value !== '');

    return (
        <PanelLayout
            title="Channels"
            description="Add TV channels, and choose who can watch them."
            action={<ListActions url={URL} addLabel="Add channel" />}
        >
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:px-6 lg:flex-row">
                    <SearchBox label="Search channels" value={values.search} onChange={(value) => changeFilter('search', value)} />
                    <div className="grid gap-3 sm:grid-cols-2 lg:flex">
                        <FilterSelect
                            label="Filter by category"
                            allLabel="All categories"
                            value={values.category}
                            options={categories}
                            onChange={(value) => changeFilter('category', value)}
                        />
                        <FilterSelect
                            label="Filter by pricing"
                            allLabel="Free and paid"
                            value={values.pricing}
                            options={pricings}
                            onChange={(value) => changeFilter('pricing', value)}
                        />
                        <FilterSelect
                            label="Filter by package"
                            allLabel="All packages"
                            value={values.package}
                            options={[{ value: 'none', label: 'In no package' }, ...packages.map(({ id, name }) => ({ value: id.toString(), label: name }))]}
                            onChange={(value) => changeFilter('package', value)}
                        />
                        <FilterSelect
                            label="Filter by status"
                            allLabel="Any status"
                            value={values.active}
                            options={activeOptions}
                            onChange={(value) => changeFilter('active', value)}
                        />
                    </div>
                </div>

                {chosenCount > 0 && (
                    <div className="flex animate-fade-up flex-wrap items-center gap-x-4 gap-y-2 border-b border-accent-100 bg-accent-50 px-4 py-3 text-sm sm:px-6">
                        <p className="font-semibold text-slate-900" aria-live="polite">
                            {chosenCount.toLocaleString('en-US')} selected
                        </p>
                        {!isAll && isPageChosen && channels.meta.total > chosen.length && (
                            <button type="button" onClick={() => setIsAll(true)} className="font-medium text-accent-700 hover:underline">
                                Select all {channels.meta.total.toLocaleString('en-US')} channels{isFiltered ? ' that match' : ''}
                            </button>
                        )}
                        <button type="button" onClick={clearChoice} className="text-slate-600 hover:text-slate-900 hover:underline">
                            Clear
                        </button>
                        <Button type="button" disabled={packages.length === 0 || isLoading} onClick={() => setIsDialogOpen(true)} className="ml-auto">
                            Set packages
                        </Button>
                    </div>
                )}

                {channels.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">
                        {isFiltered ? 'No channels match these filters.' : 'No channels yet. Add the first one.'}
                    </p>
                ) : (
                    <div aria-busy={isLoading} className={`overflow-x-auto transition-opacity duration-200 ${isLoading ? 'opacity-50' : ''}`}>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="w-px py-3 pl-4 sm:pl-6">
                                        <input
                                            type="checkbox"
                                            aria-label="Select all channels on this page"
                                            checked={isPageChosen}
                                            onChange={(event) => choosePage(event.target.checked)}
                                            className="block size-4 accent-accent-600"
                                        />
                                    </th>
                                    <th className="hidden w-px px-4 py-3 font-medium sm:table-cell">Order</th>
                                    <th className="px-4 py-3 font-medium">Channel</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Category</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Pricing</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Packages</th>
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
                                        <td className="py-3 pl-4 sm:pl-6">
                                            <input
                                                type="checkbox"
                                                aria-label={`Select ${channel.name}`}
                                                checked={isAll || chosen.includes(channel.id)}
                                                onChange={(event) => chooseOne(channel.id, event.target.checked)}
                                                className="block size-4 accent-accent-600"
                                            />
                                        </td>
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums sm:table-cell">{channel.sort_order}</td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-3">
                                                <Thumbnail url={channel.logo_url} />
                                                <p className="max-w-24 truncate font-semibold sm:max-w-64">{channel.name}</p>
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
                                        <td className="hidden max-w-56 px-4 py-3 lg:table-cell">
                                            {channel.packages?.length ? (
                                                <span className="flex flex-wrap gap-1">
                                                    {channel.packages.map((item) => (
                                                        <span key={item.id} className="rounded-md bg-accent-50 px-2 py-0.5 text-xs font-medium text-accent-800">
                                                            {item.name}
                                                        </span>
                                                    ))}
                                                </span>
                                            ) : (
                                                <span className="text-slate-400">None</span>
                                            )}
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

            <ChannelPackagesDialog
                isOpen={isDialogOpen}
                onClose={() => setIsDialogOpen(false)}
                onSaved={() => {
                    setIsDialogOpen(false);
                    clearChoice();
                }}
                packages={packages}
                channels={isAll ? null : chosen}
                count={chosenCount}
                query={query === '' ? '' : `?${query}`}
            />

            <ConfirmDialog
                {...confirmProps}
                title={`Delete ${itemToDelete?.name}?`}
                description="The channel, its logo and its streaming URL will be deleted for good. To hide it for a while, switch it to inactive instead."
                confirmLabel="Delete channel"
            />
        </PanelLayout>
    );
}
