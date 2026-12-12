<?php

namespace Elemacy\Modules\Popups\Requests;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Sanitizer;
use Elemacy\Modules\Popups\Support\RuleTriggerParams;
use Elemacy\TemplateLibrary\TypeRegistry;

/**
 * Validates and sanitizes a request to update a popup.
 *
 * @since 1.0.0
 */
class UpdatePopupRequest extends Request
{
    /**
     * Returns the validation rules for updating a popup.
     *
     * @since 1.0.0
     */
    public function rules()
    {
        return [
            'id' => 'required|integer',
            'title' => 'required|string',
            'type' => 'required|string|in:' . implode(',', TypeRegistry::instance()->names_in_group('popup')),
            'status' => 'nullable|string|in:publish,draft,trash',
            'conditions' => 'nullable|array',
            'conditions.*.id' => 'string',
            'conditions.*.type' => 'string',
            'conditions.*.operator' => 'required|string|in:include,exclude',
            'conditions.*.value' => 'string',
            'conditions.*.params' => 'nullable|array',
            'triggers' => 'nullable|array',
            'triggers.*.id' => 'string',
            'triggers.*.type' => 'required|string',
            'triggers.*.params' => 'nullable|array',
            'rules' => 'nullable|array',
            'rules.*.id' => 'string',
            'rules.*.type' => 'required|string',
            'rules.*.params' => 'nullable|array',
        ];
    }

    /**
     * Returns the sanitizers for the update popup fields.
     *
     * @since 1.0.0
     */
    public function filters()
    {
        return [
            'id' => Sanitizer::INT,
            'title' => Sanitizer::TEXT,
            'type' => Sanitizer::TEXT,
            'status' => Sanitizer::TEXT,
            'conditions' => Sanitizer::ARRAY,
            'conditions.*.id' => Sanitizer::TEXT,
            'conditions.*.type' => Sanitizer::TEXT,
            'conditions.*.operator' => Sanitizer::TEXT,
            'conditions.*.value' => Sanitizer::TEXT,
            'conditions.*.params' => Sanitizer::ARRAY_DEEP,
            'triggers' => Sanitizer::ARRAY,
            'triggers.*.id' => Sanitizer::TEXT,
            'triggers.*.type' => Sanitizer::TEXT,
            'triggers.*.params' => Sanitizer::ARRAY,
            'rules' => Sanitizer::ARRAY,
            'rules.*.id' => Sanitizer::TEXT,
            'rules.*.type' => Sanitizer::TEXT,
            'rules.*.params' => Sanitizer::ARRAY,
        ];
    }

    /**
     * The rules() and filters() only check that params is an array. The rest is
     * done here, at the request boundary, before the popup is ever saved: a type
     * that is not registered is refused, a params shape that tries to smuggle a
     * reserved discriminator key is rejected (the same check
     * RuleDTO/TriggerDTO::collection_or_fail() runs again at the write boundary
     * regardless of caller), and text parameters are cleaned without altering
     * percent-encoded sequences.
     *
     * @since 1.0.0
     */
    public function clean()
    {
        return RuleTriggerParams::clean_payload(parent::clean());
    }
}
