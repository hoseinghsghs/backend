# Admin categories and brands API

All endpoints require Sanctum authentication and the admin role.

## Categories
- `GET /api/admin/categories`: list active and inactive root categories with their direct children.
- `POST /api/admin/categories`: create a category.
- `PUT /api/admin/categories/{id}`: update a category.
- `DELETE /api/admin/categories/{id}`: soft-delete a category.

Category fields: `name`, `slug`, `parent_id` (nullable), `description`, `image_path`, `sort_order`, and `is_active`. This initial admin API intentionally supports two levels only (root and child), matching the customer API response structure. A root category with children cannot be deleted or converted to a child until its children are moved or deleted.

## Brands
- `GET /api/admin/brands`: list active and inactive brands.
- `POST /api/admin/brands`: create a brand.
- `PUT /api/admin/brands/{id}`: update a brand.
- `DELETE /api/admin/brands/{id}`: soft-delete a brand.

Brand fields: `name`, `slug`, `description`, `logo_path`, and `is_active`.

The public `GET /api/categories` and `GET /api/brands` endpoints continue to return active records only. Slugs remain unique even after soft deletion because the database schema has global unique indexes; deleted slugs cannot be reused without a future schema change.
