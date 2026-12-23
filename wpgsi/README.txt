=== WPGSI: Spreadsheet Integration for Google Sheets, Contact Form 7 and WooCommerce ===
Contributors: javmah, freemius
Tags: google sheets, woocommerce, contact form 7, google sheets integration, spreadsheet
Requires at least: 5.5.0
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 3.10.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Send WooCommerce orders and form entries to Google Sheets, update WordPress from a sheet, and show Google Sheets as tables. Two-way sync.

== Description ==

**Connect WordPress to Google Sheets, in both directions.** New WooCommerce orders, Contact Form 7 entries, users, posts and comments are added to your Google Sheet as rows. Changes you make in the sheet can update your posts and pages. And any sheet can be shown on your site as a searchable table.

You set it up in an editor that looks like your own spreadsheet: choose what happens on your site, choose the sheet, click the fields into the cells. Example rows show the result before you save.

Your site talks to Google directly. There is no service in between, no monthly fee per row and no limit on integrations or rows from this plugin.

[youtube https://youtu.be/Ybtm2in35r8]

= What people use it for =

* **WooCommerce orders to Google Sheets:** every new order, and every change of its status, for packing, accounting or your supplier.
* **Contact Form 7 to Google Sheets:** every entry in a sheet your whole team can open.
* **WordPress users to Google Sheets:** a list of registrations, profile updates, logins and logouts.
* **Google Sheets to WordPress:** edit titles, texts and statuses of many posts and pages in the sheet, and let the site follow.
* **Google Sheet as a table:** price lists, timetables, results or stock lists that you keep in a sheet and show on a page.

= Free features =

* Unlimited integrations, spreadsheets and rows
* WooCommerce new orders, order status changes and products (the main fields)
* Contact Form 7 entries, with all the fields of your form
* WordPress users (new, updated, deleted, login, logout), posts, pages and comments
* Update posts and pages from the sheet: with one click in Google Sheets, or automatically from every 2 hours to once a week
* Only cells you changed update the site, so an old row does not undo a change you made in WordPress
* Google Sheet tables with search, sorting and pages: a block, an Elementor widget or a shortcode
* "Match columns for me" fills in the fields that fit your column titles
* "Send test row" shows Google's answer before a real order or form comes in
* Rows are sent after the page has loaded, so your visitors do not wait for Google
* If Google does not answer, the row is tried again after 1, 5 and 15 minutes, 1 hour and 6 hours. After that it is in the log with a "Send again" button
* The same row is not sent twice when somebody double-clicks
* Health check and log: what was sent, what was not, and what to do about it

= Professional features =

For shops and teams that work in the sheet every day. You can try the Professional version for 7 days, from the menu of the plugin.

* **Update the same row** when an order changes its status, instead of adding a new one
* **Conditions:** only send what matters, like orders over 100 or from one country
* **A tab for every month,** or for every value of a field, made for you
* **Formats** for money, numbers, dates and capital letters
* **Send past data:** the orders, products, users and posts you already have
* **All WooCommerce fields,** custom fields and ACF fields
* **Update products, orders, users, custom post types and database tables** from the sheet
* **Automatic update as often as every 5 minutes,** with conditions for which rows are used
* **Two-way sync** with a choice of who wins when both sides changed
* **Tables** with chosen columns, filters, cards and lists, and more frequent updates

= Plugins that work with the Professional version =

* **Forms:** WPForms, Elementor Pro Forms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable Forms, Forminator, Jetpack Forms, Everest Forms and weForms
* **Shops:** all fields of WooCommerce, WooCommerce Subscriptions and Easy Digital Downloads
* **Members and donations:** Paid Memberships Pro, MemberPress, Ultimate Member and GiveWP
* **Courses:** LearnDash and Tutor LMS
* **Bookings:** Amelia
* **Data:** Advanced Custom Fields, custom post types and database tables

= Private by design =

The plugin uses a Google service account that you make yourself, once and free of charge. It is a robot account that belongs to you and only sees the spreadsheets you share with it. You do not give anybody access to your Google Drive. The guide in the plugin shows every step with a picture, and this video shows it too:

[youtube https://youtu.be/EkBZoeV6me0]

= External services =

This plugin connects to the services below. It cannot work without the first one.

* **Google Sheets API and Google Drive API** (sheets.googleapis.com, www.googleapis.com, oauth2.googleapis.com). Used to list the spreadsheets you shared with your service account, to read them and to write rows. The fields you choose in an integration are sent when its event happens. Nothing is sent before you add your own key. [Terms](https://developers.google.com/terms), [privacy policy](https://policies.google.com/privacy).
* **Freemius** (freemius.com). Used for the licence and the updates of the Professional version, and for usage data if you agree to that after activating the plugin. You can skip it. [Terms](https://freemius.com/terms/), [privacy policy](https://freemius.com/privacy/).

WPGSI is not made or endorsed by Google, WooCommerce or Contact Form 7. Their names are trademarks of their owners.

= Also from us =

[P&A Visual Workflow Automation](https://wordpress.org/plugins/pluginsandapps-workflow-automation/) sends form entries and orders to other apps, like HubSpot, Slack or Mailchimp. You do not need it to use this plugin.

== Installation ==

1. In WordPress go to Plugins, Add Plugin, and search for "WPGSI".
2. Install and activate the plugin.
3. Open **Spreadsheet Integrations**. The page shows the three steps: connect Google, share your spreadsheet, choose what to send.
4. Click "Send test row" to see the first row arrive in your sheet.

== Frequently Asked Questions ==

= How do I send WooCommerce orders to Google Sheets? =

Connect Google, share your spreadsheet with your service account, then add an integration with the event "WooCommerce New Order (checkout)". Choose the spreadsheet, click "Match columns for me" and save. Each new order is a new row. In the Professional version the same row can be updated when the order changes its status.

= How do I send Contact Form 7 entries to Google Sheets? =

Add an integration and choose your form in the list of events. All fields of the form are shown, and you click them into the columns you want. This is free.

= Can Google Sheets update my WordPress site? =

Yes. Posts and pages can be updated for free, with a click in the sheet or automatically every 2 hours or slower. Products, orders, users, custom post types and database tables are in the Professional version.

= Can I show a Google Sheet as a table on my site? =

Yes. Go to "Sheet tables", choose the spreadsheet, and add the table with the Google Sheet Table block, the Elementor widget or the shortcode. Visitors can search and sort it.

= Do I need Zapier or another service? =

No. Your site talks to Google directly.

= What is a Google service account, and does it cost anything? =

It is a robot account of Google for programs. You make it once in the Google Cloud console; the plugin's guide shows each step. Google does not charge for normal use of the Sheets API.

= Why is my spreadsheet not in the list? =

The plugin only sees spreadsheets that are shared with the email address of your service account. The address is on the Settings page with a "Copy" button. Share the spreadsheet with it as Editor, then click "Refresh list".

= A row did not arrive in my Google Sheet. What should I check? =

Open Settings, then "Health check". It shows whether Google can open the spreadsheet of each integration, and the last result. Rows that failed are tried again automatically. If all tries fail, the row is in the log with a "Send again" button.

= Will it slow down my site? =

No. Rows wait in a queue and are sent after the page has finished loading, and again in the background if Google does not answer.

= What happens if a form is submitted twice? =

The same row is sent only once. Identical rows of the same integration within 60 seconds are treated as one.

= Can it update an existing row instead of adding a new one? =

Yes, in the Professional version. Choose the column to match by, like the order ID or the email address.

= Which form plugins work with the free version? =

Contact Form 7. Entries of the other form plugins are sent by the Professional version. The form in the plugin tells you which events need it.

= Can I show only some columns or rows of a sheet table? =

Yes, in the Professional version, for example `[wpgsi id="5" columns="Name,Price" filter="Status=Active"]`, or in the settings of the block and the widget.

= Where are the key and the log saved? =

In the database of your own site. The log keeps the newest 500 entries.

= Where can I get help? =

Ask in the [support forum](https://wordpress.org/support/plugin/wpgsi/). Please add the message from the health check or the log, but never your key.

== Screenshots ==

1. The editor looks like your sheet: click a field into a cell and see example rows before you save.
2. All integrations: what is sent, where it goes, and the last result.
3. Rules (Professional): update the same row, conditions, and a tab for every month.
4. Update your site from the sheet, automatically at the times you choose (conditions: Professional).
5. A Google Sheet as a table on your site, with search and sorting.
6. The log shows what was sent and why a row was not sent, with a button to send it again.
7. Three steps to your first row.

== Changelog ==

= v3.10.0 (23 December, 2026) =
* New: Update your site from a Google Sheet automatically. Choose when: every few hours, every day or every week at the time you pick. No script in the sheet and nothing to click.
* New: Only the cells you changed in the sheet update the site, so an old row never undoes a change you made in WordPress.
* New: Make new posts from rows that have a title but no ID, and get an email when the automatic update stops working. Both are optional.
* New [PRO]: Check the sheet as often as every 5 minutes, and update WooCommerce products and custom post types automatically.
* New [PRO]: Conditions for the automatic update: only update a row when something is true, or skip a row when it is. For example only when the column "Ready" is "yes", skip a row when the post on your site is private, or only update on Mondays. Compare a cell with a text, another cell, the item on your site or the date, and join conditions with "and" and "or".
* New [PRO]: "Test on the sheet" shows which rows would be used and which are skipped, and changes nothing.
* New [PRO]: Five more plugins can send data to your sheet: GiveWP (donations), Ultimate Member (registrations, profiles, status), Tutor LMS (enrollments, lessons, quizzes, courses), Amelia (bookings, event bookings, changes) and Paid Memberships Pro (checkouts, payments, refunds, levels).
* New: Choose another event of the same plugin and the columns and rules that still fit stay.
* New: The form and the list say so when an event is sent by the Professional version only. Before, such an integration sent nothing without a word.
* New: The list shows three steps to your first row when you start: connect Google, share your spreadsheet, choose what to send.
* New: Two new videos show every step with the new design: one connects Google, the other creates integrations and updates your site.
* Fix: Updating from the sheet keeps backslashes, the "&" in links and SKUs, and the number 0.
* Fix: An empty title, status or date cell leaves the post as it is. Before, it could unpublish the post or set its date to today.
* Fix: Statuses can be written as WordPress shows them, like "Published" or "Draft". An unknown status or date is refused, with the reason in the log.
* Fix: Row 1 and rows with text instead of an ID are left out, and an ID that does not exist makes no new custom post.
* Fix: After renaming a tab in Google Sheets, rows are sent to it right away. Before, sending could fail for up to 10 minutes.
* Fix: "Copy code" also works on sites without https.
* Fix: "&" in titles and category names arrives as "&" in the sheet, no longer as "&amp;".
* Security [PRO]: Cells that update a database table are saved safely. Before, a cell with an apostrophe failed, and a crafted cell could change the query. Please update if you update database tables from a sheet.
* Fix: Several sheet tables on one page all show their rows, also when a block and a shortcode are mixed.
* Fix [PRO]: Prices, sale prices, stock, stock status, SKU, status and featured of WooCommerce products are updated from the sheet by WooCommerce itself, so the selling price and the shop list follow.
* Fix [PRO]: The stock quantity of a product is sent to the sheet. Before, it was always "--".

= v3.9.1 (22 December, 2026) =
* Fix [PRO]: New WooCommerce products are sent with their prices. Before, the price, regular price and sale price could be empty.
* Fix [PRO]: The price of a new product without a sale price is its regular price, no longer empty.
* Fix: New and updated WooCommerce products are sent with the values that were just saved, like weight and size. Before, they could be empty or old.
* Fix: A product that is saved several times at once is sent once.

= v3.9.0 (22 December, 2026) =
* New: Create and edit integrations in a sheet editor that looks like your spreadsheet. Click or drag a field into a cell, and see example rows before you save. Saved integrations work as before.
* New: Step-by-step guide for the Google service account key, with new pictures of the Google pages.
* New: Clearer lists of integrations and sheet tables, with On / Off switches, the result of the last send, and a preview with hidden columns for sheet tables.
* New: The log has pages, and shows rows that were left out on purpose separately from errors.
* Fix: WooCommerce checkout orders are sent once, also when the customer never sees the thank-you page.
* Fix: Order status changes made right after checkout are no longer lost.
* Fix: Orders with a deleted product, or without products, no longer cause an error.
* Fix: Accounts with many spreadsheets now see all of them in the list.
* Fix: Quotes, backslashes and other special characters are saved correctly.
* Security: Text from forms and orders can no longer become a formula in your sheet. Phone numbers and postcodes keep their + and leading zeros.
* Security: Stricter permission checks when saving integrations, sheet tables and the Google key.
* Improved: All pages work better on phones and tablets, and use the same buttons and simpler words.

= v3.8.5 (22 November, 2026) =
* Security: Fixed a cross-site request forgery (CSRF) issue in the "Show Google Sheet as a table" delete action. Deleting now requires a valid nonce and administrator permission, and only the plugin's own items can be deleted. Reported by peaceba, coordinated by pnn219 and viethoang2508. Thank you for the responsible disclosure.
* Security: Integration delete and bulk delete now only delete the plugin's own integrations.
* New: Cleaner integration form: three steps, "+ Field" inserts a field at the cursor, row preview.
* New [PRO]: Format one field inside a cell, like {{displayName|upper}}, from the field's chip in the row preview. Saved integrations work as before.
* New: Send test row, from the integrations list.
* New: Health check page (credentials, token, spreadsheet access, send queue, last result per integration).
* New: Background sending with automatic retry. Rows no longer slow down the page, and are retried when Google is down.
* New: Log filters (status, integration, text) and one-click Retry for failed rows. The log now has its own database table.
* New: Duplicate integration.
* New: "Share your spreadsheet with ..." hint with the service account email and a copy button.
* New: Google Sheet Table block for the block editor, and an Elementor widget.
* New [PRO]: Update existing row, conditions, column formats and worksheet routing (monthly tabs or tab by field value).
* New [PRO]: Send past data (users, posts, pages, custom post types, comments, WooCommerce products and orders).
* New [PRO]: Two-way sync conflict setting (sheet wins, WordPress wins, newest change wins).
* New [PRO]: Improved Google Sheets "Update Site" menu: all rows or selected rows, progress, change tracking.
* New [PRO]: Sheet table shortcode options: columns, filter and layout (table, cards, list).
* New [PRO] (beta): Elementor Pro Forms, Jetpack Forms, Everest Forms, MemberPress, LearnDash, Easy Digital Downloads and WooCommerce Subscriptions as data sources.
* Improved: Sheet table search, sort and paging: no repeated rows, numbers sort as numbers, non-Latin text works, several tables on one page.
* Improved: Spreadsheet and worksheet lists are cached; no more internet check on every event.
* Fix: Google errors (like a spreadsheet that isn't shared) were sometimes logged as success.
* Fix: A sheet row with a post or user ID that doesn't exist could stop "Update from Google Sheet" from finishing.
* Fix: PHP warnings during "Update from Google Sheet" on sites without post, page, user or product meta data.
* Security: One shared check (permission, nonce and item type) for every admin action. The integration status switches could change other posts.
* Security: The [wpgsi] shortcode only shows sheet tables.
* Fix: More reliable duplicate-submission prevention, so the same row is never sent to Google Sheets twice.
* Fix: Settings, sync and integration save now show the correct success or error message.
* Freemius SDK updated to 2.13.5.

= v3.8.4 (14 February, 2026) =
* Freemius SDK version Change.
* Security patch added.
* Bug fix.

= v3.8.3 (13 February, 2025) =
* Freemius SDK version Change.

= v3.8.2 (07 December, 2023) =
* Freemius SDK version Change.

= v3.8.1 (03 October, 2023) =
* Tags sent and update added.
* Attributes sent and update added.
* Category sent and update added.
* Security issue fixed.
* Bug fix.

= v3.8.0 (24 July, 2023) =
* Freemius  SDK version updated.
* Contact form 7 Field added.
* Extra Security patch added

= v3.7.8 (2 September, 2023) =
* Freemius  SDK version updated.
* forminator forms error handle

= v3.7.8 (6 July, 2023) =
* Freemius  SDK version updated.

= v3.7.7 (30 Apr, 2023) =
* Bug fix.
* Freemius version Change.
* Multiple table display in a single post or page.
* 30 second of blocking is removed. Dual submission code is changed.
* Database update bug fixed.

= v3.7.6 (20 Feb, 2023) =
* Bug fix.
* Name change.
* Status update status change via AJAX.
* Remote update status change via AJAX.
* Create sheet column titles  via AJAX.

= v3.7.5 (23 Jan, 2023) =
* Improve reliability and JSON parsing

= v3.7.4 (15 Jan, 2023) =
* Display Google sheet as a Table in WordPress Post and Page.
* Google Token code change.
* Bug fix.

= v3.7.2 (16 Oct, 2022) =
* Missing features.
* Bug fix.

= v3.7.1 (30 Aug, 2022)  =
* database table syncs to google Sheets on the professional version.
* sending nested data with comma separation.
* freemius SDK version change.
* WordPress version 6.0.1 compatible.
* Forminator & Fluent Forms are added to the professional version.
* Important Note : Please update your existing integrations on edit and then save it without any change for update code.
* Bug fix.

= v3.6.1 (02 Mar, 2022) =
* freemius SDK version change.
* Bug fix.

= v3.6.0 (14 Dec, 2021)  =
* Update WordPress Post and Page from Google Sheet.
* Update wooCommerce Products and Orders from Google Sheet in professional version.
* Forminator form support in professional version.
* Fluent forms support in professional version.
* Bug fix.
* More log coverage.

= v3.5.0 (22 Jun, 2021)  =
* WooCommerce Order Item More event source in Professional version.
* WooCommerce Order Item meta on Professional version.
* Performance improvement.
* Update WooCommerce simple Product from remote Google Sheets in Professional version.
* Disable log & remove log options.
* Dual submission prevention, 30 second interval .
* JS bug fix.
* Spelling correction.

= v3.4.0 (7 Feb, 2021)  =
* Code Optimization & Structural change.
* Custom post type added in the Professional version.
* gravity form add to the  Professional version.

= v3.3.0 (11 Jan, 2021)  =
* Bug fix.
* wordPress version 5.6 compatibility.
* Comment edit Event added as data source.
* Meta Data added as data source in the Professional version.

= v3.2.0 (31 Oct, 2020)  =
* ACF fix.
* WooCommerce fix.
* ACF Fields Added to Login and Logout.

= v3.1.0 (21 Oct, 2020)  =
* CF7 Bug fix.
* CF7 New Regex.

= v3.0.0 (4 Aug, 2020)  =
* User Bug fix.
* More readable code.
* Google First Sheet Bug fix.
* Banner & Icon Change.
* Contact form 7 bug fix.

= v2.0.0 (6 July, 2020)  =
* weForm added.
* ACF bug fix.

= v1.0.0-beta.1 (21 May, 2020)  =
* Initial Release version.

== Upgrade Notice ==

= 3.10.0 =
Security fix for sites that update database tables from a sheet (Professional). New: update your site from a Google Sheet automatically, and five more plugins as data sources.

Update: Please always use the updated version, All updates come with new features and bug fixes.  

