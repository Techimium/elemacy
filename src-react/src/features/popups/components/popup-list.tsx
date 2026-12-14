import { __ } from '@wordpress/i18n';
import { useState } from 'react';
import type { PopupListItem } from '../schemas/popup';
import {
    useDeletePopupMutation,
    useDuplicatePopupMutation,
    usePopups,
    usePopupTypes,
} from '../services/popup';
import PopupCard from './popup-card';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Card } from '@/components/ui/card';
import { MessageSquareIcon } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { EditPopupModal } from './edit-popup-modal';
import { DeletePopupDialog } from './delete-popup-dialog';
import Spinner from '@/components/spinner';
import { ListToolbar, type FilterOption } from '@/components/list/list-toolbar';
import { InfiniteScrollSentinel } from '@/components/list/infinite-scroll-sentinel';
import { LoadError } from '@/components/load-error';
import { useDebounce } from '@/hooks/use-debounce';

const ALL_FILTER = 'all';

function PopupList({ setIsOpen }: { setIsOpen: (open: boolean) => void }) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const [deletingPopup, setDeletingPopup] = useState<PopupListItem | null>(null);
    const [isEditOpen, setIsEditOpen] = useState(false);
    const [filter, setFilter] = useState<string>(ALL_FILTER);
    const [search, setSearch] = useState('');
    const debouncedSearch = useDebounce(search, 300);

    // Registry-backed, not a hardcoded list: an extension type
    // needs no edit here to appear as a filter option.
    const { data: popupTypes = [] } = usePopupTypes();
    const filters: FilterOption[] = [
        { value: ALL_FILTER, label: __('All', 'elemacy') },
        ...popupTypes.map((type) => ({ value: type.value, label: type.label })),
    ];

    const {
        data,
        isLoading,
        isLoadingError,
        refetch,
        fetchNextPage,
        hasNextPage,
        isFetchingNextPage,
    } = usePopups({
        search: debouncedSearch || undefined,
        type: filter === ALL_FILTER ? undefined : filter,
    });

    const { mutateAsync: deletePopup, isPending: isDeleting } = useDeletePopupMutation();
    const { mutate: duplicatePopup } = useDuplicatePopupMutation();

    const popups = data?.pages.flatMap((page) => page.results) ?? [];

    const handleEdit = (popup: PopupListItem) => {
        setEditingId(popup.id);
        setIsEditOpen(true);
    };

    const confirmDelete = async () => {
        if (!deletingPopup) return;
        await deletePopup(deletingPopup.id);
        setDeletingPopup(null);
    };

    return (
        <>
            <ListToolbar
                search={search}
                onSearchChange={setSearch}
                searchPlaceholder={__('Search popups…', 'elemacy')}
                filters={filters}
                filter={filter}
                onFilterChange={setFilter}
            />

            {isLoading ? (
                <div className="flex justify-center items-center h-64">
                    <Spinner />
                </div>
            ) : isLoadingError ? (
                <Card>
                    <LoadError
                        title={__('Popups could not be loaded', 'elemacy')}
                        description={__('Something went wrong while loading your popups. They have not been changed.', 'elemacy')}
                        onRetry={() => refetch()}
                    />
                </Card>
            ) : popups.length > 0 ? (
                <>
                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                        {popups.map((popup) => (
                            <PopupCard
                                key={popup.id}
                                popup={popup}
                                onEdit={handleEdit}
                                onEditWithElementor={() =>
                                    window.open(popup.edit_with_elementor, '_blank')
                                }
                                onDuplicate={(popup) => duplicatePopup(popup.id)}
                                onDelete={(popup) => setDeletingPopup(popup)}
                            />
                        ))}
                    </div>
                    <InfiniteScrollSentinel
                        onLoadMore={fetchNextPage}
                        hasMore={hasNextPage}
                        isLoading={isFetchingNextPage}
                    />
                </>
            ) : (
                <Card>
                    <Empty>
                        <EmptyHeader>
                            <EmptyMedia className="w-16 h-16" variant="icon">
                                <MessageSquareIcon />
                            </EmptyMedia>
                            <EmptyTitle>{__('No Popups Yet', 'elemacy')}</EmptyTitle>
                            <EmptyDescription>
                                {filter === ALL_FILTER && !debouncedSearch
                                    ? __(
                                          "You haven't created any popups yet. Get started by creating your first popup.",
                                          'elemacy'
                                      )
                                    : __('No popups match your search or filter.', 'elemacy')}
                            </EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent>
                            <div className="flex gap-2">
                                <Button className="cursor-pointer" onClick={() => setIsOpen(true)}>
                                    {__('Create Popup', 'elemacy')}
                                </Button>
                            </div>
                        </EmptyContent>
                    </Empty>
                </Card>
            )}

            <EditPopupModal
                popupId={editingId}
                open={isEditOpen}
                onOpenChange={(open) => {
                    setIsEditOpen(open);
                    if (!open) setEditingId(null);
                }}
            />

            <DeletePopupDialog
                open={!!deletingPopup}
                onOpenChange={(open) => !open && setDeletingPopup(null)}
                onConfirm={confirmDelete}
                popupName={deletingPopup?.title}
                isDeleting={isDeleting}
            />
        </>
    );
}

export default PopupList;
