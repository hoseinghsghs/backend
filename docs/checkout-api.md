# Checkout API

## Create an order

POST /api/checkout requires an authenticated customer (Sanctum).

Required request header:
- Idempotency-Key: a client-generated unique value (UUID recommended), maximum 100 characters. Reusing the same key for the same customer returns the existing order and does not reserve stock again.

JSON body:
- address_id: an address owned by the authenticated customer.
- items: one or more objects containing variant_id and quantity.
- customer_note: optional note.

The client must not send prices. The API reads the current price from each active product variant and calculates line totals and order totals on the server.

Checkout runs in a database transaction. It locks the selected variants and inventory rows, checks available stock (quantity minus reserved_quantity), creates order and item snapshots, increments reserved quantities, and records reservation inventory movements. Physical quantity is not reduced at checkout.

Shipping fee is currently zero until a server-side shipping tariff is configured. Currency is IRT; monetary values are integer Toman amounts.

## Cancel an unpaid order

POST /api/orders/{id}/cancel requires the order to belong to the authenticated customer and remain pending payment with unpaid status. The API releases the order's reserved quantities, records reservation_release movements and marks the order cancelled. Paid or payment-in-progress orders cannot use this endpoint.

## Follow-up lifecycle work

Payment initiation and gateway verification are separate from order creation. A production payment flow must add reservation expiry, gateway callback verification, idempotent payment state transitions and reconciliation before going live.