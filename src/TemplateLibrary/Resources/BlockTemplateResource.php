<?php

namespace Elemacy\TemplateLibrary\Resources;

defined('ABSPATH') || exit;

use Elemacy\Http\Resource;

/**
 * REST representation of a block template.
 *
 * @since 1.0.0
 */
class BlockTemplateResource extends Resource
{
    /**
     * Returns the block template fields with its Elementor edit link.
     *
     * @since 1.0.0
     */
    public function to_array()
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'status' => $this->status,
            'author' => $this->author,
            'date' => $this->date,
            'edit_with_elementor' => admin_url('post.php?post=' . $this->id . '&action=elementor'),
        ];
    }
}
