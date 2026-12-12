<?php

namespace Elemacy\Modules\LoopBuilder\PostCard;

defined('ABSPATH') || exit;

/**
 * A card design read from saved widget settings, with every default filled in.
 * The first page and a later page loaded in place read the same thing, whether
 * or not Elementor stored each value, so their cards cannot differ.
 *
 * @since 1.0.0
 */
final class PostCardDefinition
{
    /**
     * Card zone over the top of the image.
     *
     * @since 1.0.0
     */
    public const ZONE_MEDIA_TOP = 'media_top';
    /**
     * Card zone over the bottom of the image.
     *
     * @since 1.0.0
     */
    public const ZONE_MEDIA_BOTTOM = 'media_bottom';
    /**
     * Card zone for the main content.
     *
     * @since 1.0.0
     */
    public const ZONE_BODY = 'body';
    /**
     * Card zone at the foot of the content.
     *
     * @since 1.0.0
     */
    public const ZONE_FOOTER = 'footer';
    /**
     * All zones a card row can be placed in.
     *
     * @since 1.0.0
     */
    public const ZONES = [self::ZONE_MEDIA_TOP, self::ZONE_MEDIA_BOTTOM, self::ZONE_BODY, self::ZONE_FOOTER];

    /**
     * Setting key of the card's part rows.
     *
     * @since 1.0.0
     */
    public const PARTS = 'card_parts';
    /**
     * Setting key of the option that makes the whole card a link.
     *
     * @since 1.0.0
     */
    public const WHOLE_CARD_LINK = 'card_whole_link';
    /**
     * Setting key of the option that opens card links in a new tab.
     *
     * @since 1.0.0
     */
    public const NEW_TAB = 'card_links_new_tab';
    /**
     * Setting key of the list layout.
     *
     * @since 1.0.0
     */
    public const LAYOUT = 'layout';

    /**
     * Layout value of the grid layout.
     *
     * @since 1.0.0
     */
    public const LAYOUT_GRID = 'grid';

    /**
     * The Part control's default. Elementor saves no value equal to its
     * default, even inside a repeater row, so a saved row without `part` is
     * one of these.
     *
     * @since 1.0.0
     */
    public const DEFAULT_PART = 'title';

    /**
     * Card rows of known parts, with a valid zone and defaults filled in.
     *
     * @since 1.0.0
     *
     * @var array<int, array<string, mixed>>
     */
    private array $rows;
    /**
     * Whether the whole card links to the post.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $whole_card_link;
    /**
     * Whether card links open in a new tab.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $new_tab;

    /**
     * Returns the card rows used when a widget has none saved.
     *
     * @since 1.0.0
     *
     * @return array<int, array{part: string, zone: string}> What a new widget starts with.
     */
    public static function default_rows(): array
    {
        $row = static fn (string $part, string $zone, array $extra = []): array => [
            'part' => $part,
            'zone' => $zone,
        ] + $extra;

        return [
            $row('image', self::ZONE_BODY),
            $row('title', self::ZONE_BODY),
            $row('meta', self::ZONE_BODY, ['meta_item' => 'date']),
            $row('meta', self::ZONE_BODY, ['meta_item' => 'comments']),
            $row('excerpt', self::ZONE_BODY),
            $row('button', self::ZONE_FOOTER),
        ];
    }

    /**
     * Reads the card settings, dropping unknown parts and filling in defaults.
     *
     * @since 1.0.0
     */
    public function __construct(array $settings)
    {
        $saved = $settings[self::PARTS] ?? self::default_rows();
        $this->rows = [];

        foreach (is_array($saved) ? $saved : [] as $row) {
            $part = is_array($row) ? PostCardParts::get((string) ($row['part'] ?? self::DEFAULT_PART)) : null;

            if (null !== $part) {
                $zone = (string) ($row['zone'] ?? self::ZONE_BODY);
                $this->rows[] = [
                    'part' => $part->key(),
                    'zone' => in_array($zone, self::ZONES, true) ? $zone : self::ZONE_BODY,
                ] + $row + $part->defaults();
            }
        }

        $this->whole_card_link = 'yes' === ($settings[self::WHOLE_CARD_LINK] ?? '');
        $this->new_tab = 'yes' === ($settings[self::NEW_TAB] ?? '');
    }

    /**
     * Returns the card's rows in saved order.
     *
     * @since 1.0.0
     *
     * @return array<int, array<string, mixed>>
     */
    public function rows(): array
    {
        return $this->rows;
    }

    /**
     * Checks whether the whole card links to the post.
     *
     * @since 1.0.0
     */
    public function whole_card_link(): bool
    {
        return $this->whole_card_link;
    }

    /**
     * Checks whether card links open in a new tab.
     *
     * @since 1.0.0
     */
    public function new_tab(): bool
    {
        return $this->new_tab;
    }
}
