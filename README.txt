=== Wine Club Connection ===
Contributors: wooclubsolutions
Tags: wine club, membership, woocommerce, members only, member pricing
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Wine club memberships for WooCommerce: club tiers, automatic member pricing, members-only wines, and shipping rules for each tier.

== Description ==

Wine Club Connection turns a WooCommerce store into a wine club. It was built for wineries, and it works the same for any business that sells a recurring membership: a coffee club, a cheese club, a subscription box.

Customers join by buying a membership product. From then on, whenever they shop signed in, they see member pricing, members-only wines, and the shipping options you chose for their tier.

= What the free plugin does =

* **Club tiers.** Create as many membership levels as you like, each with its own discount, description and welcome email.
* **Join by buying a product.** Link a WooCommerce product to a tier. When the order is paid, the customer becomes a member and gets that tier's welcome email.
* **Automatic member pricing.** Members see their price on every eligible product, struck through against the shelf price, in the categories you choose for each tier.
* **Members-only wines.** Mark any product members-only. Visitors see a login prompt; members can buy. Works with classic and block themes.
* **Shipping by tier.** Choose which of your WooCommerce shipping methods each tier sees at checkout. Free shipping for your top tier, pickup only for another.
* **Welcome emails in your store's design.** Sent through WooCommerce, with your logo, colors and footer.
* **Member savings, shown.** Members see what they saved in the cart, on the thank you page and in their order email.
* **A members page in My Account.** Members see their tier and benefits, can switch tiers, or cancel, and you get an email when someone cancels.
* **Member change alerts.** You get an email when a member changes their shipping or billing address, so the next shipment goes to the right place.

= When the club grows: Club Connection Pro =

The free plugin handles who your members are and what they pay. [Club Connection Pro](https://wpclubconnect.com/wcs-features/?utm_source=wordpress.org&utm_medium=readme&utm_campaign=upgrade) handles shipment day:

* **Batch Order Processing.** Build and charge every member's shipment in one run, with their discount and shipping applied. A dry run previews every order and total before anything is charged.
* **Stripe or Square** for cards on file, plus one-off orders for special releases.
* **Square POS, both directions.** Members who join in the tasting room become website members, and their tier follows them to the register.
* **The Wine Picker.** Members choose their own bottles for each shipment, up to their tier's bottle count and your cutoff date.
* **Mailchimp sync** of tier and status.

Pro reads the same tiers, members and settings as the free plugin, so moving up means nothing to rebuild.

== Installation ==

1. In your WordPress dashboard, go to Plugins > Add New and search for "Wine Club Connection". Click Install Now, then Activate. WooCommerce must be active.
2. Go to Wine Club Connection > Club Setup and add your first membership level. Choose its discount and the product categories it applies to.
3. Create a WooCommerce product for the membership (for example "Reserve Club Membership"). Under Product data > General, pick the membership level it grants.
4. Optional: under Wine Club Connection > Shipping Settings, choose which shipping methods each tier sees.

== Frequently Asked Questions ==

= Does this charge members automatically every shipment? =

Not in the free plugin. The free plugin manages tiers, member pricing, members-only products and shipping rules. Charging the whole club for each shipment is Batch Order Processing in [Club Connection Pro](https://wpclubconnect.com/wcs-features/?utm_source=wordpress.org&utm_medium=readme&utm_campaign=upgrade).

= When does a customer become a member? =

As soon as the order for a membership product is paid (status Processing or Completed). Orders that contain only membership products are marked Completed automatically.

= The discount isn't showing. Why? =

Each tier's discount applies only to the product categories you tick on that tier, and only while the member is signed in. Check the tier has at least one category selected.

= Does it work with block themes and the block checkout? =

Member pricing, members-only products, shipping rules and the welcome email work with both. The "member savings" line in the cart uses the classic cart and checkout; with the block checkout, members see their savings on the thank you page and in the order email.

= Is it compatible with WooCommerce High-Performance Order Storage (HPOS)? =

Yes.

== Screenshots ==

1. Club Setup: each club, its discount and members, and whether it's ready.
2. Editing a club: discount, categories, shipping and the welcome email.
3. Linking a product to a membership level, or making it members-only.
4. What a member sees: member pricing against the shelf price.
5. My Account: the member's tier, benefits and options.
6. Shipping Settings: which methods each tier sees at checkout.

== Changelog ==

= 2.1.0 =
* New: the admin screens share Club Connection Pro 7.0's layout, so upgrading to Pro lands you in familiar screens.
* New: Club Setup shows whether each club can work. It flags a club with no product to join through, or with a discount but no categories, and links straight to the fix.
* New: the header shows how many clubs and members you have; a new store sees a three-step setup checklist.
* Improved: the club form is grouped into the club, shipping and the welcome email, with help under each field.
* Improved: Shipping Settings is a clear club-by-method grid, and says when your store has no shipping methods yet.
* Changed: "Batch Order Processing (Pro)" is now "Club Orders (Pro)", matching Club Connection Pro.

= 2.0.2 =
* Security: deleting a membership level now requires a store manager and a valid nonce. Previously anyone, signed in or not, could delete levels with a crafted request. Please update.
* Security: the Shipping Settings form is protected against cross-site requests, and every value the plugin prints is escaped, including member details in notification emails.
* Fixed: the plugin no longer loads its own copy of jQuery 3.3.1 on its screens. That copy replaced WordPress's jQuery and jQuery Migrate. Ready for jQuery Migrate 3.6 in WordPress 7.2.
* Fixed: a customer who buys a membership product now becomes a member when the order is paid, whatever the product is called. Before, membership waited for Completed, and only products with "Club" in the name were completed automatically.
* Fixed: an order with a membership and wine together is no longer marked Completed the moment it is paid. Only membership-only orders complete automatically.
* Fixed: members of a level created after you saved Shipping Settings could not check out (no shipping methods). New levels now follow the non-member row until you save theirs.
* Fixed: members-only products could still be bought on block themes or through a direct add-to-cart link.
* Fixed: the welcome email now uses your store's WooCommerce email design, your store name and each level's own subject and image. It no longer carries the plugin's logo, signature or phone number.
* Fixed: the member savings line now counts only discounted categories and keeps the cents.
* Fixed: the My Account membership page works right after activation and updates, sits above Log out, and asks before cancelling.
* New: the store is emailed when a member cancels.
* New: member savings on the thank you page and in the order email, stored on the order.
* New: member count per level on Club Setup.
* Changed: profile-change alerts are sent for club members only.
* Changed: the duplicate "Additional notes" block is gone from order emails (WooCommerce already shows the note).
* Changed: no longer replaces WooCommerce's single-product add-to-cart template.
* Changed: text domain is now wine-club, matching the plugin's directory slug, so translations from translate.wordpress.org load.
* Declared compatibility with WooCommerce HPOS. Requires WordPress 6.5 and PHP 7.4.
* Tested with WordPress 7.2 and WooCommerce 11.3.

= 2.0.1 =
* Improved: the Batch Order Processing (Pro) tab shows the current Pro feature list.
* Fixed: the members-only restriction now checks the visitor's real membership.

= 2.0 =
* Fixed: the welcome notification read a value that was never set on that hook.
* Fixed: the Edit User screen rejects membership ids that don't exist.
* Removed a broken admin-ajax registration.
* Tested up to WordPress 7.0.

= 1.1.3 =
* Tested with the latest WordPress.

== Upgrade Notice ==

= 2.1.0 =
A refreshed admin that matches Club Connection Pro, and a Club Setup screen that flags clubs customers can't join yet.

= 2.0.2 =
Security release. Fixes a flaw that let anyone delete your membership levels, and makes sure every paid membership actually starts. Update now.
