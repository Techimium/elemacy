<?php

namespace Elemacy\Conditions\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;
use Elemacy\Http\Exceptions\ValidationException;

/**
 * A single display-condition rule attached to a template.
 *
 * @since 1.0.0
 */
class ConditionRuleDTO extends DTO
{
    /**
     * Stores the unique ID of the rule.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $id = '';

    /**
     * Stores the identifier of the condition the rule uses.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $type = '';

    /**
     * Stores whether the rule includes or excludes the matched requests.
     *
     * @since 1.0.0
     *
     * @var string include|exclude
     */
    public $operator = 'include';

    /**
     * Stores the value that narrows the condition, or an empty string.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $value = '';

    /**
     * Inputs a condition needs beyond `value`, by name. Kept exactly as
     * stored, including names this release does not know, so re-saving a
     * rule never drops what a newer release wrote.
     *
     * @since 1.0.0
     *
     * @var array<string, mixed>
     */
    public $params = [];

    /**
     * A parameter set is a name-keyed record. Anything else (a list, a scalar)
     * is read as no parameters, as the admin's schema accepts only a record.
     *
     * @since 1.0.0
     *
     * @param array $data
     * @return static
     */
    public static function from_array(array $data)
    {
        $rule = parent::from_array($data);

        if (!is_array($rule->params) || [] !== array_filter(array_keys($rule->params), 'is_int')) {
            $rule->params = [];
        }

        return $rule;
    }

    /**
     * Checks whether the rule excludes the requests it matches.
     *
     * @since 1.0.0
     */
    public function is_exclude(): bool
    {
        return $this->operator === 'exclude';
    }

    /**
     * Checks whether the rule includes the requests it matches.
     *
     * @since 1.0.0
     */
    public function is_include(): bool
    {
        return $this->operator === 'include';
    }

    /**
     * Whether $rules name at least one place to display, as opposed to only
     * places not to.
     *
     * @since 1.0.0
     *
     * @param self[] $rules
     */
    public static function any_include(array $rules): bool
    {
        foreach ($rules as $rule) {
            if ($rule->is_include()) {
                return true;
            }
        }

        return false;
    }

    /**
     * `params` is written only when the rule has any, so a rule without them
     * keeps the four-field shape it has always been stored in.
     *
     * @since 1.0.0
     *
     * @return array{id: string, type: string, operator: string, value: string, params?: array<string, mixed>}
     */
    public function to_array(): array
    {
        $rule = [
            'id'       => $this->id,
            'type'     => $this->type,
            'operator' => $this->operator,
            'value'    => $this->value,
        ];

        if (is_array($this->params) && [] !== $this->params) {
            $rule['params'] = $this->params;
        }

        return $rule;
    }

    /**
     * Hydrate a list of rules from their stored array form.
     *
     * @since 1.0.0
     *
     * @param array $rules
     * @return self[]
     */
    public static function collection(array $rules): array
    {
        return array_values(array_map(
            static fn($rule): self => static::from_array(is_array($rule) ? $rule : []),
            $rules
        ));
    }

    /**
     * Like {@see collection()}, but for the write boundary: an entry that is
     * neither a ConditionRuleDTO instance nor a plain array is unsupported
     * input and must be rejected outright, not silently substituted with a
     * blank/default rule the caller never actually asked for.
     *
     * @since 1.0.0
     *
     * @param array $rules
     * @return self[]
     * @throws ValidationException When an entry is neither a ConditionRuleDTO nor an array.
     */
    public static function collection_or_fail(array $rules): array
    {
        return array_values(array_map(static function ($rule): self {
            if ($rule instanceof static) {
                return $rule;
            }

            if (is_array($rule)) {
                return static::from_array($rule);
            }

            throw ValidationException::with_errors([
                'conditions' => [esc_html__('One or more conditions has an unsupported shape.', 'elemacy')],
            ]);
        }, $rules));
    }

    /**
     * Serialize a list of rules (DTOs and/or arrays) back to plain arrays.
     *
     * @since 1.0.0
     *
     * @param iterable $rules
     * @return array<int, array{id: string, type: string, operator: string, value: string, params?: array<string, mixed>}>
     */
    public static function to_arrays(iterable $rules): array
    {
        $out = [];

        foreach ($rules as $rule) {
            if ($rule instanceof static) {
                $out[] = $rule->to_array();
            } elseif (is_array($rule)) {
                $out[] = static::from_array($rule)->to_array();
            }
        }

        return $out;
    }
}
