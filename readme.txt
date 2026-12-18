=== Leat ===
Contributors: leat
Donate link: https://leat.com
Tags: loyalty program, rewards, loyalty, vouchers, marketing automation
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 5.14.3
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Create and manage customer loyalty programs with points, rewards, and automated marketing - works both online and in-store.

== Description ==

Enhance your customer experience with Leat.

[youtube https://www.youtube.com/watch?v=3udRTILYGuE]

Leat's all-in-one platform empowers you to:

* Quickly set up a fully customized loyalty program and rewards, with no coding required
* Effortlessly engage customers using targeted vouchers and promotions
* Drive growth with real-time analytics and insights
* Seamlessly manage your loyalty program both online and offline

= Key Features =

* **Points & Rewards Program** - Create a flexible points system where customers earn points for purchases
* **Custom Rewards** - Design attractive rewards that keep customers coming back
* **Automated Marketing** - Send targeted emails and notifications based on customer behavior
* **Real-time Analytics** - Track program performance and customer engagement
* **WooCommerce Integration** - Seamlessly works with your existing store
* **Multi-channel Support** - Works both online and in physical stores
* **Customer-entered amounts** - Let customers choose the amount of a gift card, prepaid top-up or voucher, from a range or a list of amounts you set.

= External Services =

This plugin requires an API connection to [Leat](https://www.leat.com) and its business portal ([business.leat.eu](https://business.leat.com)) for core functionality including reward management, customer tracking, and loyalty point calculations.

**Data transmitted includes**:
- Customer information (email, name, order history, purchase categories)
- WooCommerce order data (order totals, products purchased, dates)
- Store configuration data
- Reward and voucher definitions
- Store performance metrics and analytics

All data is transmitted securely via HTTPS to Leat's servers in compliance with GDPR and other applicable privacy regulations. Data processing occurs on both leat.com and business.leat.eu domains.

Users of this plugin should ensure they comply with the terms and privacy policies of Leat before using this plugin:

- [Terms of Service](https://www.leat.com/legal/terms-and-conditions)
- [Privacy Policy](https://www.leat.com/legal/privacy-policy)

== Screenshots ==

1. Earn rules: decide how customers earn points for orders, birthdays, sign-ups and social follows.
2. Loyalty dashboard: a customer loyalty page built from blocks, showing credits, vouchers, ways to earn and rewards.
3. Tiers: show each tier, its perks and how close a customer is to the next one.
4. Gift cards: sell Leat gift cards as WooCommerce products, schedule delivery and redeem them in the cart.

== Installation ==

1. Upload `leat-crm-X.Y.Z.zip` to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Add your API key in the plugin settings.
4. Sync your rewards and vouchers with Leat to get started.
5. Build your loyalty pages with the Leat blocks in the WordPress block editor.
6. Add the loyalty blocks to any page or post to show points, rewards, and more.

== Frequently Asked Questions ==

= How do I get an API key? =

Sign up for a Leat account at [business.leat.eu](https://business.leat.com). Once logged in, navigate to Settings > API Integration to find your API key.

= Can I customize the loyalty dashboard appearance? =

Yes! The dashboard can be customized using CSS.

= Does this work with my existing WooCommerce store? =

Yes, Leat integrates seamlessly with WooCommerce.

= How are points calculated? =

By default, customers earn 1 point per currency unit spent (e.g., 1 point per $1). This can be customized in your Leat business portal, where you can also set up multipliers for specific products or categories.

= Is this GDPR compliant? =

Yes, Leat is fully GDPR compliant. We process all data in accordance with EU privacy regulations and provide the necessary tools for handling data subject requests. See our [Privacy Policy](https://www.leat.com/legal/privacy-policy) for more details.

= What happens if I uninstall the plugin? =

Your customer data and loyalty program settings are safely stored in your Leat account. If you reinstall the plugin later, you can simply reconnect using your API key and all data will be restored.

= How do I display loyalty content on my site? =

Use the Leat blocks in the WordPress block editor. Add them to any page or post to show the loyalty dashboard, a customer's point balance, rewards, and more — no shortcodes required.

The legacy [leat_dashboard], [leat_reward_points] and [leat_referral] shortcodes were removed in 5.0.0. If you used them, rebuild those areas with the Leat blocks on a page (preferred), or use a Content Block. See the migration guide: https://leat-docs.vercel.app/wordpress-plugin/migrating-from-shortcodes

= General Upgrade Guidelines =

Before major updates (x.0.0):

1. Backup site and database
2. Test on staging environment
3. Test purchase flow, points, vouchers, gift cards
4. Verify loyalty data intact

== Changelog ==

= 5.14.3 =

* A customer who returns to an unpaid order keeps their reward discount, and a reward's product no longer stays in the cart at full price once its discount is removed.

= 5.14.2 =

* Orders that earn no loyalty points no longer get an error note saying Leat's answer was lost, and order sync now reports them as done instead of failed.

= 5.14.1 =

* When Leat cannot be reached, saving a product no longer clears its gift card program or voucher promotion, and syncing promotions or rewards no longer deletes the ones stored in WordPress.

= 5.14.0 =

* Other plugins can now update a contact's attributes in Leat, and register their own custom attributes, with the new `leat_update_contact()` function and `leat_contact_custom_attributes` filter.

= 5.13.0 =

* You can now move the delivery date of one gift card on an order with "Reschedule this line" in the Leat: Gift Card Delivery panel, while the other gift cards keep their own dates.
* Gift card products converted to customer-entered amounts no longer issue a card for more than was paid, and a gift card already in a cart when its product is converted keeps its old price.
* The gift card editor in the cart and checkout now opens on the amount you chose and, after a save that fails, puts keyboard focus on the field to correct or back on the Save button.
* A site without a Leat API key no longer sends any requests to Leat, and gift card or voucher orders placed before you connect get a clear order note and can be created once you have connected.
* "Order again" now puts prepaid, voucher and gift card products bought at a customer-entered amount back in the cart at that amount, as long as the product still offers it.
* Confirm compatibility with WordPress 7.1 and WooCommerce 11.3.2.

= 5.12.0 =

* New "Gift cards earn points" setting under Points on orders > Exclusions: choose "When they're bought" to give points for buying a gift card and none for the part of an order paid with one, or keep the default "When they're spent", which works as before.
* The "Gift cards earn points" setting now has a shorter explanation, and the setting and its order note are translated into Dutch, German, French and Italian.

= 5.11.3 =

* Shop managers can now change a gift card's personal message and recipient name in the Leat: Gift Card Delivery panel on the order screen, and a gift card that hasn't been sent yet goes out with the new details.
* A gift card's recipient name and personal message can now be at most 100 and 500 characters, and a longer one gets a clear error on the product page, at checkout and in the order's gift card panel instead of being saved.

= 5.11.2 =

* A Leat gift card now also covers a one-cent rounding difference when it pays for the whole order, and an order waiting for payment whose gift card was never taken off its total can now be paid in full instead of being refused.

= 5.11.1 =

* On the block checkout, an order that a Leat gift card pays for in full can now be placed, instead of failing with "No payment method provided".
* A Leat gift card is now only charged for the amount it takes off the order total, so a one-cent rounding difference or a fee another plugin adds at checkout can no longer lead to the full order total being charged as well.

= 5.11.0 =

* The Leat settings are reorganized around what you do in them: a new Home page for set-up and anything that needs attention, the loyalty program pages together, Touchpoints and Gift cards & vouchers for your store, and one Settings page, with every setting kept as it was.
* When gift cards go to the buyer because the recipient's email isn't asked, checkout still offers the personal message field when it is switched on, as the gift card product page already did.
* After a gift card is added to the cart, its product page form now starts over empty instead of showing the details just entered, so it no longer looks as if the order wasn't sent.
* The Leat menu in WordPress now highlights the page you are on (Home, Customers or Settings), and the set-up checklist on Home is translated.
* "Delete plugin settings on uninstall" now really deletes the plugin's settings when you delete the plugin (deactivating keeps them, and this update switches it off once on stores that turned it on while it had no effect), the debug toolbar only shows to administrators on local or WP_DEBUG sites, and the My Account and gift card order links open the right Leat admin page.
* The Leat settings use clearer wording (points instead of credits, Rewards instead of Spend Rules, and gift card options that say what they ask for), and the reorganized admin is fully translated into Dutch, Belgian Dutch, German, French and Italian.

= 5.10.0 =

* You can now award loyalty points on more than one order status, for example for pickup or delivery orders that never reach Completed.
* A single selected reward order status is saved so that 5.9.0 still reads it after a rollback, Sync to Leat now awards an order that moved on from a reward status only when the plugin saw it reach that status (also while disconnected), and keeps that status for its automatic retries, and the shared API key webhook notices now tell you to take over a staging copy's webhooks, or to disconnect it and then delete its subscriptions in the Leat dashboard, because disconnecting it alone leaves them in Leat.
* Shops in Dutch, Belgian Dutch, German, French and Italian now see the reward order statuses setting and the shared API key webhook messages in their own language.
* Stores on one Leat account that each have their own API key now each receive their webhooks once every store on the account runs this version and has synced its webhooks, which each store does when its WordPress admin is first opened after the update and otherwise at its daily check, or straight away with Sync Webhooks on the Webhooks tab, and stores that share one API key are told to give each store its own key.

= 5.9.0 =

* The Customers list now shows an engagement label for each member: Engaged, Lapsing, Dormant earner or Passive.
* Gift cards no longer earn loyalty points: from this update, orders leave gift card products out when points are awarded and estimated, so an order of only gift cards earns nothing and a mixed order earns only on its other products, while orders already sent to Leat before this update are not changed and are refunded as before.
* Added an optional referral prompt on the order confirmation page that invites customers with a referral link to copy and share it.
* Prepaid top-ups and voucher products no longer earn loyalty points, and since any product with a Voucher Promotion selected counts as a voucher product, an ordinary product that also hands out a code stops earning too.
* The Spend Rules screen now has a "Create in Leat" link, and the plugin's links to the Leat dashboard's earn rules and rewards pages now open the right pages.
* The Customers list now labels members who earned before, have no points left and have been inactive for over 120 days as Lapsed.
* Order edits now wait for a refund or points award that is already running on the same order, points are only sent to Leat once the order has saved the record that stops them being sent twice, and a long wait or a repeatedly failing check now leaves a note on the order.
* The floating loyalty widget now says "loyalty program" instead of "loyalty programme".
* Shops in Dutch, Belgian Dutch, German, French and Italian now see the new order points messages, post-purchase referral settings and Customers list engagement labels in their own language.
* Shops in Dutch, Belgian Dutch, German, French and Italian now see the Lapsed engagement label and the Rewards screen's Create in Leat button in their own language.

= 5.8.0 =

* Added a store setting that lets customers pick only a delivery date for a gift card, which is then sent at a set time of day.
* Leat gift card products can now offer a choice of preset amounts and a custom amount together.
* Added Dutch, Belgian Dutch, German, French and Italian translations for the preset and custom gift card amounts and the date-only delivery settings.

= 5.7.1 =

* When Leat's answer to a manual points adjustment in the Customers view is lost, the admin is now told the adjustment may have gone through and shown the customer's current balance, instead of being invited to try again and adjust the points twice.
* A gift card order that another request completed while its payment was still being processed now gets its gift cards once WooCommerce records the payment, instead of staying without a card.
* An order completed twice at the same moment now earns its loyalty points only once, an award that could not reach Leat is retried automatically, and when Leat's answer to an award is lost it is no longer sent again, with an order note asking you to check the customer's points in Leat.
* A scheduled gift card email is no longer sent when, by its send date, the order is at a status that cancels gift cards or the card's order line was refunded but Leat did not cancel the card; the order gets a note instead.
* The Dutch, Belgian Dutch, German, French and Italian translations now include the newest gift card, loyalty points and webhook notices.
* Each store now manages only its own Leat webhook subscriptions, so several stores or a staging copy on one Leat account no longer take each other's webhooks, and a store that moved to a new address is shown the subscriptions left at its old address so they can be removed.

= 5.7.0 =

* A new opt-in setting, Create WooCommerce customers from Leat contacts, adds contacts created in Leat to your store as WooCommerce customers (or updates the customer with the same email address) without sending any account emails.
* The Customers list now shows each member's points and tier next to their orders and total spent, with a tab per tier, and stays fast on large stores by refreshing points and tiers from Leat in the background.
* Earn rules can now be limited to chosen Leat tiers, so only members in those tiers see and earn them, and each rule can set its own button text, instructions and, for Place order and custom event rules, a link.
* A new Gift card overview tab in the Leat settings lists the gift cards and prepaid top-ups your store sold, with totals for a chosen period, search, links to the orders, an on-demand balance check per card, and the products that sell them.
* New Loyalty Program settings, empty by default, let you exclude products, product categories and customer roles from earning points on orders, and the cart, checkout, product and order points estimates leave them out too.
* Add a loyalty Analytics tab with members, points and rewards, retention and revenue reports, and show your last 30 days of loyalty performance on the Leat admin home.
* Add four earn rule types: newsletter sign-up, visit a link, follow on X, and a custom event that other plugins can trigger with the `leat_custom_event` action.
* Suggest a gift card on out-of-stock product pages by choosing the gift card to promote in the Gift cards settings.
* Customers now see the credits an order earned on the order confirmation page and on My Account > View order once those credits are issued, which you can turn off under Show points on orders.
* A full refund now gives back all the points a customer spent on a reward used in that order, and two new Loyalty Program settings, both off by default, return a proportional share of those points when part of the order is refunded and take back points when you lower a quantity or remove a product while editing an order.
* Each promotion now shows its vouchers issued, available and used, its redemptions, the sales from orders that used its codes, and a list of its voucher codes, all fetched from Leat only when you open the promotion.
* Add an optional floating loyalty widget that shows customers their points, lets them redeem rewards straight into their cart, and invites guests to join, turned on under Customer Dashboard settings.
* Rewards can now set when their coupon expires, which other discounts it combines with, a minimum number of items in the cart, and their own redeem button text.
* Staff can now refund an unused reward redemption from the customer's page in the Leat Customers view, which returns the points to the customer and cancels the reward coupon, with a Check again action for a refund Leat has not confirmed yet, while a reward whose coupon is on an order shows that order instead.
* The Leat settings page has a Disconnect button that removes the saved API key and shop.
* Add store credit and gift card rewards, which customers redeem with their points for a Leat gift card they can see in their account and pay with in the gift card field at checkout.
* A new Touchpoints tab in the Leat settings lists every place the loyalty program shows up in your store, whether each one is live, off or not placed yet, and links to where you set it up.
* Leat ignores webhooks while the site is not connected and uses a new webhook secret after the API key changes, keeps due gift card hold releases and scheduled gift card sends waiting until the site is connected again instead of failing them, keeps contact email addresses out of the logs, lets only shop managers and administrators edit Leat rules, promotions and content blocks, and builds its settings list once per page load.
* The rewards block on the checkout now shows which reward coupons are applied, updates the order summary right away when one is applied or removed, and follows coupons removed from the order summary itself.
* The rewards a customer is offered are now cached for five minutes, and refreshed as soon as a reward changes in Leat, so loyalty pages make fewer calls to Leat.
* A full refund or cancellation of an order that used a discount or a reward now takes back all the loyalty points the order earned, and a partial refund takes back its share, for orders created in Leat after this update; for older orders whose whole refund Leat refuses, the order note now says how many points the customer kept.
* Earn rules need positive credits to be activated or claimed, except Place order rules, whose points Leat calculates.
* Gift cards are no longer left created but unfunded and unsent when a second request completes the order at the same moment as the payment (for example a thank-you-page auto-complete snippet with a persistent object cache): Leat checks its progress against the database, retries issuing automatically up to three times, and never creates a second card for an order it has already started.
* Cancelling a gift card on a refund or order status now reverses the transaction that funded it while the card is unused, holds delivery when Leat doesn't confirm that reversal, and adds an order note when a cancellation fails, when a card stays usable after a refund by amount, or when value paid with a gift card can't go back onto the card.
* Refunding an order whose gift card was partly spent now takes back what is left on the card, a refund of several gift cards reaches the right card when one is waiting for Leat to confirm its cancellation, gift card cancellation notes no longer say a card holds value it doesn't, and a gift card left unfunded by a failed request to Leat is funded and sent when issuing is retried.
* Loyalty points are no longer taken back twice when a refund, the points award and the scheduled check run for the same order at once, and order notes no longer ask you to take back by hand points Leat already took back, and now name refunded items whose points could not be taken back.
* Refunds no longer take a customer's loyalty points back twice when Leat's answer to a return is lost, and items refunded before an order's points were awarded are now taken back right after the award.
* The new points and refund messages in the order screen and the Leat admin pages are now translated in Dutch, Belgian Dutch, German, French and Italian.
* Loyalty points are no longer taken back twice when a refund lands while an order's points are being awarded, an earn rule claim whose answer from Leat was lost is kept instead of being paid again and is listed on the customer's page in the Customers view for the merchant to check, reward point returns that find the order busy are always retried, and the points shown on an order leave out points taken back since.
* The translation template (leat-crm.pot) is valid again, so translation tools such as Poedit and Loco Translate can import it.
* Pulse and the new gift card messages are now fully translated in Dutch, Belgian Dutch, German, French and Italian, and Pulse no longer shows signed-in customers a log-in prompt when their points can't be loaded.
* Redeeming a reward always shows its code and applies it to the cart, even when the points balance cannot be refreshed right away.
* Refunding an order whose loyalty points were not awarded yet, or were already taken back, now adds one plain note instead of red "No previous order action run found" or "Cannot return more of line item" errors, while real failures are still reported.
* Once a refund returns a reward's points, its coupon can't be used again (even if the order is later cancelled, trashed or loses the coupon), a partial refund returns nothing while other coupons also discount the order, order edits only take back points Leat still counts, and a store credit or gift card reward's points are only returned once its gift card shows no transactions.
* Reward points are returned more reliably after refunds: a refund Leat refuses no longer leaves the reward coupon unusable, a full refund still returns the points when the order's status is changed before a delayed return runs, and the "Credits not returned" list now shows the code of a gift card reward that needs checking with a "Card holds value" action.
* The Dutch, Belgian Dutch, German, French and Italian translations now cover all the new texts in this release.

= 5.6.1 =

* Prepaid top-ups and vouchers that could not be created are tried again the next time the order reaches its top-up or voucher status, while ones Leat may already have created are flagged in an order note instead of being created twice.

= 5.6.0 =

* Gift cards bought in your store are now created once the order is paid; for bank transfer, cash on delivery and cheque orders, and orders made free with a coupon, you confirm the payment with the new "Confirm payment for gift cards" button in the order's "Leat: Gift Card Delivery" panel.
* Prepaid top-ups are now only added once an order is in a paid status, so a top-up status that is not a paid status, such as pending, on hold, failed or a custom status, falls back to completed.
* Prepaid top-ups are now worth what the customer paid for the product after coupons and discounts, not the price before them.
* A new "Allow sign-up from the Leat modal" setting (on by default) lets you switch off account creation in the sign-in modal, and sign-ups are now also limited per hour across the whole site.
* Saving an earn, spend or promotion rule from the Leat settings now only updates existing rules of that type.
* Stores can define LEAT_API_KEY in wp-config.php so the API key is read from there instead of the settings.
* Loyalty blocks now accept only standard color, spacing and border values in their style settings.
* The cart now limits how many loyalty lookups one guest visitor can run per hour, and a guest's points estimate no longer reflects an existing contact unless "Only reward known contacts" is on.
* Content blocks now use only the display locations offered in the editor.
* Customer coupon lists now show only the coupons that belong to the customer.
* Once-only earn rewards are now recorded exactly once even when a claim is submitted more than once, and duplicate claim records are cleaned up when the plugin updates.
* Gift cards and coupons now work together smoothly: the gift card covers the amount left after the coupon discount, in both the classic and the block checkout.
* Gift card codes entered at checkout are now tidied before they are checked.
* Gift card checks at checkout now follow the same per-visitor limit as the balance check.
* Gift cards from products set to "use the regular price" are now worth only the paid share of the regular price when a coupon lowered the price, while a sale price still gives the full regular price.
* Someone who is sent a gift card is no longer subscribed to your marketing list or credited to the buyer's referral code just because their email address was entered at checkout.
* Gift card refunds from the order screen now follow your WooCommerce order permissions.
* Refunding part of a gift card order now cancels a card that still has balance instead of stopping at a card the recipient has already spent.
* Gift cards bought in an order that was paid short, because a gift card used at checkout could no longer be charged, now wait for you to confirm the payment in the order's "Leat: Gift Card Delivery" panel before they are created.
* A guest checkout now leaves the details of an existing loyalty contact with the same email address unchanged.
* A customer locked out of the sign-in form after repeated failed attempts is now let back in as soon as they reset their password, as the lockout message already promised.
* Leat now stops writing info and debug log entries once a day's log file reaches 25 MB (adjustable with the `leat_log_max_daily_bytes` filter), keeps logging warnings and errors, and shows a notice on the Logs page.
* Leat logs now show shortened gift card codes and email addresses, limit the size of logged values, and copy only warnings and errors to the WordPress debug log.
* Text entered in the loyalty heading, paragraph and product points blocks now supports basic formatting only.
* The Leat sign-in modal no longer shows the sign-up form when "Allow sign-up from the Leat modal" is turned off, and tells visitors with an unknown email that creating an account isn't available.
* The points calculator now shows prices for published products only, caches its results and backs off when Leat is slow.
* Prepaid top-ups and vouchers are now issued once per purchased unit even when a payment gateway's webhook and the customer's return both process the same order, so processing an order again never issues the same unit twice.
* Product names in the Leat admin product picker now show as plain text, apart from WooCommerce's variation description.
* "Sync to Leat" on the products list now only syncs products the current user is allowed to edit.
* Only published earn and promotion rules are now shown publicly.
* A voucher that Leat reports as redeemed no longer gets its WooCommerce coupon published again when a voucher webhook or sync updates it.
* Setting an order to Refunded, or refunding it in full by amount only, now deactivates its vouchers and reverses its prepaid top-ups when the "refunded" status is selected in the withdrawal settings.
* Improved how the loyalty sign-up form handles requests.
* Release packages are now built reproducibly, so every download can be verified against the published release.
* Refunds and cancellations now return the loyalty points of orders that were first sent to Leat when they reached the reward status, such as virtual orders WooCommerce completes on payment.
* Earn and spend rules with a start or expiry date now follow those dates in your store's timezone.
* The Leat settings API now needs the same administrator permission as the Leat settings page.
* The settings page no longer shows the full API key, only a masked version of it.
* Improved how Leat settings are saved.
* Redeeming a reward now returns the customer's credits automatically if the reward's coupon can't be created.
* The rewards list for visitors who are not logged in now shows only rewards that are currently running.
* Rewards marked "Claimable on location only" are no longer offered for claiming online.
* Redeeming a reward now checks that the reward is active and offered to the customer.
* Tier icons in the tiers list block now display standard SVG shapes, so check that any custom tier icons still look right.
* Deleting the plugin now also removes the Leat log folder.
* You can now see and retry credit returns that need attention from the Customers tab in the Leat admin.
* Signing up with, or changing an account to, an email address that already belongs to a loyalty contact now includes an email confirmation step.
* Refunding one line of an order that holds the same voucher product on several lines now deactivates the vouchers of the refunded line instead of the first line's.
* Refunding a voucher or prepaid top-up order in several partial refunds now deactivates or reverses each refunded unit once, instead of repeating the same unit and leaving the rest active or credited.

= 5.5.0 =

* On WordPress 7.1 and later, choose a custom icon for each earn rule from any registered icon collection, including a new Leat collection, while rules without a choice keep their current icon.
* Add a Gift Card Balance block where customers enter a gift card code to see its balance and expiry date.
* On WordPress 7.1 and later, upload your own filled SVG icons in the earn rule icon picker and use them on any earn rule.
* Fully remove the new account when joining the loyalty program fails on a multisite network, so the customer can sign up again with the same email address instead of being told it is already registered.
* Earn rule icons now follow the `--leat-icon-color` CSS variable, so a theme can recolor the default icons and picked icons alike instead of the default icons always showing in black.
* Modernize frontend block assets and registration for more reliable editor and checkout compatibility.
* Refreshed the WordPress.org plugin page with a new banner and screenshots of earn rules, the loyalty dashboard, tiers and gift cards.
* The Leat gift card product edit screen no longer shows the Prepaid Top-up checkbox or the "Customer enters an amount" field, and variable products no longer show that amount field either.
* A gift card product that is also marked as a prepaid top-up now issues only the gift card for a payment, and saving the product or its variations turns the prepaid setting off.
* Gift card balance lookups now reveal only a card's status, balance and expiry date and are limited to 10 per IP address every 10 minutes, and classic checkout applies a gift card without a separate balance lookup.
* Keep loyalty program membership separate for each site in a multisite network, so a customer who joined on one site is no longer treated as a member on every other site.
* Report when Leat is temporarily unreachable instead of showing a loyalty member as not enrolled, failing their enrollment outright, or presenting an empty loyalty history as if it were real.
* Confirm compatibility with WordPress 7.1 and WooCommerce 11.2.1.

= 5.4.0 =

* Coupons no longer discount **Leat gift card** products, including gift card products you convert to the new type, so a gift card is always worth the amount the customer chose.
* Existing gift card products can be converted to the **Leat gift card** type in one click from the Products list or the product's edit screen when their setup maps exactly, and the conversion can be undone.
* The setup wizard now creates **Leat gift card** products without needing WPC Name Your Price, and refuses gift card amounts it can't sell, such as a missing minimum or maximum or a price of 0, instead of creating a product nobody can buy.
* New **Leat gift card** product type selling a fixed or promotional amount, a choice of amounts or a customer-entered amount, where customers choose the amount, recipient, message and delivery date on the product page and can edit them in the cart and checkout.
* Gift card, prepaid and voucher products can now let customers enter their own amount, from a list or a range with an optional minimum and maximum, without the WPC Name Your Price plugin.
* Stores that used WPC Name Your Price for Leat products are moved to Leat's own amount field automatically on update, every gift card, top-up and voucher keeps its value, including for orders and carts from before the update, and WPC no longer changes the price of Leat products, even when it is activated later.
* Saving a gift card, prepaid or voucher product whose customer-entered amounts can't be sold, such as a maximum below the minimum or a list without a valid amount, now shows a warning explaining what to fix.
* On multilingual stores the loyalty opt-in checkbox on the block checkout now shows in the visitor's language, and Leat no longer fills the debug log with "translation loading was triggered too early" and gift card delivery date `placeholder` notices on every page load.
* On the block checkout, an order whose gift cards each have their own recipient no longer shows a gift card recipient, message or delivery date that the buyer typed before the checkout recipient fields were hidden.
* A gift card line whose recipient an admin changed in the delivery panel is now labelled "changed by admin" instead of "chosen by the customer".
* The gift card delivery panel only offers "Re-send this line" when that line has an issued gift card that was not cancelled by a refund.
* The Re-send button in the gift card delivery panel now re-sends only gift cards that were already delivered, so a card scheduled for a later date is no longer sent early.
* Refunding a gift card order no longer adds a "pending scheduled send cancelled" note when no send was scheduled.
* A partial refund now cancels the gift card of the order line you refunded instead of the first gift card line of the same product, which may already have been sent to someone else.
* Editing a product no longer writes a "wc_enqueue_js is deprecated" notice to the debug log on WooCommerce 10.4 and later.
* Customers now get their credits back automatically when a redeemed reward's coupon cannot be created, and free product rewards whose products are all unavailable can no longer be redeemed.

= 5.3.0 =

* Gift card recipient addresses can now be corrected from the WooCommerce order. The "Leat: Gift Card Delivery" panel shows which address the card will be delivered to, lets staff fix a mistyped one, and re-sends the same card — same code, balance and message. Every change is recorded as an order note.

= 5.2.0 =

* Gift card and birthday checkout fields now show in the shop's language. In the Blocks checkout, the gift card fields (recipient email, name, message, scheduled delivery) and the birthday field were registered before WordPress had loaded the plugin's translations and before multilingual plugins such as Polylang had picked the visitor's language, so their labels always appeared in English. They are now registered after translations are available, which also removes the "translation loading triggered too early" notice for these fields on WordPress 6.7+. The plugin now also ships German (de_DE), French (fr_FR) and Italian (it_IT) translations alongside the existing Dutch ones.
* Fixed gift cards being lost when a checkout was submitted twice. A repeated "Place order" click (or a retried payment) could create a second order at the full price while the gift card had already been debited for the first, unpaid order, so customers were asked to pay the full amount at the payment provider and the card balance was gone until staff topped it up manually. The applied gift card now stays with the checkout: a repeated submit resumes the same order at the same reduced total, a card is debited only once per checkout, and when a new order replaces an unpaid one the earlier debit is returned to the card first. Gift card value debited for an order that is cancelled, fails or expires unpaid is now returned to the card automatically, with an order note. If a card's balance changes before the order is placed, the customer is told and the order total is corrected instead of the difference being absorbed silently; if a card can no longer be charged at all, it is removed from the order, the total is restored and the customer sees why. The Blocks checkout now debits the gift card as well (it previously never did) and no longer subtracts the card twice from the order total. Two submits that arrive at the same moment are now serialised, so a simultaneous double click cannot debit the same card twice; if the gift card is momentarily busy with another attempt at the same order, the checkout stops with a message asking the customer to try again rather than placing an order the card does not back. If Leat cannot be reached to return a card's value, the return is retried in the background instead of being left to staff. An order that is manually marked as paid but whose gift card can no longer be charged now moves to on-hold, so it is not fulfilled while part of the total is uncollected.

= 5.1.2 =

* Store managers can now filter the WooCommerce Orders list to find orders with scheduled gift card deliveries. The filter works with both High-Performance Order Storage and the legacy order screen, including schedules saved by Checkout Blocks.
* Viewing or updating the cart is faster, and no longer stalls when Leat is slow to answer. Every single cart request used to make two uncached calls to Leat - one to look up the shopper's contact, one to estimate the points the order would earn - so a slow connection added that wait to every add-to-cart, coupon and checkout update. Both results are now cached, the calls are skipped entirely for empty carts and stores that aren't connected, they use a much shorter timeout, and after a failure the plugin pauses for five minutes instead of retrying on every request. Joining the loyalty programme still takes effect immediately.
* Removed the debug messages the loyalty blocks wrote to the browser console on every page view, including on cart and checkout. Genuine error reporting is unchanged.
* Redeeming a reward no longer reports "We couldn't add your reward to the cart automatically" when the cart is actually fine. The block used to read the cart before applying the reward, so a store where any other plugin or theme breaks WooCommerce's Store API failed at that first read - before the reward had been applied at all. The read is gone: the reward is applied first, and if the response can't be read back the customer is simply shown their discount code, with links to their cart and checkout, instead of an error and a retry button that can never succeed.

= 5.1.1 =

* The Leat debug panel — the floating panel shop managers can open on an order, a user profile, or the Leat settings screen — now uses a light theme that matches the WordPress admin around it, instead of the dark panel it used before. Text, badges and buttons were recoloured for readable contrast on a light background, and long identifiers such as order and gift card UUIDs now wrap inside the panel rather than running past its edge and overlapping the line beneath them.
* Gift card recipient details entered in the block-based checkout are now captured reliably. Previously the plugin copied the recipient email, name, message and scheduled delivery date onto the order at a moment when WooCommerce had not yet attached them, so whether they were captured depended on whether the buyer's last field edit had reached the server before "Place order" was clicked. That race is closed: the details are copied at the point WooCommerce writes them, on every order. Scheduled delivery dates on orders affected by the earlier bug are also honoured now instead of the gift card being sent immediately, and the loyalty opt-in checkbox at block checkout no longer risks being recorded as unticked for the same reason.
* Gift cards bought through the block-based checkout are no longer stranded without a recipient. WooCommerce stores the recipient address on the order as an additional checkout field, and the plugin keeps its own copy of it; on some orders that copy was never written, and the gift card was then created but never emailed — even though the recipient address was plainly visible on the order in the admin. The recipient address, name and message are now read from WooCommerce's own field whenever the plugin's copy is missing.
* The plugin's WordPress.org page now lists the full release history under Changelog, instead of only the current and previous release. The complete history had always shipped in the plugin's changelog.txt, but WordPress.org only renders readme.txt, so older entries were never visible there.

= 5.1.0 =

* The plugin now verifies that the configured Shop ID actually belongs to the connected Leat account. If it doesn't - for example after switching a site between two Leat accounts - a site-wide admin warning explains the problem and links to the settings, and loyalty syncing and gift card processing are paused (with an explanatory note on affected orders) until the correct shop is selected, instead of every gift card funding and points call silently failing with "Shop not found".
* The gift card checkout notice "No gift card products found" no longer floods the plugin log on production sites; it is now only recorded when debug logging is enabled.
* Gift cards are no longer silently skipped on stores running a persistent object cache. The plugin verifies each step of gift card processing by reading back what it just saved; on busy stores a second request could serve a cached copy of the previous value, so the check failed and the gift card was never issued - leaving only an order note asking for intervention. The check now re-reads past the cache before giving up, and every unverified step is written to the plugin log so it can be found without opening the order.
* When gift card creation, funding, or delivery fails, or a loyalty order cannot be created or processed, the order note now includes the underlying Leat API error in a collapsible "Technical details" section - so the cause stays diagnosable on the order itself even after the plugin log has rotated.
* The loyalty points-award call now waits up to 60 seconds instead of 10 before giving up. Awarding points can legitimately take longer than 10 seconds on the Leat side, and aborting early caused "Failed to process loyalty order" notes on stores where the points had actually been awarded. A new `leat_api_request_timeout` filter also lets any Leat API request's timeout be tuned per site without a plugin update.
* Prepaid refunds now reverse the correct top-up transaction for every unit when an order line has a quantity greater than one.
* Confirm compatibility with WordPress 7.0 and WooCommerce 10.9.4.

= 5.0.0 =

* WordPress 6.6 or newer is now required.
* Loyalty pages now use Leat blocks or Content Blocks; the legacy loyalty shortcodes have been removed. Sites upgrading from an older version see a one-time migration notice with next steps.
* Birthday fields can be used during registration, checkout, account editing, and loyalty enrollment, with a new one-time birthday reward option.
* Free / Discounted Product rewards now support product choice and apply the reward to the selected item only.
* Spend Rules make product selection clearer and stay updated when rewards change, even after temporary connection issues.
* Gift cards now process more reliably through checkout and order completion, use the buyer's email when no recipient is provided, and explain when follow-up is needed.
* Loyalty data and rewards now load more reliably for signed-in customers, while unrelated orders avoid unnecessary loyalty or gift-card processing.

= 4.6.0 =

* You can now retry syncing an individual order to Leat from its order details.
* You can now select multiple orders and sync them to Leat in one action.
* The plugin now clearly flags incomplete setup and waits to sync until it is complete.
* Retried order syncs now award points correctly when the order qualifies.
* Gift cards are now consistently cancelled whenever an order is refunded — including when the order is set to Refunded directly or refunded by total amount, in addition to the existing per-line-item refunds.
* When a single line holds several gift cards, refunding them one at a time now cancels a different card each time, so every refunded card is correctly voided.
* Gift card refunds now keep card balances accurate when a refund is retried.
* Rewards that are turned off now correctly appear unavailable.

= 4.5.0 =

* New Customers screen in the Leat admin lets you browse your loyalty members and open any customer to see their details.
* Rewards now add to the cart more reliably and show clearer next steps.
* Customers now see newly redeemed reward coupons immediately without refreshing the page when using content blocks.

= 4.4.1 =

* Signing in or joining via the enrollment modal no longer fails with a server error when the email already exists as a Leat contact but has no WordPress account yet — the existing contact is now linked to the new account instead of returning an error.
* A failed enrollment now returns a readable error and cleanly removes the half-created account, instead of triggering a fatal "critical error" and leaving an orphaned WordPress user.
* Enrolling without filling in a name no longer overwrites an existing Leat contact's saved first and last name with blanks.
* Tiers List block now orders tiers from the entry level up by default, with a new "Tier order" control to reverse it (top tier first).
* Tiers List block no longer marks a higher tier as "Achieved" while the customer is only on a lower tier.
* Digital gift cards no longer fail cart validation when Leat returns a zero maximum amount, which now correctly means the program has no maximum.

= 4.4.0 =

* Spend Rules List block can now fall back to the selected product's photo for "Free / Discounted Product" rewards that don't have a manually configured reward image. Enable "Show product photo for free/discounted product rewards" in the block's Display Settings. Uses WooCommerce's catalog thumbnail size for high-quality square imagery; draft, pending, and private products are excluded.
* Spend Rules List images now use an aspect ratio preset (Square 1:1, Landscape 4:3, Portrait 3:4) instead of a freeform height + fit control. Keeps reward cards visually consistent across the grid regardless of source image dimensions.
* Spend Rules List grid is now fixed at 3 columns on desktop, automatically dropping to 2 columns under 1100px and 1 column under 600px. The Grid Columns control has been removed from the block inspector.

= 4.3.0 =

* Unified sign-in, sign-up, and join experience across every loyalty block. Clicking "Sign in", "Create account", or "Join program" now opens the same in-page modal instead of redirecting customers to the WordPress login page, so they stay on the page they were browsing.
* Gift card amounts are now validated against the program's configured minimum and maximum before checkout — on the cart page, classic checkout, and block checkout. Shoppers see a clear error like "Maximum gift card amount for {product} is {amount}" instead of paying and then having the gift card silently fail to fund due to a program limit.
* Content Blocks now always open in the Gutenberg block editor, even on sites running Classic Editor or other plugins that disable Gutenberg site-wide.

= 4.2.1 =

* Restored PHP 7.4 compatibility. The gift card service and the bundled PSR logger interface no longer use PHP 8-only syntax (union return types), which had caused a critical fatal error on activation/use for sites running PHP 7.4.

= 4.2.0 =

* Refreshed loyalty Gutenberg patterns with a cleaner, more modern layout — including a redesigned hero section that adapts to logged-in, guest, and enrolled states, a two-card layout showing the customer's points balance alongside the program intro, and a hero background image option for richer storefront styling.
* New "Add to Wallet" button block lets enrolled members save their loyalty card to Apple Wallet or Google Wallet from any page where you place the block.
* Scheduled gift card sending — buyers can pick a future delivery date and time at checkout (classic and block checkout). The gift card is still created and funded at the order's trigger status as before; only the recipient email is deferred, delivered via a single scheduled job per order (Action Scheduler).
* New "Minimum gift card lifetime on delivery" setting caps how far ahead delivery can be scheduled, derived from each gift card program's expiry (cards expire from creation, not from send), and automatically disables scheduling for programs whose lifetime is too short.
* New "Leat: Gift Card Delivery" panel on the order edit screen shows per-card delivery status and lets staff reschedule, cancel, send now, or re-send (force) scheduled gift cards.
* Buyers now see their scheduled delivery date on the order-received page.
* Refunds and gift-card-cancelling order statuses now withdraw individual cards and only cancel a pending scheduled delivery when no deliverable cards remain, so a partial refund leaves the remaining cards on schedule.

= 4.1.3 =

* Gift card code order note is now an internal admin note instead of a customer-facing note, preventing an unwanted order note email being sent to customers

= 4.1.2 =

* Enrollment modal inputs now show placeholder text using the configured label values
* Body scroll lock now also locks the html element, preventing page scroll behind the modal on themes that scroll via the root element

= 4.1.1 =

* Enrollment modal no longer renders behind sticky headers — overlay z-index raised to 999999 to exceed common theme values (e.g. Divi's 100000)
* Enrollment modal input fields now reset theme-injected box-shadow and inherit font-family, preventing themes from overriding field appearance

= 4.1.0 =

* Join Program Button now opens an enrollment modal instead of redirecting guests — handles both guest registration (passwordless, with optional first/last name) and logged-in enrollment in one step, with a success state and automatic cache-busting reload
* New REST endpoint POST /leat/v1/register-and-join creates a WordPress user, Leat contact, and auth session in a single transactional flow; rate-limited to 10 requests per IP per hour to prevent spam and email enumeration
* Join Program Button block has 10 new Gutenberg-editable attributes for all modal text, button labels, and field visibility toggles, accessible from two new "Modal Settings" and "Success" sidebar panels
* LoyaltyHeading block no longer silently creates a Leat contact when a logged-in user loads the block, which was bypassing the auto_enroll_on_registration setting entirely
* Join Program Button no longer performs a redundant enrollment fetch on the frontend — the server-rendered enrollment status is authoritative and the block only renders for non-enrolled users
* Passwordless registration via the enrollment modal now uses a session cookie (non-persistent) instead of a remember-me cookie

= 4.0.1 =

* Earn rules action buttons ("Claim", "Inloggen om te claimen") now render as underlined text links matching the design, instead of appearing as tiny pills with zero padding caused by block color settings overriding CSS text-link styles
* Removed the non-functional "Button Colors" inspector panel from the Earn Rules List block

= 3.6.2 =

* Spend Rules List block can now show available rewards to logged-out visitors when "Show rewards to non-enrolled users" is enabled, with a Sign In CTA on each card
* Reward card descriptions now render consistently across enrolled, non-enrolled, and guest states

= 3.6.1 =

* Settings save no longer blocks with "Shop ID is required" when the user is correcting a bad API key — shop_uuid is only required when the API key isn't being changed in the same request

= 3.6.0 =

* Add optional gift card recipient name field in classic and Blocks checkout, forwarded to Leat send-by-email API for personalized gift card emails
* Add "Disable recipient name" setting to hide the recipient name field (coupled with the recipient email toggle)
* Show gift card recipient name in the admin debug toolbar
* Tiers List block cards no longer stretch to match the tallest sibling
* Add missing settings field

= 3.5.9 =

* Add contextual documentation links throughout the admin settings (header, every tab, onboarding steps and empty states) pointing to leat-docs.vercel.app
* Not showing of per-tier perks in the Tiers List block.
* Documentation link title attribute could break in translations containing apostrophes

= 3.5.8 =

* Rare fatal error when activating the plugin alongside other plugins using the same dependencies

= 3.5.7 =

* Spend rule type field rendered as read-only text instead of a dropdown select

= 3.5.6 =

* Promotion rules not saving due to missing uuid parameter in REST request

= 3.5.5 =

* Select fields (e.g. Gift Card Order Status) not restoring saved value after page refresh
* Gift card email errors now show the actual API error reason in WooCommerce order notes instead of a generic failure message

= 3.5.4 =

* Blocks not rendering when loaded via shortcode or outside post content (e.g. ACF fields, page builders)
* Block default strings (buttons, messages, empty states) not translatable due to wrong text domain and missing i18n wrapping

= 3.5.3 =

* Cache subscription types API response

= 3.5.2 =

* Marketing consent subscription select not rendering its options
* Add editable empty state text for the Earn Rules List block
* Earn Rules List empty state styling inconsistent with other blocks

= 3.5.1 =

* dev: Fix build issues

= 3.5.0 =

* Redesigned settings dashboard
* Credits currency not respecting the "Credits name" setting, always showing "points"
* Block editor strings not translatable due to incorrect text domain
* Styling issues around save buttons
* Refresh translations for nl_NL and nl_BE
* Redesigned earn rules, webhooks, and promotions settings pages

= 3.4.1 =

* Gift cards not being created correctly on stores with High-Performance Order Storage (HPOS) enabled
* Vouchers not being created correctly on stores with High-Performance Order Storage (HPOS) enabled
* Gift cards could be issued multiple times for the same order in some cases
* Vouchers could be issued multiple times for the same order in some cases
* Improve performance of loyalty points display in checkout
* Improve checkout reliability when the loyalty API is slow or unavailable
* Improve Dutch translations on Gutenberg templates (patterns)

= 3.4.0 =

* Mark rewards as "offline" to indicate to customers that they can claim this on location.
* Fix debug toolbar assets not loading due to incorrect plugin root path resolution

= 3.3.1 =

* Fix fatal error when moving attendees via Event Tickets — enqueue_admin_scripts now accepts nullable hook argument
* Replace exact API key length check with a minimum length validation to support variable-length PATs

= 3.3.0 =

* Sell vouchers directly as WooCommerce products.

= 3.2.6 =

* Add `[leat_content_block id="X"]` shortcode for rendering content blocks in page builders
* Add "Shortcode" column to content blocks admin list table for easy copying

= 3.2.5 =

* Include tax in order line items instead of sending as separate charge
* Loyalty points refund errors now show actual API error message in order notes instead of generic failure message
* Shipping and fee charges now include tax amounts
* Default reward order parts now includes tax (B2C default)
* Increase log retention to 30 days

= 3.2.4 =

* Gift card amounts showing as undefined in legacy WooCommerce checkout
* dev: Decrease logging

= 3.2.3 =

* Improve loyalty points calculation

= 3.2.2 =

* Add `leat_reward_order_statuses` filter to allow multiple order statuses to trigger points awards

= 3.2.1 =

* Settings not changeable

= 3.2.0 =

* New Rewards Checkout block for displaying and redeeming rewards

= 3.1.6 =

* dev: fix build

= 3.1.5 =

* Promotion rule label not saving when using translatable text format

= 3.1.4 =

* Add referral statistics cards to the Referral Rewards block showing referred and completed counts

= 3.1.3 =

* Tiers List block not highlighting the current tier for enrolled users

= 3.1.2 =

*  dev: fix build

= 3.1.1 =

* Remove DI container caching that could cause crashes on some production sites after plugin updates

= 3.1.0 =

* Content Blocks system for displaying Gutenberg blocks at WooCommerce hooks
* Points display with enrollment invitation for non-members on product pages
* Referral codes not being attributed when new users sign up via order processing
* Gutenberg editor not showing up on certain pages
* Points Display block not rendering on WooCommerce Blocks checkout frontend
* Resolved Store API namespace collision between PointsExtension and GiftcardExtension
* Improved security for Content Block rendering

= 3.0.3 =

* Loyalty Dashboard Page setting now enforces Gutenberg block editor even when Gutenberg-disabling plugins are active

= 3.0.2 =

* Improved error handling consistency across all REST API endpoints

= 3.0.1 =

* Fixed gift card discount not being correctly applied to order totals during checkout
* Resolved issue where WooCommerce would recalculate order totals and remove gift card discounts
* Resolved dependency injection caching issue that could cause errors with WooCommerce Blocks
* Improved gift card total calculation logic to prevent double subtraction
* Enhanced compatibility with payment gateways to ensure correct amounts are charged

= 3.0.0 =

* Added Gutenberg blocks for building custom loyalty dashboards
* Added block patterns for quickly constructing loyalty pages
* New Loyalty Heading block with dynamic content based on enrollment status
* New Loyalty Paragraph block with rich text editing and variable support
* New Join Program Button block for enrolling customers
* New Earn Rules List block displaying ways customers can earn points
* New Spend Rules List block showing available redemption options
* New Coupons List block for displaying customer vouchers and coupons
* New Referral Rewards block for sharing referral links
* New Tiers List block showing loyalty program tiers
* New Points Display block integration for WooCommerce Blocks checkout
* New Giftcard Coupon block integration for WooCommerce Blocks checkout
* Added "Loyalty Hero with Image" pattern for creating hero sections
* Added "Earn Rules Section" pattern for pre-built earning opportunities layout
* Added "Spend Rules Section" pattern for pre-built redemption options layout
* Added "Referral Section" pattern for pre-built referral program layout
* Added "Coupons List Section" pattern for pre-built vouchers layout
* Added "Tiers Section" pattern for pre-built loyalty tiers layout
* Added "Complete Dashboard" pattern for full loyalty dashboard setup
* Added Loyalty Preview Sidebar for testing enrollment states in the block editor
* Various bug fixes and stability improvements

= 2.5.5 =

* Giftcard emails not being saved when using HPOS.

= 2.5.4 =

* Fixed product search not working in promotion rules settings
* Fixed continuous background polling on promotion rules page

= 2.5.3 =

* dev: Change tested up until WC version

= 2.5.2 =

* Missing permissions for visiting the dashboard settings

= 2.5.1 =

* dev: Text domain change
* Remove (optional) text from gift card checkout fields

= 2.5.0 =

* Added promotional sale pricing for gift card products
* Fixed issue where variation gift cards used parent product pricing instead of variation-specific pricing
* Fixed gift card amount calculation for product variations

= 2.4.12 =

* Improve security, and overall stability
* move the debug widget to a button in the ui so it doesn't permanently show in the order window

= 2.4.11 =

* Gift card recipient email and message fields now display correctly in WooCommerce Block Checkout
* remove order meta display, this is handled by the debug chat

= 2.4.10 =

* Fixed gift card email sending return type error that caused fatal error when API response was a string instead of array
* Gift card refunds now work correctly even after the gift card has been partially used by the customer
* Gift card amounts now correctly include tax to ensure customers receive the full value they paid (e.g., £5.00 gift card with 20% VAT now creates £5.00 gift card instead of £4.17)
* Refund logic now fetches and sorts all transactions to find the most recent one before reversal
* Enhanced Debug Toolbar to display comprehensive gift card information from order items including UUIDs, transaction details, and amounts
* Improved refund success validation with explicit object checks and reversal transaction UUID tracking in order notes

= 2.4.9 =

* Fixed gift card email sending error that was showing checkout error message to customers despite successful order processing

= 2.4.8 =

* Resolved gift card transaction creation issue that could prevent gift cards from being funded properly

= 2.4.7 =

* Added official WooCommerce High-Performance Order Storage (HPOS) compatibility declaration
* Added HPOS-specific hooks for gift card columns in order list admin
* dev: HPOS was already fully supported - this update simply adds the formal compatibility flag required by WooCommerce

= 2.4.6 =

* dev: Fix build

= 2.4.5 =

* Store UUID in user meta if not already stored.
* Dashboard not rendering even if already joined program

= 2.4.4 =

* JS not being enqueued properly in WooCommerce account dashboard
* Ensure we check if a contact can be accessed before updating attributes
* dev: Add better logging system, available via /wp-admin/admin.php?page=leat-logs

= 2.4.3 =

* Use WC Blocks button for the points display.
* Allow WC Blocks button te be changed in settings
* Error when editing variations in a single product

= 2.4.2 =

* Manually add points display to the checkout via inner blocks.
* Settings for points display are not managed in the Gutenberg component.

= 2.4.1 =

* dev: Fix build

= 2.4.0 =

* Show the amount of points the customer will earn in the checkout.
* A smart widget to debug orders and users.
* Overall quality of life improvements

= 2.3.4 =

* Fixed edge case where corrupted refund data could attempt to return more items than originally purchased
* Added quantity clamping logic to prevent over-refunding of loyalty points
* Improved refund validation with detailed warning logs for invalid refund quantities
* Better protection against data integrity issues from manual database edits or plugin conflicts

= 2.3.3 =

* Fixed critical issue where order refunds could deduct more loyalty points than originally awarded
* Fixed duplicate refund processing caused by WooCommerce firing multiple refund hooks
* Improved order return response handling for better reliability
* Added detailed tracking of returned line items per order

= 2.3.2 =

* Fixed an issue where coupons sometimes were multiplying in the cart

= 2.3.1 =

* Keep the same product identifier to ensure no duplicates are created during order

= 2.3.0 =

* Added loyalty opt-in checkbox at checkout
* Added loyalty program status display in order admin
* Added product sync actions in WooCommerce product list
* Improved settings page with contextual help
* Improved order status messages for better clarity
* Fixed duplicate "Customer is not enrolled" order notes
* Fixed points awarded not displaying in order admin
* Fixed opt-in checkbox not saving correctly for WooCommerce Blocks checkout
* Fixed contact UUID not saving for logged-in customer orders

= 2.2.5 =

* Resolved critical error when processing gift cards with DateTime expiration dates
* Improved handling of multiple expiration date formats (DateTime objects, arrays, and strings)

= 2.2.4 =

* Inactive gift cards can no longer be applied at checkout
* Gift card balances are now deducted immediately when orders are placed, preventing double-use
* Improved error messages to prevent information disclosure about gift card status

= 2.2.3 =

* Improve how gift card calculations are handled, among other small changes and improvements

= 2.2.2 =

* Prevent double discount application

= 2.2.1 =

* Ensure unique id's for applied discounts per order

= 2.2.0 =

* Improve Giftcards to use WooCommerce fees instead of coupons
* Prefix Composer packages to prevent conflicts

= 2.1.1 =

* Make the required WC version at least 9.5.0

= 2.1.0 =

* Added WordPress filter-based custom field sync capability
* New filter `leat_custom_attribute_definitions` to register custom attributes in Leat
* New filter `leat_contact_custom_attributes` to sync custom field values for registered users
* New filter `leat_contact_guest_custom_attributes` to sync custom fields for guest customers
* New filter `leat_contact_core_attributes` to modify core attributes before syncing

= 2.0.3 =

* dev: Fix build

= 2.0.2 =

* Fix an issue where charges sent to the Orders API were not recognized

= 2.0.1 =

* Several improvements to the new Orders API
* Integrate giftcards with webhook transactions for better real-time feedback
* Webhoooks would sometimes be registered twice

= 2.0.0 =

* Major order processing overhaul with the new V3 Order API
* In some occasions there could be a fatal error on account creation for sites that are using WPML

= 1.8.2 =

* Fix how data is passed to Gutenberg components for server side rendering

= 1.8.1 =

* Assets not being enqueued correctly

= 1.8.0 =

* Added Free Shipping voucher
* Added [leat_referral] shortcode. Accepts these attributes:

= 1.7.1 =

* Update plugin description

= 1.7.0 =

* Added automatic customer language tracking and synchronization
* Tracks current language preference for each contact
* Syncs language data with Leat for personalized communications
* Works with WPML, Polylang, and standard WordPress locales
* Improved multilingual site support with better language detection
* Added filters for customizing language detection (`leat_languages` and `leat_current_language`)
* Simplified default dashboard title for logged-out users

= 1.6.5 =

* Prepaid label missing for single products

= 1.6.0 =

* Customers can now refer friends and family to your loyalty program
* Fixed an issue where API requests would throw when tiers were requested

= 1.5.0 =

* Various small tweaks to UI
* Fixed gift card amount calculation to properly handle variations and discounts
* Added "Leat Support" role with restricted access to WooCommerce reports
* Improved gift card amount calculation to use correct totals

= 1.4.1 =

* Various tweaks

= 1.4.0 =

* Added multi-product reward selection. Customers can now receive multiple predefined products in their cart when claiming a reward
* Introduced custom gift card messages in classic checkout. Add personalized notes to gift cards using the `{{ custom.message }}` merge tag in your Leat email templates
* Redesigned coupon code format. Replaced lengthy UUIDs with a shorter, more user-friendly format for improved readability
* Optimized giftcard API interactions by preventing unnecessary calls during coupon processing and voucher synchronization

= 1.3.2 =

* Add video tutorials
* Fix an issue where coupons sometimes would be set with no amount

= 1.2.2 =

* Improved multilingual support with better language detection and handling
* Added support for translatable text settings across multiple languages
* Added fallback mechanisms for missing language configurations
* Fixed issues with language detection in admin settings

= 1.2.0 =

* Improved WooCommerce coupon handling with automatic cart application and better error handling
* Added protection to prevent password managers (1Password, LastPass) from auto-filling the API Key field

= 1.1.0 =

* Sell prepaid balance top-ups directly through WooCommerce products
* Automatically reverse prepaid top-ups for specific order statuses (e.g., 'refunded', 'cancelled')
* Supports 'WPC Name Your Price for WooCommerce' for selling variable prepaid amounts

= 1.0.0 =

* Accept physical and digital Giftcards in your store

= 0.9.7 =

* Added new "Only Reward Known Contacts" setting to control credit attribution. When enabled, credits will only be awarded to contacts that already exist in Leat

= 0.9.6 =

* Fixed an issue where custom orders statuses by guest customers would still create contacts
* Added support for loyalty program tiers system

= 0.9.5 =

* Fixed an issue where having no value in instructions would cause an error

= 0.9.4 =

* Fixed an issue where a voucher wouldn't sync because of certain checks

= 0.9.3 =

* Missing setting value for disable gift card recipient email field

= 0.9.2 =

* Added option to disable gift card recipient email field in checkout, allowing gift cards to be sent directly to the customer's email address

= 0.9.1 =

* Improve redirect for customers who choose "Login" or "Join program" in the dashboard

= 0.9.0 =

* Personalized rewards display - Only shows rewards that match the contact's eligibility based on visibility filters configured in the Leat.com dashboard
* Improved rewards sorting - Rewards are now displayed in descending order by credit cost (high to low) for better user experience
* Added logs submenu to easier access debug logs

= 0.8.0 =

* Added support for custom WooCommerce order statuses
* Custom statuses must follow WooCommerce naming convention with 'wc-' prefix to be recognized
* Added loyalty program support for WooCommerce blocks checkout
* Automatically links orders to Leat contacts during checkout
* Properly syncs customer attributes and rewards points
* Maintains loyalty account tracking for both guest and registered users
* Enhanced webhook management system
* Added new webhook management interface in admin dashboard
* Improved support for voucher creation webhooks
* Improved webhook synchronization and error handling
* Added automatic webhook status monitoring
* Fix an issue where webhooks, rewards and promotions would always sync on settings save

= 0.7.0 =

* Added new user attributes:
* Syncs WordPress multisite blog memberships for users
* Syncs user's last order ID
* Webhooks automatically resync when site domain changes to maintain functionality
* Rewards and promotions automatically sync when API key is changed
* Added direct link to API key generation page in settings for easier access
* Improved visibility of the save button
* Vouchers are now automatically synced when promotion rules are published
* API key is now masked for users without manage_options capability, showing only last 4 characters
* Improved coupon code generation
* Fixed displayed credit amount when `{{ credits }}` placeholder was not being used

= 0.6.3 =

* Fixed gift card completion message showing on all orders instead of only orders containing gift cards
* Fixed reward images not syncing properly for newer rewards
* When a coupon is removed from the cart for a free product, the free product will also be removed for WC Store API requests
* After claiming a reward, the dashboard now scrolls up to the coupon section
* Added new setting to control visibility of the "Join Program" CTA on the dashboard
* Added automatic detection of WooCommerce registration settings to hide join CTA when registration is disabled
* Added new [leat_reward_points] shortcode for displaying customer points anywhere on your site

= 0.6.2 =

* fixed an issue where it was not possible to claim spend rule under certain conditions

= 0.6.1 =

* fixed an issue where URL parameters in script tags could cause conflicts with caching plugins by stripping parameters before comparison
* Added span element with class 'leat-credits' around credits text in customer dashboard for improved styling control
* Improved coupon visibility logic to prevent coupons from being displayed to customers under certain unintended conditions

= 0.6.0 =

* Added automatic voucher sync between Leat and WooCommerce
* Vouchers created in Leat are automatically synced as WooCommerce coupons
* Real-time sync when vouchers are redeemed, updated, or deleted
* Maintains contact-specific restrictions and custom attributes
* Handles expiration dates and usage limits
* Note: Activation date is not yet supported, only expiration date

== Upgrade Notice ==

= 5.10.0 =

Reward order statuses can now be more than one. If you tick more than one and later roll back to 5.9.0 or earlier, select the reward order status again after the rollback, or no order earns points.

= 5.0.0 =

The legacy [leat_dashboard], [leat_reward_points] and [leat_referral] shortcodes are removed. Before upgrading, rebuild those areas with the Leat Gutenberg blocks on a page (preferred), or use a Content Block: https://leat-docs.vercel.app/wordpress-plugin/migrating-from-shortcodes
