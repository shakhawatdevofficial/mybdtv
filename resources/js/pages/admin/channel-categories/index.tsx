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
import type { ChannelCategoryData, Paginated } from '@/types';

const URL = '/admin/channel-categories';

interface ChannelCategoriesIndexProps {
    categories: Paginated<ChannelCategoryData>;
    filters: { search: string; active: string };
}

export default function ChannelCategoriesIndex({ categories, filters }: ChannelCategoriesIndexProps) {
    const { values, setFilter, isLoading } = useListFilters(URL, filters, ['categories']);
    const { savingId, saveChange, askToDelete, itemToDelete, confirmProps } = useRowActions<ChannelCategoryData>(URL);
    const isFiltered = filters.search !== '' || filters.active !== '';

    return (
        <PanelLayout
            title="Channel Categories"
            description="Group channels, and choose which groups viewers see first."
            action={
                <Link href={`${URL}/create`} className={buttonClass()}>
                    <Plus className="size-4" />
                    Add category
                </Link>
            }
        >
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6">
                    <SearchBox label="Search categories" value={values.search} onChange={(value) => setFilter('search', value)} />
                    <FilterSelect
                        label="Filter by status"
                        allLabel="Any status"
                        value={values.active}
                        options={activeOptions}
                        onChange={(value) => setFilter('active', value)}
                    />
                </div>

                {categories.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">
                        {isFiltered ? 'No categories match this search.' : 'No categories yet. Add the first one to start adding channels.'}
                    </p>
                ) : (
                    <div aria-busy={isLoading} className={`overflow-x-auto transition-opacity duration-200 ${isLoading ? 'opacity-50' : ''}`}>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="hidden w-px px-4 py-3 font-medium sm:table-cell sm:pl-6">Order</th>
                                    <th className="px-4 py-3 font-medium">Category</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Channels</th>
                                    <th className="px-4 py-3 font-medium max-sm:hidden">Featured</th>
                                    <th className="px-4 py-3 font-medium">Active</th>
                                    <th className="py-3 pr-2 sm:px-6">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {categories.data.map((category) => (
                                    <tr key={category.id} className="transition-colors hover:bg-slate-50">
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums sm:table-cell sm:pl-6">{category.sort_order}</td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-3">
                                                <Thumbnail url={category.image_url} />
                                                <p className="max-w-28 truncate font-semibold sm:max-w-64">{category.name}</p>
                                            </div>
                                        </td>
                                        <td className="hidden px-4 py-3 md:table-cell">
                                            <Link
                                                href={`/admin/channels?category=${category.id}`}
                                                className="text-slate-600 tabular-nums underline-offset-2 hover:text-accent-700 hover:underline"
                                            >
                                                {category.channels_count?.toLocaleString('en-US')}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 max-sm:hidden">
                                            <Switch
                                                isOn={category.is_featured}
                                                label={`${category.name} is featured`}
                                                disabled={savingId === category.id}
                                                onChange={(isOn) => saveChange(category, { is_featured: isOn })}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <Switch
                                                isOn={category.is_active}
                                                label={`${category.name} is active`}
                                                disabled={savingId === category.id}
                                                onChange={(isOn) => saveChange(category, { is_active: isOn })}
                                            />
                                        </td>
                                        <td className="py-3 pr-2 text-right whitespace-nowrap sm:px-6">
                                            <RowActions
                                                name={category.name}
                                                editUrl={`${URL}/${category.id}/edit`}
                                                onDelete={() => askToDelete(category)}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <ListFooter meta={categories.meta} />
            </Card>

            <ConfirmDialog
                {...confirmProps}
                title={`Delete ${itemToDelete?.name}?`}
                description="The category and its image will be deleted for good. A category that still has channels cannot be deleted."
                confirmLabel="Delete category"
            />
        </PanelLayout>
    );
}
