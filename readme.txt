=== Dowilo Integration for Fakturownia ===
Contributors: dowilo
Tags: fakturownia, woocommerce, faktury, invoice, nip
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fakturownia WooCommerce integration that issues VAT invoices in your Fakturownia account from orders, with a tax ID (NIP) field at checkout.

== Description ==

Dowilo Integration for Fakturownia connects a WooCommerce shop with your own account at [Fakturownia](https://fakturownia.pl/). With one click on an order you create a VAT invoice there, download its PDF and see its number next to the order.

**What it does**

* Creates a VAT invoice in Fakturownia from a WooCommerce order: products, fees and shipping, with the VAT rates WooCommerce charged.
* Finds the buyer's client card in Fakturownia and reuses it. A private person gets a private card, a company gets a company card. A new card is created only when none matches.
* Adds a tax ID (NIP) field to the checkout, both the classic checkout and the block checkout. The field can be always visible or shown after the customer ticks "I want an invoice". The number can be required and its format checked.
* Lets you edit the tax ID in the billing section of an order and in a customer's profile.
* Handles zero-rate, VAT-exempt (zw) and not-subject-to-VAT (np) tax classes, foreign currencies (exchange rate from ECB or NBP), orders paid in full, and the order number on the invoice.
* Lets you change the issue date, sale date, payment deadline, paid amount and notes before an invoice is created.
* Warns when the invoice total differs from the order total.
* Repeats an invoice request automatically (up to 3 times) when Fakturownia is temporarily unavailable.
* Adds an invoice column to the list of orders and lets customers download their invoice PDF from their order page.
* Works with High-Performance Order Storage (HPOS) and with the block checkout.
* Available in English and Polish.

**Free and Pro**

This free plugin covers the invoice itself. An optional paid add-on, Dowilo Integration for Fakturownia Pro, extends it. Product page: [Fakturownia WooCommerce Pro](https://dowilo.pl/wtyczki/fakturownia-woocommerce-pro/). Documentation: [dowilo.pl/dokumentacja/fakturownia-woocommerce-pro/](https://dowilo.pl/dokumentacja/fakturownia-woocommerce-pro/).

In this plugin:

* VAT invoice created by hand from an order, with a draft you can edit before it is issued.
* Client cards matched or created in Fakturownia, tax ID (NIP) field in the classic and the block checkout.
* VAT rate mapping, VAT exemption basis, foreign currencies.
* PDF download for you and for your customers.
* Order list column, retry of failed requests, logging, HPOS.

In the Pro version:

* Documents issued automatically when an order reaches a status: invoice, proforma invoice, receipt, bill.
* Corrections that follow refunds.
* PDF e-mailed to the customer, with editable WooCommerce e-mails, one by one, in bulk or automatically.
* Bulk actions on the list of orders, including a ZIP file with PDFs.
* EU VAT: VIES check, reverse charge, OSS marking and the buyer's location confirmation.
* GTU codes, PKWiU, the unit of measure and the lump sum (ryczałt) rate of each product.
* Warehouse: stock levels and prices in step with Fakturownia.

The settings screens of the Pro version are shown greyed out in this plugin so you can see what they hold. Nothing in this plugin is locked.

**What you need**

* A Fakturownia account and its API token.
* WooCommerce 8.0 or newer.

This plugin is an independent project. It is not affiliated with, endorsed by or supported by Fakturownia. The name "Fakturownia" is used only to describe the service the plugin works with.

== External services ==

This plugin sends data to the Fakturownia API of the account you connect. Without your own Fakturownia account the plugin does nothing. No other service is contacted, and nothing is sent until you enter an API token and a subdomain on the settings screen.

**Fakturownia (fakturownia.pl)**

Fakturownia is an online invoicing service. The plugin talks to the address `https://YOUR-SUBDOMAIN.fakturownia.pl/`, where YOUR-SUBDOMAIN is the subdomain of your account.

Data is sent in these cases:

* When you press "Test connection" on the settings screen: the API token and the subdomain, to check that they are accepted. Nothing is created.
* When an invoice is created, either by you pressing "Create invoice" on an order or by an automatic retry of a failed attempt: the buyer's name, company name, tax ID, e-mail address, phone number and billing address, the order's items with names, quantities, prices and tax rates, shipping and fee lines, the order number, payment method, currency, dates, notes and the amount paid. The plugin first searches your Fakturownia clients by tax ID or name, and creates or updates the client card.
* When the invoice PDF is downloaded from an order or from a customer's order page: the invoice number is requested from Fakturownia and the PDF is passed on to the person who asked for it.

The data is sent to your own account, and Fakturownia processes it according to its own terms. Please see the Fakturownia [terms of service](https://fakturownia.pl/regulamin) and [privacy policy](https://fakturownia.pl/polityka-prywatnosci).

The plugin does not collect any information about you or your visitors and does not contact its authors.

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate this plugin.
3. Go to WooCommerce → Fakturownia.
4. Enter the API token and the subdomain of your Fakturownia account and press "Test connection".
5. Save the settings. Open an order and press "Create invoice".

The API token is in Fakturownia under Settings → Account settings → Integration → API authorization code.

== Frequently Asked Questions ==

= Where do I find the API token? =

In Fakturownia: Settings → Account settings → Integration → API authorization code. The token is stored in your database and is never shown again after saving.

= Are invoices created automatically? =

No. An invoice is created when you press "Create invoice" on an order. Failed attempts are repeated automatically up to three times.

= Which document types are supported? =

VAT invoices. Proforma invoices, receipts, bills and corrections are part of the Pro version.

= What does the Pro version add? =

Automatic documents, corrections, e-mailed PDFs, bulk actions, EU VAT rules (VIES, reverse charge, OSS) and warehouse sync. See [dowilo.pl](https://dowilo.pl/wtyczki/fakturownia-woocommerce-pro/).

= How is the buyer matched with a Fakturownia client? =

A client remembered from an earlier order wins. Otherwise the plugin searches by tax ID (companies) or name (private persons) and compares e-mail and phone to avoid mixing up different people. When nothing matches, a new client card is created. A private person is never merged with a company.

= Why do the invoice and order totals differ? =

Usually because prices include tax and WooCommerce rounds them differently, or because a tax class is mapped differently. The order shows a warning with both totals. Entering prices without tax in WooCommerce gives the most accurate result.

= Can customers download their invoices? =

Yes, from the order page in their account. A link is shown only to the customer who owns the order.

= What happens when I delete the plugin? =

The settings and the saved client links are removed. Invoices stay in Fakturownia. An option on the Advanced screen also removes the invoice number saved on each order.

= My checkout already has a tax ID field. =

The plugin recognises several common field names and then uses the existing field instead of adding its own. The filter `dowilo_fakturownia_tax_id_meta_keys` lets developers add more meta keys.

== Changelog ==

= 1.1.0 =
* New look of the settings screen, with a link to the documentation in its header.
* The settings screens show a greyed-out preview of what the optional Pro add-on holds; the order box and the product screen mention it in one line. Nothing in this plugin is locked.
* A note about the Pro add-on on the settings screen, the orders list and the plugins list. It can be put off for a month or switched off for good.
* Deleting the plugin leaves the licence and the settings of the Pro add-on in place.
* Developers: new hooks for extensions (`dowilo_fakturownia_loaded`, `dowilo_fakturownia_position`, `dowilo_fakturownia_settings_menu`, `dowilo_fakturownia_render_section_{key}`, `dowilo_fakturownia_order_box_end`) and `Client::call()`.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
New settings screen design and support for the Pro add-on. Your settings stay as they are.

= 1.0.0 =
First release.
