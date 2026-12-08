=== Global Quran ===
Contributors: ibasit
Donate link: https://GlobalQuran.com/
Tags: quran, koran, islam, ayah, tajweed
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 3.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Put the Quran on your site: the full reader (read, translate, listen) and verse cards for one ayah or a range, as a shortcode, a block or a widget.

== Description ==

Global Quran puts the Quran on your WordPress site with the same reader as [GlobalQuran.com](https://globalquran.com).

**The reader** (the whole Quran, in a frame so your theme cannot break it)

* 100+ translations in more than 40 languages, shown side by side
* Mushaf page view with tajweed colours, or the simple Amiri Quran and Me Quran fonts
* Audio by many reciters, day and night themes, your own accent colour
* Optional surah list, optional audio player, optional sign-in prompt for saved verses

**Verse cards** (one ayah, a range of ayahs, or a short surah)

* In your posts, pages, sidebars and footers: shortcode, block or widget
* Look like Global Quran (Day or Night, with the golden frame), or **match your theme**
* Mushaf font with tajweed colours by default, exactly as in the Global Quran reader; simple Arabic fonts (Amiri Quran, KFC Naskh, Me Quran) are one click away
* A Listen button that plays the recitation, and a "Read in full" link to your Quran page
* Real HTML in your page, not a frame, so it is fast and inherits your theme

**You need a free API key.** Create one at [docs.globalquran.com](https://docs.globalquran.com) and paste it on the plugin's Start screen. Nothing shows on your site until a key is added; visitors never see an error, only site administrators see a note.

= Shortcodes =

`[globalquran]` or `[globalquran surah="36" translation="en.sahih,ur.jalandhry" theme="night" height="600"]`

`[globalquran_verse ref="2:255"]`, `[globalquran_verse ref="112:1-4" style="night" tajweed="yes"]`

The `{GlobalQuran}` tag of the earlier versions still shows the reader.

= Blocks and widget =

"Global Quran Reader" and "Global Quran Verse" in the block editor; "Global Quran Verse card" under Appearance, Widgets.

== External services ==

This plugin connects to services run by Global Quran (GlobalQuran.com):

* **api.globalquran.com** (the Global Quran API): your server asks it for the Quran text, translations and lists, sending your API key. Used for verse cards and the settings screen. No visitor data is sent.
* **globalquran.com** (the reader): the full reader is loaded in a frame on pages that use it. The frame receives your API key and the name of your site, and is subject to its [privacy policy](https://globalquran.com/privacy.html).
* **cdn.globalquran.com** (fonts and Mushaf glyph data): your server reads the Mushaf word data for a verse card once and keeps it for 30 days (no key, no visitor data), and a visitor's browser loads the Arabic fonts the card uses. **audio.globalquran.com** (recitations): a visitor's browser loads the recitation when Listen is pressed.

Terms and privacy: https://globalquran.com/privacy.html

== Screenshots ==

1. A verse card in the Global Quran Mushaf font with tajweed colours, the Day look and its golden frame, with a Listen button.
2. The full reader on a page of your site: read, translate, listen.
3. Verse card settings with a live preview: verse, translations, font, look and size.
4. Reader settings, with a button that previews the reader in a new tab.
5. The Start screen once your free API key is saved.

== Installation ==

1. Install and activate the plugin (or update the old one: it keeps the same folder).
2. Open **Global Quran** in the admin menu and paste your free API key.
3. Add the reader with `[globalquran]` or a verse card with `[globalquran_verse ref="2:255"]`, or use the blocks.

== Frequently Asked Questions ==

= Do I need an API key? =
Yes, from version 3.0. It is free. Create it at docs.globalquran.com and restrict it to your domain.

= Does {GlobalQuran} from the old plugin still work? =
Yes, once a key is added.

= The old CSS settings are gone. =
Earlier versions copied the old website's markup into your page and needed two stylesheet addresses. Version 3 uses a frame, so there is nothing to style.

== Upgrade Notice ==

= 3.0.0 =
Security update and rewrite. A free API key is now required: add it under Global Quran after updating, and your {GlobalQuran} tags show the reader again.

== Changelog ==

= 3.0.0 =
* Security: fixes a cross-site request forgery (CSRF) in the settings page of earlier versions. Everyone using an earlier version should update.
* The plugin is rewritten: every settings action checks the administrator's permission and a security token (nonce), input is cleaned and output escaped. The page no longer copies the old website's HTML into yours.
* Rebuilt for current WordPress (6.0 to 7.1) and PHP 7.4+.
* New: verse cards (shortcode, block, widget) with Global Quran Day and Night looks, "match my theme", the Mushaf font with tajweed colours by default and simple Arabic fonts as an option.
* New: "Global Quran Reader" block and `[globalquran]` shortcode with every embed setting (surah, translations, font, theme, accent colour, surah list, player, sign-in, height).
* New: settings screen with previews. An API key is required.
* The `{GlobalQuran}` tag still works.

= 1.0 =
* First release.
