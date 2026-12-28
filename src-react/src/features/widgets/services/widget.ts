import { apiClient, parseResponse } from "@/lib/api";
import { WidgetSchema, type Widget } from "@/schemas/widget";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { z } from "zod";

const fetchWidgets = async (): Promise<Widget[]> => {
    const response = await apiClient.get('widgets');
    return parseResponse(z.array(WidgetSchema), response.data?.data ?? []);
};

export const useWidgetsQuery = () => {
    return useQuery({
        queryKey: ['widgets'],
        queryFn: fetchWidgets,
    });
};

// The toggle endpoint answers with a message only (shown by the API client), no data.
const toggleWidget = async ({ isEnabled, name }: { isEnabled: boolean; name: string }): Promise<void> => {
    const action = isEnabled ? 'enable' : 'disable';
    await apiClient.put(`widgets/${name}/toggle`, { action });
};

export const useToggleWidgetMutation = () => {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: toggleWidget,
        onSuccess: () => {
            queryClient.invalidateQueries({ queryKey: ['widgets'] });
        },
    });
};
