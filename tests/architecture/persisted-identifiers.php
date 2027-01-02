<?php

/**
 * Identifiers stored in sites' databases and saved Elementor data, with the
 * source file that declares each. See docs/CONTRACTS.md § Permanent
 * identifiers. check.php fails when an identifier is no longer declared in
 * its file and no migration names it.
 *
 * 'declaration' narrows the match to the declaring statement where the bare
 * quoted value also appears in that file for unrelated reasons.
 *
 * @return array<int, array{id: string, file: string, declaration?: string}>
 */

$type = static fn(string $id, string $file): array => [
    'id' => $id,
    'file' => $file,
    'declaration' => "/(new TypeDefinition\\(\\s*|register\\(\\s*|=\\s*)'" . preg_quote($id, '/') . "'|'" . preg_quote($id, '/') . "'\\s*=>\\s*\\[?\\s*__\\(/",
];
$returned = static fn(string $id, string $file): array => [
    'id' => $id,
    'file' => $file,
    'declaration' => "/return\\s+'" . preg_quote($id, '/') . "';/",
];

$param = static fn(string $key, string $file): array => [
    'id' => $key,
    'file' => $file,
    'declaration' => "/'key'\\s*=>\\s*'" . preg_quote($key, '/') . "'/",
];
$display_key = static fn(string $id, string $constant): array => [
    'id' => $id,
    'file' => 'src/Modules/Popups/Support/DisplayKeys.php',
    'declaration' => '/const\\s+' . $constant . "\\s*=\\s*'" . preg_quote($id, '/') . "'/",
];
$option = static fn(string $value): array => [
    'id' => $value,
    'file' => 'src/Modules/Popups/Documents/PopupDocument.php',
    'declaration' => "/'" . preg_quote($value, '/') . "'\\s*=>\\s*esc_html__\\(/",
];

// Form widget controls: a plain, responsive or group control declared in Form.php.
$form_widget = 'src/Modules/FormBuilder/Widgets/Form/Form.php';
$form_control = static fn(string $id): array => [
    'id' => $id,
    'file' => $form_widget,
    'declaration' => "/add_(?:responsive_)?control\\(\\s*'" . preg_quote($id, '/') . "'|'name'\\s*=>\\s*'" . preg_quote($id, '/') . "'/",
];
// A form field-type or action setting key, declared through the Setting builder.
$form_setting = static fn(string $id, string $file): array => [
    'id' => $id,
    'file' => $file,
    'declaration' => "/Setting::[a-z]+\\(\\s*'" . preg_quote($id, '/') . "'/",
];
// A form control's default, written as the PHP literal Form.php declares
// (whitespace-insensitive), found inside that control's own declaration.
// Elementor does not store a value equal to its default, so a saved form
// that never touched the control follows whatever default ships.
$form_default = static fn(string $id, string $literal): array => [
    'id' => $id,
    'file' => $form_widget,
    'declaration' => "/add_(?:responsive_)?control\\(\\s*'" . preg_quote($id, '/') . "',\\s*\\[(?:(?!add_(?:responsive_|group_)?control\\().)*?'default'\\s*=>\\s*"
        . preg_replace('/\\s+/', '\\s*', preg_quote($literal, '/')) . '/s',
];

return [
    // Module slugs (elemacy_active_modules).
    $returned('theme-builder', 'src/Modules/ThemeBuilder/ThemeBuilder.php'),
    $returned('loop-builder', 'src/Modules/LoopBuilder/LoopBuilder.php'),
    $returned('form-builder', 'src/Modules/FormBuilder/FormBuilder.php'),
    $returned('custom-css', 'src/Modules/CustomCss/CustomCss.php'),
    $returned('dynamic-tags', 'src/Modules/DynamicTags/DynamicTags.php'),
    $returned('popups', 'src/Modules/Popups/Popups.php'),

    // Template type names (_elemacy_template_type).
    $type('loop', 'src/Modules/LoopBuilder/LoopBuilder.php'),
    $type('header', 'src/Modules/ThemeBuilder/ThemeBuilder.php'),
    $type('footer', 'src/Modules/ThemeBuilder/ThemeBuilder.php'),
    $type('single', 'src/Modules/ThemeBuilder/ThemeBuilder.php'),
    $type('archive', 'src/Modules/ThemeBuilder/ThemeBuilder.php'),
    $type('404', 'src/Modules/ThemeBuilder/ThemeBuilder.php'),
    $type('search', 'src/Modules/ThemeBuilder/ThemeBuilder.php'),
    $type('popup', 'src/Modules/Popups/Support/PopupTypes.php'),
    $type('topbar', 'src/Modules/Popups/Support/PopupTypes.php'),
    $type('banner', 'src/Modules/Popups/Support/PopupTypes.php'),
    $type('floating', 'src/Modules/Popups/Support/PopupTypes.php'),

    // Elementor document type names (_elementor_template_type).
    $returned('elemacy_loop', 'src/Modules/LoopBuilder/Documents/LoopDocument.php'),
    $returned('elemacy_header', 'src/Modules/ThemeBuilder/Documents/HeaderDocument.php'),
    $returned('elemacy_footer', 'src/Modules/ThemeBuilder/Documents/FooterDocument.php'),
    $returned('elemacy_single', 'src/Modules/ThemeBuilder/Documents/SingleDocument.php'),
    $returned('elemacy_archive', 'src/Modules/ThemeBuilder/Documents/ArchiveDocument.php'),
    $returned('elemacy_search', 'src/Modules/ThemeBuilder/Documents/SearchDocument.php'),
    $returned('elemacy_404', 'src/Modules/ThemeBuilder/Documents/NotFoundDocument.php'),
    $returned('elemacy_popup', 'src/Modules/Popups/Documents/PopupDocument.php'),

    // Display condition identifiers (the `type` of every rule in
    // _elemacy_conditions). Free declares the working ones and the
    // placeholders Pro replaces under the same identifier; a rename would
    // orphan saved rules and suspend the templates and popups holding them.
    $returned('general/entire_site', 'src/Conditions/General/EntireSite.php'),
    $returned('singular/post_type', 'src/Conditions/Singular/PostType.php'),
    $returned('archive/post_type', 'src/Conditions/Archive/PostType.php'),
    $returned('search/all', 'src/Conditions/Search/AllResults.php'),
    $returned('archive/author', 'src/Conditions/Placeholders/AuthorArchive.php'),
    $returned('archive/date', 'src/Conditions/Placeholders/DateArchive.php'),
    $returned('general/blog', 'src/Conditions/Placeholders/Blog.php'),
    $returned('general/front_page', 'src/Conditions/Placeholders/FrontPage.php'),
    $returned('general/not_found', 'src/Conditions/Placeholders/NotFound.php'),
    $returned('search/post_type', 'src/Conditions/Placeholders/SearchPostType.php'),
    $returned('singular/by_author', 'src/Conditions/Placeholders/ByAuthor.php'),
    $returned('singular/child_of', 'src/Conditions/Placeholders/ChildOf.php'),
    $returned('singular/specific_post', 'src/Conditions/Placeholders/SpecificPost.php'),
    // Per-taxonomy families: the stored identifier is this prefix plus a taxonomy name.
    ['id' => 'singular/in_tax/', 'file' => 'src/Conditions/Placeholders/InTaxonomy.php'],
    ['id' => 'archive/tax/', 'file' => 'src/Conditions/Placeholders/TaxonomyArchive.php'],

    // Elementor widget names (widgetType in saved _elementor_data).
    $returned('elemacy-site-logo', 'src/Widgets/SiteLogo/SiteLogo.php'),
    $returned('elemacy-nav-menu', 'src/Widgets/NavMenu/NavMenu.php'),
    $returned('elemacy-loop-grid', 'src/Modules/LoopBuilder/Widgets/LoopGrid/LoopGrid.php'),
    $returned('elemacy-loop-carousel', 'src/Modules/LoopBuilder/Widgets/LoopCarousel/LoopCarousel.php'),
    $returned('elemacy-post-grid', 'src/Modules/LoopBuilder/Widgets/PostGrid/PostGrid.php'),
    $returned('elemacy-post-carousel', 'src/Modules/LoopBuilder/Widgets/PostCarousel/PostCarousel.php'),
    $returned('elemacy-form', 'src/Modules/FormBuilder/Widgets/Form/Form.php'),
    $returned('elemacy-search', 'src/Widgets/Search/Search.php'),
    $returned('elemacy-post-comments', 'src/Widgets/PostComments/PostComments.php'),
    $returned('elemacy-acf-accordion', 'src/Widgets/AcfAccordion/AcfAccordion.php'),
    $returned('elemacy-acf-icon-list', 'src/Widgets/AcfIconList/AcfIconList.php'),
    $returned('elemacy-acf-gallery', 'src/Widgets/AcfGallery/AcfGallery.php'),

    // Loop data-source keys (data_source / preview_data_source in saved widget settings).
    $returned('posts', 'src/Modules/LoopBuilder/DataSources/PostsDataSource.php'),
    $returned('current_query', 'src/Modules/LoopBuilder/DataSources/CurrentQueryDataSource.php'),
    $returned('terms', 'src/Modules/LoopBuilder/DataSources/TaxonomyDataSource.php'),
    $returned('users', 'src/Modules/LoopBuilder/DataSources/UsersDataSource.php'),
    $returned('manual_posts', 'src/Modules/LoopBuilder/DataSources/ManualPostsDataSource.php'),
    $returned('related_posts', 'src/Modules/LoopBuilder/DataSources/RelatedPostsDataSource.php'),

    // Public URL contract: a loop widget's own page argument is elemacy-page-<widget id> (docs/CONTRACTS.md § Loop pagination URLs).
    ['id' => 'elemacy-page-', 'file' => 'src/Loop/Pagination/PageArgument.php', 'declaration' => "/const\\s+PREFIX\\s*=\\s*'elemacy-page-'/"],

    // Dynamic tag names (name="..." in saved [elementor-tag] references).
    $returned('elemacy-acf-color', 'src/Modules/DynamicTags/Tags/Acf/AcfColor.php'),
    $returned('elemacy-acf-date-time', 'src/Modules/DynamicTags/Tags/Acf/AcfDateTime.php'),
    $returned('elemacy-acf-field', 'src/Modules/DynamicTags/Tags/Acf/AcfField.php'),
    $returned('elemacy-acf-gallery', 'src/Modules/DynamicTags/Tags/Acf/AcfGallery.php'),
    $returned('elemacy-acf-image', 'src/Modules/DynamicTags/Tags/Acf/AcfImage.php'),
    $returned('elemacy-acf-number', 'src/Modules/DynamicTags/Tags/Acf/AcfNumber.php'),
    $returned('elemacy-acf-url', 'src/Modules/DynamicTags/Tags/Acf/AcfUrl.php'),
    $returned('elemacy-archive-description', 'src/Modules/DynamicTags/Tags/Archive/ArchiveDescription.php'),
    $returned('elemacy-archive-title', 'src/Modules/DynamicTags/Tags/Archive/ArchiveTitle.php'),
    $returned('elemacy-archive-url', 'src/Modules/DynamicTags/Tags/Archive/ArchiveUrl.php'),
    $returned('elemacy-author-info', 'src/Modules/DynamicTags/Tags/Author/AuthorInfo.php'),
    $returned('elemacy-author-name', 'src/Modules/DynamicTags/Tags/Author/AuthorName.php'),
    $returned('elemacy-author-profile-picture', 'src/Modules/DynamicTags/Tags/Author/AuthorProfilePicture.php'),
    $returned('elemacy-author-url', 'src/Modules/DynamicTags/Tags/Author/AuthorUrl.php'),
    $returned('elemacy-comments-number', 'src/Modules/DynamicTags/Tags/Base/CommentsNumber.php'),
    $returned('elemacy-page-title', 'src/Modules/DynamicTags/Tags/Base/PageTitle.php'),
    $returned('elemacy-post-content', 'src/Modules/DynamicTags/Tags/Base/PostContent.php'),
    $returned('elemacy-post-custom-field', 'src/Modules/DynamicTags/Tags/Base/PostCustomField.php'),
    $returned('elemacy-post-date', 'src/Modules/DynamicTags/Tags/Base/PostDate.php'),
    $returned('elemacy-post-excerpt', 'src/Modules/DynamicTags/Tags/Base/PostExcerpt.php'),
    $returned('elemacy-post-featured-image', 'src/Modules/DynamicTags/Tags/Base/PostFeaturedImage.php'),
    $returned('elemacy-post-terms', 'src/Modules/DynamicTags/Tags/Base/PostTerms.php'),
    $returned('elemacy-post-title', 'src/Modules/DynamicTags/Tags/Base/PostTitle.php'),
    $returned('elemacy-post-url', 'src/Modules/DynamicTags/Tags/Base/PostUrl.php'),
    $returned('elemacy-site-logo', 'src/Modules/DynamicTags/Tags/Base/SiteLogo.php'),
    $returned('elemacy-site-tagline', 'src/Modules/DynamicTags/Tags/Base/SiteTagline.php'),
    $returned('elemacy-site-title', 'src/Modules/DynamicTags/Tags/Base/SiteTitle.php'),
    $returned('elemacy-site-url', 'src/Modules/DynamicTags/Tags/Base/SiteUrl.php'),
    $returned('elemacy-term-count', 'src/Modules/DynamicTags/Tags/Taxonomy/TermCount.php'),
    $returned('elemacy-term-custom-field', 'src/Modules/DynamicTags/Tags/Taxonomy/TermCustomField.php'),
    $returned('elemacy-term-description', 'src/Modules/DynamicTags/Tags/Taxonomy/TermDescription.php'),
    $returned('elemacy-term-name', 'src/Modules/DynamicTags/Tags/Taxonomy/TermName.php'),
    $returned('elemacy-term-url', 'src/Modules/DynamicTags/Tags/Taxonomy/TermUrl.php'),
    $returned('elemacy-user-avatar', 'src/Modules/DynamicTags/Tags/User/UserAvatar.php'),
    $returned('elemacy-user-description', 'src/Modules/DynamicTags/Tags/User/UserDescription.php'),
    $returned('elemacy-user-email', 'src/Modules/DynamicTags/Tags/User/UserEmail.php'),
    $returned('elemacy-user-login', 'src/Modules/DynamicTags/Tags/User/UserLogin.php'),
    $returned('elemacy-user-name', 'src/Modules/DynamicTags/Tags/User/UserName.php'),
    $returned('elemacy-user-post-count', 'src/Modules/DynamicTags/Tags/User/UserPostCount.php'),
    $returned('elemacy-user-url', 'src/Modules/DynamicTags/Tags/User/UserUrl.php'),
    $returned('elemacy-contact-url', 'src/Modules/DynamicTags/Tags/Utility/ContactUrl.php'),
    $returned('elemacy-current-date-time', 'src/Modules/DynamicTags/Tags/Utility/CurrentDateTime.php'),
    $returned('elemacy-request-parameter', 'src/Modules/DynamicTags/Tags/Utility/RequestParameter.php'),
    $returned('elemacy-shortcode', 'src/Modules/DynamicTags/Tags/Utility/Shortcode.php'),
    $returned('elemacy-product-add-to-cart-url', 'src/Modules/DynamicTags/Tags/WooCommerce/ProductAddToCartUrl.php'),
    $returned('elemacy-product-gallery', 'src/Modules/DynamicTags/Tags/WooCommerce/ProductGallery.php'),
    $returned('elemacy-product-price', 'src/Modules/DynamicTags/Tags/WooCommerce/ProductPrice.php'),
    $returned('elemacy-product-rating', 'src/Modules/DynamicTags/Tags/WooCommerce/ProductRating.php'),
    $returned('elemacy-product-short-description', 'src/Modules/DynamicTags/Tags/WooCommerce/ProductShortDescription.php'),
    $returned('elemacy-product-sku', 'src/Modules/DynamicTags/Tags/WooCommerce/ProductSku.php'),
    $returned('elemacy-product-stock', 'src/Modules/DynamicTags/Tags/WooCommerce/ProductStock.php'),

    // Popup trigger and rule type ids (the `type` of every entry in
    // _elemacy_popup_triggers / _elemacy_popup_rules). Free declares the working
    // ones and the placeholders Pro replaces under the same id.
    $returned('page_load', 'src/Modules/Popups/Triggers/PageLoad.php'),
    $returned('click', 'src/Modules/Popups/Triggers/Click.php'),
    $returned('scroll', 'src/Modules/Popups/Triggers/Placeholders/Scroll.php'),
    $returned('exit_intent', 'src/Modules/Popups/Triggers/Placeholders/ExitIntent.php'),
    $returned('inactivity', 'src/Modules/Popups/Triggers/Placeholders/Inactivity.php'),
    $returned('scroll_to_element', 'src/Modules/Popups/Triggers/Placeholders/ScrollToElement.php'),
    $returned('on_popup_close', 'src/Modules/Popups/Triggers/Placeholders/OnPopupClose.php'),
    $returned('frequency_cap', 'src/Modules/Popups/Rules/FrequencyCap.php'),
    $returned('logged_in', 'src/Modules/Popups/Rules/LoggedInUsers.php'),
    $returned('once_per', 'src/Modules/Popups/Rules/Placeholders/OncePer.php'),
    $returned('devices', 'src/Modules/Popups/Rules/Placeholders/Devices.php'),
    $returned('schedule', 'src/Modules/Popups/Rules/Placeholders/Schedule.php'),
    $returned('page_views', 'src/Modules/Popups/Rules/Placeholders/PageViews.php'),
    $returned('sessions', 'src/Modules/Popups/Rules/Placeholders/Sessions.php'),
    $returned('referrer', 'src/Modules/Popups/Rules/Placeholders/Referrer.php'),
    $returned('browser', 'src/Modules/Popups/Rules/Placeholders/Browser.php'),
    $returned('roles', 'src/Modules/Popups/Rules/Placeholders/Roles.php'),

    // Their parameter keys (the keys of `params` in the same entries).
    $param('delay', 'src/Modules/Popups/Triggers/PageLoad.php'),
    $param('selector', 'src/Modules/Popups/Triggers/Click.php'),
    $param('percentage', 'src/Modules/Popups/Triggers/Placeholders/Scroll.php'),
    $param('delay', 'src/Modules/Popups/Triggers/Placeholders/Inactivity.php'),
    $param('selector', 'src/Modules/Popups/Triggers/Placeholders/ScrollToElement.php'),
    $param('popup_id', 'src/Modules/Popups/Triggers/Placeholders/OnPopupClose.php'),
    $param('max', 'src/Modules/Popups/Rules/FrequencyCap.php'),
    $param('period', 'src/Modules/Popups/Rules/Placeholders/OncePer.php'),
    $param('allow', 'src/Modules/Popups/Rules/Placeholders/Devices.php'),
    $param('start', 'src/Modules/Popups/Rules/Placeholders/Schedule.php'),
    $param('end', 'src/Modules/Popups/Rules/Placeholders/Schedule.php'),
    $param('count', 'src/Modules/Popups/Rules/Placeholders/PageViews.php'),
    $param('count', 'src/Modules/Popups/Rules/Placeholders/Sessions.php'),
    $param('url', 'src/Modules/Popups/Rules/Placeholders/Referrer.php'),
    $param('browsers', 'src/Modules/Popups/Rules/Placeholders/Browser.php'),
    $param('roles', 'src/Modules/Popups/Rules/Placeholders/Roles.php'),

    // Popup document settings (Elementor stores these in the popup's page
    // settings, without the defaults of controls an author never touched).
    $display_key('elemacy_position', 'POSITION'),
    $display_key('elemacy_sticky', 'STICKY'),
    $display_key('elemacy_width', 'WIDTH'),
    $display_key('elemacy_z_index', 'Z_INDEX'),
    $display_key('elemacy_offset_x', 'OFFSET_X'),
    $display_key('elemacy_offset_y', 'OFFSET_Y'),
    $display_key('elemacy_screen_gap', 'SCREEN_GAP'),
    $display_key('elemacy_content_overflow', 'CONTENT_OVERFLOW'),
    $display_key('elemacy_overlay_color', 'OVERLAY_COLOR'),
    $display_key('elemacy_overlay_opacity', 'OVERLAY_OPACITY'),
    $display_key('elemacy_overlay_blur', 'OVERLAY_BLUR'),
    $display_key('elemacy_animation_in', 'ANIMATION_IN'),
    $display_key('elemacy_animation_out', 'ANIMATION_OUT'),
    $display_key('elemacy_close_button', 'CLOSE_BUTTON'),
    $display_key('elemacy_auto_close', 'AUTO_CLOSE'),
    $display_key('elemacy_close_on_overlay', 'CLOSE_ON_OVERLAY'),
    $display_key('elemacy_close_on_esc', 'CLOSE_ON_ESC'),
    $display_key('elemacy_prevent_scroll', 'PREVENT_SCROLL'),
    // Close button style controls, declared by name in PopupDocument.
    ['id' => 'elemacy_close_size', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_font', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_offset', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_radius', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_border', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_box_shadow', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_color', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_bg', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_color_hover', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_bg_hover', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_border_color_hover', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_color_active', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_bg_active', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],
    ['id' => 'elemacy_close_border_color_active', 'file' => 'src/Modules/Popups/Documents/PopupDocument.php'],

    // Option values of those settings.
    $option('center'), $option('top'), $option('bottom'), $option('top-left'), $option('top-right'),
    $option('bottom-left'), $option('bottom-right'), $option('custom'),
    $option('none'), $option('fade'), $option('slide-down'), $option('slide-up'),

    // Browser storage keys the popup runtime writes in visitors' browsers,
    // as templates: `{blog}` is the site id, `{id}` the popup id. Pro's
    // visit-count keys (the prefix, then pageviews, sessions and
    // session_counted) are pinned by Pro's own tests/php/run.php.
    ['id' => 'elemacy_{blog}_', 'file' => 'src/Modules/Popups/Support/StorageKeys.php'],
    ['id' => 'elemacy_{blog}_popup_{id}', 'file' => 'src/Modules/Popups/Support/StorageKeys.php'],

    // Form Builder. Built-in field type keys (`type` of each saved form_fields
    // row) and submit action keys (submit_actions), the form source key
    // posted by every rendered form, and the limiter's option-row prefix.
    $returned('text', 'src/Modules/FormBuilder/Fields/Text.php'),
    $returned('email', 'src/Modules/FormBuilder/Fields/Email.php'),
    $returned('textarea', 'src/Modules/FormBuilder/Fields/Textarea.php'),
    $returned('url', 'src/Modules/FormBuilder/Fields/Url.php'),
    $returned('tel', 'src/Modules/FormBuilder/Fields/Tel.php'),
    $returned('number', 'src/Modules/FormBuilder/Fields/Number.php'),
    $returned('date', 'src/Modules/FormBuilder/Fields/Date.php'),
    $returned('time', 'src/Modules/FormBuilder/Fields/Time.php'),
    $returned('select', 'src/Modules/FormBuilder/Fields/Select.php'),
    $returned('radio', 'src/Modules/FormBuilder/Fields/Radio.php'),
    $returned('checkbox', 'src/Modules/FormBuilder/Fields/Checkbox.php'),
    $returned('acceptance', 'src/Modules/FormBuilder/Fields/Acceptance.php'),
    $returned('hidden', 'src/Modules/FormBuilder/Fields/Hidden.php'),
    $returned('html', 'src/Modules/FormBuilder/Fields/Html.php'),
    $returned('email', 'src/Modules/FormBuilder/Actions/EmailAction.php'),
    ['id' => 'elementor', 'file' => 'src/Modules/FormBuilder/Elementor/ElementorFormDefinitions.php', 'declaration' => "/const\\s+SOURCE\\s*=\\s*'elementor'/"],
    ['id' => 'elemacy_form_limit_', 'file' => 'src/Modules/FormBuilder/Services/SubmissionRateLimiter.php'],

    // Form widget control IDs (saved widget settings and form_fields rows).
    $form_control('form_fields'), $form_control('type'), $form_control('label'), $form_control('custom_id'), $form_control('width'),
    $form_control('labels_display'), $form_control('button_text'), $form_control('button_align'), $form_control('button_width'),
    $form_control('submit_actions'),
    $form_control('column_gap'), $form_control('row_gap'), $form_control('label_spacing'), $form_control('label_color'),
    $form_control('label_typography'), $form_control('field_text_color'), $form_control('field_placeholder_color'),
    $form_control('field_typography'), $form_control('field_bg_color'), $form_control('field_border'),
    $form_control('field_border_radius'), $form_control('field_padding'), $form_control('button_typography'),
    $form_control('button_text_color'), $form_control('button_background_color'), $form_control('button_border'),
    $form_control('button_text_color_hover'), $form_control('button_background_color_hover'),
    $form_control('button_border_color_hover'), $form_control('button_border_radius'), $form_control('button_box_shadow'),
    $form_control('button_padding'), $form_control('message_spacing'), $form_control('message_typography'),
    $form_control('message_border_type'), $form_control('message_border_width'), $form_control('message_border_radius'),
    $form_control('message_padding'), $form_control('success_message_color'), $form_control('success_message_background_color'),
    $form_control('success_message_border_color'), $form_control('error_message_color'),
    $form_control('error_message_background_color'), $form_control('error_message_border_color'),
    // Field-type and action settings, saved under these keys by the widget.
    ['id' => 'placeholder', 'file' => 'src/Modules/FormBuilder/Settings/Setting.php', 'declaration' => "/'placeholder'\\s*=>\\s*self::TEXT/"],
    ['id' => 'required', 'file' => 'src/Modules/FormBuilder/Settings/Setting.php', 'declaration' => "/'required'\\s*=>\\s*self::SWITCHER/"],
    ['id' => 'options', 'file' => 'src/Modules/FormBuilder/Settings/Setting.php', 'declaration' => "/'options'\\s*=>\\s*self::TEXTAREA/"],
    ['id' => 'field_value', 'file' => 'src/Modules/FormBuilder/Settings/Setting.php', 'declaration' => "/'field_value'\\s*=>\\s*self::TEXT/"],
    $form_setting('field_min', 'src/Modules/FormBuilder/Fields/Number.php'),
    $form_setting('field_max', 'src/Modules/FormBuilder/Fields/Number.php'),
    $form_setting('field_step', 'src/Modules/FormBuilder/Fields/Number.php'),
    $form_setting('min_date', 'src/Modules/FormBuilder/Fields/Date.php'),
    $form_setting('max_date', 'src/Modules/FormBuilder/Fields/Date.php'),
    $form_setting('acceptance_text', 'src/Modules/FormBuilder/Fields/Acceptance.php'),
    $form_setting('checked_by_default', 'src/Modules/FormBuilder/Fields/Acceptance.php'),
    $form_setting('field_html', 'src/Modules/FormBuilder/Fields/Html.php'),
    $form_setting('email_to', 'src/Modules/FormBuilder/Actions/EmailAction.php'),
    $form_setting('email_subject', 'src/Modules/FormBuilder/Actions/EmailAction.php'),
    $form_setting('email_content', 'src/Modules/FormBuilder/Actions/EmailAction.php'),
    $form_setting('email_from_name', 'src/Modules/FormBuilder/Actions/EmailAction.php'),
    $form_setting('email_from', 'src/Modules/FormBuilder/Actions/EmailAction.php'),
    $form_setting('email_reply_to', 'src/Modules/FormBuilder/Actions/EmailAction.php'),
    // The value an enabled switcher setting saves.
    ['id' => 'yes', 'file' => 'src/Modules/FormBuilder/Settings/Setting.php', 'declaration' => "/const\\s+ON\\s*=\\s*'yes'/"],

    // Form widget defaults snapshot (see $form_default). The repeater `type`
    // and submit_actions also declare save_default, so saved forms keep them.
    $form_default('type', "'text'"),
    $form_default('label', "esc_html__('Label', 'elemacy')"),
    $form_default('width', "'100'"),
    $form_default('labels_display', "'yes'"),
    $form_default('button_text', "esc_html__('Send', 'elemacy')"),
    $form_default('button_align', "'stretch'"),
    $form_default('button_width', "'100'"),
    $form_default('submit_actions', "[ 'email', ]"),
    $form_default('column_gap', "[ 'unit' => 'px', 'size' => 10, ]"),
    $form_default('row_gap', "[ 'unit' => 'px', 'size' => 10, ]"),
    $form_default('message_spacing', "[ 'unit' => 'px', 'size' => 0, ]"),
    $form_default('message_border_radius', "[ 'top' => '2', 'right' => '2', 'bottom' => '2', 'left' => '2', 'unit' => 'px', ]"),
    $form_default('message_padding', "[ 'top' => '15', 'right' => '15', 'bottom' => '15', 'left' => '15', 'unit' => 'px', ]"),
    $form_default('success_message_color', "'#155724'"),
    $form_default('success_message_background_color', "'#d4edda'"),
    $form_default('success_message_border_color', "'#c3e6cb'"),
    $form_default('error_message_color', "'#721c24'"),
    $form_default('error_message_background_color', "'#f8d7da'"),
    $form_default('error_message_border_color', "'#f5c6cb'"),
    // A new form's default fields and their readable IDs.
    ['id' => 'name', 'file' => $form_widget, 'declaration' => "/'type'\\s*=>\\s*'text',\\s*'label'\\s*=>\\s*esc_html__\\('Name', 'elemacy'\\),[^\\]]*'custom_id'\\s*=>\\s*'name'/"],
    ['id' => 'email', 'file' => $form_widget, 'declaration' => "/'type'\\s*=>\\s*'email',\\s*'label'\\s*=>\\s*esc_html__\\('Email', 'elemacy'\\),[^\\]]*'custom_id'\\s*=>\\s*'email'/"],
    ['id' => 'message', 'file' => $form_widget, 'declaration' => "/'type'\\s*=>\\s*'textarea',\\s*'label'\\s*=>\\s*esc_html__\\('Message', 'elemacy'\\),[^\\]]*'custom_id'\\s*=>\\s*'message'/"],

    // Controls Elemacy adds to Elementor's own elements and page settings,
    // saved in every element's and document's settings. Every registered
    // setting name and default is permanent (docs/CONTRACTS.md § Permanent
    // identifiers); tests/integration/registered-settings.php pins them all.
    ['id' => 'elemacy_custom_css', 'file' => 'src/Modules/CustomCss/Services/CustomCssManager.php', 'declaration' => "/add_control\\(\\s*'elemacy_custom_css'/"],

    // Stored post type, meta and option keys.
    ['id' => 'elemacy_library', 'file' => 'src/TemplateLibrary/LibraryPostType.php'],
    ['id' => '_elemacy_template_type', 'file' => 'src/TemplateLibrary/Constants/MetaKeys.php'],
    ['id' => '_elemacy_conditions', 'file' => 'src/Conditions/ConditionRepository.php'],
    ['id' => '_elemacy_popup_triggers', 'file' => 'src/Modules/Popups/Constants/MetaKeys.php'],
    ['id' => '_elemacy_popup_rules', 'file' => 'src/Modules/Popups/Constants/MetaKeys.php'],
    ['id' => 'elemacy_active_modules', 'file' => 'src/Core/Constants/OptionKeys.php'],
    ['id' => 'elemacy_db_version', 'file' => 'src/Core/Constants/OptionKeys.php'],
    ['id' => 'elemacy_schema_version', 'file' => 'src/Core/Constants/OptionKeys.php'],
    ['id' => 'elemacy_library_index', 'file' => 'src/TemplateLibrary/ResolverCache.php'],
    // Stored as Utils::with_prefix('widgets'), i.e. elemacy_widgets.
    ['id' => 'elemacy_widgets', 'file' => 'src/Widgets/Services/WidgetSettings.php', 'declaration' => "/with_prefix\\('widgets'\\)/"],
];
