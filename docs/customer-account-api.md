# Customer account API

All endpoints below require a valid Sanctum customer session/token.

## Saved delivery addresses
- `GET /api/addresses` lists only the authenticated customer's addresses.
- `POST /api/addresses` creates an address. The first saved address becomes default automatically; pass `is_default: true` to choose another.
- `PUT /api/addresses/{id}` updates an owned address.
- `PATCH /api/addresses/{id}/default` makes an owned address the default and clears the previous default.
- `DELETE /api/addresses/{id}` deletes an owned address and promotes another saved address if the deleted one was default.
- Address IDs belonging to another user return 404 to avoid exposing their existence.

Required address fields: `recipient_name`, `phone`, `province`, `city`, `address_line`. Optional: `title`, `postal_code`, `is_default`.

## Customer orders
- `GET /api/orders` returns the authenticated customer's paginated orders with their item snapshots.
- `GET /api/orders/{id}` returns one of that customer's orders; another customer's order returns 404.

Checkout, inventory reservation and payment initiation are intentionally separate future steps. No client-supplied price is trusted by this API slice.
