# KOReader Highlights Importer

This WordPress plugin imports highlights and notes from KOReader exports and provides a companion KOReader plugin for uploading the current book.

## WordPress setup

1. Activate the WordPress plugin containing `main-page.php`.
2. Open **Highlights → Manage Options → Import from KOReader** to see the REST API URL.
3. In your WordPress user profile, create an Application Password for the account KOReader will use. That account needs permission to edit posts. Use HTTPS.

The API URL has the form `https://example.com/wp-json/koreader-sync/v1`. If WordPress is installed in a subdirectory, copy the exact URL shown on the settings page.

## REST endpoints

- `POST /import` accepts one or more KOReader JSON exports and creates or updates highlight posts.

Uploads are matched by the book checksum when present, otherwise by title and author. A repeated upload replaces that book's stored snapshot rather than appending duplicate entries.

## KOReader setup

Copy the `koreader-wordpress-sync.koplugin` folder into KOReader's `plugins` directory and restart KOReader. Open **Tools → WordPress highlights sync → Configure WordPress connection**, then enter the API URL, WordPress username, and Application Password.

- **Upload highlights from current book** creates or updates one WordPress highlight post for the open book.
- **Download highlights JSON archive** saves all of this WordPress user's synced books under `koreader/koreader-wordpress-sync/`.

The downloaded JSON archive does not modify KOReader's local annotation database. The WordPress API requires WordPress REST API authentication and only exposes books created by the authenticated user.
