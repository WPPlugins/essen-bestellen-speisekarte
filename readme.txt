=== essen-bestellen.com – Speisekarte & Online-Bestellung ===
Contributors: versamedia
Tags: restaurant, menu, speisekarte, allergens, food ordering
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Restaurant menu with allergens, opening hours and an order button. Works on its own or with essen-bestellen.com for commission-free online ordering.

== Description ==

A menu for restaurant websites, made for the German market (Speisekarte, Allergene, Öffnungszeiten).

**On its own – free, no account needed**

* Menu with categories, dishes, descriptions, prices, sizes and photos
* The 14 allergens that must be declared, common additives, and the labels vegetarian, vegan, halal and spicy
* Filter for guests (vegetarian, vegan …)
* “Sold out today” per dish – ends by itself the next day
* Opening hours with public holidays, special days, company holidays and “open now”
* Structured data (schema.org Restaurant, Menu, opening hours) for search engines
* Four blocks and four shortcodes, styled to take fonts and colours from your theme
* German translation included (informal and formal)

**Connected to essen-bestellen.com – online ordering without commission**

essen-bestellen.com is a German ordering platform for restaurants with a fixed monthly fee instead of a commission per order. If you have an account there, enter your key and the plugin

* takes menu, opening hours and “sold out today” from the platform – you maintain everything only once
* adds “Order online” buttons that lead to your ordering page
* shows reviews of guests who ordered from you

Orders, payment and the kitchen inbox stay on the platform. The plugin itself is free in both modes.

**Shortcodes**

* `[ebsk_speisekarte]` – options: `kategorie="Pizza"`, `bilder="0"`, `filter="0"`, `navigation="0"`, `allergene="0"`, `bestellknopf="0"`
* `[ebsk_oeffnungszeiten]` – option: `status="0"`
* `[ebsk_bestellknopf text="Jetzt bestellen"]`
* `[ebsk_bewertungen anzahl="3"]`

== External services ==

This plugin can connect to the service essen-bestellen.com. It does so in two cases only, both started by you: when you connect your account with a key, and when you send an enquiry. Otherwise the plugin contacts no external service.

When connected (you chose “From essen-bestellen.com” in the settings and entered a key):

* Your web server requests your restaurant's menu, opening hours, order address and reviews from `https://essen-bestellen.com/api/v1/karte`, at most every five minutes. It sends your key and the plugin version. No data about your visitors is sent.
* Photos of dishes that you uploaded at essen-bestellen.com are loaded by your visitors' browsers directly from essen-bestellen.com. As with every image on the web, the visitor's IP address is transmitted to that server.
* The order button is a normal link to your ordering page at essen-bestellen.com.

An enquiry for online ordering is sent **only** when an administrator fills in the form “Send a non-binding enquiry with my menu” on the settings page and presses the button. Then your web server sends to `https://essen-bestellen.com/api/v1/uebernahme`: the name, e-mail address and phone number you typed, your message, the address of your website, the restaurant address and opening hours from the settings, and your menu (categories, dishes, prices, allergens, labels). Photos and visitor data are not sent.

The service is provided by VersaMedia UG (haftungsbeschränkt): [terms of use](https://essen-bestellen.com/partner-agb), [privacy policy](https://essen-bestellen.com/datenschutz).

== Installation ==

1. In WordPress go to **Plugins → Add New Plugin**, search for “essen-bestellen”, install the plugin and activate it. A new menu item **Speisekarte** appears.
2. Open **Speisekarte → Settings** and choose where the menu comes from:
   * *I maintain the menu here in WordPress* – no account needed.
   * *From essen-bestellen.com, with online ordering* – enter the key from your essen-bestellen.com account (menu item “Eigene Website”, the key starts with `eb_`) and save. The page then shows “Connected”. Steps 3 and 4 are not needed.
3. Enter the name, address and phone number of the restaurant and the opening hours. Write the hours per day like `11:30-14:30, 17-22`; leave a closed day empty. Public holidays and special days go into the field below, one per line, e.g. `24.12.2026: 11-14` or `25.12.2026: geschlossen`.
4. Add categories under **Speisekarte → Categories** (the number in “Position” sets the order), then add dishes under **Speisekarte → Dishes**: name, description, price, allergens, additives and labels. For several sizes write one per line, e.g. `Klein = 8,50`. A photo is optional.
5. Edit the page that should show the menu and add the block **Speisekarte** (Menu). There are four blocks: menu, opening hours, order button and guest reviews. With a page builder such as Elementor use the shortcodes instead, e.g. `[ebsk_speisekarte]`.
6. Check the page on a phone, too.

A German step-by-step guide with a screenshot for every step: https://essen-bestellen.com/eigene-website/wordpress

== Frequently Asked Questions ==

= Do I need an account at essen-bestellen.com? =

No. Without an account you maintain the menu in WordPress. The account is only needed for online ordering.

= Does the plugin take a commission? =

No. The plugin is free. essen-bestellen.com charges a fixed monthly fee for online ordering and no commission per order.

= Who is responsible for the allergen information? =

You are. The plugin displays what you enter.

= How do I switch to online ordering later? =

Open **Speisekarte → Settings** and use “Send a non-binding enquiry with my menu” at the top. The menu you entered is sent along, so nobody has to type it twice. Once your ordering page is set up, switch the source to “From essen-bestellen.com” and enter your key.

= My key is not accepted =

The key must start with `eb_` and be copied completely. If a new key was created in your account, the old one is no longer valid.

= How fast do changes from essen-bestellen.com appear on my site? =

The plugin fetches the data at most every five minutes. If the connection fails, the last menu that was loaded stays visible.

= Can I show only one category? =

Yes. In the block settings enter the name of the category, or use `[ebsk_speisekarte kategorie="Pizza"]`.

= Does it work with Elementor and other page builders? =

Yes, with the shortcodes. Put them into a shortcode or text widget.

= “Open now” is wrong on my site =

If you use a page cache, the page is stored with the status at that moment. Set the cache lifetime of the page with the opening hours to a few minutes.

= What happens to my data when I delete the plugin? =

Settings, the key and the cached menu are removed. Dishes and categories you entered stay in the database.

== Screenshots ==

1. The menu on the website with opening hours, filters and allergens.
2. The same page on a phone.
3. All dishes at a glance in the WordPress admin.
4. Editing a dish: price, sizes, allergens, additives and labels.
5. Settings: source of the menu, restaurant details and opening hours.
6. The "Menu" block in the block editor with its display options.

== Changelog ==

= 1.1.0 =
* Connected with essen-bestellen.com: extras and choices of a dish (toppings, sauces, sides – with their rule and surcharge) are shown below the dish, folded up.

= 1.0.0 =
* First public release: menu, allergens, opening hours, order button, reviews, connection to essen-bestellen.com, and an enquiry for online ordering that sends the menu along.
