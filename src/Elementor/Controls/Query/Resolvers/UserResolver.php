<?php

namespace Elemacy\Elementor\Controls\Query\Resolvers;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Contracts\QueryResolverInterface;
use Elemacy\Http\DTO\QueryResultDTO;

/**
 * People, found and shown by display name only: a login or an email is neither
 * searchable nor returned. `query.who` is `authors` (the default: people who can
 * write posts) or `all`.
 *
 * @since 1.0.0
 */
class UserResolver implements QueryResolverInterface
{
    /**
     * Resolver key for users.
     *
     * @since 1.0.0
     */
    public const KEY = 'user';

    /**
     * Search scope limited to users who can write posts.
     *
     * @since 1.0.0
     */
    public const WHO_AUTHORS = 'authors';
    /**
     * Search scope covering all users, for those allowed to list users.
     *
     * @since 1.0.0
     */
    public const WHO_ALL     = 'all';

    /**
     * Returns the user resolver's key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * Returns the capability needed to search users.
     *
     * @since 1.0.0
     */
    public function capability(): string
    {
        return 'edit_posts';
    }

    /**
     * Returns users in scope whose display name matches the term.
     *
     * @since 1.0.0
     */
    public function search(array $query, string $term): array
    {
        // Asterisks would act as wildcards in the user search.
        $term = trim(str_replace('*', '', $term));

        if ('' === $term) {
            return [];
        }

        $users = get_users($this->scope($query) + [
            'search'         => '*' . $term . '*',
            'search_columns' => ['display_name'],
            'number'         => self::MAX_RESULTS,
            'orderby'        => 'display_name',
            'order'          => 'ASC',
            'fields'         => ['ID', 'display_name'],
        ]);

        return array_map(fn ($user): QueryResultDTO => $this->result($user), $users);
    }

    /**
     * Returns the display names of the given users, keyed by user ID.
     *
     * @since 1.0.0
     */
    public function titles(array $query, array $ids): array
    {
        $users = get_users($this->scope($query) + [
            'include' => $ids,
            'orderby' => 'include',
            'number'  => count($ids),
            'fields'  => ['ID', 'display_name'],
        ]);

        $titles = [];

        foreach ($users as $user) {
            $titles[(int) $user->ID] = $this->result($user)->text;
        }

        return $titles;
    }

    /**
     * Turns a user row into a result labelled with the display name.
     *
     * @since 1.0.0
     *
     * @param object $user A row with ID and display_name.
     */
    private function result($user): QueryResultDTO
    {
        $dto       = new QueryResultDTO();
        $dto->id   = (int) $user->ID;
        $dto->text = '' !== $user->display_name ? $user->display_name : __('(no name)', 'elemacy');

        return $dto;
    }

    /**
     * The user-query args that limit who can be found. Anything but `all`
     * means authors, so a malformed request gets the narrower set. `all` is a
     * request, not a grant: it applies only to someone WordPress lets list
     * users, and everyone else still gets authors.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     */
    private function scope(array $query): array
    {
        if (self::WHO_ALL === ($query['who'] ?? self::WHO_AUTHORS) && current_user_can('list_users')) {
            return [];
        }

        return ['capability' => ['edit_posts']];
    }
}
