=== atshift Feed Builder ===
Contributors: atshift
Tags: rss, json feed, custom fields, structured data, ai
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build safe, purpose-specific RSS and JSON feeds for WordPress sites that rely on custom fields beyond what standard feeds can provide.

== Description ==

Refine existing WordPress RSS URLs without changing their public addresses, or create purpose-specific RSS 2.0 and JSON Feed 1.1 endpoints. Filter entries by post type, author, public taxonomy, and custom-field conditions, then map only approved WordPress values, fixed values, or fields supplied by supported plugins such as atshift Fields and User Profile Fields.

Key features include:

* Multiple feed configurations.
* Separate creation flows for replacing a WordPress standard RSS feed or adding a custom RSS 2.0 or JSON Feed 1.1 feed.
* Public post type selection.
* Author, public taxonomy term, and allow-listed custom field filters.
* Format-specific mapping of standard output fields.
* WordPress, fixed text, atshift Fields, post-author UPF, explicitly selected post_meta, and optional Pods API value sources.
* Optional field-name integrations for ACF / Secure Custom Fields, Meta Box, and Carbon Fields.
* A public source-adapter API for additional plugin integrations.
* Independent publisher, article-author, primary-source, and reviewer mappings.
* Main image fallback mapping when the primary image source is empty.
* A reader-first preview of the first real item in the current feed order, with matching XML or JSON source in a secondary tab.
* Optional MCP access for configuring and previewing feeds and creating new drafts.
* Personal-information warnings and hard exclusion of authentication and permission data.
* Stable item IDs, ETag, Last-Modified, and response caching.
* Existing WordPress feed URLs remain unchanged when their RSS output is replaced.
* Per-feed controls for replacing or disabling standard feeds and advertising custom feeds in the document head.

atshift Fields and atshift User Profile Fields are optional integrations. atshift Feed Builder remains independently usable for standard WordPress post data.

GitHub and WordPress.org release packages include bundled translations for 15 locales: English (US), Japanese, Spanish (Spain), German, French, Portuguese (Brazil), Italian, Russian, Dutch, Chinese (Simplified), Polish, Turkish, Indonesian, Chinese (Traditional, Taiwan), and Korean.

= Developer integration =

Plugins can add selectable mapping sources with the `atshift_feed_builder_source_adapters` filter. Register the filter on `plugins_loaded` before priority 20 and provide an object that implements `Atshift_Feed_Builder_Source_Adapter`.

    add_action(
        'plugins_loaded',
        static function () {
            if ( ! interface_exists( 'Atshift_Feed_Builder_Source_Adapter' ) ) {
                return;
            }

            add_filter(
                'atshift_feed_builder_source_adapters',
                static function ( $adapters ) {
                    $adapters['example'] = new class implements Atshift_Feed_Builder_Source_Adapter {
                        public function get_id() {
                            return 'example';
                        }

                        public function get_label() {
                            return 'Example fields';
                        }

                        public function is_available() {
                            return true;
                        }

                        public function get_fields() {
                            return array(
                                'rating' => array(
                                    'id'        => 'rating',
                                    'label'     => 'Rating',
                                    'type'      => 'number',
                                    'sensitive' => false,
                                ),
                            );
                        }

                        public function get_values( $post, $field_ids ) {
                            $values = array();
                            if ( in_array( 'rating', $field_ids, true ) ) {
                                $values['rating'] = get_post_meta( $post->ID, '_example_rating', true );
                            }
                            return $values;
                        }
                    };
                    return $adapters;
                }
            );
        },
        10
    );

Field definitions may use `string`, `url`, `image`, `html`, `number`, `boolean`, `datetime`, or `list`. Set `sensitive` to `true` to display a personal-information warning in the editor. For integrations where administrators enter a field key manually, implement `Atshift_Feed_Builder_Manual_Source_Adapter` as well.

Adapters must expose only values intended for public feeds and must validate manually entered keys. Authentication, session, token, capability, password, and other protected values must never be returned.

See the [adapter contract](https://github.com/at-shift/atshift-feed-builder/blob/main/includes/interface-atshift-feed-builder-source-adapter.php) and [bundled adapter examples](https://github.com/at-shift/atshift-feed-builder/tree/main/includes/adapters) for the complete API.

= MCP configuration =

MCP support is available in Feed Builder 1.1.0. On WordPress 6.9 or later, activate the [WordPress MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) and open **atshift Feed Builder > MCP access**. Choose read and preview access or allow creation of feed drafts. Access is disabled by default and requires an authenticated account with the `manage_atshift_feeds` capability.

MCP clients can discover RSS and JSON Feed schemas, find filter options, read saved configurations, preview the first matching item, and save a new draft. Open the returned edit link to review and publish it in WordPress. Value sources use Feed Builder's existing adapters, including atshift Fields, User Profile Fields, ACF, and Pods.

== Links ==

* Official website: [plugins.at-shift.net/en/feed-builder](https://plugins.at-shift.net/en/feed-builder/)

== Privacy ==

atshift Feed Builder does not send site data to the plugin author or any external service. It does not include analytics, telemetry, advertising, or remote executable code.

Feeds created with this plugin are public URLs. Only explicitly mapped values are output, and protected authentication, session, token, and capability keys are blocked. Site administrators are responsible for reviewing mappings before publication, especially fields that may contain personal information.

Anonymous feed responses use a shared cache. Requests made while logged in bypass that cache and use private, no-store response headers, preventing personalized integration output from being reused for another visitor.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate the plugin from the Plugins screen.
3. Open atshift Feed Builder > Add New Feed in the WordPress administration menu.
4. Choose whether to replace a WordPress standard RSS feed or add a custom RSS 2.0 or JSON Feed 1.1 feed.
5. Select the posts, pages, or public custom post types to include.
6. Map the output fields, then save the feed.
7. Review the first-item preview and the XML or JSON source before sharing the feed URL.

atshift Fields and atshift User Profile Fields are optional. When they are active, their field definitions and saved values become available as mapping sources.

== Screenshots ==

1. Choose whether to replace a WordPress standard RSS feed or create a custom RSS 2.0 or JSON Feed 1.1 feed.
2. Select WordPress values, atshift Fields, supported custom-field integrations, fixed values, or no output for each feed field.
3. Configure the source, delivery settings, and RSS 2.0 output mappings in one feed editor.
4. Configure JSON Feed 1.1 metadata and item mappings with format-specific field names.

== Related Projects ==

* [atshift User Profile Fields](https://wordpress.org/plugins/atshift-user-profile-fields/) - create and manage structured custom fields for WordPress users.
* [atshift Fields](https://wordpress.org/plugins/atshift-fields-maintenance-for-custom-field-suite/) - arrange custom fields for posts and public custom post types. Fields 3.1.0 and later support [optional MCP editing for permitted fields and repeatable groups](https://plugins.at-shift.net/en/fields/ai/).
* [atshift Freeform Login](https://wordpress.org/plugins/atshift-freeform-login/) - add passkey login, customize the WordPress login screen, and place login controls with shortcodes.
* [atshift Members](https://wordpress.org/plugins/atshift-members/) - manage registration, member accounts, and protected content.
* [KOTOTSUGI](https://wordpress.org/plugins/kototsugi/) - turn Markdown drafts into editable WordPress blocks and provide a focused Quick Post workflow.

== Changelog ==

= 1.1.0 =

* Added optional MCP configuration and previews for RSS and JSON Feed, with existing feed configuration lookup, filtering, and mapping through supported source adapters.
* Added permission controls for read and preview access and for creating new feed drafts. Publish drafts from the WordPress editor.
* Added links to MCP settings and related atshift plugins on the feed list, with translations for all 15 bundled locales.
* Preserved public feed delivery when an unpublished draft uses the same slug.

= 1.0.3 =

* Confirmed compatibility with WordPress 7.2 and PHP 8.6.
* Preserve the requested post while rendering feed content so membership and access-control filters evaluate the correct item.

= 1.0.2 =

* Fixed emoji and other character references appearing as encoded text in feed titles, summaries, content, and previews.
* Added a feed-title source that combines selected post type names with the site name.
* Refined the plugin description and added KOTOTSUGI to related projects.

= 1.0.1 =

* Prevented logged-in feed responses from using shared cached output and added private no-store cache headers.
* Added generation-based cache keys and scoped invalidation for safer feed refreshes.
* Included bundled translation catalogs in both GitHub and WordPress.org packages.

= 1.0 =

* Added the same bundled translations for 15 locales to GitHub and WordPress.org release packages.
* Standardized plugin and translation package version metadata at 1.0.

= 0.3.4 =

* Honor UPF field-level publication checks when resolving post-author profile values.
* Refresh feed caches after atshift Fields reports updated values.
* Reviewed standalone operation and integrations between atshift projects with Codex Security Check, fixing potential defects and security issues and applying additional hardening.
* Made other minor fixes.

= 0.3.3 =

* Changed custom feed URLs to `/feeds/{feed-slug}/{format}/` so public URLs no longer include a plugin-name prefix.
* Added permanent redirects from legacy `/atshift-feed/` URLs to preserve existing subscriptions and integrations.

= 0.3.2 =

* Fixed translation domains for the Plugins screen links.

= 0.3.1 =

* Added settings and standardized metadata links to the Plugins screen.

= 0.3.0 =

* Initial stable release of the RSS 2.0 and JSON Feed 1.1 builder.
* Added WordPress standard feed replacement for posts, public custom post type archives, and public taxonomy term feeds while preserving their URLs.
* Added explicit controls for custom feed discovery and disabling selected standard feeds.
* Added allow-listed mappings for WordPress, atshift Fields, UPF, post meta, and supported custom field plugins.

= 0.1.0 =

* Initial development release.
