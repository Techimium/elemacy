<?php

namespace Elemacy\Elementor\Controls\Query;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\QueryResultDTO;
use Elemacy\Support\Utils;
use Elementor\Controls_Manager;

/**
 * Wires the reusable elemacy_query live-search control: registers the control
 * type, the editor-AJAX endpoints that feed its search/value-title requests,
 * and the editor script that turns the base select2 view into an autocomplete
 * one.
 *
 * @since 1.0.0
 */
class QueryControlManager
{
    /**
     * Name of the editor AJAX action that searches for options.
     *
     * @since 1.0.0
     */
    public const AUTOCOMPLETE_ACTION = 'elemacy_query_autocomplete';
    /**
     * Name of the editor AJAX action that returns labels of saved values.
     *
     * @since 1.0.0
     */
    public const TITLES_ACTION       = 'elemacy_query_titles';

    /**
     * Script handle of the live search control's editor script.
     *
     * @since 1.0.0
     */
    public const SCRIPT_HANDLE = 'elemacy-query-control';
    /**
     * Plugin path of the live search control's editor script.
     *
     * @since 1.0.0
     */
    public const RELATIVE_PATH = 'assets/editor/js/query-control.js';

    /**
     * Service that answers the search and label requests.
     *
     * @since 1.0.0
     *
     * @var QueryService
     */
    protected QueryService $service;
    /**
     * Stores whether the control hooks have already been attached.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected bool $registered = false;

    /**
     * Sets up the manager with the query service.
     *
     * @since 1.0.0
     */
    public function __construct(QueryService $service)
    {
        $this->service = $service;
    }

    /**
     * Attaches this class's WordPress hooks. Idempotent: a second call does
     * nothing.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;

        add_action('elementor/controls/register', [$this, 'register_control']);
        add_action('elementor/ajax/register_actions', [$this, 'register_ajax_actions']);
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'enqueue']);
    }

    /**
     * Registers the live search control with Elementor.
     *
     * @since 1.0.0
     */
    public function register_control(Controls_Manager $controls_manager): void
    {
        $controls_manager->register(new QueryControl());
    }

    /**
     * Registers the search and label actions on Elementor's editor AJAX.
     *
     * @since 1.0.0
     *
     * @param \Elementor\Core\Common\Modules\Ajax\Module $ajax_manager
     */
    public function register_ajax_actions($ajax_manager): void
    {
        $ajax_manager->register_ajax_action(self::AUTOCOMPLETE_ACTION, [$this, 'handle_autocomplete']);
        $ajax_manager->register_ajax_action(self::TITLES_ACTION, [$this, 'handle_titles']);
    }

    /**
     * Returns search results for the typed term if the user may search.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $data
     *
     * @return array{results: array<int, array{id: int|string, text: string}>}
     */
    public function handle_autocomplete(array $data): array
    {
        $autocomplete = isset($data['autocomplete']) && is_array($data['autocomplete']) ? $data['autocomplete'] : [];

        if (!$this->service->can_query($autocomplete)) {
            return ['results' => []];
        }

        $term = isset($data['q']) ? sanitize_text_field((string) $data['q']) : '';

        return ['results' => QueryResultDTO::to_arrays($this->service->search($autocomplete, $term))];
    }

    /**
     * Returns the labels of the selected IDs if the user may use the picker.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $data
     *
     * @return array<int, string>
     */
    public function handle_titles(array $data): array
    {
        $get_titles = isset($data['get_titles']) && is_array($data['get_titles']) ? $data['get_titles'] : [];

        if (!$this->service->can_query($get_titles)) {
            return [];
        }

        $ids = isset($data['id']) ? (array) $data['id'] : [];

        return $this->service->titles($get_titles, $ids);
    }

    /**
     * Enqueues the editor script of the live search control.
     *
     * @since 1.0.0
     */
    public function enqueue(): void
    {
        $file    = Utils::get_plugin_path(self::RELATIVE_PATH);
        $version = is_readable($file) && filemtime($file) ? (string) filemtime($file) : ELEMACY_VERSION;

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            Utils::get_plugin_url(self::RELATIVE_PATH),
            ['elementor-editor'],
            $version,
            true
        );
    }
}
