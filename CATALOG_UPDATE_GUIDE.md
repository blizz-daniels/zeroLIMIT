# JOAM Collection catalog update

This package adds or updates 43 products with the supplied photos, comprising 37 shirts and six trousers. Each has a merchandise price of ₦10,000. The repeated teal pinstripe photo corresponds to one product. The uploaded geometric shirt is also included. See `catalog-products.csv` for the full list.

## Install on the existing site

1. Export the existing store database from phpMyAdmin and keep the backup private.
2. Extract this ZIP. Copy the files from its `public_html/assets/` folder into the live site's `public_html/assets/` folder using DirectAdmin File Manager.
3. In phpMyAdmin, select the existing store database and choose **Import**. Import `database/catalog-update.sql` from this ZIP. The import can be retried and also completes the earlier catalog package if you already imported it.
4. Open **Admin → Products** and check the new listings under **Shirts** and **Trousers**. Set the actual stock quantities and select the correct active payment recipient for each new product so customers can order it.
5. Open both storefront categories and check the photos and prices.

The three matched existing shirts retain their product IDs, inventory and payment recipients. Newly added products start at zero stock because quantities were not provided. Sizes are included where listed on the supplied posters. Add confirmed sizes for the other listings in Admin.

The ZIP works with the WhatsApp update already uploaded. It includes product photos and a catalog database import. The store continues to calculate its configured discounts, delivery charges, service charge and payment fees. A ₦10,000 merchandise price can therefore display a higher total including payment charges.
