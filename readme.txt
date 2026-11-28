=== Penny Farthing Companion ===
Contributors: gidibao
Tags: style variations, dashboard, block theme, admin color scheme, penny farthing
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Switch, preview and undo the four Penny Farthing moods with one click. No saving, no Site Editor.

== Description ==

Penny Farthing is a Victorian retrofuturist block theme with four moods: Golden Hour, For Her, For Him and Pride.
This small companion lets you dress your site in a new mood with a single click, try it on before you choose, and change your mind.

= Speed Perfect =

On Appearance → Penny Farthing, click one of the four previews: the site changes its dress right away and you are back on the same page, with a green check next to the new mood. No saving, no Site Editor. A real time-saver.

Want to fine-tune more? Steps I, II and III on the same page lead you to the Site Editor.

= Try it on first =

Every mood has a "Preview" link. The site opens in a new tab wearing that mood, and you can browse it freely. Only you see it, and nothing is saved until you click "Apply".

= Change moods from the toolbar =

While you look at your site, the toolbar shows "Mood: Golden Hour". Open it to apply another mood with one click, preview one, or undo the last change, right from the page you are on.

= Undo =

Applying a mood replaces any custom changes made in Appearance → Editor → Styles, just like picking a style in the Site Editor. Changed your mind? "Undo" brings your previous styles back, for one hour after the change.

= Dashboard widget =

The Penny Farthing · Moods widget shows each mood with its home scene, a short note and its palette. The active mood wears a brass frame and a green check.

= A Victorian admin =

Go to Users → Profile and pick the "Penny Farthing" admin color scheme: dark walnut, burgundy and brass, like the theme.

= For developers: WP-CLI =

    wp penny-farthing mood list
    wp penny-farthing mood get
    wp penny-farthing mood set pride
    wp penny-farthing mood undo

= Light and private =

* No scripts on the front end, no tracking, no external requests.
* The plugin stores no settings. The only thing it keeps is a temporary copy of your previous styles, for one hour, so "Undo" can work.
* Only users who can edit theme options can preview or switch moods.
* Translation ready: translations are managed on translate.wordpress.org.

== Installation ==

1. Activate the Penny Farthing theme.
2. Upload the penny-farthing-companion folder to /wp-content/plugins/, or install it from Plugins → Add New.
3. Activate the plugin, then open Appearance → Penny Farthing (or click "Moods" next to the plugin in the Plugins list).

== Frequently Asked Questions ==

= Will I lose my own style changes? =

Applying a mood replaces custom changes made in Appearance → Editor → Styles, just like picking a style in the Site Editor. "Undo" brings them back for one hour after the change.

= Can my visitors see a preview? =

No. Previews are only shown to logged-in users who can edit theme options. Visitors always see the mood you applied.

= Does it work with other themes? =

The mood features are made for Penny Farthing. With another theme the widget simply asks you to activate Penny Farthing. The admin color scheme works with any theme.

= What happens if I deactivate the plugin? =

Your site keeps the last mood you chose. On the welcome page the previews are no longer clickable; the green check stays.

= Can the login page match my mood? =

Yes. In Settings → General tick "Dress the login page in the active Penny Farthing mood". The login page then uses the colors, fonts and cover of the mood you chose, with your site name instead of the WordPress logo. It is off by default and adds no external requests.

= Is the plugin available in my language? =

Penny Farthing Companion is translation ready. Want it in your language? Translations are warmly welcome on translate.wordpress.org.

== Screenshots ==

1. The theme welcome page: click a mood and the site changes its dress right away. The active mood has a green check.
2. The Mood menu in the toolbar: switch, preview or undo while you look at your site. The Moods widget waits on the Dashboard.
3. The Victorian "Penny Farthing" admin colour scheme, in Users → Profile.
4. Settings → General: the optional login page, off by default.
5. The login page dressed in the active mood.

== Changelog ==

= 1.0.0 =
* First release on WordPress.org.

= 0.3.0 =
* New option: login in harmony with the theme (Settings → General → Login page). The login page wears the colors, fonts and cover of the active mood, on a parchment card. Off by default.

= 0.2.3 =
* Translations are loaded by WordPress itself (removed load_plugin_textdomain, as recommended by Plugin Check).

= 0.2.2 =
* Admin color scheme: primary buttons (Save, Update) show white text again.

= 0.2.1 =
* Toolbar: after a change on the site, the address stays clean.
* Toolbar: while previewing, the previewed mood is not listed twice.

= 0.2.0 =
* Preview: try a mood on in a new tab before applying it. Only you see it.
* Toolbar menu: apply, preview or undo a mood from the page you are looking at.
* Undo: bring back your previous styles for one hour after a change.
* "Moods" link next to the plugin in the Plugins list.
* WP-CLI commands: list, get, set, undo.
* "Penny Farthing" admin color scheme.
* Italian translation.

= 0.1.2 =
* Dashboard widget: the color swatches now show for every mood, not only Golden Hour.

= 0.1.1 =
* Speed Perfect: one click on the previews of the theme welcome page applies the mood.
* Green check next to the active mood, on the welcome page and in the widget.

= 0.1.0 =
* First release: Dashboard widget with the four moods.
