# Update the live JOAM Collection store

Use `joam-collection-commerce-update.zip` to install paid-order receipts, product coupons, admin announcements, and the homepage WhatsApp button together. If the commerce update is already installed, `joam-collection-whatsapp-update.zip` contains only the two files needed for the WhatsApp button.

In DirectAdmin **File Manager**, open `domains/joamcollectionconcepts.com.ng` and confirm that the live `joam-private` and `public_html` folders sit next to each other. [WHOGOHOST login](https://panel.whogohost.com/login) · [GO54 File Manager guide](https://knowledgebase.go54.com/en/article/368-how-to-create-htaccess-file-in-direct-admin-control-panel)

## Back up the site and import the upgrade

1. Download backups of the live files listed below. Export the live database from phpMyAdmin and keep both backups somewhere private.
2. Upload the ZIP to a temporary folder outside `public_html` and extract it. Open the extracted `joam-collection-commerce-update` folder.
3. In phpMyAdmin, select the site's existing database and open **Import**. Choose `database/promotion-upgrade.sql` from the extracted folder and click **Import**. The script creates three tables and adds the December promotion. It can run again if the import was interrupted. [phpMyAdmin import guide](https://docs.phpmyadmin.net/en/latest/import_export.html)

## Copy the updated files

Choose a quiet time to replace the PHP files. In each row, copy the listed files from the extracted folder into the folder of the same name on the hosting account.

| Order | Live directory | Files |
| --- | --- | --- |
| 1 | `public_html/assets/` | `style.css`, `admin.css`, `fonts.css`, `app.js`, `payment-pricing.js`, and the files in `fonts/` |
| 2 | `joam-private/` | `promotions.php`, `promotions_admin.php`, `receipt.php` |
| 3 | `joam-private/` | `config.php`, `index.legacy.php`, `admin.legacy.php`, `cart.php`, `checkout.php`, `payments_flow.php`, `payment_admin.php` |
| 4 | `public_html/` | `index.php`, `admin.php`, `payment_cart_quote.php` |

Keep `settings.local.php`, the existing Paystack configuration, any uploaded product images, and the existing `.htaccess` files in place. The setup page is unnecessary for this update. If you customized a listed file on the host, merge the update into that file before replacing it.

## Verify and manage the update

1. Open the homepage and the bag in a private browser window. During December 2026, the announcement should show **DECEMBER20**. Add a product and apply the code. Confirm that the order summary shows a discount and free delivery. Free delivery applies automatically, even when shoppers skip the code. The 20% discount applies to eligible merchandise before service and payment charges.
2. Open **Admin → News & Promos**. Edit the December campaign or add another announcement. The seeded offer runs December 1–31, 2026, inclusive, in Nigeria time. Leave the coupon code blank when creating a plain announcement or a storewide free-delivery offer.
3. Open **Admin → Products → Edit → Delivery and coupons**. Choose free delivery, paid delivery with a fee per unit, or pickup only. Choose which coupon the product accepts. Existing products start with free delivery and can accept any active coupon. A storewide free-delivery offer waives charges on paid-delivery products. Pickup-only items stay available for collection.
4. After Paystack confirms a purchase, the shopper sees the JOAM receipt with the items, discounts, delivery, fees, amount paid, and payment reference. **Print or save as PDF** opens the browser's print dialog. Staff can reopen the receipt from **Admin → Orders → View payment receipt**.
5. On the homepage, check that the chat icon stays in the bottom-left corner while you scroll. It should open the same WhatsApp chat as the button on the Contact page.

Delivery charges go to JOAM's main Paystack account. The discounted merchandise amount goes to the product's existing recipient. One recipient per order still applies. [Paystack single-split documentation](https://paystack.com/docs/v2/payments/split-payments/single-split)

## Roll back an unsuccessful upload

Restore the files you backed up, then refresh the storefront in a private window. Leave the new tables in place so they retain promotion and purchase details. If any purchases were completed after the update, keep the current database so those orders and payments remain accessible.

To rebuild this update locally, run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\build-release.ps1 -CommerceUpdate` from the project folder.
