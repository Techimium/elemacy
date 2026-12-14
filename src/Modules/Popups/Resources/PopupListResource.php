<?php

namespace Elemacy\Modules\Popups\Resources;

defined('ABSPATH') || exit;

use Elemacy\Http\Resource;

/**
 * Shapes a popup for the popup list response.
 *
 * @since 1.0.0
 */
class PopupListResource extends Resource
{
    /**
     * Returns the popup's list fields, including its Elementor edit link.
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
            'date' => $this->date,
            'edit_with_elementor' => admin_url('post.php?post=' . $this->id . '&action=elementor'),
        ];
    }
}
