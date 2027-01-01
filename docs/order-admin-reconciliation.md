# Order management and payment reconciliation

## Admin routes

- GET /admin/orders — searchable, paginated order list with order/payment filters.
- GET /admin/orders/{order} — order details, address snapshot, items and payment attempt history.

Only authenticated administrators can access these pages.

## Order workflow

The first version allows these transitions:

- paid → processing
- processing → shipped (shipping tracking code is required)
- shipped → delivered

When an order is marked shipped, the application checks that inventory reservations exactly match the order item quantities. It then deducts physical stock and reserved stock in one database transaction and appends `sale` inventory movements. A mismatch blocks shipment and requires manual review. No stock is deducted merely by changing a paid order to processing.

## Payment reconciliation

The `payments:reconcile` Artisan command retries attempts in `callback_received` and `verified` states, and stale `settling` attempts older than the configured threshold. It uses the encrypted gateway token and callback data already stored on the payment attempt.

The scheduler runs this command every minute and uses `withoutOverlapping()`.

Production scheduler setup must run one of:
- Cron: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- A continuously running `php artisan schedule:work` process managed by the server process manager.

Attempts without sufficient callback data or linked to cancelled orders are left for manual review. This command does not mark a payment as successful without a successful bank verification and settlement response.

## Before production

- Configure a reliable shared cache/lock backend if the app runs on multiple servers.
- Monitor failed reconciliation attempts and manually investigate any `manual_review` cases.
- Validate the complete lifecycle with the bank merchant test environment.
- Define refund and post-payment cancellation procedures before exposing them to staff.