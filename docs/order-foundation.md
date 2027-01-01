# Order foundation

## Customer addresses
- `customer_addresses` stores a customer's reusable delivery addresses.
- Each address belongs to one user and includes recipient, phone, province, city, street address and optional postal code.
- Orders copy the selected address into immutable order-level delivery fields at checkout. Editing a saved address later must not change an existing order.

## Orders and order items
- `orders` belongs to a customer and stores a unique order number, lifecycle status, payment status, amount totals, currency, delivery snapshot and timestamps.
- All monetary values are integer Toman amounts. Do not use floating-point arithmetic.
- `order_items` snapshots product name, variant name, SKU, unit price, quantity and line total. Catalog edits must not rewrite historical order details.
- Order items restrict deletion of referenced catalog records; orders restrict deletion of their items and are not intended to be hard-deleted.
- `idempotency_key` is reserved for safe retry handling when checkout is implemented.

## Initial lifecycle values
- Order: `pending_payment`, `paid`, `processing`, `shipped`, `delivered`, `cancelled`, `refunded`.
- Payment: `unpaid`, `pending`, `paid`, `failed`, `refunded`.

This slice creates schema and Eloquent relationships only. It does not create orders, reserve stock, call a payment provider, or run migrations against a live database.