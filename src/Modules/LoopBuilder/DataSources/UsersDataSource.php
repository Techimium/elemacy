<?php

namespace Elemacy\Modules\LoopBuilder\DataSources;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Controls\Query\QueryControl;
use Elemacy\Elementor\Controls\Query\QueryService;
use Elemacy\Elementor\Controls\Query\Resolvers\UserResolver;
use Elemacy\Elementor\Documents\PreviewablePageBase;
use Elemacy\Loop\Contracts\LoopItemInterface;
use Elemacy\Loop\Contracts\PublicLoopSourcePolicyInterface;
use Elemacy\Loop\Sources\Users\UsersQuery;
use Elemacy\Loop\Sources\Users\UsersSettings;
use Elemacy\Loop\DTO\LoopResultDTO;
use Elemacy\Loop\Items\UserLoopItem;
use Elemacy\Loop\Sources\Users\UsersPolicy;
use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elementor\Controls_Manager;
use Elemacy\Widgets\BaseWidget;
use WP_User;

/**
 * Built-in Users data source: loops over WP_User accounts instead of posts or
 * terms, so a Loop Grid/Carousel can build a team directory, author grid, or
 * staff listing.
 *
 * @since 1.0.0
 */
class UsersDataSource implements LoopDataSourceInterface, PublicLoopSourcePolicyInterface
{
    /**
     * Runs the user query for this data source.
     *
     * @since 1.0.0
     *
     * @var UsersQuery
     */
    protected UsersQuery $query;
    /**
     * Rules for what public loop requests may ask of the users source.
     *
     * @since 1.0.0
     *
     * @var UsersPolicy
     */
    protected UsersPolicy $policy;

    /**
     * Sets up the user query and public policy, creating defaults when none are given.
     *
     * @since 1.0.0
     */
    public function __construct(?UsersQuery $query = null, ?UsersPolicy $policy = null)
    {
        $this->query = $query ?? new UsersQuery();
        $this->policy = $policy ?? new UsersPolicy($this->query);
    }

    /**
     * Returns the users data source's key.
     *
     * @since 1.0.0
     */
    public function get_key(): string
    {
        return 'users';
    }

    /**
     * Returns the users data source's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return esc_html__('Users', 'elemacy');
    }

    /**
     * {@inheritDoc}
     *
     * @since 1.0.0
     */
    public function get_public_settings(array $settings, array $context, int $page): array
    {
        return $this->policy->get_public_settings($settings, $context, $page);
    }

    /**
     * Returns the translated role names keyed by role slug.
     *
     * @since 1.0.0
     */
    protected function get_roles(): array
    {
        $options = [];

        foreach (wp_roles()->get_names() as $role => $label) {
            $options[$role] = translate_user_role($label);
        }

        return $options;
    }

    /**
     * Adds the users query controls to the widget.
     *
     * @since 1.0.0
     */
    public function register_controls(BaseWidget $widget): void
    {
        $condition = ['data_source' => $this->get_key()];

        $widget->add_control(
            UsersSettings::ROLES,
            [
                'label' => esc_html__('Roles', 'elemacy'),
                'type' => Controls_Manager::SELECT2,
                'multiple' => true,
                'label_block' => true,
                'options' => $this->get_roles(),
                'default' => UsersSettings::DEFAULT_ROLES,
                'description' => esc_html__('Leave empty to include users of any role.', 'elemacy'),
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            UsersSettings::NUMBER,
            [
                'label' => esc_html__('Number of Users', 'elemacy'),
                'type' => Controls_Manager::NUMBER,
                'default' => UsersSettings::DEFAULT_NUMBER,
                'description' => esc_html__('Leave empty to show all users.', 'elemacy'),
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            UsersSettings::ORDER_BY,
            [
                'label' => esc_html__('Order By', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'default' => UsersSettings::DEFAULT_ORDER_BY,
                'options' => [
                    'display_name' => esc_html__('Display Name', 'elemacy'),
                    'registered' => esc_html__('Registration Date', 'elemacy'),
                    'post_count' => esc_html__('Post Count', 'elemacy'),
                ],
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            UsersSettings::ORDER,
            [
                'label' => esc_html__('Order', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'default' => UsersSettings::DEFAULT_ORDER,
                'options' => [
                    'ASC' => esc_html__('ASC', 'elemacy'),
                    'DESC' => esc_html__('DESC', 'elemacy'),
                ],
                'condition' => $condition,
            ]
        );

        $widget->add_control(
            UsersSettings::EXCLUDE_CURRENT,
            [
                'label' => esc_html__('Exclude Current User', 'elemacy'),
                'type' => Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => UsersSettings::DEFAULT_EXCLUDE_CURRENT,
                'description' => esc_html__('When the visitor is logged in, exclude their own account from the results.', 'elemacy'),
                'condition' => $condition,
            ]
        );
    }

    /**
     * Returns the loop items for the users matching the settings.
     *
     * @since 1.0.0
     */
    public function get_items(array $settings): LoopResultDTO
    {
        return $this->query->get_items($settings);
    }

    /**
     * Adds the preview user control to the loop document.
     *
     * @since 1.0.0
     */
    public function register_preview_controls(PreviewablePageBase $document): void
    {
        $condition = ['preview_data_source' => $this->get_key()];

        $document->add_control(
            'preview_user',
            [
                'label' => esc_html__('User', 'elemacy'),
                'type' => QueryControl::TYPE,
                'label_block' => true,
                'placeholder' => esc_html__('Auto (first user)', 'elemacy'),
                // A Users loop can list any user, so its preview can pick any user, not only authors.
                'autocomplete' => [
                    'object' => QueryService::OBJECT_USER,
                    'query' => ['who' => UserResolver::WHO_ALL],
                ],
                'default' => '',
                'description' => esc_html__('Leave empty to preview the first matching user.', 'elemacy'),
                'condition' => $condition,
            ]
        );
    }

    /**
     * Returns the chosen preview user, or the first user found.
     *
     * @since 1.0.0
     */
    public function resolve_preview_item(array $settings): ?LoopItemInterface
    {
        $selected = (int) ($settings['preview_user'] ?? 0);

        if ($selected > 0) {
            $user = get_user_by('id', $selected);

            if ($user instanceof WP_User) {
                return new UserLoopItem($user);
            }
        }

        $users = get_users([
            'number' => 1,
            'orderby' => 'display_name',
            'order' => 'ASC',
        ]);

        return $users ? new UserLoopItem($users[0]) : null;
    }
}
