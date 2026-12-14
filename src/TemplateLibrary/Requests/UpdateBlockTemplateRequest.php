<?php

namespace Elemacy\TemplateLibrary\Requests;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Sanitizer;
use Elemacy\TemplateLibrary\TypeRegistry;

/**
 * Validated REST request for updating a block template.
 *
 * @since 1.0.0
 */
class UpdateBlockTemplateRequest extends Request
{
    /**
     * Returns the validation rules for a block template update.
     *
     * @since 1.0.0
     */
    public function rules()
    {
        return [
            'id' => 'required|integer',
            'title' => 'required|string',
            'type' => 'required|string|in:' . implode(',', TypeRegistry::instance()->names_in_group('block')),
            'status' => 'nullable|string|in:publish,draft,trash',
        ];
    }

    /**
     * Returns the sanitizers for each field of a block template update.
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
        ];
    }
}
