# Sales development data

The sales fixture is opt-in and refuses to run when `APP_ENV=production`.

```bash
php artisan db:seed --class=SalesTestSeeder
```

All fixture accounts use the password `password`:

- `admin@fingan.test`
- `staff.a@fingan.test`
- `staff.b@fingan.test`
- `staff.c@fingan.test`
- `member@fingan.test`

The seeder is repeatable. It replaces only orders identified by payments whose
provider is `development-seeder`.

## Expected all-period report totals

| Employee | Gross | Discounts | Refunds | Net |
| --- | ---: | ---: | ---: | ---: |
| Employee A | 600,000 SYP | 20,000 SYP | 0 SYP | 580,000 SYP |
| Employee B | 700,000 SYP | 0 SYP | 200,000 SYP | 500,000 SYP |
| Employee C | 1,000,000 SYP | 0 SYP | 0 SYP | 1,000,000 SYP |
| Overall | 2,300,000 SYP | 20,000 SYP | 200,000 SYP | 2,080,000 SYP |

Six paid sales are spread across today, yesterday, 3, 7, 15, and 30 days ago.
The fixture also creates one pending order and one cancelled order. Employee B's
200,000 SYP order is fully refunded.

## Payment architecture

Orders contain the sale and immutable item/financial snapshots. Payments contain
the method, status, provider details and amounts. One order may have multiple
payment rows, so split payment support can be added later without changing the
schema. Current checkout accepts only cash and stores the amount applied to the
sale in `payments.amount`; cash tendered and change are audit metadata.

Refunds are currently payment-level monetary amounts synchronized to the order's
aggregate `refunded_amount`. Item-level refunds are not implemented.
