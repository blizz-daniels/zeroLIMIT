# Deploy JOAM Collection on WhoGoHost

Use `joam-collection-release.zip` to put your PHP storefront on WhoGoHost, now GO54, at `https://joamcollectionconcepts.com.ng`. All hosting steps use the control panel and your browser. [WhoGoHost client portal](https://panel.whogohost.com/login) · [WhoGoHost hosting information](https://whogohost.com/grounding-page/)

For a store that is already installed using the split release, follow [the production fix guide](PRODUCTION_FIX_GUIDE.md) to apply the incremental styling update.

## 1. Connect the domain and enable HTTPS

1. Sign in to the WhoGoHost client portal, open your active Premium hosting service, and open its control panel. Current Premium shared hosting uses DirectAdmin. In DirectAdmin, use **Account Manager → Domain Setup** to confirm the domain is attached. If your service opens cPanel, use **Domains** and note the document root listed for your domain. [GO54 shared hosting plans](https://go54.com/shared-hosting/)
2. In the registrar portal, confirm that `joamcollectionconcepts.com.ng` is listed with the correct spelling and shows as active. If the domain already points to your hosting service, continue to SSL. Otherwise, apply the nameservers from your hosting welcome email in the registrar’s nameserver settings. If you manage DNS elsewhere and want to keep it there, use the hosting IP or DNS targets from GO54 for the root domain and `www`. Preserve existing email records such as MX and TXT when changing DNS providers. [GO54 DNS guide](https://knowledgebase.go54.com/en/article/4-how-do-i-manage-my-domain-dns)
3. After DNS resolves to the hosting service, open **SSL Certificates** in DirectAdmin and enable or request the free certificate. Include `www` if you use it. In cPanel, look for **SSL/TLS Status**, or the AutoSSL Wizard under **SSL/TLS**. Open `https://joamcollectionconcepts.com.ng` and confirm it shows a valid certificate. Use the same hostname in the app and Paystack. [DirectAdmin SSL guide](https://docs.directadmin.com/webservices/ssl/ssl-and-letsencrypt-for-domains.html) · [cPanel AutoSSL location](https://support.cpanel.net/hc/en-us/articles/39097235449239-SSL-TLS-Status-page-does-not-show)

## 2. Prepare PHP and the database

1. Select **PHP 8.3** for the domain, using **Domain Setup** or the PHP selector in DirectAdmin, or **MultiPHP Manager** in cPanel. The app needs `pdo_mysql`, `curl`, and `fileinfo`. Setup checks for these extensions. If an upload hits the PHP limit, set `upload_max_filesize` to at least `5M` and `post_max_size` high enough for the images you submit together. [WhoGoHost PHP instructions](https://status.whogohost.com/network/status/180)
2. Create a dedicated MySQL database and database user. In DirectAdmin, search the panel for **Databases** and choose **Create Database**. In cPanel, use **Database Wizard** and grant the user access to this database. Record the full database and user names, including the panel's account prefix, and the user's generated password. Use `localhost` and port `3306` unless the hosting panel specifies a different connection. [cPanel Database Wizard](https://docs.cpanel.net/cpanel/databases/mysql-database-wizard/)
3. For a fresh store, leave the database empty. To migrate a store with existing products or orders, export its current MySQL database from the old host or local database tool, then select the new database in **phpMyAdmin → Import** and import that export. Export the real records and copy existing `assets/uploads` images as well. If the old store is accepting payments, let in-progress payments settle and pause checkout while taking the final copy so changes reach the new host.

## 3. Upload and arrange the release

1. Open **File Manager** and find the domain's document root. DirectAdmin usually uses `domains/joamcollectionconcepts.com.ng/public_html`. A primary cPanel domain commonly uses `public_html`, with its exact path shown in **Domains**. In File Manager, enable display of hidden files if needed. [DirectAdmin document roots](https://docs.directadmin.com/getting-started/first-steps/faq.html) · [cPanel File Manager](https://docs.cpanel.net/cpanel/files/file-manager/)
2. Upload `joam-collection-release.zip` to the **parent** of the document root and extract it there. It contains `site` and `joam-private`. Move the contents of `site`, including `.htaccess`, into the document root. Keep `joam-private` next to the document root. Move any default hosting `index.html` out of the document root if it takes precedence. Keep the extracted `assets/uploads/.htaccess` when copying migrated images.

   ```text
   parent-of-document-root/
   ├── joam-private/
   │   ├── config.php
   │   ├── database.sql
   │   └── settings.example.php
   └── public_html/
       ├── .htaccess
       ├── index.php
       ├── setup.php
       └── assets/
   ```

3. In `joam-private`, copy `settings.example.php` to `settings.local.php` and edit the copy. Confirm that `base_url` is `https://joamcollectionconcepts.com.ng` and fill in the database settings. Keep `paystack_mode` on `test` for now. Use the hosting account's private-file permissions for this file and keep it readable by PHP. In a PHP single-quoted value, use `\'` for an apostrophe and `\\` for a literal backslash.
4. Generate a one-time setup token in Windows PowerShell. Paste the printed value into `setup_token` in your private `settings.local.php` and save the file.

   ```powershell
   $joamTokenBytes = New-Object byte[] 32
   $joamRandom = [System.Security.Cryptography.RandomNumberGenerator]::Create()
   $joamRandom.GetBytes($joamTokenBytes)
   $joamRandom.Dispose()
   -join ($joamTokenBytes | ForEach-Object { $_.ToString('x2') })
   ```

## 4. Initialize the store

1. Visit `https://joamcollectionconcepts.com.ng/setup.php`. Enter the setup token and choose an administrator email and a unique password of at least 12 characters. Setup creates or upgrades the tables, fills an empty catalog with the starter collection, and creates or resets the administrator account for the email you enter. Imported catalog records, orders, and store settings are preserved. Setup removes the old demo admin accounts.
2. After setup succeeds, clear `setup_token` in `joam-private/settings.local.php` and remove `setup.php` from the document root. Sign in at `https://joamcollectionconcepts.com.ng/admin.php`. Review the product names, prices, stock quantities, images, and contact email. Check the mail address can receive customer messages and publish your actual delivery, returns, and privacy information before inviting customers.
3. Open the site and the admin panel over HTTPS. Open `http://joamcollectionconcepts.com.ng` and confirm it moves to HTTPS. Check a product image and upload a product photo as an administrator. Requests to `/config.php` and `/joam-private/settings.local.php` should return a forbidden or missing-page response.

## 5. Verify Paystack and open checkout

1. Open **Admin → Payments**. Enter matching **test** public and secret API keys from your Paystack dashboard. Add a recipient in the same Paystack mode and assign it to the products you plan to test. The current checkout takes one recipient per order. Review the fee values and resulting prices for your account. [Paystack test and live modes](https://support.paystack.com/en/articles/2129922)
2. In Paystack's test API settings, set the callback URL to `https://joamcollectionconcepts.com.ng/paystack_callback.php` and the webhook URL to `https://joamcollectionconcepts.com.ng/paystack_webhook.php`. If you generate a Paystack webhook signing secret, enter the matching `whsec_` value as `paystack_webhook_secret` in the private settings file. With this field empty, the app accepts the legacy signature from the matching Paystack API secret. [Paystack webhook setup and signatures](https://paystack.com/docs/v2/developer-tools/integration/webhooks)
3. Stay signed in to JOAM admin in the same browser while placing a test order from the storefront. On the hosted site, only a signed-in administrator can start a test checkout. Complete a test payment, check the customer confirmation, and look for the matching payment under **Admin → Payments → Transaction history**. Check that the test webhook returned HTTP `200` in Paystack and that resending it leaves stock unchanged. A verified payment without available stock is marked **Paid, review stock**. Review these orders before dispatch and resolve them with the customer. [Paystack test payments](https://paystack.com/docs/v2/developer-tools/integration/test-payments) · [Paystack webhook delivery history](https://support.paystack.com/en/articles/10609026)
4. Once Paystack has enabled your account for live payments, blank the Paystack public key in **Admin → Payments** to pause checkout while switching modes. Set `paystack_mode` to `live` and replace the test signing secret with the live signing secret, or leave the signing secret blank if your integration uses the legacy signature. Save the **live secret API key**, add the live recipient, and reassign your products. Configure the live callback and webhook URLs in Paystack. Save the **live public API key** last to open checkout. Complete a small real order and confirm the payment, stock change, and expected settlement in the dashboards before sharing the domain publicly. [Paystack API keys and webhooks](https://support.paystack.com/en/articles/2123458)

## Backups and troubleshooting

- Back up the MySQL database, `assets/uploads`, and `joam-private/settings.local.php` before changes. Keep backups with restricted access because they contain credentials and customer information. Preserve the private settings file and uploaded images when installing a new release.
- A GO54 placeholder usually means the domain points at a different directory or a default `index.html` still loads. A `503` before setup commonly means the private config, database credentials, or schema is missing. Check the domain's error log for the exact cause. If the log reports an `open_basedir` restriction, ask GO54 to allow PHP to read the sibling `joam-private` directory.
- If SSL reaches a different document root on an older DirectAdmin configuration, check that HTTPS uses the same `public_html` directory. Callback and webhook URLs must use the exact `base_url` hostname and HTTPS.
- To build another release from the repo on Windows, run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\build-release.ps1` from the project directory. The command replaces the local release ZIP. The storefront and admin stylesheets ship as complete files with local fonts. The release builder checks their asset references with case-sensitive filenames. PowerShell is only needed to build the archive.

For Laragon development, copy `settings.example.php` to `settings.local.php` in the repo, leave `base_url` empty, and set the credentials for a separate local database. Generate a setup token and run `setup.php` on the local site. The local settings file is excluded from the release ZIP.
