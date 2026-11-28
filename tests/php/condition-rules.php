<?php

/**
 * The stored shape of a display condition rule. Included by run.php.
 */

use Elemacy\Conditions\DTO\ConditionRuleDTO;

check('a condition rule keeps a parameter set through load and save, including parameters this release does not know', static function () {
    $stored = [
        'id'       => 'rule-1',
        'type'     => 'archive/tax/category',
        'operator' => 'include',
        'value'    => '12',
        'params'   => ['include_children' => true, 'depth' => 2, 'labels' => ['a', 'b']],
    ];

    $again = ConditionRuleDTO::to_arrays(ConditionRuleDTO::collection([$stored]));

    return [$stored] === $again;
});

check('a condition rule stored without parameters reads as an empty set and is written back unchanged', static function () {
    $stored = ['id' => 'rule-2', 'type' => 'general/entire_site', 'operator' => 'include', 'value' => ''];
    $rule   = ConditionRuleDTO::from_array($stored);

    return [] === $rule->params
        && $stored === $rule->to_array()
        && $stored === ConditionRuleDTO::from_array($stored + ['params' => []])->to_array();
});

check('a condition rule ignores a parameter set that is not an array', static function () {
    $rule = ConditionRuleDTO::from_array(['id' => 'rule-3', 'type' => 'general/blog', 'operator' => 'include', 'value' => '', 'params' => 'not-an-array']);

    return !array_key_exists('params', $rule->to_array());
});

check('a condition rule drops a parameter set that is a list, since the admin schema reads params as a name-keyed record', static function () {
    $base = ['id' => 'rule-4', 'type' => 'general/blog', 'operator' => 'include', 'value' => ''];

    foreach ([[1, 2], ['a', 'b'], [0 => 'x', 2 => 'y'], ['a' => 1, 5 => 2]] as $params) {
        $rule = ConditionRuleDTO::from_array($base + ['params' => $params]);

        if ([] !== $rule->params || $base !== $rule->to_array()) {
            return false;
        }
    }

    $named = ConditionRuleDTO::from_array($base + ['params' => ['depth' => 2]]);

    return ['depth' => 2] === $named->params && [] === ConditionRuleDTO::from_array($base + ['params' => []])->params;
});
