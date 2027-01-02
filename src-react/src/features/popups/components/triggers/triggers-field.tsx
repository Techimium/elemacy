import { useFieldArray, useFormContext, useWatch } from 'react-hook-form';
import { __ } from '@wordpress/i18n';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { CreatePopup, TriggerRule } from '@/features/popups/schemas/popup';
import { useTriggerTypes } from '@/features/popups/services/triggers';
import { generateEntryId } from '@/features/popups/lib/seed-params';
import { TriggerRow } from './trigger-row';
import { paramErrors } from '@/features/popups/lib/param-errors';

export function TriggersField() {
    const { control, setValue, formState } = useFormContext<CreatePopup>();
    // Rows are keyed by field.id and written with setValue: useFieldArray's
    // update() gives the row a new id, so it remounted and lost focus on
    // every keystroke.
    const { fields, append, remove } = useFieldArray({
        control,
        name: 'triggers',
    });
    const values = (useWatch({ control, name: 'triggers' }) ?? []) as TriggerRule[];
    const { data: types = [] } = useTriggerTypes();

    const addTrigger = () => {
        append({ id: generateEntryId('trig'), type: '', params: {} });
    };

    return (
        <div className="space-y-2">
            <div className="flex items-center justify-between">
                <Label>{__('Triggers', 'elemacy')}</Label>
                <Button
                    type="button"
                    variant="link"
                    size="sm"
                    onClick={addTrigger}
                    className="h-auto p-0"
                >
                    + {__('Add Trigger', 'elemacy')}
                </Button>
            </div>

            {fields.length === 0 ? (
                <p className="text-xs text-muted-foreground">
                    {__('No triggers — the popup opens only from links to it or the JavaScript API.', 'elemacy')}
                </p>
            ) : (
                <div className="space-y-3">
                    {fields.map((field, index) => (
                        <TriggerRow
                            key={field.id}
                            entry={values[index] ?? (field as unknown as TriggerRule)}
                            types={types}
                            errors={paramErrors(formState.errors.triggers?.[index])}
                            onChange={(entry) =>
                                setValue(`triggers.${index}`, entry, {
                                    shouldDirty: true,
                                    shouldValidate: formState.isSubmitted,
                                })
                            }
                            onRemove={() => remove(index)}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}
