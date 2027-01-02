import { __ } from "@wordpress/i18n";
import { useWidgetsQuery, useToggleWidgetMutation } from "@/features/widgets/services/widget";
import { WidgetCard } from "@/features/widgets/components/widget-card";
import Spinner from "@/components/spinner";
import NoData from "@/components/no-data";
import { LoadError } from "@/components/load-error";
import { Card } from "@/components/ui/card";

export function WidgetList() {
    const { data: widgets, isLoading, isError, refetch } = useWidgetsQuery();
    const { mutate: toggleWidget } = useToggleWidgetMutation();

    if (isLoading) {
        return (
            <div className="flex justify-center items-center h-64">
                <Spinner />
            </div>
        );
    }

    if (isError) {
        return (
            <Card>
                <LoadError
                    title={__("Widgets could not be loaded", "elemacy")}
                    description={__("Something went wrong while loading your widgets. Their settings have not been changed.", "elemacy")}
                    onRetry={() => refetch()}
                />
            </Card>
        );
    }

    if (!widgets || widgets.length === 0) {
        return <NoData title={__("No widgets found!", "elemacy")} description={__("No widgets found!", "elemacy")} />
    }

    return (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 pb-20">
            {widgets.map(widget => (
                <WidgetCard
                    key={widget.name}
                    widget={widget}
                    onToggle={(isEnabled, name) => toggleWidget({ isEnabled, name })}
                />
            ))}
        </div>
    );
}

export default WidgetList;
