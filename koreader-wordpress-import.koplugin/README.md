# KOReader WordPress Import

This plugin uploads highlights from the currently open KOReader book to the WordPress endpoint implemented in `koreader-rest-api.php`.

## Setup

1. In WordPress, open **Your Highlights → Manage Options → Import from Koreader** and copy the REST API endpoint URL.
2. Create an Application Password for a WordPress user that can edit posts.
3. Copy the `koreader-wordpress-import.koplugin` folder into KOReader's `plugins` directory and restart KOReader.
4. In KOReader, open **Tools → Send highlights to WordPress → Configure WordPress connection** and enter the endpoint URL.
5. Open a book with highlights and choose **Upload highlights from current book**.

Create `koreader_wordpress_import_credentials.json` in KOReader's settings directory (the plugin's **Show credentials file location** menu item displays the exact path):

```json
{
  "username": "your-wordpress-username",
  "application_password": "xxxx xxxx xxxx xxxx xxxx xxxx"
}
```

The plugin reads this file at upload time, so credential changes take effect without restarting KOReader. Keep the file private; it contains the WordPress Application Password. The plugin sends a standard KOReader JSON export using an HTTPS `POST` request with HTTP Basic authentication. Revoke the Application Password from WordPress if the device or credentials file are lost.
