<?php

namespace Elemacy\Loop\Access;

defined('ABSPATH') || exit;

use Elemacy\Loop\Placement\HostFacts;
use Elemacy\Http\Exceptions\ValidationException;
use Elemacy\Loop\Contracts\ItemPresenterInterface;
use Elemacy\Loop\Contracts\PageUrlPaginatedSourceInterface;
use Elemacy\Loop\Contracts\PublicLoopSourcePolicyInterface;
use Elemacy\Loop\DTO\LoopResultDTO;
use Elemacy\Loop\LoopDataSourceRegistry;
use Elemacy\Loop\LoopQueryDispatcher;
use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elemacy\Loop\Placement\PlacementResolverRegistry;
use Elemacy\TemplateLibrary\Constants\MetaKeys;
use Elemacy\TemplateLibrary\LibraryPostType;
use Elemacy\TemplateLibrary\TypeRegistry;
use WP_Post;

/**
 * Shared native document eligibility and explicit source-policy enforcement.
 *
 * @since 1.0.0
 */
final class PublicRenderPolicy
{
    /**
     * Error code for a list that cannot be shown to visitors.
     *
     * @since 1.0.0
     */
    public const UNAVAILABLE = 'elemacy_loop_unavailable';

    /**
     * Registry of library item types.
     *
     * @since 1.0.0
     *
     * @var TypeRegistry
     */
    private TypeRegistry $types;
    /**
     * Registry of loop data sources.
     *
     * @since 1.0.0
     *
     * @var LoopDataSourceRegistry
     */
    private LoopDataSourceRegistry $sources;
    /**
     * Registry of loop placement resolvers.
     *
     * @since 1.0.0
     *
     * @var PlacementResolverRegistry
     */
    private PlacementResolverRegistry $placements;

    /**
     * Sets up the policy with the type, source and placement registries.
     *
     * @since 1.0.0
     *
     * @param TypeRegistry                   $types Populated library types.
     * @param LoopDataSourceRegistry         $sources Currently available sources.
     * @param PlacementResolverRegistry|null $placements Defaults to the shared
     *                                       instance — every existing caller
     *                                       (LoopGrid included) constructs this
     *                                       class with only the first two args.
     */
    public function __construct(TypeRegistry $types, LoopDataSourceRegistry $sources, ?PlacementResolverRegistry $placements = null)
    {
        $this->types = $types;
        $this->sources = $sources;
        $this->placements = $placements ?? PlacementResolverRegistry::instance();
    }

    /**
     * Returns the owner document if visitors may see it, or throws.
     *
     * @since 1.0.0
     *
     * @param int $id Authoring document ID.
     * @return WP_Post
     * @throws ValidationException If native access or module ownership is unavailable.
     */
    public function assert_owner(int $id): WP_Post
    {
        $previewed = $this->previewed_post($id);
        $owner = $previewed ?? $this->public_post($id);
        if ('builder' !== get_post_meta($id, '_elementor_edit_mode', true)) {
            throw self::unavailable();
        }
        if (LibraryPostType::POST_TYPE === $owner->post_type) {
            if (!$this->types->get((string) get_post_meta($id, MetaKeys::TEMPLATE_TYPE, true))) {
                throw self::unavailable();
            }
        } elseif (null === $previewed && !is_post_publicly_viewable($owner)) {
            throw self::unavailable();
        }
        return $owner;
    }

    /**
     * Returns an unpublished document (a draft, pending or private post)
     * that the signed-in user may read, as in a preview, or null. A visitor
     * who is not signed in never gets one.
     *
     * @since 1.0.0
     */
    private function previewed_post(int $id): ?WP_Post
    {
        $post = $id > 0 ? get_post($id) : null;

        return $post instanceof WP_Post && 'publish' !== $post->post_status && HostFacts::is_visible_post($post) ? $post : null;
    }

    /**
     * Returns the data source if it has a public policy, or throws.
     *
     * @since 1.0.0
     *
     * @param string $key Saved source identifier.
     * @return LoopDataSourceInterface Available source with a public policy.
     * @throws ValidationException If missing or lacking a safe public capability.
     */
    public function source(string $key): LoopDataSourceInterface
    {
        $source = $this->sources->get($key);
        if (!$source || !$source instanceof PublicLoopSourcePolicyInterface) {
            throw self::unavailable();
        }
        return $source;
    }

    /**
     * The source an endpoint pagination request may run. A source paginated by
     * the page's own URLs is never served by the endpoint: it has no saved
     * query to replay, and the endpoint has no main query to read.
     *
     * @since 1.0.0
     *
     * @param string $key Saved source identifier.
     * @return LoopDataSourceInterface Available source with a public policy.
     * @throws ValidationException If unavailable or paginated by page URL.
     */
    public function endpoint_source(string $key): LoopDataSourceInterface
    {
        $source = $this->source($key);
        if ($source instanceof PageUrlPaginatedSourceInterface) {
            throw self::unavailable();
        }
        return $source;
    }

    /**
     * Prepare a public query without executing it.
     *
     * @since 1.0.0
     *
     * @param LoopDataSourceInterface $source Previously resolved source.
     * @param array                   $settings Saved settings, never request settings.
     * @param array                   $context Independently authorized host context.
     * @param int                     $page Validated page number.
     * @return array
     * @throws ValidationException On unavailable or unsafe query context.
     */
    public function settings(LoopDataSourceInterface $source, array $settings, array $context, int $page): array
    {
        PublicLoopLimits::assert_page($page);
        if ($this->source($source->get_key()) !== $source) {
            throw self::unavailable();
        }
        return $source->get_public_settings($settings, $context, $page);
    }

    /**
     * The public-facing equivalent of a source's own items query for a
     * widget's own classic, non-AJAX render: applies the identical presenter
     * and source eligibility policy the AJAX endpoint enforces, so a rejected
     * private template/source cannot appear on the first page load either.
     *
     * @since 1.0.0
     *
     * @param ItemPresenterInterface $presenter What this widget renders its items with.
     * @param array                  $settings  Raw author settings (get_settings_for_display()).
     * @param int                    $owner_id  The document currently rendering this widget.
     * @param int                    $page      The page of the loop to render: 1 unless the
     *                                          visitor opened a later paginated URL of a paginated loop.
     * @return LoopResultDTO
     * @throws ValidationException If the presenter or referenced source context is unavailable.
     */
    public function eligible_items(ItemPresenterInterface $presenter, array $settings, int $owner_id, int $page = 1): LoopResultDTO
    {
        $presenter->assert_public($settings);
        $source = $this->source((string) ($settings['data_source'] ?? 'posts'));
        $placement = $this->placements->resolve_current($owner_id);
        $item_settings = $this->settings($source, $settings, $placement['facts'] ?? [], $page);

        return LoopQueryDispatcher::items($source, $item_settings, $page);
    }

    /**
     * An editor-facing sentence explaining why eligible_items refused
     * $settings. Only ever shown to a user who can edit the owning document;
     * visitors get nothing.
     *
     * @since 1.0.0
     *
     * @param ItemPresenterInterface $presenter What this widget renders its items with.
     * @param array                  $settings  Raw author settings.
     * @return string
     */
    public function describe_ineligibility(ItemPresenterInterface $presenter, array $settings): string
    {
        $reason = $presenter->describe_unavailable($settings);

        if (null !== $reason) {
            return $reason;
        }

        $key = (string) ($settings['data_source'] ?? 'posts');
        $source = $this->sources->get($key);

        if (!$source) {
            /* translators: %s: data source key */
            return sprintf(__('The "%s" data source is not available.', 'elemacy'), $key);
        }
        if (!$source instanceof PublicLoopSourcePolicyInterface) {
            /* translators: %s: data source key */
            return sprintf(__('The "%s" data source cannot be shown to visitors.', 'elemacy'), $key);
        }

        return __('This loop cannot be shown to visitors with its current settings.', 'elemacy');
    }

    /**
     * Returns the post if published and not password locked, or throws.
     *
     * @since 1.0.0
     *
     * @param int $id Native post ID; zero cannot fall back to the global post.
     * @return WP_Post
     * @throws ValidationException If the document is not public/native-accessible.
     */
    public function public_post(int $id): WP_Post
    {
        $post = $id > 0 ? get_post($id) : null;
        if (!$post instanceof WP_Post || 'publish' !== $post->post_status || post_password_required($post)) {
            throw self::unavailable();
        }
        return $post;
    }

    /**
     * Returns the error for a list that is not available to visitors.
     *
     * @since 1.0.0
     *
     * @return ValidationException Client-safe unavailable-definition error.
     */
    public static function unavailable(): ValidationException
    {
        return ValidationException::with_errors(
            ['code' => self::UNAVAILABLE],
            esc_html__('This list is not available.', 'elemacy')
        );
    }
}
