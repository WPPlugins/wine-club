=== Wine Club Connection ===
Contributors: wooclubsolutions
Tags: Membership Levels,Shipping,Club
Requires at least: 3.0.1
Tested up to: 7.0
Requires PHP: 7.2
Stable tag: 2.0.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

An easy-to-set-up WooCommerce plugin for recurring club functionality: membership tiers, discounts, and shipping perks.

== Description ==

Wine Club Connection is an easy to use Woocommerce plugin to give your store recurring club functionality. Ideal for Wine Club Connection, subscription boxes, or any business based on recurring product memberships.

Key features:

Membership system creation
Membership discounts 
Shipping Discounts for Members
Use WooCommerce Products for Automated Member Enrollment
Restrict Products based on membership levels

Pro add on:

Batch & Automated Billing
Square POS 2-way 

Repeat purchases drive brand loyalty – a customer loyal to a brand becomes an advocate who will refer future customers month over month.

== Installation ==

= Minimum Requirements =

* PHP 7.2 or greater is recommended
* MySQL 5.6 or greater is recommended

= Automatic installation =

Automatic installation is the easiest option -- WordPress will handles the file transfer, and you won’t need to leave your web browser. To do an automatic install of Club Connection, log in to your WordPress dashboard, navigate to the Plugins menu, and click “Add New.”
 
In the search field type “Wine Club Connection,” then click “Search Plugins.” Once you’ve found us,  you can view details about it such as the point release, rating, and description. Most importantly of course, you can install it by! Click “Install Now,” and WordPress will take it from there.

= Manual installation =

Manual installation method requires downloading the Wine Club Connection plugin and uploading it to your web server via your favorite FTP application. The WordPress codex contains [instructions on how to do this here](https://wordpress.org/support/article/managing-plugins/#manual-plugin-installation).

e.g.

1. Download "Wine Club Connection" plugin
2. Upload 'wine-club-connection' to the '/wp-content/plugins/' directory
3. Activate the plugin through the 'Plugins' menu in WordPress


== Screenshots ==

1. /assets/screenshot-1.png
2. /assets/screenshot-2.png
3. /assets/screenshot-3.png
4. /assets/screenshot-4.png
5. /assets/banner-image.png 


== Changelog ==

= 2.0.1 =
------------------
* Improved: the Batch Order Processing (Pro!) admin tab now shows the full, current Pro feature list (batch billing, Stripe/Square, Square 2-way sync, Mailchimp sync, the Wine Picker, per-tier shipping, members-only products) in a styled panel, instead of the old two-line summary
* Fixed: the per-product "members only" restriction checked whether the checkbox was on but never whether the visitor was actually a member -- a logged-in club member could have their own add-to-cart button removed exactly like a stranger. Now checks real membership status, and no longer risks a fatal error on non-product WooCommerce pages

= 2.0 =
------------------
* Fixed: the order-completion welcome email/notification hook was reading a POST value that's never actually set on that hook, so a first-time member's "old membership" data was always blank -- now reads the correctly-resolved tier instead
* Fixed: saving a member's tier from the WordPress Edit User screen no longer accepts an id that doesn't match a real membership level -- previously an invalid value could be written silently
* Removed a broken admin-ajax action registration left over from an earlier build that pointed at a method which no longer exists in this free version
* Refreshed WordPress compatibility testing (Tested up to 7.0); this closes a long gap since the last real update

= 1.0.1 =
------------------
Some small bug fixes

= V 1.0.2 =
------------------
Added support for square credit card processing

= V 1.0.5 =
------------------
Club Connection icon change and description

= V 1.0.6 =
------------------
improvements to UI language
small bug fixes

= V 1.0.7 =
------------------
Name Changes : From Wine Club to Club Connection

= V 1.0.8 =
------------------
Name Changes : From Club Connection to Wine Club Connection

= V 1.0.9 =
------------------
update file locations, sanitization, remove error reporting

= V 1.1.0 =
------------------
update file locations, solving some issues,latest wp version test

= V 1.1.1 =
------------------
Latest wp version test

= V 1.1.2 =
------------------
Latest wp version test

= V 1.1.3 =
------------------
Latest wp version test

