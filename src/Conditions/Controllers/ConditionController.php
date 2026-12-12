<?php

namespace Elemacy\Conditions\Controllers;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Response;
use Elemacy\Conditions\Resources\ConditionGroupResource;
use Elemacy\Conditions\ConditionManager;
use Elemacy\Conditions\ConditionSearchService;

/**
 * REST controller that lists display conditions and searches their values.
 *
 * @since 1.0.0
 */
class ConditionController
{
    /**
     * Returns the conditions that apply to the context, grouped by type.
     *
     * @since 1.0.0
     */
    public function types(Request $request): Response
    {
        $context = (string) $request->get_string('context', (string) $request->get_string('template_type', ''));
        $result  = [];

        foreach (ConditionManager::instance()->get_grouped() as $type => $conditions) {
            $applicable = array_filter(
                $conditions,
                static fn ($condition): bool => $condition->applies_to($context)
            );

            if (empty($applicable)) {
                continue;
            }

            $result[] = [
                'type'       => $type,
                'conditions' => $applicable,
            ];
        }

        return Response::create()->json(['data' => ConditionGroupResource::collection($result)]);
    }

    /**
     * Backs the async value combobox for `search`-type conditions. The search
     * scope is taken from the condition's own config (keyed by name) so the
     * client cannot widen the query.
     *
     * @since 1.0.0
     */
    public function search(Request $request): Response
    {
        $name      = (string) $request->get_string('condition', '');
        $query     = (string) $request->get_string('q', '');
        $condition = ConditionManager::instance()->get($name);

        if (!$condition || $condition->get_value_type() !== 'search') {
            return Response::create()->json(['data' => []]);
        }

        $include = array_values(array_filter(array_map(
            'intval',
            explode(',', (string) $request->get_string('include', ''))
        )));

        $results = (new ConditionSearchService())->search($condition->get_search_config(), $query, $include);

        return Response::create()->json(['data' => $results]);
    }
}
