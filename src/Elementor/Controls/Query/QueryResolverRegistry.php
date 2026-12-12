<?php

namespace Elemacy\Elementor\Controls\Query;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;
use Elemacy\Elementor\Contracts\QueryResolverInterface;
use Elemacy\Elementor\Contracts\QueryResolverRegistrarInterface;
use Elemacy\Support\ConfigList;
use Elemacy\Support\Utils;

/**
 * The resolvers elemacy_query can search with, by key. Populated on first use
 * rather than when built, so nothing is loaded on a request that never runs a
 * picker search (every visitor request).
 *
 * @since 1.0.0
 */
class QueryResolverRegistry implements QueryResolverRegistrarInterface
{
    /**
     * Callback that registers the resolvers on first use, then null.
     *
     * @since 1.0.0
     *
     * @var callable(self): void|null
     */
    protected $loader;

    /**
     * Registered resolvers, keyed by resolver key.
     *
     * @since 1.0.0
     *
     * @var array<string, QueryResolverInterface>
     */
    protected array $resolvers = [];

    /**
     * Sets up the registry with the callback that fills it on first use.
     *
     * @since 1.0.0
     *
     * @param callable(self): void $loader Registers the resolvers; called once,
     *                                     on the first lookup.
     */
    public function __construct(callable $loader)
    {
        $this->loader = $loader;
    }

    /**
     * The registry the plugin uses: the resolvers listed in
     * src/Elementor/Config/query_resolvers.php, then whatever add-ons register on
     * Hooks::QUERY_RESOLVERS_REGISTER_ACTION. Both happen on the first lookup.
     *
     * @since 1.0.0
     */
    public static function from_config(): self
    {
        return new self(static function (self $registry): void {
            foreach (ConfigList::instances(Utils::get_plugin_path('src/Elementor/Config/query_resolvers.php'), QueryResolverInterface::class) as $resolver) {
                $registry->register($resolver);
            }

            /**
             * Fires so that add-ons can register their own live search resolvers.
             *
             * @since 1.0.0
             */
            do_action(Hooks::QUERY_RESOLVERS_REGISTER_ACTION, $registry);
        });
    }

    /**
     * The first resolver registered for a key keeps it. A second one is
     * refused with a developer notice rather than an exception, so a clash
     * between two add-ons never breaks the pickers.
     *
     * @since 1.0.0
     */
    public function register(QueryResolverInterface $resolver): void
    {
        $key = $resolver->key();

        if (isset($this->resolvers[$key])) {
            _doing_it_wrong(
                __METHOD__,
                esc_html(sprintf(
                    'A query resolver for "%s" is already registered by %s; keeping it and ignoring %s.',
                    $key,
                    get_class($this->resolvers[$key]),
                    get_class($resolver)
                )),
                '1.0.0'
            );

            return;
        }

        $this->resolvers[$key] = $resolver;
    }

    /**
     * Returns the resolver for the key, or null if there is none.
     *
     * @since 1.0.0
     */
    public function get(string $key): ?QueryResolverInterface
    {
        $this->load();

        return $this->resolvers[$key] ?? null;
    }

    /**
     * Returns the keys of all registered resolvers.
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    public function keys(): array
    {
        $this->load();

        return array_keys($this->resolvers);
    }

    /**
     * Runs the loader callback if it has not run yet.
     *
     * @since 1.0.0
     */
    protected function load(): void
    {
        if (null === $this->loader) {
            return;
        }

        $loader       = $this->loader;
        $this->loader = null;

        $loader($this);
    }
}
