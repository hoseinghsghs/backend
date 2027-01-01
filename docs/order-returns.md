# Order returns and manual refunds

## Customer API
- GET /api/returns — list the authenticated customer's return requests.
- POST /api/orders/{orderId}/returns — request a return for one or more order items.
- GET /api/returns/{id} — view a return request owned by the authenticated customer.

A request is accepted only for a delivered order inside the configurable return window (ORDER_RETURN_WINDOW_DAYS, default 7). The 7-day value is a configurable initial policy, not legal advice or a confirmed store policy. The order item and quantity are checked against the original order and quantities already in active return requests. Refund amounts use the immutable order-item snapshots and proportionally allocate the order discount. Shipping fees are not included.

## Admin workflow
- requested → approved or rejected
- approved → received
- received → refund can be recorded after the actual money transfer is completed.

When the warehouse records receipt, quantities are added to inventory quarantine (quarantined_quantity) and a return_in movement is appended. Quarantined stock is not included in available stock. It must pass a separate quality-control/release process before it becomes sellable.

## Refund safety
This foundation does not execute a bank refund. The Bank Mellat integration implemented so far covers payment request, verification and settlement, not merchant refund/reversal. An administrator may record a refund only after completing it through the merchant's approved banking process and entering its receipt/reference. Do not mark a request refunded merely because it was approved or received.

Before production, define item condition, non-returnable categories, shipping-cost policy, return shipping labels, inspection, and the official gateway refund/reversal flow with the bank.
