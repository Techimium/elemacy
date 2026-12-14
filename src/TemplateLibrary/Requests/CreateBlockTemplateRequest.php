<?php

namespace Elemacy\TemplateLibrary\Requests;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Sanitizer;
use Elemacy\TemplateLibrary\TypeRegistry;

/**
 * Validated REST request for creating a block template.
 *
 * @since 1.0.0
 */
class CreateBlockTemplateRequest extends Request
{
    /**
     * Returns the validation rules for a new block template.
     *
     * @since 1.0.0
     */
    public function rules()
    {
        return [
            'title' => 'required|string',
            'type' => 'required|string|in:' . implode(',', TypeRegistry::instance()->names_in_group('block')),
            'status' => 'nullable|string|in:publish,draft,trash',
        ];
    }

    /**
     * Returns the sanitizers for each field of a new block template.
     *
     * @since 1.0.0
     */
    public function filters()
    {
        return [
            'title' => Sanitizer::TEXT,
            'type' => Sanitizer::TEXT,
            'status' => Sanitizer::TEXT,
        ];
    }
}
