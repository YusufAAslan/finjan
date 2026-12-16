---
name: sales-change
description: Change Finjan's money paths safely. These are POS and online checkout, cash payments, refunds, loyalty points, coupons and sales reports. Use before touching app/Sales, app/Shop pricing or order completion, app/Reports, the Order, Payment or User points fields, or anything that changes a total, a points balance or a report figure.
---

# Change sales, payments, loyalty or reports

These paths move money and points. A mistake here shows up later as wrong report totals or wrong member balances, not as a crash. Work test-first, and keep every rule below.

## Rules (from `AGENTS.md`)

1. **Order completion** happens only in `CashPaymentService::confirm()`. POS checkout (`CheckoutService`) and online orders (`OrderWorkflow::complete()`) both call it.
2. **Every amount formula** goes through `SalesAmounts`:
   - in PHP: `orderNet()`, `paymentNet()`;
   - in SQL: `orderNetSql()`, `paymentNetSql()`, `orderHasNetRemainingSql()`, `itemNetRevenueSql()`.

   Never write net or refund arithmetic inline.
3. **Every report query** starts from `Order::constrainReportableSales()`, or the `salesOrders()` / `salesItems()` helpers in `SalesReportService`.
4. **Refunds** apply only to completed sales. A full refund reverses the loyalty points; a partial refund does not.
5. **Points.** Every balance change is a locked update of `points_balance` together with a `LoyaltyPointsHistory` row (with `balance_after`), in one transaction.
   - Earning and refund reversal go through `LoyaltyPointsService` (`awardForCompletedOrder()`, `reverseForRefundedOrder()`).
   - Manual additions and deductions follow the same pattern in `Admin\MemberController::adjustPoints()`.
   - Never set `points_balance` through `fill()` or mass assignment.
   - The earn rate is `business.loyalty_points_per_product`.
6. **Concurrency.** Multi-step money and stock writes run inside `DB::transaction`, with `lockForUpdate()` on the rows being changed. Copy `OrderWorkflow::complete()`, which locks the order before confirming it.
7. **Status values** come from the enums in `app/Enums/` (`OrderStatus`, `PaymentStatus`, `PaymentMethod`, `OrderChannel`, `FulfillmentType`, `CouponType`), never from string literals.

## Workflow

1. Find the tests that cover the path you are changing, and read them before you edit:

   | Area | Tests |
   |---|---|
   | POS checkout, cash | `tests/Feature/Admin/CashCheckoutTest.php`, `MemberQrCheckoutTest.php` |
   | Refunds | `tests/Feature/Admin/RefundTest.php` |
   | Loyalty | `tests/Feature/Admin/LoyaltyPointsTest.php`, `tests/Feature/Push/LoyaltyPushEventsTest.php` |
   | Online orders | `tests/Feature/Shop/CheckoutTest.php`, `OrderWorkflowTest.php`, `OnlineSalesReportingTest.php` |
   | Reports | `tests/Feature/Admin/SalesReportsTest.php`, `SalesTestSeederTest.php` |
   | Formulas | `tests/Unit/SalesAmountsTest.php` |

2. Write the failing test first, using `makeProduct()`, `makePendingOrder()`, `makeCompletedOrder()` (from `InteractsWithSales`) or `placeOrder()` (from `ShopTestCase`).
   - Assert the stored amounts, the payment row, the order status and the member's points balance.
   - For reports, assert the figure itself and that the export matches the JSON.
3. Make the change inside the service. Controllers only validate, call the service and respond.
4. Check the documented totals: `SalesTestSeederTest` asserts that `SalesTestSeeder` produces the report totals listed in `docs/sales-testing.md`.
   - If your change moves those totals on purpose, update the seeder, the test and the doc together, and explain why in the PR.
   - If it moves them by accident, you have a bug.
5. Run the `verify-change` skill. In the PR summary, state the business effect in plain words, for example "partial refunds now…".

## Guides

**New payment method.**
1. Add a case to `app/Enums/PaymentMethod.php`.
2. Create `app/Sales/<Method>PaymentService.php`, mirroring `CashPaymentService`, and have it complete orders through the same rules.
3. Select it in `CheckoutService`.
4. Add the label keys `payment_methods.<value>` in `lang/{en,ar}/reports.php`.
5. Update the checkout UI.
6. Add tests alongside `CashCheckoutTest`.

Before wiring in an external payment gateway, get the owner's approval: it is a paid third-party service (see `AGENTS.md` → Dependencies and external services).

**New report.**
1. Add the aggregation to `SalesReportService`, built on `salesOrders()` or `salesItems()`.
2. Expose it in `dashboard()` if the page shows it.
3. Add an export case in `SalesReportExport::data()`.
4. Allow the report key in `SalesReportRequest`.
5. Wire it into `resources/views/admin/reports/index.blade.php`.
6. Add tests in `SalesReportsTest` covering the JSON, the export and parity of the totals.
