# KOReader WordPress Sync

This KOReader plugin uploads highlights and notes from the currently open book to WordPress. Using JSON to upload to your wordpress installation and formats them for publication. USE a Shortcode to publish them.

## WordPress setup

1. Activate the WordPress plugin containing `main-page.php`.
2. Open **Your Highlights → Manage Options → Import from Koreader** to see the REST API URL.
3. In your WordPress user profile, create an Application Password for the account KOReader will use. That account needs permission to edit posts. Use HTTPS.
4. NOTE: your wordpress MUST ALLOW RESTAPI endpoints for this plugin to work. 

The API URL has the form `https://example.com/wp-json/koreader-sync/v1`. If WordPress is installed in a subdirectory, copy the exact URL shown on the settings page.

Uploads are matched by the book checksum when present, otherwise by title and author. A repeated upload replaces that book's stored snapshot rather than appending duplicate entries.

## KOReader setup

Copy the `koreader-wordpress-sync.koplugin` folder into KOReader's `plugins` directory and restart KOReader. Open **Tools → WordPress highlights sync → Configure WordPress connection**, then enter the API URL, WordPress username, and Application Password.

- **Upload highlights from current book** creates or updates one WordPress highlight post for the open book.


The downloaded JSON archive does not modify KOReader's local annotation database. The WordPress API requires WordPress REST API authentication and only exposes books created by the authenticated user.

## DONATIONS! Support My Work! 

I need to eat. And drink coffee. Donate money, and see more work! it's pretty simple. Money keeps me going. SO feel free to donate money toward a pizza or two below! Many Thanks!

Become A Patreon!

<a href="https://www.patreon.com/6129476/join"><img width="343" height="129" alt="patreon" src="https://github.com/user-attachments/assets/8b72a1be-9e4a-4dfb-980b-9cff3b8c5fdf" /></a>



-------------------------------------------------------------------------------------

VIA BITCOIN: 
<div style="text-align: center;"><img width="323" height="322" alt="donations - bitcoin" src="https://github.com/user-attachments/assets/f8965435-47ec-4ada-ab7d-eadb2f92a673" />
<p>Address: bc1qglfxc0u776knyp9dqgxyamuxujvz8k7ykdlwts</p></div>

-------------------------------------------------------------------------------------

VIA ETHEREUM:
<div style="text-align: center;"><img width="329" height="322" alt="donations - ethereum" src="https://github.com/user-attachments/assets/87a95cae-9eef-4679-a1f1-cef171f2baf8" />
<p>Address: 0xB0F3A7828b8eC957F34E6275a4212578700De3D3 </p></div>

-------------------------------------------------------------------------------------

VIA Banking Channels (Pakistan)

<div style="text-align: center;"><img width="350" height="425" alt="donations - PKIBAN NAYPAY" src="https://github.com/user-attachments/assets/c1dd8e30-214b-4c77-b434-daf360820391" />
<p>BANK IBAN : PK33NAYA1234503212008025</p></div>








