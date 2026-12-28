=== Store Migration for WooCommerce ===
Contributors: wpcodefactory, anbinder, karzin, omardabbas
Tags: excel, migrate, import orders, product export, order export
Requires at least: 6.6
Requires PHP: 8.1
Tested up to: 7.2
Stable tag: 4.0.4
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Move a WooCommerce store with Excel or CSV: products, customers, coupons and orders, checked before anything is saved.

== Description ==

Move your products, customers, coupons and orders into WooCommerce, or out of it, with an Excel or CSV file. Every file is checked before anything is saved, and the import runs in the background, so a large store does not need an open browser tab.

= Import =

* Upload an .xlsx, .xls, .ods or .csv file (comma, semicolon or tab, any common encoding).
* Columns are matched by their names; change any match with a select. The next file with the same columns is matched the same way.
* Choose what the import does: add new records, update existing ones, or both. Match products by SKU, ID or name, customers by email, ID or username, coupons by code and orders by number.
* Check first: every row is checked (numbers, dates, emails, statuses, duplicates, unknown products) and the problems are listed and written back into the sheet, before anything is saved.
* Import: the rows run in the background with WooCommerce's own scheduler. Close the tab, come back later, pause, resume or stop.
* History: each import keeps its counts, the result of every row, the failed rows to download, and a reference to give support. Kept 30 days.

= What you can move =

* Products: simple, variable with their variations, grouped and external, with prices, stock, images and gallery by URL, categories with their parents, tags and attributes.
* Customers: account, billing and shipping details; password hashes from another WordPress store are kept as they are. No account emails unless you choose them.
* Coupons: amount, type, expiry, minimum and maximum spend, allowed emails, products and categories, usage limits, free shipping.
* Past orders: their dates, line items at the sheet's prices, taxes, shipping, fees, coupons, refunds, notes and status, linked to the customer. Importing past orders sends no emails, changes no stock and counts no coupon use. Works with WooCommerce's order tables (HPOS).

= Export =

* Products, customers, coupons and orders with every column the import reads, so an export can be edited and imported back.
* Filters per type (status, dates, categories), .xlsx or .csv, built on the server and ready to download when done.

= AI help on WPFactory AI credits =

Optional, and only when you click an AI button: match unusual column names, match values (for example another shop's order statuses), explain the problems a check found in plain words, and write missing product descriptions as drafts you accept or undo. Names, emails, phone numbers and addresses are never sent. Sites with a public HTTPS address get 100 free credits a month. See "External services" below.

= What Pro adds =

[Store Migration Pro](https://wpfactory.com/item/all-in-one-woocommerce-migration-import-export-to-excel/) adds: undo and a backup of every import, the whole store in one workbook, product reviews, WooCommerce Subscriptions, extra fields (Yoast SEO, Rank Math, ACF, WPML and Polylang, plugin fields), XML files, Shopify and Matrixify export files, scheduled imports and exports (URL, FTP, SFTP, Google Sheets), delete by sheet, category and attribute terms, and AI on scheduled imports.

== Installation ==

1. Install the plugin from the Plugins screen, or upload the plugin folder to `/wp-content/plugins/`.
2. Activate it. WooCommerce 8.0 or later is needed.
3. Open WPFactory > Store Migration.

== Frequently Asked Questions ==

= In which order should I import? =
Products first, then customers, coupons and orders. The start screen shows these four steps with the count of each in your store.

= Does an import change my store before I see the result? =
No. Every file is checked first and nothing is saved until you start the import from the check result. Rows with problems can be skipped.

= Can I close the browser while an import runs? =
Yes. Imports and exports run in the background with WooCommerce's scheduler; the screen shows the progress when you come back.

= Is there a limit on rows or files? =
No.

= Will importing past orders send emails or change my stock? =
No. Past orders are saved with their own dates and status, without customer emails, stock changes or coupon usage.

= Can I update products by SKU? =
Yes. Choose "Update existing" or "Add and update" and match by SKU, ID or name.

= Which files can I use? =
.xlsx, .xls, .ods and .csv. An export from this plugin always imports back without changes. Pro also reads XML and Shopify or Matrixify export files.

= Who can import and export? =
Administrators and shop managers. A setting limits it to administrators.

= Is my customers' data sent to AI? =
Names, emails, phone numbers and addresses are never sent, and nothing is sent until you click an AI button. For customer and order files, matching columns sends the column names and a description of each column's shape (for example "email"); matching values sends only the statuses, categories and countries that do not match your store. See "External services".

== Screenshots ==

1. The start screen with the migration checklist
2. Matching the file's columns
3. The check result before an import
4. An export with its filters

== External services ==

This plugin can use WPFactory AI (https://ai.wpfactory.com), a service by WPFactory, to help with an import: match the file's columns, match its values (statuses, categories, countries), explain the problems a check found, and write missing product text. It is paid with WPFactory AI credits. Nothing is sent until a site administrator connects the site with an email address and a 6-digit code sent to it. When connecting, the site address and that email address are sent.

After that, data is sent only when a user clicks an AI button. For product, coupon and review files: the column names and up to 3 sample rows, each cell cut to 60 characters; columns that look personal (email, phone, name, address, IP, note, password) are sent as a description of their shape only. For customer, order and subscription files: the column names and a description of each column's shape (for example "email" or "date"), never a cell value. Value matching sends the distinct values of columns that are not personal. Product text sends that product's own name, categories, attributes and existing text. WPFactory AI passes the request to its AI provider, Anthropic, to produce the answer. WPFactory AI keeps only numbers about each request (credits, time), never the text. Terms: https://wpfactory.com/terms-conditions/#wpfactory-ai Privacy: https://wpfactory.com/privacy-policy/#wpfactory-ai

== Changelog ==

= 4.0.4 - 28/12/2026 =
* Security - Imported descriptions keep safe HTML only; scripts, frames and event code are removed.
* Security - Customer imports check the role of every row: only administrators can give roles that can do more than read, and accounts the user may not edit stay as they are.
* Security - CSV exports keep cells that start with =, +, - or @ as text in Excel, and the import reads them back as they were.
* Security - Import history files have names that cannot be guessed.
* Dev - The import request is sanitized before it is stored, and WordPress admin files are loaded only when needed.

= 4.0.3 - 27/12/2026 =
* Fix - "Match your columns": the names of the fields show again in every list (they were blank).
* Fix - Prices typed as "1,299" are read as 1299 (they became 1.299). "0,125" and "12,5" stay decimals, and stores with a decimal comma read "1,299" as before.
* Fix - Product exports say how many products of other types (for example subscriptions) were left out, and an import row with such a type says so.
* Fix - The AI privacy text says exactly what is sent and what never is.
* Fix - A PHP warning in the log when an import started.

= 4.0.2 - 19/12/2026 =
* Tested up to: 7.2.
* Dev - PhpSpreadsheet and its libraries are loaded by Composer from vendor/, under the plugin's own namespace; hidden, test and tooling files of bundled libraries left out of the plugin.
* Dev - AJAX actions, script handles and JavaScript globals use the plugin's prefix; background imports started before the update keep running.
* Dev - Request fields are unslashed and sanitized after the nonce check; tabs are whitelisted.
* Dev - Real asset versions; leftover Pro popup stub removed.
* Dev - Readme title is the plugin name.

= 4.0.1 - 19/12/2026 =
* New - Products: WooCommerce's "GTIN, UPC, EAN, or ISBN" field in exports and imports, for products and variations. Files with GTIN, UPC, ISBN or Barcode columns match it too.

= 4.0.0 - 30/11/2026 =
* New - New screens: a start screen with the migration checklist, an import in four steps (file, columns, check, import), exports, history and settings. Works on phones.
* New - Every file is checked before anything is saved; the problems are listed and written back into the sheet.
* New - Imports run in the background and keep going after the tab is closed; pause, resume or stop them.
* New - Choose per import: add, update or both. Match products by SKU, ID or name, customers by email, ID or username, coupons by code, orders by number.
* New - Variable, grouped and external products, images by URL, categories, tags and attributes.
* New - Past orders with their dates, line items, taxes, shipping, fees, coupons, refunds and notes.
* New - Customers with billing and shipping details; password hashes are kept.
* New - Coupons with expiry, spend limits, allowed emails, products and categories.
* New - .csv, .xls and .ods files besides .xlsx.
* New - Exports with every column of the import and filters per type, as .xlsx or .csv, built in the background.
* New - Import history with the result of each row, failed rows to download and a reference for support.
* New - AI on WPFactory AI credits: match columns, match values, explain problems, write missing product text.
* Improved - Columns are matched by their names, and remembered for the next file with the same columns.
* Improved - Shop managers can import and export; a setting limits it to administrators.
* Fix - Uploaded files are kept in a private folder and deleted after the import.
* Fix - Importing orders no longer sends emails, changes stock or counts coupon usage.
* Fix - Product updates keep the status and stock status when the file has no such column.
* Fix - Coupons without an expiry date no longer expire in 1970; decimal amounts and amount 0 work.
* Fix - The catalog price filter and sorting use the imported price.
* Fix - PHP 8 errors on some exports and imports.
* Dev - PhpSpreadsheet 3.10.10. SheetJS, TableExport and FileSaver removed.
* Dev - The Pro pop-up, locked Pro controls, the email sign-up and the deactivation survey are removed.
* Dev - Requires WordPress 6.6 and WooCommerce 8.0. WC tested up to: 11.3.

= 3.0.4 - 24/05/2026 =
* Tested up to: 7.1.
* WC tested up to: 10.7.

= 3.0.3 - 13/10/2025 =
* WPFactory Admin Menu - Library updated (to v1.0.8).
* WPFactory Recommendations - Library updated (to v1.0.6).
* WC tested up to: 10.2.

= 3.0.2 - 10/06/2025 =
* Fix - Fix plugin icon.

= 3.0.1 - 09/06/2025 =
* Dev - Updated plugin icon and banner.

= 3.0.0 - 16/05/2025 =
* Fix - Translation loading fixed.
* Dev - Plugin settings moved to the "WPFactory" menu.
* Dev - "Recommendations" added.
* Dev - Code refactoring and cleanup.
* WC tested up to: 9.8.
* Tested up to: 6.8.

= 2.0 =
* Dev - Update PhpSpreadsheet to 3.4.0, require PHP 8.1.

= 1.9 =
* Fix css.
* Show signup only on plugin page.

= 1.8 =
* HPOS WooCommerce orders table compatibility orders.php fix.

= 1.7 =
* HPOS WooCommerce orders table compatibility.
* PHP 8.2 compatible.

= 1.6 =
* Fix compatibility with PHP 8.0.6.

= 1.5 =
* Fix backend product indexing on Import / Update.

= 1.4 =
* Bug Fixes - Check Compatibility with Woo Version.

= 1.3 =
* Bug Fixes - Check Compatibility with Woo Version.

= 1.2 =
* Bug Fixes - Check Compatibility with Woo Version.

= 1.1 =
* Bug Fixes - Check Compatibility with Woo Version.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.0 =
Initial release.

= 1.1 =
Bug Fixes - Check Compatibility with Woo Version.

= 1.2 =
Bug Fixes - Check Compatibility with Woo Version.

= 1.3 =
Bug Fixes - Check Compatibility with Woo Version.

= 1.4 =
Bug Fixes - Check Compatibility with Woo Version.

= 1.5 =
Fix backend product indexing on Import / Update.

= 1.6 =
Fix compatibility with PHP 8.0.6.

= 1.7 =
HPOS WooCommerce orders table compatibility.
PHP 8.2 compatible.

= 1.8 =
HPOS WooCommerce orders table compatibility orders.php fix.

= 1.9 =
Fix css.
Show signup only on plugin page.

= 2.0 =
Update PhpSpreadsheet to 3.4.0, require PHP 8.1.
