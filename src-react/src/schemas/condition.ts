import { z } from 'zod';
import { AvailabilitySchema } from '@/schemas/availability';

export const ConditionRuleSchema = z.object({
    id: z.string(),
    type: z.string(),
    operator: z.enum(['include', 'exclude']),
    value: z.string(),
    /**
     * Extra inputs a condition stores beyond `value`. Passed back to the
     * server untouched, so editing a rule never drops them.
     */
    params: z.record(z.string(), z.unknown()).optional(),
    availability: AvailabilitySchema.optional(),
    /**
     * Set when the author picks, in this form, a condition whose rules must
     * name a value (Specific Post / Page). Never sent by the server, so a
     * rule stored before is let through, as saving does.
     */
    requires_value: z.boolean().optional(),
});

/** Every rule picked in this form that needs a value has one. */
export const ConditionRulesHaveRequiredValues = (rules: ConditionRule[] | undefined): boolean =>
    (rules ?? []).every((rule) => !rule.requires_value || rule.value !== '');

export const ConditionSubValueSchema = z.object({
    value: z.string(),
    label: z.string(),
    /** Not offered; shown only as a rule's saved value. */
    hidden: z.boolean().optional(),
    /** Set by the search endpoint for a saved id that no longer exists. */
    unavailable: z.boolean().optional(),
});

export const ConditionValueType = z.enum(['none', 'select', 'search']);

export const ConditionTypeSchema = z.object({
    value: z.string(),
    label: z.string(),
    value_type: ConditionValueType,
    sub_values: z.array(ConditionSubValueSchema),
    // PHP encodes the empty default config as `[]`, so read an array as "no config".
    search: z.preprocess(
        (value) => (Array.isArray(value) ? undefined : value),
        z.record(z.string(), z.unknown()).optional(),
    ),
    is_placeholder: z.boolean(),
    requires_value: z.boolean().optional(),
});

export const ConditionGroupSchema = z.object({
    type: z.string(),
    label: z.string(),
    conditions: z.array(ConditionTypeSchema),
});

export type ConditionRule = z.infer<typeof ConditionRuleSchema>;

/** A fresh client-side id for a rule row; the server keeps whatever id it is sent. */
export function newConditionRuleId(): string {
    return `cond_${Date.now()}_${Math.random().toString(36).slice(2)}`;
}
export type ConditionSubValue = z.infer<typeof ConditionSubValueSchema>;
export type ConditionType = z.infer<typeof ConditionTypeSchema>;
export type ConditionGroup = z.infer<typeof ConditionGroupSchema>;
