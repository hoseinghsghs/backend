# Admin taxonomy media API

All endpoints require Sanctum authentication and the admin role. Uploads use Laravel's public filesystem disk.

## Category image
- POST /api/admin/categories/{id}/image — multipart field: image.
- DELETE /api/admin/categories/{id}/image — remove the current image.

## Brand logo
- POST /api/admin/brands/{id}/logo — multipart field: logo.
- DELETE /api/admin/brands/{id}/logo — remove the current logo.

Both upload fields accept JPG, JPEG, PNG and WebP images up to 5 MB. Replacing a file stores the new file first, updates the database transactionally, and removes the previous file only after the database update succeeds. Failed database updates clean up the newly uploaded file. The API returns the stored path and a public URL.
