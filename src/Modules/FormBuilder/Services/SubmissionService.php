<?php

namespace Elemacy\Modules\FormBuilder\Services;

use Elemacy\Core\Hooks;
use Elemacy\Modules\FormBuilder\Exceptions\FormUnavailableException;
use Elemacy\Modules\FormBuilder\Submission\ActionResult;
use Elemacy\Modules\FormBuilder\Submission\Submission;
use Elemacy\Modules\FormBuilder\Submission\SubmissionMeta;
use Elemacy\Http\Exceptions\HttpException;

defined('ABSPATH') || exit;

/**
 * One submission, start to finish: find the saved form through its builder's
 * source, check the owner, validate the values, let extensions add errors,
 * apply the rate limit, then run the saved actions in order. The first
 * failing action stops the rest and its own message reaches the visitor.
 *
 * @since 1.0.0
 */
final class SubmissionService
{
    /**
     * Holds the registry of form sources.
     *
     * @since 1.0.0
     *
     * @var FormSourceRegistry
     */
    private FormSourceRegistry $sources;
    /**
     * Decides whether the visitor may use the post that stores a form.
     *
     * @since 1.0.0
     *
     * @var OwnerAccessPolicy
     */
    private OwnerAccessPolicy $owners;
    /**
     * Validates submitted values against the saved fields.
     *
     * @since 1.0.0
     *
     * @var SubmissionValidator
     */
    private SubmissionValidator $validator;
    /**
     * Holds the registry of submit actions.
     *
     * @since 1.0.0
     *
     * @var FormActionRegistry
     */
    private FormActionRegistry $actions;
    /**
     * Limits how often one client may submit.
     *
     * @since 1.0.0
     *
     * @var SubmissionRateLimiter
     */
    private SubmissionRateLimiter $limiter;

    /**
     * Sets up the service with the parts that each submission step needs.
     *
     * @since 1.0.0
     */
    public function __construct(FormSourceRegistry $sources, OwnerAccessPolicy $owners, SubmissionValidator $validator, FormActionRegistry $actions, SubmissionRateLimiter $limiter)
    {
        $this->sources = $sources;
        $this->owners = $owners;
        $this->validator = $validator;
        $this->actions = $actions;
        $this->limiter = $limiter;
    }

    /**
     * Finds, checks and validates a form submission, then runs its actions in order.
     *
     * @since 1.0.0
     *
     * @param string         $source  The form source key the request named.
     * @param int            $owner   The post storing the form.
     * @param string         $form_id The form's ID within its owner.
     * @param mixed          $values  The submitted form_fields.
     * @param SubmissionMeta $meta    Request facts for actions.
     * @param string         $ip      The client IP, used only for rate limiting.
     * @return array The success response: message, plus data keyed by action key.
     */
    public function submit(string $source, int $owner, string $form_id, $values, SubmissionMeta $meta, string $ip): array
    {
        $resolver = $this->sources->get($source);

        if (!$resolver) {
            throw FormUnavailableException::create();
        }

        $this->owners->assert_accessible($owner);
        $form = $resolver->resolve($owner, $form_id);
        $submission = new Submission($form, $this->validator->validate($form, $values), $meta);

        $errors = [];

        /**
         * Filters the errors of a validated submission; any error stops it before the actions.
         *
         * @since 1.0.0
         */
        foreach ((array) apply_filters(Hooks::FORM_VALIDATION_FILTER, [], $submission) as $id => $message) {
            if (is_string($message) && '' !== $message) {
                $errors[(string) $id] = $message;
            }
        }

        if ($errors) {
            throw SubmissionValidator::failure($errors); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain-text JSON; the form runtime inserts it with textContent.
        }

        $actions = [];

        foreach ($form->actions() as $key) {
            $action = $this->actions->get((string) $key);

            if (!$action) {
                throw new HttpException(__('This form action is unavailable.', 'elemacy'), 400); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain-text JSON; the form runtime inserts it with textContent.
            }

            $actions[$action->key()] = $action;
        }

        $this->limiter->consume($ip);

        /** @var array<string, ActionResult> $results */
        $results = [];
        $data = [];

        foreach ($actions as $key => $action) {
            $result = $action->run($submission);
            $results[$key] = $result;

            /**
             * Fires after each submit action runs, with its key, result and the submission.
             *
             * @since 1.0.0
             */
            do_action(Hooks::FORM_ACTION_RUN_ACTION, $key, $result, $submission);

            if (!$result->is_success()) {
                $message = '' !== $result->message() ? $result->message() : __('The form could not be submitted. Please try again.', 'elemacy');

                throw new HttpException($message, 400); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain-text JSON; the form runtime inserts it with textContent.
            }

            if ($result->data()) {
                $data[$key] = $result->data();
            }
        }

        /**
         * Fires after every submit action of a submission has succeeded.
         *
         * @since 1.0.0
         */
        do_action(Hooks::FORM_SUBMITTED_ACTION, $submission, $results);

        $response = ['message' => __('Form submitted successfully!', 'elemacy')];

        if ($data) {
            $response['data'] = $data;
        }

        return $response;
    }
}
