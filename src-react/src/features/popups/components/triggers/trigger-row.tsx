import { __ } from '@wordpress/i18n';
import { Button } from '@/components/ui/button';
import { ProBadge } from '@/components/pro-badge';
import { UnavailableBadge } from '@/components/unavailable-badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ParamFields } from '@/features/popups/components/param-fields';
import type { TriggerRule } from '@/features/popups/schemas/popup';
import type { TriggerType } from '@/features/popups/schemas/trigger-rule-types';
import { seedParams } from '@/features/popups/lib/seed-params';

interface TriggerRowProps {
    entry: TriggerRule;
    types: TriggerType[];
    onChange: (entry: TriggerRule) => void;
    onRemove: () => void;
    /** Validation messages by param key. */
    errors?: Record<string, string>;
}

export function TriggerRow({ entry, types, onChange, onRemove, errors }: TriggerRowProps) {
    const selected = types.find((t) => t.value === entry.type);

    const handleTypeChange = (value: string) => {
        const next = types.find((t) => t.value === value);
        onChange({ ...entry, type: value, params: next ? seedParams(next.params_schema) : {} });
    };

    return (
        <div className="space-y-3 rounded-md border p-3">
            <div className="flex items-center gap-2">
                <Select value={entry.type || undefined} onValueChange={handleTypeChange}>
                    <SelectTrigger className="flex-1 min-w-0">
                        <SelectValue placeholder={__('Select trigger…', 'elemacy')} />
                    </SelectTrigger>
                    <SelectContent>
                        {types.map((type) => {
                            const locked = type.is_placeholder;
                            return (
                                <SelectItem
                                    key={type.value}
                                    value={type.value}
                                    disabled={locked}
                                    title={
                                        locked
                                            ? __('Available in Elemacy Pro', 'elemacy')
                                            : undefined
                                    }
                                >
                                    <span className="flex items-center gap-2">
                                        {type.label}
                                        {locked && <ProBadge />}
                                    </span>
                                </SelectItem>
                            );
                        })}
                    </SelectContent>
                </Select>

                <UnavailableBadge availability={entry.availability} />

                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={onRemove}
                    aria-label={__('Remove trigger', 'elemacy')}
                    className="text-muted-foreground hover:text-destructive"
                >
                    ×
                </Button>
            </div>

            {selected && (
                <ParamFields
                    schema={selected.params_schema}
                    params={entry.params}
                    errors={errors}
                    onChange={(params) => onChange({ ...entry, params })}
                />
            )}
        </div>
    );
}
