# Global Quran for WordPress

The WordPress plugin for Global Quran. It is the second major version of the original `globalquran` plugin: **same folder (`globalquran/`) and main file (`globalquran.php`)**, so WordPress offers it to existing installs as an update. The old `{GlobalQuran}` tag still works.

- `globalquran/` is the plugin (this is what gets zipped and installed).
- `design/` has the approved mockups (`variations-2.html` is the one that was built).
- `wordpress-org/` has the directory icons (banner and screenshots still to make).
- `make lint` checks PHP and JS, `make zip` builds `dist/globalquran-<version>.zip`.

## What it does
- **Reader**: `[globalquran]` and the "Global Quran Reader" block: the Global Quran embed in an iframe. Every embed setting is a site default on the Reader / Appearance tabs and can be overridden per shortcode or block.
- **Verse cards**: `[globalquran_verse ref="2:255"]` (or `ref="112:1-4"`), the "Global Quran Verse" block and a widget. Real HTML, not an iframe. Looks: Day and Night (the reader's own paper colours and golden frame, `assets/img/frame_*`) or "match my theme". **Default font is the reader's Mushaf font with tajweed colours** (one glyph per word from the Quran.com page fonts on `cdn.globalquran.com`, data `quran_data/qcf/<surah>.json`, read in PHP by `GQ_API::qcf_range()` and cached 30 days; the real Arabic stays underneath, hidden, for copy and screen readers; on Night the colour font is inverted like the reader does). If that data cannot be fetched the card falls back to Amiri Quran text. Other fonts: Amiri Quran, KFC Naskh, Me Quran, with optional tajweed colours (not Me Quran).
- A matching **verse card generator** is on docs.globalquran.com/embed (picture from the share-card service on globalquran.com, with HTML / Markdown / link / shortcode output).
- **API key is mandatory**: nothing renders and the settings tabs stay locked until a key is saved on the Start tab. Admins see a note where the reader or a card would be; visitors see nothing. The old 1.x options are deleted on upgrade (the old key field was never released).

## Things to know
- **Key check needs the new API call.** "Verify" asks `GET /v1/key/check` (added to the API gateway and www-API in the private `microservices` repo): 200 = real key allowed on this site, 401 = unknown, 403 = disabled or site not allowed. Until that is deployed the call answers 404 and the plugin falls back to reading one small thing, which cannot tell a made-up key from a real one (the API answers 200 to any key on normal calls).
- Server-side calls send the site address as `Origin` and `Referer`, so a key limited to a website works for verse cards.
- Verse cards fetch whole surahs (`/v1/surah/{n}/{editions}`), cut out the range, and cache 30 days in transients (`gq_txt_*`); the API has no ayah ranges. Lists (surahs, translations, reciters) are cached 1 day to 1 week.
- The key travels in the reader iframe's address (like `data-api-key` on the embed), so tell people to restrict it to their domain. Verse cards use it only on the server.
- The block attribute for a card's look is `look`, not `style` (WordPress reserves `style` for blocks).
- Tested on WordPress 7.1.5 with PHP 7.4 and MySQL 5.7 (block editor, shortcodes, block, widget, upgrade from 1.x, key gate, saving each tab).
