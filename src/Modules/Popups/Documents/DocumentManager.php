<?php

namespace Elemacy\Modules\Popups\Documents;

defined('ABSPATH') || exit;

/**
 * Registers the popup Elementor document type.
 *
 * @since 1.0.0
 */
class DocumentManager
{
    /**
     * Hook the document registration into Elementor.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        add_action('elementor/documents/register', [$this, 'register_document_type']);
    }

    /**
     * Registers the popup document type with Elementor.
     *
     * @since 1.0.0
     *
     * @param \Elementor\Core\Documents_Manager $documents_manager
     */
    public function register_document_type($documents_manager): void
    {
        $documents_manager->register_document_type(
            PopupDocument::get_type(),
            PopupDocument::get_class_full_name()
        );
    }
}
