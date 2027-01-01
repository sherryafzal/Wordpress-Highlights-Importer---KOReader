=== KOReader Highlights Importer ===
Contributors: muhammadshaheryar
Tags: koreader, highlights, ebook, reader, importer
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.9.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Import JSON and HTML exports from KOReader as WordPress highlight posts.

== Description ==

KOReader Highlights Importer adds a custom post type for book highlights and provides:

* A manual JSON or HTML upload page.
* A REST API endpoint for authenticated imports.
* A `[koreader_highlights]` shortcode for displaying imported highlights.

For application-password authentication, the importing WordPress account needs the WordPress permission to edit posts.

== Installation ==

1. Upload the plugin and activate it.
2. Open "Highlights" in the WordPress admin menu.
3. Select "Manage Options" to configure imports.

== Usage ==

Display ten recent highlights with:

`[koreader_highlights]`

Set a limit with `[koreader_highlights limit="5"]`, or display one post by ID with `[koreader_highlights id="123"]`.

== REST API ==

Send a POST request to `/wp-json/koreader/v1/import` with a JSON body containing a KOReader export. Authenticate with a WordPress Application Password belonging to a user who can edit posts.

== Changelog ==

= 0.9.1 =
* Improved security and REST API validation.
* Added manual HTML import.
* Updated WordPress plugin compatibility.

= 0.9 =
* Initial release.
