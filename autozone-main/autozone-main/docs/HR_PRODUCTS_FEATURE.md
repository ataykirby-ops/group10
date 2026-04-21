# HR Products feature — Manual test & deployment notes

Purpose
- Add lightweight product records (name, description, price, optional image) managed from the HR admin area.

Files added
- `database/migrations/20260421080000_create_products_table.sql`
- `app/Models/Product.php`
- `app/Controllers/HrController.php` (methods: `products`, `addProduct`, `createProduct`)
- `views/admin/hr_products.php`
- `views/admin/hr_add_product.php`
- `routes/web.php` (routes under `/admin/hr/products`)
- `includes/sidebar.php` (HR Products link)

Quick deploy / test steps
1. Apply the migration to your database. Example (MySQL CLI):

```bash
mysql -u root -p cavite_auto_dss < database/migrations/20260421080000_create_products_table.sql
```

2. Ensure uploads directory exists and is writable by the web server:

```bash
# from project root
mkdir -p public/uploads/products
# On Windows with XAMPP ensure Apache user can write; on Linux:
chmod -R 0755 public/uploads/products
chown -R www-data:www-data public/uploads/products  # adjust user/group as needed
```

3. Open the app in browser (adjust base URL):
- Products list: `/admin/hr/products`
- Add product form: `/admin/hr/products/add`

4. Create a product using the form. Expected behavior:
- Validation shows when name is missing or price not numeric.
- Image upload accepts `image/jpeg`, `image/png`, `image/webp` and respects `UPLOAD_MAX_IMAGE_MB` from `config/app.php`.
- On success the product redirects to `/admin/hr/products` and image is saved to `public/uploads/products/` with `image_path` pointing to `uploads/products/<file>`.

5. Edit / Delete
- Edit product: `/admin/hr/products/edit?id=<id>` — replace details and optionally replace image.
- Delete product: use Delete button on products list; this removes DB row and attempts to unlink stored image file.

Troubleshooting
- If images fail to save, check PHP `upload_tmp_dir` and `file_uploads` in `php.ini` and ensure the target directory is writable.
- If routes 404, confirm your front controller loads `routes/web.php` and your local server uses the project `public` or root rewrite settings.
- CSRF token: forms use the existing `generate_csrf_token()` helper; ensure sessions work.

Next steps
- Add product edit/delete and permission-driven UI enhancements.
- Optionally add a small API for products if other modules will display them.
