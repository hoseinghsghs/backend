# Admin panel foundation

The first Livewire 4 admin-panel slice provides:

- A Persian, RTL, responsive admin login page.
- Email/password authentication for staff and administrators.
- Admin-role enforcement; customer accounts cannot enter the panel.
- Login throttling (five attempts per minute per email/IP key).
- Session regeneration after successful login and session invalidation on logout.
- A dashboard with live database counts for products, active products, variants, categories and brands.
- A recent-products table with category, variant count and active status.

## Routes

- `GET /admin/login` — public admin sign-in.
- `GET /admin` — authenticated admin dashboard.

## Security notes

- No administrator account or password is seeded by this change.
- Existing user records must have the `role` value set to `admin` by a trusted operator.
- Do not expose administrator credentials in source control or ask users to paste them into chat.
- The panel uses Laravel's session guard. Customer API authentication remains on Sanctum and is separate. The dashboard renders counts using Persian digits; a Jalali date formatter will be introduced with the order and reporting screens rather than displaying Gregorian dates as if they were Persian.

## Next slices

Product and variant CRUD, taxonomy management, inventory operations, orders, staff permissions and reports will be implemented as separate Livewire screens connected to the existing catalog models and services.
