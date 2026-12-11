# Update the existing JOAM Collection website

Use `joam-collection-production-fix.zip` for an existing JOAM Collection installation made with the split `joam-collection-release.zip` documented at repository commit `5e027eb`. This update repairs storefront and admin styling. The database needs no migration and there is no setup step.

## 1. Back up the site

1. In DirectAdmin **File Manager**, open the domain folder. It is usually `domains/joamcollectionconcepts.com.ng`. Confirm that your live `public_html` and `joam-private` are siblings.
2. Download a backup of both directories or create a DirectAdmin backup. Include hidden files, `joam-private/settings.local.php`, `public_html/assets/uploads/` and its `.htaccess`. Keep the backup somewhere private outside the web root.
3. Export the existing MySQL database in **phpMyAdmin → Export** and keep the export with your private backup. A normal rollback for this fix uses the file backup only.
4. If the site uses a different distribution or your developer customized any of the three private PHP files listed below, compare them to the original release first and carry over the customizations before replacing the files.

## 2. Extract and copy the update

Upload the ZIP to a temporary private folder outside `public_html`, then use **Extract**. Open the extracted `joamcollectionconcepts.com.ng` folder. Copy its contents into the corresponding existing locations as listed below. Leave the live directories in place. Use the exact filename capitalization.

| Copy from the extracted folder | Destination under the live domain folder | Action |
| --- | --- | --- |
| `public_html/assets/fonts/` | `public_html/assets/fonts/` | Add the WOFF2 files and font licenses. Merge the folder if it already exists. |
| `public_html/assets/fonts.css` | `public_html/assets/fonts.css` | Add the font stylesheet. |
| `public_html/assets/style.css` | `public_html/assets/style.css` | Replace the storefront stylesheet. |
| `public_html/assets/admin.css` | `public_html/assets/admin.css` | Replace the admin stylesheet. |
| `public_html/assets/app.js` | `public_html/assets/app.js` | Replace the storefront script. |
| `joam-private/config.php` | `joam-private/config.php` | Replace the storefront template and asset URL helper. Copy this after the public assets. |
| `joam-private/admin.legacy.php` | `joam-private/admin.legacy.php` | Replace the admin templates after copying `config.php`. |
| `joam-private/payment_admin.php` | `joam-private/payment_admin.php` | Replace the Payments page template after copying `config.php`. |

Keep `settings.local.php`, the existing database, uploaded images, other product images, every `.htaccess`, and the current installer status. Leave older CSS files on the host in case you need to restore the previous files. The private PHP files go in the sibling `joam-private` folder.

## 3. Clear caches and check the site

1. Open the homepage over HTTPS in a private browser window. Refresh. If you use a CDN or Go54 page cache, purge cached storefront and admin HTML and the updated `/assets/` URLs. If the HTML still points to unversioned styles after upload, confirm you updated the active document root and private folder. Ask Go54 to refresh PHP OPcache if your host is still serving the old PHP template.
2. Check the homepage at desktop and mobile sizes. Verify that the menu opens and closes on mobile, each category opens the right listing, and product images display. Drag across the page to check for horizontal scrolling.
3. Add a product to the bag, change its quantity, and open checkout. Stop before submitting customer details or starting payment during this smoke test. Sign in using your existing admin account and open the dashboard and **Payments**.
4. If something looks wrong, open browser Developer Tools → **Network** and reload. Check for HTTP 200 or a cached 304 on `style.css?v=…`, `admin.css?v=…`, `fonts.css?v=…`, `app.js?v=…`, and the WOFF2 font files. CSS should have a CSS content type. A 404 usually means a file missed its destination. If an asset returns an HTML page, check the server response and the active HTTPS document root.

## 4. Roll back if needed

1. Restore the three backed-up PHP files from `joam-private`, then restore the previous `style.css`, `admin.css`, and `app.js` in `public_html/assets`.
2. Clear the same caches and recheck the homepage and admin login. The added font files may stay in place. If you choose to remove them, remove only files added by this update.
3. Keep the existing database in service. Importing the backup would discard any customer or order changes made after the backup.

For a later rebuild, check out the fix and run `powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\build-release.ps1 -ProductionFix` from the repository. PowerShell 7 also supports `pwsh -NoProfile -File ./build-release.ps1 -ProductionFix`. The ZIP is written to the repository directory.
