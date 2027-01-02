<?php

namespace Elemacy\Modules\ThemeBuilder\Documents;

defined('ABSPATH') || exit;

use Elemacy\Support\Utils;

/**
 * Registers one Elementor document type per Theme Builder template type, from
 * Config/documents.php.
 *
 * @since 1.0.0
 */
class DocumentManager
{
    /**
     * Hooks document type registration into Elementor.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('elementor/documents/register', [$this, 'register_document_types']);
    }

    /**
     * Registers the Theme Builder document types with Elementor.
     *
     * @since 1.0.0
     *
     * @param \Elementor\Core\Documents_Manager $documents_manager
     */
    public function register_document_types($documents_manager): void
    {
        foreach (require Utils::get_plugin_path('src/Modules/ThemeBuilder/Config/documents.php') as $document) {
            $documents_manager->register_document_type($document::get_type(), $document::get_class_full_name());
        }
    }
}
