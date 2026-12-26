=== OneClick WP Hello ===
Contributors: walterpinem
Donate link: https://www.paypal.me/WalterPinem
Tags: whatsapp, chat, contact, floating button, share
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 1.1.0
Requires PHP: 7.4
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Let visitors start a WhatsApp chat with one click: contact buttons, a floating button, several agents, opening hours and a share button.

== Description ==

**OneClick WP Hello** lets visitors reach you on WhatsApp with one click. Put a button in any page, show a floating button on the whole site, let visitors pick the right person from your team, and let readers share your posts. Everything is set on one settings screen, without code.

It is free. There is no paid version.

### Contact button

* Add it with the shortcode `[wa-hello]` or the WhatsApp Contact Button block.
* Make as many buttons as you like in the Shortcode Builder, with a live preview. Each has its own text, message, colors, size and alignment, and a short code such as `[wa-hello button="1"]`. Change a button once and it changes on every page.
* Each button knows who answers: your main number, another number, one agent, or a list of agents to pick from.
* The message is already typed when WhatsApp opens. The visitor can still change it.
* Show it on phones only, if you like.
* Ask for consent first: a tick box with a link to your privacy policy.
* The number is checked while you type. Test it with one click, or scan the QR code with your phone.

### Floating button

* Three styles: circle, pill with text, and square. Left or right on the screen.
* An optional tooltip, and an optional greeting (the chat teaser) that opens the chat when clicked.
* The greeting can appear right away, after some seconds, or after scrolling down. It stays away for as many days as you choose once a visitor closes it.
* Choose where the button appears: everywhere, only on chosen posts and pages, or everywhere except those. Every post and page can also have its own choice.

### Agents

* Add as many people as you like, with a name, role, number, message and photo.
* With two or more active agents, the floating button opens a list to choose from. With one, it opens that chat directly.
* Three styles for the list: Classic, Minimal and Dark.
* Every agent can have working days and hours.

### Opening hours

* Set the days and hours of the whole site, in the time zone you choose.
* Agents without hours of their own follow the hours of the site.
* When nobody can answer, keep the button, hide it, or show a badge or a message of your own.

### Share button

* Lets readers send the page to anyone in their WhatsApp contacts.
* Added to your posts automatically (above the text, below it, or both), or anywhere with the shortcode `[wa-hello-share]` or the block.

### Variables

Messages can hold variables that are filled in for the page the visitor is on:

`{page_title}`, `{page_url}`, `{site_name}`, `{site_url}`, `{site_tagline}`, `{current_date}`, `{current_time}`, `{post_author}`, `{post_date}`, `{post_excerpt}`, `{post_category}`

### Looks

* Colors, size, corners and shadow, separately for the contact, floating and share buttons. The icon follows the size of the button, or gets a size of its own.
* A choice of icons for contact and share buttons, or your own image, before or after the text.
* An optional pulse around the floating button. It respects the "reduce motion" setting of the visitor's device.

### Click counts

* A report with charts for the last 7 days, 28 days or 3 months, compared with the time before.
* See which buttons, agents and pages bring you chats, and on which weekday and at what hour.
* Everything is counted on your own site. Off until you switch it on.
* Can send an event to Google Analytics 4 or the Facebook Pixel, when your site already has them.

### Good to know

* Works with WPML and Polylang: every language can have its own texts and numbers.
* Works from right to left as well.
* Export, import and reset the settings on the Advanced tab.
* Deleting the plugin keeps your settings, unless you ask for them to be removed too.
* Styles and scripts load only for the features you use. The plugin adds one small database table, and only when you count clicks.

### Privacy

The buttons are plain links to WhatsApp. Nothing is sent to WhatsApp before a visitor clicks.

Click counts are stored on your own site: how many clicks per hour, for each button, agent and page. Nothing about the visitor is saved with them. To keep one visitor from inflating them, a scrambled form of the visitor's IP address is kept for up to a day. The chat teaser sets a cookie when a visitor closes it, so that it stays closed.

### Do you run a WooCommerce store?

[**OneClick Chat to Order**](https://wordpress.org/plugins/oneclick-whatsapp-order/) is made for that. It lets customers order through WhatsApp from product pages, the cart and the thank you page, with product names, prices and quantities filled in. Both plugins work next to each other. [Read the documentation](https://www.onlinestorekit.com/docs/octo/).

== Installation ==

1. Go to **Plugins > Add New** in your dashboard and search for **OneClick WP Hello**.
2. Click **Install Now**, then **Activate**.
3. Open **WP Hello** in the menu and go to the **Buttons** tab.
4. Type your WhatsApp number with the country code, for example 6281234567890, and save.
5. Put `[wa-hello]` or the WhatsApp Contact Button block in a page, or switch on the floating button on the **Floating** tab.

== Frequently Asked Questions ==

= Is it free? =

Yes. There is no paid version and no locked feature.

= How should I write my number? =

With the country code and without a 0 or + in front. An Indonesian number such as 0812 3456 7890 becomes 6281234567890. The settings screen tells you when something looks wrong.

= How do I show the contact button? =

Put the shortcode `[wa-hello]` in any post, page or text widget, or add the WhatsApp Contact Button block. A button can differ from your settings: `[wa-hello phone="6281234567890" text="Chat now" message="Hi, I need help" align="center"]`. For a button with its own look, or one that you use on several pages, make it in the Shortcode Builder on the **Buttons** tab and put its shortcode in your pages.

= How do I make a button for one agent? =

Choose the agent in the block or for a button in the Shortcode Builder. As a shortcode it looks like `[wa-hello agent="2"]`: the second agent on the **Agents** tab. For a button that lets visitors pick from several agents, tick those agents in the Shortcode Builder.

= Can I show the button on phones only? =

Yes. Switch on **Phones only** on the **Buttons** tab. Screens up to 768 pixels wide count as phones.

= Can I show the floating button only during opening hours? =

Yes. On the **Agents** tab, open **Availability**, switch on **Use hours** and **Opening hours**, set the days and times, and choose **Hide it** for when nobody can answer. Agents can have their own hours, set with each agent.

= Can the message contain the title of the page? =

Yes. Type `{page_title}`, or click the variable above the message field. Under **Buttons**, Variables, you can switch them off. The share button always fills them in.

= The chat teaser does not show. Why? =

Your browser probably remembers that you closed it. The **Floating** tab has a button to make it forget, under **Chat Teaser**.

= Does it work with WooCommerce? =

The buttons work on any page, products included. For orders with product names, prices and quantities, use [OneClick Chat to Order](https://wordpress.org/plugins/oneclick-whatsapp-order/).

= Where can I get help? =

Ask in the [support forum](https://wordpress.org/support/plugin/oneclick-whatsapp-hello/) or through my [contact page](https://walterpinem.me/projects/contact/).

== Screenshots ==

1. The floating button opens a list of your team, with names, roles and photos.
2. Chat buttons in your pages, each with its own text, colors, icon and person to answer.
3. A share button on a post, above or below the text.
4. The Buttons tab: all your saved buttons in one list.
5. The icon of a button, with a preview next to it: WhatsApp, chat, phone, send, support, your own image, or none.
6. The Agents tab: the people who answer, each with a role, a photo, a number and a message.
7. Your opening hours, and the message visitors see on a phone when you are closed.
8. The chat teaser, a short greeting above the floating button, and how it looks on a phone.
9. The Rules tab: the pages where the floating button shows.
10. The Analytics tab: clicks per day, button, agent and page.

== Changelog ==

= 1.1.0 =

**You may notice this on your site**

* Share buttons open WhatsApp's own list of contacts. Before, they opened a chat with you.
* The floating button also shows when only your agents have a number. Before, it stayed hidden.
* The Homepage and Lists of posts switches on the Rules tab now work with every choice above them. The defaults show the button as before.
* The chat teaser no longer shows where the floating button is hidden, and a click on it opens the chat.
* When no agent is on shift, the button opens the list again instead of doing nothing.
* The text colors you chose now reach the icons. Dark and Minimal lists have their own colors, and the pulse can be seen.
* Share buttons for phones or computers only follow the same limit as the other buttons: 768 pixels.
* With **Show it only on those chosen below** and just page IDs filled in, the button shows on those pages only. Before, it also showed on all others.
* A teaser that someone closed stays closed for logged-in visitors too, and only administrators see the clicks on their dashboard.
* Buttons are now plain links. If you wrote CSS for `button.gdpr_wa_button_input`, `#ocwahello-sendbtn`, `#ocwahello-gdpr-chk` or `.ocwahello-share-btn .ocwahello-share-button`, use the class name alone.
* A button without any number is no longer shown to visitors. Administrators see a note instead.
* The `[donate]` shortcode is gone.

**New**

* A new settings screen: clearer texts, help next to every option, one Save button per tab, and a layout that fits phones and right-to-left languages. Long tabs are split into sections. The tab Button & Shortcode is now called **Buttons** and also holds the share button and the switch for variables. Availability is now under **Agents**.
* A click report: clicks per day against the time before, and the buttons, agents, pages and hours that bring the most. Clicks from before this version have no date, so they are only in the total.
* Number check while you type, with a test link and a QR code.
* Opening hours for the whole site.
* The blocks show the real button in the editor and have all options: agent, number, text, message and alignment.
* Saved buttons in the Shortcode Builder: each has its own text, message, look, people and behavior outside working hours. Change one and it changes on every page. You can also choose them in the block, and the click report shows each by name.
* A choice of icons for contact and share buttons: WhatsApp, chat, phone, send, support or share, none, or your own image. Before or after the text, and in the size you like.
* A question before you leave a tab with unsaved changes.
* Agents can be moved with the arrow keys and with a finger.
* Space below the button on the Floating tab, to raise it above a cookie bar or a menu.
* Better for keyboards and screen readers: focus you can see, help texts tied to their fields, a tooltip that Escape closes, and a list that closes when you leave it.
* A text about this plugin in the privacy policy guide of WordPress, and a question before an import replaces your settings.
* Texts and numbers per language with WPML and Polylang.
* A **More Plugins** tab with my other plugins.
* A complete Indonesian translation.

**Fixed**

* The icon on small and medium contact and share buttons was as big as on large ones. It now follows the size of the button, and you can set its size yourself.
* Export and import bring back every setting, also on sites that started with version 0.1.0.
* Reset and uninstall clear everything they should, also on every site of a network.
* An agent added in another window is no longer lost when you save an Agents tab that was already open.
* The privacy tick box works for every button on a page.
* Opening hours past midnight, and time zones such as +07:00.
* `{current_date}` and `{current_time}` are right on cached pages. Page titles with `$` or quotes arrive whole.
* Messages with line breaks, quotes, `&` or `]` arrive as typed, from settings, shortcodes and blocks.
* Middle click and Ctrl+click on a button with variables.
* The share button no longer ends up in excerpts or in other posts listed on a page.
* Agents can be reached with the keyboard only when the list is open, and a long list scrolls.
* Next to OneClick Chat to Order, each plugin's buttons keep their own look.
* Clicks are counted when the chat opens in the same tab, and each click counts once, also when several visitors click at the same moment.
* An agent keeps its shortcode number when you move or remove others.
* The choice in the editor also counts for the page of posts and the shop page.
* `{page_title}` on lists of posts, and `{current_date}` in languages where the month changes next to a day.
* The privacy link to a page below another page. A consent text or page that was left empty no longer gives an empty line or a dead link.
* Photos of agents are no longer mixed up when you import on another site.
* Backslashes in front of quotes in agents. If you still see one from before, delete it once.
* A blank page after saving on some servers.
* Numbers typed with Arabic or Persian digits are kept.
* Variables are also filled in for visitors without JavaScript, and in feeds. A feed gets plain links.
* The share button no longer shows under the form for a password.

= 1.0.0 - May 26, 2026 =
* Rewritten from the ground up.
* New: agents with a list to choose from (Classic, Minimal, Dark), the share button, variables in messages, working hours per agent, display rules, colors and sizes, three styles for the floating button, the chat teaser, click counts with Google Analytics 4 and Facebook Pixel events, a dashboard widget, blocks, and export, import and reset.
* Improved: links use wa.me, settings are stored in one place, and the settings screen has tabs.
* Requires WordPress 6.2 and PHP 7.4.

= 0.1.0 - December 14, 2019 =
* Complying to Copyright and Trademark Guidelines
* Rebranded "OneClick WhatsApp Hello" to "OneClick WP Hello"
* Code cleaned up

= 0.0.3 - February 21, 2019 =
* Fixed issue when button is still clickable though the GDPR notice is unchecked
* Compatibility with the latest WordPress version

= 0.0.2 - February 10, 2019 =
* Strings corrected

= 0.0.1 - February 8, 2019 =
* Initial Release

== Upgrade Notice ==

= 1.1.0 =
New settings screen, opening hours, better blocks, WPML and Polylang support, and many fixes. Share buttons now open WhatsApp's contact list, and the floating button also shows when only agents have a number.
