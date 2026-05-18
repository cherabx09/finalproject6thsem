# Production Deployment Checklist

1. Point your domain to the server.
2. Upload the project to the document root.
3. Import `database/status_residency.sql`.
4. Update `.env` with live DB and domain values.
5. Set `APP_DEBUG=false`.
6. Make `uploads`, `storage`, and `logs` writable.
7. Log in at `/admin/login` and change the default password.
8. Replace dummy content, gallery images, SEO records, and contact emails from the admin panel.
9. Test inquiry form, newsletter form, sitemap, robots.txt, manifest, and offline reload.
10. Configure backups for database and uploaded media.

## cPanel Notes

Use MultiPHP Manager to select PHP 8.1 or newer. If the project is installed in a subdirectory, set `APP_URL` to that full URL.

## VPS Notes

For Apache, enable `mod_rewrite`. For Nginx:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```
