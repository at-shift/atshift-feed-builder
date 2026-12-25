<div align="center">
  <img src="assets/plugin-icons/atshift-feed-builder-icon-512.png" width="160" height="160" alt="atshift Feed Builder">
  <h1>atshift Feed Builder</h1>
  <p><strong>Build reliable WordPress feeds for people, services, and AI.</strong></p>
  <p>
    <a href="https://plugins.at-shift.net/en/feed-builder/">Official Website</a>
    &middot;
    <a href="https://github.com/at-shift/atshift-feed-builder/releases">Releases</a>
    &middot;
    <a href="https://github.com/at-shift/atshift-feed-builder/issues">Issues</a>
  </p>
</div>

atshift Feed Builder solves a common problem on WordPress sites that rely heavily on custom fields: standard feeds cannot always include the information readers and external services need. It creates safe, purpose-specific RSS 2.0 and JSON Feed 1.1 feeds, works as a standalone plugin, and can discover field definitions from supported custom field plugins when they are active.

Review every mapping on a staging site before publishing a new feed in production.

## Features

- Create multiple RSS 2.0 and JSON Feed 1.1 configurations
- Customize WordPress standard RSS feeds while preserving their existing URLs
- Create separate feeds with purpose-specific URLs
- Disable selected WordPress standard feeds and their discovery links
- Select posts, pages, and public custom post types
- Filter items by author, public taxonomy terms, and allow-listed custom fields
- Map feed fields to WordPress values, fixed values, atshift Fields, or post-author UPF values
- Read explicitly named fields from post meta, Pods, ACF / Secure Custom Fields, Meta Box, and Carbon Fields
- Map publisher, article author, primary source, and reviewer information independently
- Define a fallback source for the main image
- Preview the first real feed item before saving
- Inspect and copy the generated XML or JSON
- Use an authenticated MCP client to configure and preview feeds and save new drafts
- Publish ETag and Last-Modified headers with generation-checked anonymous feed caches

## Requirements

- WordPress 6.4 or later
- PHP 7.4 or later

atshift Fields, atshift User Profile Fields, and supported third-party field plugins are optional.

## Translations

GitHub and WordPress.org release packages include bundled PO and MO catalogs for English (US), Japanese, Spanish (Spain), German, French, Portuguese (Brazil), Italian, Russian, Dutch, Chinese (Simplified), Polish, Turkish, Indonesian, Chinese (Traditional, Taiwan), and Korean.

## Installation

1. Download the latest ZIP from [GitHub Releases](https://github.com/at-shift/atshift-feed-builder/releases).
2. In WordPress, open **Plugins > Add Plugin > Upload Plugin**.
3. Upload the ZIP and activate **atshift Feed Builder**.
4. Open **atshift Feed Builder > Add New Feed**.

## Getting Started

Choose RSS 2.0 or JSON Feed 1.1 when creating a feed. A feed keeps that output format after it is created, so the editor can show only the fields and choices that belong to the selected standard.

For RSS, choose one publication method:

1. Customize the contents of a WordPress standard feed.
2. Create a custom feed at a separate URL.
3. Disable a selected WordPress standard feed.

Then choose the content types, optional delivery filters, item limit, ordering, and output mappings. The preview uses the first matching published item and does not require saving temporary changes.

## Feed URLs

Standard RSS customization keeps the WordPress URL for the selected destination. This includes the main posts feed, public custom post type archive feeds, and public taxonomy term feeds.

Custom feeds use a site-owned endpoint without a plugin-name prefix:

```text
/feeds/{feed-slug}/rss/
/feeds/{feed-slug}/json/
```

A custom feed can add an alternate feed link to the page `<head>` so browsers and external services can discover it.

## Value Sources

Every output field uses an explicit value source. Available sources depend on the field and active plugins.

- WordPress site, post, author, taxonomy, and media values
- Fixed values
- atshift Fields field definitions and values
- atshift User Profile Fields definitions and post-author values
- WordPress `post_meta` using an explicitly entered key
- Pods fields using an explicitly entered field name
- ACF / Secure Custom Fields, Meta Box, and Carbon Fields using their public APIs
- Additional adapters registered by another plugin

Fields and UPF values replace selected output fields. They are never appended to a public feed automatically.

## Privacy And Safety

Anonymous feed responses use a shared cache. Requests made while logged in bypass that cache and are returned with private, no-store response headers so personalized integration output cannot be reused for another visitor.

- Only explicitly selected fields are published
- Protected and security-related meta keys are blocked
- Password, authentication, session, token, and capability data cannot be selected
- Fields that may contain personal information are visibly marked
- Draft, private, scheduled, and password-protected posts are excluded
- Unknown third-party values require an explicitly entered public field name or key
- XML and JSON output is encoded for its target format
- Adapter failures and unexpected adapter values are discarded before output

Review every mapping before publishing a feed, especially when user profile fields may contain email addresses, phone numbers, addresses, or other personal information.

## Custom Source Adapters

Plugins can add value sources with the `atshift_feed_builder_source_adapters` filter. An adapter implements `Atshift_Feed_Builder_Source_Adapter` and declares only the public fields it intends to expose.

```php
add_filter(
	'atshift_feed_builder_source_adapters',
	function ( $adapters ) {
		$adapters['example'] = new Example_Feed_Source();
		return $adapters;
	}
);
```

Adapters that accept a manually entered field name can implement `Atshift_Feed_Builder_Manual_Source_Adapter`. They must validate the requested key with `is_allowed_key()` and must not expose protected or secret values.

Supported field types are `string`, `number`, `boolean`, `url`, `image`, `html`, and `list`.

## MCP Configuration

MCP support is available in Feed Builder 1.1.0 and requires WordPress 6.9 or later and the [WordPress MCP Adapter](https://wordpress.org/plugins/mcp-adapter/). In WordPress, open **atshift Feed Builder > MCP access** and enable read/preview or draft creation. Connect your client to `/wp-json/mcp/mcp-adapter-default-server` using the adapter's authenticated connection setup. The WordPress account must have the `manage_atshift_feeds` capability.

Use the adapter's discover, get-ability-info, and execute tools with these ability names:

| Ability | Action |
| --- | --- |
| `atshift-feed-builder/get-feed-schema` | Get RSS or JSON Feed fields, mapping sources, public post types, taxonomies, and RSS destinations. |
| `atshift-feed-builder/list-feeds` and `atshift-feed-builder/get-feed` | Read existing feeds and reuse their configuration as a starting point. |
| `atshift-feed-builder/search-filters` | Look up author and term IDs. |
| `atshift-feed-builder/preview-feed` | Preview one matching public item and inspect the generated XML or JSON. |
| `atshift-feed-builder/save-draft` | Create a new unpublished feed and get the edit link. Review and publish it in WordPress. |

For example, pass the following parameters to `preview-feed` or `save-draft`. Use source IDs returned by the schema, or enter `adapter-id:field-name` for a supported manual-key adapter. You can use a custom feed or standard RSS replacement as a starting point for a new draft. Review any rejected mappings in the WordPress editor.

```json
{
  "configuration": {
    "format": "json",
    "title": "News feed",
    "slug": "news",
    "settings": {
      "post_types": ["post"],
      "item_limit": 20
    },
    "mappings": {
      "feed_title": {"source": "site:post_type_and_name"},
      "item_summary": {"source": "postmeta:public_summary"}
    }
  }
}
```

Use `format: "rss"`, `publication_mode: "standard"`, and a `standard_target` returned by the schema to draft a replacement for a standard RSS feed. Supply a `term_id` alongside `configuration` when previewing a standard taxonomy feed. WordPress applies the replacement when you publish the draft.

Field plugins supply values through Feed Builder's source adapters. ACF, Pods, and other supported sources can be used in the feed without their own MCP integration. MCP access is disabled by default, and adapter fields marked as sensitive are excluded from MCP mapping.

## Related Projects

- [atshift Fields](https://wordpress.org/plugins/atshift-fields-maintenance-for-custom-field-suite/) structures fields for posts and custom post types. Fields 3.1.0 and later support [optional MCP editing for permitted fields and repeatable groups](https://plugins.at-shift.net/en/fields/ai/).
- [atshift User Profile Fields](https://wordpress.org/plugins/atshift-user-profile-fields/) creates and organizes WordPress user profile fields.
- [atshift Freeform Login](https://wordpress.org/plugins/atshift-freeform-login/) designs the WordPress login screen and provides a matching login form shortcode.
- [atshift Members](https://wordpress.org/plugins/atshift-members/) provides member registration, account management, and protected content.
- [KOTOTSUGI](https://wordpress.org/plugins/kototsugi/) turns Markdown drafts from AI and other writing tools into editable WordPress blocks and provides a focused Quick Post workflow.

## Reporting Issues

Please use [GitHub Issues](https://github.com/at-shift/atshift-feed-builder/issues) and include reproduction steps together with your WordPress, PHP, and plugin versions.

## License

GPL-2.0-or-later
