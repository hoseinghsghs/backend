# Livewire product management

This slice adds the first operational product-management screens to the Persian RTL admin panel.

## Screens
- `/admin/products`: searchable, paginated product list with active/inactive filter and soft delete.
- `/admin/products/create`: create a product with one or more variants.
- `/admin/products/{product}/edit`: edit product details and variant commercial data.

## Data rules
- A product must have at least one variant.
- SKU is unique per variant; optional barcode is unique.
- Variant price, compare-at price and cost price are stored as integer toman values.
- New variants create an inventory row in the default warehouse. Positive initial stock also creates an immutable-style inventory movement record with the signed-in admin as actor.
- Existing variant inventory is displayed read-only in the form. Stock changes remain the responsibility of the dedicated inventory-adjustment workflow.
- Variant attribute values are synchronized against the selected attribute, and cross-attribute value mismatches are rejected.
- Omitted variants are not deleted. Existing variants can be deactivated instead, preserving historical inventory and order references.
- Product deletion is soft deletion.

## Security
All web routes are behind the existing `admin` middleware. The form uses the authenticated session user as the inventory movement actor. It does not expose cost price through the public product resource.

## Images
Product image upload and ordering remain a separate next slice; the existing admin image API is available for that integration.
