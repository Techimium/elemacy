import { useQuery } from '@tanstack/react-query';
import { z } from 'zod';
import { apiClient, parseResponse } from '@/lib/api';
import { TriggerTypeSchema, type TriggerType } from '@/features/popups/schemas/trigger-rule-types';

const fetchTriggerTypes = async (): Promise<TriggerType[]> => {
    const response = await apiClient.get('popups/triggers');
    return parseResponse(z.array(TriggerTypeSchema), response.data?.data ?? []);
};

/** Available trigger types (with their param schemas) for the Triggers panel. */
export const useTriggerTypes = () => {
    return useQuery({
        queryKey: ['popup-trigger-types'],
        queryFn: fetchTriggerTypes,
        staleTime: Infinity,
    });
};
