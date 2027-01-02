<?php

namespace Elemacy\Modules\ThemeBuilder\Requests;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Sanitizer;
use Elemacy\TemplateLibrary\TypeRegistry;

/**
 * Validated REST request for updating a theme template.
 *
 * @since 1.0.0
 */
class UpdateTemplateRequest extends Request
{
    /**
     * Returns the validation rules for a template update.
     *
     * @since 1.0.0
     */
    public function rules()
    {
        return [
            'id' => 'required|integer',
            'title' => 'required|string',
            'type' => 'nullable|string|in:' . implode(',', TypeRegistry::instance()->names_in_group('theme')),
            // Left out, a stored status (private, pending, scheduled) is kept.
            'status' => 'nullable|string|in:publish,draft',
            'conditions' => 'nullable|array',
            'conditions.*.id' => 'string',
            'conditions.*.type' => 'string',
            'conditions.*.operator' => 'required|string|in:include,exclude',
            'conditions.*.value' => 'string',
            'conditions.*.params' => 'nullable|array',
        ];
    }

    /**
     * Returns the sanitizers for each field of a template update.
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
        ];
    }
}
