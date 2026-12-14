<?php

namespace Elemacy\Loop\Access;

defined('ABSPATH') || exit;

use Elemacy\Http\Exceptions\ValidationException;
use JsonException;
use stdClass;

/**
 * Validated public pagination claims. Query settings are never part of this
 * DTO.
 *
 * @since 1.0.0
 */
final class PublicLoopRequest
{
    /**
     * Current version of the pagination request format.
     *
     * @since 1.0.0
     */
    public const VERSION = 1;
    /**
     * Highest page number a pagination request may ask for.
     *
     * @since 1.0.0
     */
    public const MAX_PAGE = 10000;
    /**
     * Largest allowed size of the context token in bytes.
     *
     * @since 1.0.0
     */
    public const MAX_CONTEXT_BYTES = 8192;
    /**
     * Largest allowed size of the request JSON in bytes.
     *
     * @since 1.0.0
     */
    public const MAX_REQUEST_BYTES = 12288;
    /**
     * Error code for a malformed pagination request.
     *
     * @since 1.0.0
     */
    public const INVALID_REQUEST = 'elemacy_loop_invalid_request';
    /**
     * Error code telling the visitor to reload the page.
     *
     * @since 1.0.0
     */
    public const REFRESH_REQUIRED = 'elemacy_loop_refresh_required';

    /**
     * ID of the document that holds the loop widget.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $owner_id;

    /**
     * Elementor ID of the loop widget.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $widget_id;

    /**
     * Requested page number, starting at 1.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $page;

    /**
     * Revision hash of the widget definition claimed by the page.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $fingerprint;

    /**
     * Signed host context token, empty when none was sent.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $context;

    /**
     * Construct only after validation; consumers cannot mutate accepted claims.
     *
     * @since 1.0.0
     *
     * @param stdClass $claims Validated flat JSON claims.
     */
    private function __construct(stdClass $claims)
    {
        $this->owner_id = $claims->owner_id;
        $this->widget_id = $claims->widget_id;
        $this->page = $claims->page;
        $this->fingerprint = $claims->fingerprint;
        $this->context = $claims->context ?? '';
    }

    /**
     * Validate an unslashed JSON string without coercing scalar shapes.
     *
     * @since 1.0.0
     *
     * @param mixed $raw Untrusted request value, including malformed nonstrings.
     * @return self
     * @throws ValidationException On unsupported, malformed or oversized input.
     */
    public static function from_json($raw): self
    {
        if (null === $raw || '' === $raw) {
            throw self::refresh_required();
        }
        if (!is_string($raw) || strlen($raw) > self::MAX_REQUEST_BYTES) {
            throw self::invalid();
        }

        try {
            $claims = json_decode($raw, false, 4, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException $error) {
            throw self::invalid();
        }
        if (!$claims instanceof stdClass) {
            throw self::invalid();
        }
        if (!property_exists($claims, 'version')) {
            throw self::refresh_required();
        }
        if (!is_int($claims->version)) {
            throw self::invalid();
        }
        if (self::VERSION !== $claims->version) {
            throw self::refresh_required();
        }

        $allowed = ['version', 'owner_id', 'widget_id', 'page', 'fingerprint', 'context'];
        if (array_diff(array_keys(get_object_vars($claims)), $allowed)) {
            throw self::invalid();
        }
        if (
            !isset($claims->owner_id) || !is_int($claims->owner_id) || $claims->owner_id < 1
            || !isset($claims->page) || !is_int($claims->page) || $claims->page < 1 || $claims->page > self::MAX_PAGE
        ) {
            throw self::invalid();
        }
        if (
            !isset($claims->widget_id) || !is_string($claims->widget_id)
            || !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $claims->widget_id)
        ) {
            throw self::invalid();
        }
        if (
            !isset($claims->fingerprint) || !is_string($claims->fingerprint)
            || !preg_match('/\A[a-f0-9]{64}\z/', $claims->fingerprint)
        ) {
            throw self::invalid();
        }
        if (property_exists($claims, 'context')) {
            if (!is_string($claims->context) || strlen($claims->context) > self::MAX_CONTEXT_BYTES) {
                throw self::invalid();
            }
            if ('' !== $claims->context && !preg_match('/\A[A-Za-z0-9_-]+\.[a-f0-9]{64}\z/', $claims->context)) {
                throw self::invalid();
            }
        }

        return new self($claims);
    }

    /**
     * Returns the ID of the document that holds the loop widget.
     *
     * @since 1.0.0
     *
     * @return int Authoring document ID, still requiring authorization.
     */
    public function owner_id(): int
    {
        return $this->owner_id;
    }

    /**
     * Returns the loop widget's Elementor ID.
     *
     * @since 1.0.0
     *
     * @return string Exact saved Elementor widget ID.
     */
    public function widget_id(): string
    {
        return $this->widget_id;
    }

    /**
     * Returns the requested page number.
     *
     * @since 1.0.0
     *
     * @return int Bounded one-based page number.
     */
    public function page(): int
    {
        return $this->page;
    }

    /**
     * Returns the claimed definition revision hash.
     *
     * @since 1.0.0
     *
     * @return string Claimed definition revision, still requiring comparison.
     */
    public function fingerprint(): string
    {
        return $this->fingerprint;
    }

    /**
     * Returns the unverified host context token.
     *
     * @since 1.0.0
     *
     * @return string Opaque context, still requiring signature/policy checks.
     */
    public function context(): string
    {
        return $this->context;
    }

    /**
     * Returns the error asking the visitor to reload the page.
     *
     * @since 1.0.0
     *
     * @return ValidationException Stable stale/legacy-markup error envelope.
     */
    public static function refresh_required(): ValidationException
    {
        return ValidationException::with_errors(
            ['code' => self::REFRESH_REQUIRED],
            esc_html__('This list has changed. Refresh the page to continue.', 'elemacy')
        );
    }

    /**
     * Returns the error for a malformed pagination request.
     *
     * @since 1.0.0
     *
     * @return ValidationException Client-safe malformed-request error.
     */
    private static function invalid(): ValidationException
    {
        return ValidationException::with_errors(
            ['code' => self::INVALID_REQUEST],
            esc_html__('Invalid loop pagination request.', 'elemacy')
        );
    }
}
