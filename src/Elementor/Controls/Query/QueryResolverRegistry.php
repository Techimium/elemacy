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
 * @internal
 */
class QueryResolverRegistry implements QueryResolverRegistrarInterface
{
    /** @var callable(self): void|null */
    protected $loader;

    /** @var array<string, QueryResolverInterface> */
    protected array $resolvers = [];

    /**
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
     */
    public static function from_config(): self
    {
        return new self(static function (self $registry): void {
            foreach (ConfigList::instances(Utils::get_plugin_path('src/Elementor/Config/query_resolvers.php'), QueryResolverInterface::class) as $resolver) {
                $registry->register($resolver);
            }

            do_action(Hooks::QUERY_RESOLVERS_REGISTER_ACTION, $registry);
        });
    }

    /**
     * The first resolver registered for a key keeps it. A second one is
     * refused with a developer notice rather than an exception, so a clash
     * between two add-ons never breaks the pickers.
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

    public function get(string $key): ?QueryResolverInterface
    {
        $this->load();

        return $this->resolvers[$key] ?? null;
    }

    /**
     * @return string[]
     */
    public function keys(): array
    {
        $this->load();

        return array_keys($this->resolvers);
    }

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
