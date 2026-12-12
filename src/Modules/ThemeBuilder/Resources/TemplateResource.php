<?php

namespace Elemacy\Modules\ThemeBuilder\Resources;

defined('ABSPATH') || exit;

use Elemacy\Conditions\ConditionManager;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Modules\ThemeBuilder\Services\TemplateDisplaySummary;
use Elemacy\Http\Resource;

/**
 * REST representation of a theme template.
 *
 * @since 1.0.0
 */
class TemplateResource extends Resource
{
    /**
     * Returns the template with its edit link, conditions and display summary.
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
            'conditions' => self::conditions_with_availability($this->conditions ?? []),
            'display' => (new TemplateDisplaySummary())->describe(
                (int) $this->id,
                (string) $this->type,
                (string) $this->status,
                ConditionRuleDTO::collection(ConditionRuleDTO::to_arrays($this->conditions ?? []))
            ),
        ];
    }

    /**
     * Annotates each stored condition with its current
     * {@see \Elemacy\Core\Capabilities\FeatureAvailability} so the admin app
     * can identify an unavailable saved condition instead of it merely
     * appearing unset.
     *
     * @since 1.0.0
     *
     * @param \Elemacy\Conditions\DTO\ConditionRuleDTO[] $conditions
     * @return array<int, array<string, mixed>>
     */
    private static function conditions_with_availability(array $conditions): array
    {
        $manager = ConditionManager::instance();

        return array_map(static function (array $entry) use ($manager): array {
            $entry['availability'] = $manager->get_availability((string) $entry['type'])->to_array();

            return $entry;
        }, ConditionRuleDTO::to_arrays($conditions));
    }
}
