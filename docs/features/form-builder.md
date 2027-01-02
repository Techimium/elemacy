# Form Builder

The Form Builder module: its layout, submission pipeline and extension points. Part of the map in `docs/ARCHITECTURE.md`.

Forms are one switchable module, `Modules/FormBuilder/`, because only the Form widget uses the engine. The engine inside it still knows no builder: only the module's `Widgets/` and `Elementor/` folders reference Elementor (enforced by the architecture check), so a future form builder (an atomic form element, a block) adds a folder beside them and reuses the engine unchanged.

```
src/Modules/FormBuilder/          Elemacy\Modules\FormBuilder
  FormBuilder.php     register(): the 3 registries and their registrar contracts; boot(): FormsBootstrap, the Elementor source
  Contracts/   FieldTypeInterface, FormActionInterface, FormSourceInterface, the 3 registrar interfaces
  Fields/      AbstractFieldType, AbstractChoiceFieldType and the 14 built-in types
  Actions/     EmailAction
  Settings/    Setting (builder-neutral setting description)
  Definition/  FormDefinition, Field, FieldIdResolver
  Submission/  Submission, SubmissionMeta, FieldResult, ActionResult
  Rendering/   FormRenderer, RenderContext
  Services/    FieldTypeRegistry, FormActionRegistry, FormSourceRegistry, Registry, FormsBootstrap,
               SubmissionService, SubmissionValidator, SubmissionRateLimiter, OwnerAccessPolicy, EmailTemplate
  Controllers/ SubmissionController (admin-ajax elemacy_form_submit)
  Exceptions/  FormUnavailableException
  Config/      field_types.php, actions.php, widgets.php
  assets/      js/form.js, css/form.css (handle elemacy-form)
  Widgets/Form/Form.php        the Elementor UI: controls from the registries, markup from FormRenderer
  Elementor/   ElementorFormDefinitions (saved widget settings -> FormDefinition),
               ElementorFormSource (form source 'elementor': the saved element of an owner),
               ElementorSettingControls (Setting -> Elementor control)
```

`FormBuilder::register()` binds the three registries through factories (never reflection) and their published registrar contracts; `boot()` runs `FormsBootstrap`, which registers the endpoint, the `elemacy-form` script and style handles and the renderer's request state, and registers the Elementor form source on `Hooks::FORM_SOURCES_REGISTER_ACTION`. The registries load on their first lookup: built-ins from the config lists, then their registration hook. With the module off nothing of this exists: no registry is built, no form hook fires, the endpoint is not registered and the registrar contracts do not resolve.

**One definition for rendering and submission.** The widget's render and the source's resolve both turn saved settings into a `FormDefinition` through `ElementorFormDefinitions`, and both name fields through `FieldIdResolver`, so the page and the server can never disagree about which field a value belongs to. Values, errors and email placeholders are keyed by that stable field ID, never by position.

**The pipeline**, in `SubmissionController` (transport) and `SubmissionService`:

1. Shape check of the request fields (400).
2. Identity: a logged-in visitor keeps their identity only with a valid `elemacy_form_submit` nonce; otherwise the request runs as a guest (`wp_set_current_user(0)`).
3. A filled honeypot gets the normal success answer, and nothing runs.
4. The form source resolves the saved form, after `OwnerAccessPolicy`: a published owner, or a private one the visitor may read; not password-locked; publicly viewable, or a library template of a registered type (400 "unavailable", one message for every reason).
5. `SubmissionValidator` rejects unknown field IDs and lets each field's type validate its value (a type no longer registered is skipped), then `Hooks::FORM_VALIDATION_FILTER` may add errors (422).
6. Every saved action must be registered (400).
7. The rate limiter counts the attempt against the filtered client IP, an IPv6 client by its /64 network (429).
8. The actions run in saved order; the first failure stops the rest and its own message reaches the visitor (400). `FORM_ACTION_RUN_ACTION` fires after each, `FORM_SUBMITTED_ACTION` once after all succeed.

**Email sender and failures.** `EmailAction` sends from the From Email setting when it holds a valid address, otherwise from `EmailAction::default_from()`: `wordpress@` the site's domain without `www.`, the address WordPress core uses, because mail servers reject a sender on another domain (such as a Gmail admin email). When `wp_mail()` fails, the action records the `wp_mail_failed` reason with `error_log('[Elemacy] Form <id>: email not sent: <reason>')` and adds it to the error message only for users who can `manage_options`; visitors see the generic message.

**Adding a field type or an action** is one class and one registration, with no edit to Free and no migration. A field type extends `AbstractFieldType` (single-line text rules, the required check) or `AbstractChoiceFieldType` (`Label|value` options), declares a key, a label, its `Setting`s and a layout, renders only its control through `RenderContext` (the engine renders the wrapper, label or legend and error slot), validates the raw value into a `FieldResult` and formats a value for email.

An action declares settings whose keys start with `{key}_`, reads them from `$submission->form()->setting()`, uses the validated values and `SubmissionMeta` (never the request or the current user), and returns an `ActionResult`. Built-ins are a line in `src/Modules/FormBuilder/Config/field_types.php` or `actions.php`; add-ons register on `Hooks::FORM_FIELD_TYPES_REGISTER_ACTION` or `Hooks::FORM_ACTIONS_REGISTER_ACTION`.

The widget turns the settings into Elementor controls: a field setting appears for the types that declare it, and an action's settings get their own section, shown while the action is selected. A key that is already registered, an action setting without the prefix, a field setting redeclared with another kind, or one of the core row keys is refused with a `_doing_it_wrong` notice.

**Why there is no placement proof.** Before 1.0 a form in a library template (a popup, header, footer or loop item) carried a 24-hour signed token proving the template was placed on the requesting page, and every form carried a public nonce. Both made cached pages fail after a day or after any template edit, and the proof rebuilt the host's query to check placement, which coupled forms to the loop, the template resolver and popup storage.

It proved little. Recipients, actions and fields come from the saved form only, so someone who skips the proof can only send the author's own form to the author's own recipient, with validated values, under the honeypot and the rate limiter. That is the same exposure as any form on a public page, and the same model as Elementor Pro's form. A published template that is not placed anywhere can therefore still receive submissions sent to it directly; that is accepted.

Without a public nonce a guest submission can be cross-site, but a guest has no identity or privilege to abuse, and a logged-in identity always needs the nonce. The markup now holds nothing per visitor or time-bound; the nonce is printed only into `window.elemacyFormsConfig` for logged-in visitors.

**Unique DOM IDs.** Control IDs are `elemacy-form-{owner}-{form ID}-{field ID}`, plus `-{n}` from the second time the same form renders in one request (a loop item repeated per post, a template shown twice). That counter resets per request through `RequestState`.
