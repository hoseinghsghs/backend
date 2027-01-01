# Product image API

All endpoints in this document require Sanctum authentication and the admin role.

## Upload an image

`POST /api/admin/products/{productId}/images`

Send multipart form data:

| Field | Required | Notes |
| --- | --- | --- |
| `image` | Yes | JPG, JPEG, PNG or WebP; maximum 5 MB |
| `variant_id` | No | Attach the image to a variant belonging to this product |
| `alt_text` | No | Alternative text, up to 180 characters |
| `sort_order` | No | Non-negative ordering value |
| `is_primary` | No | Mark as the primary image in this gallery |

Images are stored on Laravel's `public` filesystem under `products/{productId}`. The first image in a gallery becomes primary automatically. Product-level and variant-level galleries each have their own primary image.

## Update image metadata

`PATCH /api/admin/products/{productId}/images/{imageId}`

Accepts `alt_text`, `sort_order` and `is_primary`. The image must belong to the supplied product.

## Reorder images

`PUT /api/admin/products/{productId}/images/order`

Example JSON:

```json
{
  "images": [
    { "id": 12, "sort_order": 0 },
    { "id": 13, "sort_order": 1 }
  ]
}
```

Every image ID must belong to the product.

## Delete an image

`DELETE /api/admin/products/{productId}/images/{imageId}`

The file and database record are deleted. If the deleted image was primary, the next image in that gallery is promoted automatically.

## Public image URLs

Customer product and variant resources include both the stored `path` and a public `url`. On a local or self-hosted deployment, create Laravel's public storage symlink with:

```bash
php artisan storage:link
```

For production, configure the public disk to use durable object storage/CDN as appropriate. Do not commit uploaded customer or product files into Git.
