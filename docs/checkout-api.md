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

Checkout runs in a database transaction. It locks the selected variants and inventory rows, checks sellable stock (physical quantity minus reserved and quarantined quantities), creates order and item snapshots, increments reserved quantities, and records reservation inventory movements. Physical quantity is not reduced at checkout.

Each order receives a configurable reservation deadline. Set CHECKOUT_RESERVATION_MINUTES in the private environment file; the default is 15 minutes. The scheduled orders:expire-reservations command cancels expired unpaid orders and releases their remaining reservations exactly once. Orders with a payment attempt that may still complete at the bank (requesting, redirect_ready, callback_received, verifying, verified or settling) are deliberately excluded: releasing their stock before the gateway outcome is known could oversell an order that is actually paid. These attempts require a gateway callback or payment reconciliation before stock can be released.

Starting a new payment attempt after the reservation deadline is rejected. Customers may still cancel an unpaid order before expiry; cancellation releases its remaining reservations and is blocked while a bank payment attempt is active.

Shipping fee is calculated by the server from SHIPPING_FEE_TOMAN (config key checkout.shipping_fee); it defaults to zero until the store's tariff is set. The client cannot choose or override the fee. Currency is IRT; monetary values are integer Toman amounts.

## Inventory lifecycle

Checkout reserves inventory but does not reduce physical quantity. A successful payment keeps the reservation in place so the paid order remains protected from overselling. When the order is marked shipped, the order workflow consumes the reserved quantity from physical inventory and records sale movements. Quarantined stock is never sellable.

## Scheduled tasks

The Laravel scheduler runs:
- payments:reconcile every minute for pending Mellat verification/settlement.
- orders:expire-reservations every minute for eligible expired unpaid orders.

Production must run Laravel's scheduler (for example, one schedule:run invocation per minute). No real payment or SMS credentials are included in the repository.
