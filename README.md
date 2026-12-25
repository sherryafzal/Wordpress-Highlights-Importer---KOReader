# KOReader WordPress Sync

This KOReader plugin uploads highlights and notes from the currently open book to WordPress. Using JSON to upload to your wordpress installation and formats them for publication. USE a Shortcode to publish them.

## WordPress setup

1. Activate the WordPress plugin containing `main-page.php`.
2. Open **Your Highlights → Manage Options → Import from Koreader** to see the REST API URL.
3. In your WordPress user profile, create an Application Password for the account KOReader will use. That account needs permission to edit posts. Use HTTPS.

The API URL has the form `https://example.com/wp-json/koreader-sync/v1`. If WordPress is installed in a subdirectory, copy the exact URL shown on the settings page.

## REST endpoints

- `POST /books` accepts one standard KOReader JSON export and creates or updates that book.
- `GET /books` lists the authenticated user's synced books.
- `GET /books/{id}` returns the stored KOReader JSON for a book.

Uploads are matched by the book checksum when present, otherwise by title and author. A repeated upload replaces that book's stored snapshot rather than appending duplicate entries.

## KOReader setup

Copy the `koreader-wordpress-sync.koplugin` folder into KOReader's `plugins` directory and restart KOReader. Open **Tools → WordPress highlights sync → Configure WordPress connection**, then enter the API URL, WordPress username, and Application Password.

- **Upload highlights from current book** creates or updates one WordPress highlight post for the open book.
- **Download highlights JSON archive** saves all of this WordPress user's synced books under `koreader/koreader-wordpress-sync/`.

The downloaded JSON archive does not modify KOReader's local annotation database. The WordPress API requires WordPress REST API authentication and only exposes books created by the authenticated user.
