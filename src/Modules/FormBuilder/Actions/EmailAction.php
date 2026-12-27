<?php

namespace Elemacy\Modules\FormBuilder\Actions;

use Elemacy\Modules\FormBuilder\Contracts\FormActionInterface;
use Elemacy\Modules\FormBuilder\Services\EmailTemplate;
use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\ActionResult;
use Elemacy\Modules\FormBuilder\Submission\Submission;

defined('ABSPATH') || exit;

/**
 * Sends the submission as an HTML email to the authored recipients. Every
 * header value is sanitized and stripped of line breaks, and Reply-To only
 * takes a field value that is a clean email address.
 *
 * @since 1.0.0
 */
final class EmailAction implements FormActionInterface
{
    /**
     * Renders the authored email body from a submission.
     *
     * @since 1.0.0
     *
     * @var EmailTemplate
     */
    private EmailTemplate $template;

    /**
     * Sets up the email action with its body template renderer.
     *
     * @since 1.0.0
     */
    public function __construct(EmailTemplate $template)
    {
        $this->template = $template;
    }

    /**
     * Returns the email action's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'email';
    }

    /**
     * Returns the email action's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Email', 'elemacy');
    }

    /**
     * Returns the email action's settings: recipients, subject, body and sender headers.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        $admin_email = (string) get_option('admin_email');
        $site_name = self::site_name();

        return [
            Setting::text('email_to', __('To', 'elemacy'))->with_default($admin_email)->with_placeholder($admin_email)
                ->with_description(__('Separate emails with commas', 'elemacy')),
            /* translators: %s: site name. */
            Setting::text('email_subject', __('Subject', 'elemacy'))->with_default(sprintf(__('New message from %s', 'elemacy'), $site_name)),
            Setting::textarea('email_content', __('Message', 'elemacy'))->with_default(EmailTemplate::ALL_FIELDS)
                ->with_description(__('Use [all-fields] for every field, or [field id="name"] for one field by its ID.', 'elemacy')),
            Setting::text('email_from_name', __('From Name', 'elemacy'))->with_default($site_name),
            Setting::text('email_from', __('From Email', 'elemacy'))->with_default('')->with_placeholder(self::default_from())
                ->with_description(__('Leave empty to send from an address on this site\'s domain, which mail servers trust more.', 'elemacy')),
            Setting::text('email_reply_to', __('Reply-To', 'elemacy'))->with_default('email')
                ->with_description(__('A field ID (such as email) or an email address. Leave empty for none.', 'elemacy')),
        ];
    }

    /**
     * Sends the submission by email and reports whether WordPress accepted it.
     *
     * @since 1.0.0
     */
    public function run(Submission $submission): ActionResult
    {
        $form = $submission->form();
        $admin_email = sanitize_email((string) get_option('admin_email'));

        $to = [];

        foreach (preg_split('/[\s,]+/', self::setting($form->setting('email_to'), $admin_email), -1, PREG_SPLIT_NO_EMPTY) as $address) {
            $address = sanitize_email($address);

            if ($address && is_email($address)) {
                $to[] = $address;
            }
        }

        $subject = sanitize_text_field(str_replace(["\r", "\n"], '', self::setting($form->setting('email_subject'), __('New Form Submission', 'elemacy'))));
        // Angle brackets would break the structured "From: Name <email>" header.
        $from_name = sanitize_text_field(str_replace(["\r", "\n", '<', '>'], '', wp_strip_all_tags(self::setting($form->setting('email_from_name'), self::site_name()))));
        $from_email = sanitize_email(self::setting($form->setting('email_from'), ''));

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . (is_email($from_email) ? $from_email : self::default_from()) . '>',
        ];

        $reply_to = $this->reply_to($submission, self::setting($form->setting('email_reply_to'), ''));

        if ('' !== $reply_to) {
            $headers[] = 'Reply-To: ' . $reply_to;
        }

        $body = $this->template->render(self::setting($form->setting('email_content'), EmailTemplate::ALL_FIELDS), $submission);

        $reason = '';
        $listen = static function ($error) use (&$reason): void {
            if ($error instanceof \WP_Error) {
                $reason = sanitize_text_field($error->get_error_message());
            }
        };

        add_action('wp_mail_failed', $listen);

        try {
            $sent = wp_mail($to ? implode(',', $to) : $admin_email, $subject, $body, $headers);
        } finally {
            remove_action('wp_mail_failed', $listen);
        }

        if ($sent) {
            return ActionResult::success();
        }

        $message = __('Your message could not be sent. Please try again.', 'elemacy');

        if ('' !== $reason) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- The site owner's only trace of why mail failed.
            error_log(sprintf('[Elemacy] Form %s: email not sent: %s', $form->id(), $reason));

            if (current_user_can('manage_options')) {
                /* translators: %s: the reason the mail server gave. Shown to administrators only. */
                $message .= ' ' . sprintf(__('(Shown to administrators only: %s)', 'elemacy'), $reason);
            }
        }

        return ActionResult::failure($message);
    }

    /**
     * The address WordPress itself sends from: wordpress@ this site's domain,
     * without "www.". Mail servers accept it more readily than an address on
     * another domain, such as a Gmail admin email. On a host that cannot
     * form an address (localhost), the admin email.
     *
     * @since 1.0.0
     */
    public static function default_from(): string
    {
        $host = strtolower((string) wp_parse_url(network_home_url(), PHP_URL_HOST));

        if (0 === strpos($host, 'www.')) {
            $host = substr($host, 4);
        }

        $address = 'wordpress@' . $host;

        return is_email($address) ? $address : sanitize_email((string) get_option('admin_email'));
    }

    /**
     * A field's value when the setting names a field, else the setting itself, if a clean address.
     *
     * @since 1.0.0
     */
    private function reply_to(Submission $submission, string $setting): string
    {
        $setting = trim($setting);

        if ('' === $setting) {
            return '';
        }

        $candidate = null !== $submission->field($setting) ? $submission->value($setting, '') : $setting;

        return is_string($candidate) && '' !== $candidate && is_email($candidate) && sanitize_email($candidate) === $candidate ? $candidate : '';
    }

    /**
     * The site name as its owner typed it, without HTML codes.
     *
     * @since 1.0.0
     */
    private static function site_name(): string
    {
        return wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
    }

    /**
     * A saved text setting, or the fallback when it is empty or not text.
     *
     * @since 1.0.0
     *
     * @param mixed $value
     */
    private static function setting($value, string $fallback): string
    {
        return is_string($value) && '' !== trim($value) ? $value : $fallback;
    }
}
