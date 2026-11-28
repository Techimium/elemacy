import { __ } from "@wordpress/i18n";
import Page from "@/components/layout/page";
import PageHeader from "@/components/layout/page-header";
import { useState } from "react";

import { CreateBlockTemplateModal } from "../components/create-block-template-modal";
import BlockTemplateList from "../components/block-template-list";
import { useBlockTemplateTypes } from "../services/block-template";
import Spinner from "@/components/spinner";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from "@/components/ui/empty";
import { LayoutTemplateIcon } from "lucide-react";

function Library() {
  const [isCreateOpen, setIsCreateOpen] = useState(false);
  const { data: types, isLoading, isError, refetch } = useBlockTemplateTypes();
  // The library offers only types a module can place; with none, there is nothing to create or list.
  const hasTypes = (types ?? []).length > 0;
  const noTypes = !isLoading && !!types && !hasTypes;

  return (
    <Page>
      <PageHeader
        title={__('Template Library', 'elemacy')}
        description={__('Create, manage, and reuse templates across your site to design faster with Elementor.', 'elemacy')}
      >
        {hasTypes && <CreateBlockTemplateModal isOpen={isCreateOpen} onOpenChange={setIsCreateOpen} />}
      </PageHeader>

      {isLoading ? (
        <div className="flex justify-center items-center h-64">
          <Spinner />
        </div>
      ) : isError ? (
        // Render the error here instead of mounting the list: a failed query with no data goes back to
        // "pending" on refetch, so the list's own observers would flip isLoading and remount in a loop.
        <Card>
          <Empty>
            <EmptyHeader>
              <EmptyTitle>{__('Templates could not be loaded', 'elemacy')}</EmptyTitle>
              <EmptyDescription>{__('Something went wrong while loading your templates. They have not been changed.', 'elemacy')}</EmptyDescription>
            </EmptyHeader>
            <EmptyContent>
              <Button className="cursor-pointer" onClick={() => refetch()}>{__('Try again', 'elemacy')}</Button>
            </EmptyContent>
          </Empty>
        </Card>
      ) : noTypes ? (
        <Card>
          <Empty>
            <EmptyHeader>
              <EmptyMedia className="w-16 h-16" variant="icon">
                <LayoutTemplateIcon />
              </EmptyMedia>
              <EmptyTitle>{__('No template type is available', 'elemacy')}</EmptyTitle>
              <EmptyDescription>
                {__('Turn on the Loop Builder module to create Loop Item templates.', 'elemacy')}
              </EmptyDescription>
            </EmptyHeader>
          </Empty>
        </Card>
      ) : (
        <BlockTemplateList setIsOpen={setIsCreateOpen} />
      )}
    </Page>
  );
}

export default Library;
