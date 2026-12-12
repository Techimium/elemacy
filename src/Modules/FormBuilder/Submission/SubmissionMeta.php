<?php

namespace Elemacy\Modules\FormBuilder\Submission;

defined('ABSPATH') || exit;

/**
 * Request facts an action may rely on. The user is set only when the request
 * proved it with a nonce, so actions use user_id() rather than the
 * current user. The visitor's IP is deliberately absent.
 *
 * @since 1.0.0
 */
final class SubmissionMeta
{
    /**
     * Stores the URL of the page the form was sent from.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $page_url;
    /**
     * Stores the verified user ID, or 0.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $user_id;
    /**
     * Stores the submission time as a Unix timestamp.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $submitted_at;

    /**
     * Sets up the request facts from page URL, user ID and time.
     *
     * @since 1.0.0
     */
    public function __construct(string $page_url, int $user_id, int $submitted_at)
    {
        $this->page_url = $page_url;
        $this->user_id = $user_id;
        $this->submitted_at = $submitted_at;
    }

    /**
     * The same-site page the form was sent from, or '' when unknown.
     *
     * @since 1.0.0
     */
    public function page_url(): string
    {
        return $this->page_url;
    }

    /**
     * The verified user, or 0 for an anonymous submission.
     *
     * @since 1.0.0
     */
    public function user_id(): int
    {
        return $this->user_id;
    }

    /**
     * Returns the submission time as a Unix timestamp.
     *
     * @since 1.0.0
     */
    public function submitted_at(): int
    {
        return $this->submitted_at;
    }
}
