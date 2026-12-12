<?php

namespace Elemacy\Modules\FormBuilder\Submission;

defined('ABSPATH') || exit;

/**
 * What a submit action reports. A failure's message is shown to the visitor
 * and stops the remaining actions. Data is returned to the browser under the
 * action's key, so keep it public-safe.
 *
 * @since 1.0.0
 */
final class ActionResult
{
    /**
     * Stores whether the action succeeded.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $success;
    /**
     * Stores the visitor-facing failure message.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $message;
    /**
     * Stores the public-safe data returned to the browser.
     *
     * @since 1.0.0
     *
     * @var array
     */
    private array $data;

    /**
     * Sets up a result from its outcome, message and data.
     *
     * @since 1.0.0
     */
    private function __construct(bool $success, string $message, array $data)
    {
        $this->success = $success;
        $this->message = $message;
        $this->data = $data;
    }

    /**
     * Creates a successful result, with optional data for the browser.
     *
     * @since 1.0.0
     */
    public static function success(array $data = []): self
    {
        return new self(true, '', $data);
    }

    /**
     * Creates a failed result with a message for the visitor.
     *
     * @since 1.0.0
     *
     * @param string $message Visitor-facing plain text.
     * @param array  $data    Public-safe data for the browser.
     */
    public static function failure(string $message, array $data = []): self
    {
        return new self(false, $message, $data);
    }

    /**
     * Checks whether the action succeeded.
     *
     * @since 1.0.0
     */
    public function is_success(): bool
    {
        return $this->success;
    }

    /**
     * Returns the failure message, empty on success.
     *
     * @since 1.0.0
     */
    public function message(): string
    {
        return $this->message;
    }

    /**
     * Returns the data meant for the browser.
     *
     * @since 1.0.0
     */
    public function data(): array
    {
        return $this->data;
    }
}
