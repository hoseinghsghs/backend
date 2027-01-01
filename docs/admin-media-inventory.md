# Admin product media and inventory

## Product images
- The product edit screen embeds a Livewire image gallery.
- Uploads accept JPG, PNG and WebP up to 5 MB.
- Images can be assigned to the product gallery or to a specific variant.
- The first image in each gallery becomes primary automatically; an administrator can change the primary image, reorder items, or delete an image.
- Files are stored on the public disk under `products/{product_id}`; database changes are transactional and newly uploaded files are cleaned up if persistence fails.

## Inventory
- `/admin/inventory` lists stock by product variant and warehouse.
- The page shows total, reserved and available quantities.
- Adjustments lock the inventory row, reject quantities below reserved stock, and append an `adjustment_in` or `adjustment_out` movement with the authenticated administrator as actor.
- Legacy `products.stock` is synchronized after adjustments for compatibility; inventory tables remain the source of truth.
- Product edit does not directly alter existing stock.

All screens are behind the existing admin middleware. No production migration is introduced by this slice.
