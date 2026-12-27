# OneClick WP Hello

Lets visitors start a WhatsApp chat with one click. A free WordPress plugin with contact buttons, a floating button, several agents, opening hours, a share button and click counts.

[![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-blue?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![Tested up to](https://img.shields.io/badge/Tested%20up%20to-WP%207.2-blue?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPLv3-green.svg)](https://www.gnu.org/licenses/gpl-3.0.html)
[![Version](https://img.shields.io/badge/Version-1.1.0-orange)](https://wordpress.org/plugins/oneclick-whatsapp-hello/)
[![WordPress.org](https://img.shields.io/badge/WordPress.org-Download-blue?logo=wordpress)](https://wordpress.org/plugins/oneclick-whatsapp-hello/)

What it does, the questions people ask and the full changelog are in [readme.txt](readme.txt), which is also the text of the [plugin page](https://wordpress.org/plugins/oneclick-whatsapp-hello/).

## Install

From WordPress.org: go to **Plugins > Add New**, search for **OneClick WP Hello**, install and activate it.

From this repository:

```bash
git clone https://github.com/walterpinem/oneclick-wp-hello.git wp-content/plugins/oneclick-whatsapp-hello
```

The folder must be called `oneclick-whatsapp-hello`. There is no build step.

Then open **WP Hello** in the menu, type your number with the country code on the **Buttons** tab, and put `[wa-hello]` in a page or switch on the floating button.

## Shortcodes

```
[wa-hello]
[wa-hello phone="6281234567890" text="Chat now" message="Hi" align="center"]
[wa-hello agent="2"]
[wa-hello button="1"]
[wa-hello-share text="Share this article" align="center"]
```

| `[wa-hello]` | What it does |
|---|---|
| `button` | A button made in the Shortcode Builder, by its number. What else you write in the shortcode wins over what is saved |
| `phone` | Number with the country code |
| `agent` | The agent with this number, the one in front of the name on the **Agents** tab. Used instead of `phone` |
| `text` | Text on the button. Empty (`text=""`) shows only the icon |
| `message` | Message that is already typed when WhatsApp opens |
| `align` | `left`, `center`, `right`, or `full` for a button as wide as the text |
| `icon` | `no` hides the icon. `yes` (WhatsApp), `chat`, `phone`, `send` or `support` shows that one |
| `target` | `_blank` opens a new tab, `_self` the same one |

| `[wa-hello-share]` | What it does |
|---|---|
| `text` | Text on the button |
| `template` | Message to share, with variables |
| `align` | `left`, `center` or `right` |
| `class` | Extra CSS classes |

Anything left out comes from the settings. The two blocks, WhatsApp Contact Button and WhatsApp Share Button, have most of these options.

Messages can hold `{page_title}`, `{page_url}`, `{site_name}`, `{site_url}`, `{site_tagline}`, `{current_date}`, `{current_time}`, `{post_author}`, `{post_date}`, `{post_excerpt}` and `{post_category}`.

## For developers

- PHP 7.4 or newer, WordPress 6.2 or newer. Plain JavaScript and CSS, no libraries to install.
- Settings are in the option `ocwahello_settings`, agents in `ocwahello_agents`, click totals without a date in `ocwahello_stats`.
- Clicks per day, hour, button, agent and page are in the table `{prefix}ocwahello_clicks`. It is made on the first admin page after counting is switched on.
- Styles and scripts load only for the features in use.
- Clicks are counted through `POST /wp-json/ocwahello/v1/track`. It is open to visitors, so it also works on cached pages, and takes at most 30 clicks per hour from one IP address.
- Only administrators can open or save the settings. An imported file can only set options that the plugin knows.
- `wpml-config.xml` tells WPML and Polylang which texts and numbers can differ per language.
- The QR code is drawn in the browser by [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) (MIT), bundled in `assets/js/vendor/`.
- The icons other than WhatsApp's come from [Bootstrap Icons](https://icons.getbootstrap.com) (MIT), in `includes/functions-svg.php`.
- Make the translation template with `wp i18n make-pot . languages/oneclick-whatsapp-hello.pot --domain=oneclick-whatsapp-hello`.

## Translations

Indonesian (`id_ID`) comes with the plugin. Other languages are welcome on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/oneclick-whatsapp-hello/).

## License

[GNU General Public License v3.0](https://www.gnu.org/licenses/gpl-3.0.html) or later.

Made by [Walter Pinem](https://walterpinem.com/). For WooCommerce stores there is [OneClick Chat to Order](https://www.onlinestorekit.com/oneclick-chat-to-order/).
