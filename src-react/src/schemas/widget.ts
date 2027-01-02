import { z } from 'zod';

// Mirrors Elemacy\Widgets\Resources\WidgetListResource::to_array().
export const WidgetSchema = z.object({
    name: z.string(),
    title: z.string(),
    icon: z.string(),
    description: z.string(),
    is_enabled: z.boolean(),
});

export type Widget = z.infer<typeof WidgetSchema>;
