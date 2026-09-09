# LINE Pay Gateway for WooCommerce

Production-ready plugin to add LINE Pay payment method into WooCommerce checkout.

## Included features

- LINE Pay payment method in `WooCommerce > Settings > Payments`.
- Admin settings:
  - Enable/Disable
  - Title / Description
  - Sandbox mode
  - Channel ID / Channel Secret
  - Debug logging
- Checkout flow:
  1. Create LINE Pay payment request.
  2. Redirect customer to LINE Pay payment page.
  3. Receive callback from LINE Pay.
  4. Confirm payment.
  5. Mark WooCommerce order paid.
- Callback safety check using WooCommerce `order_key`.
- Duplicate callback/idempotent handling to prevent double processing.
- Refund support from WooCommerce order screen (`refund` API).
- LINE Pay order info shown in admin order detail.
- Last LINE Pay result code/message persisted on order.
- Human-readable result code mapping for major LINE Pay errors.

## Installation

1. Upload `linepay-woocommerce.zip` from WordPress admin.
2. Activate plugin.
3. Open `WooCommerce > Settings > Payments > LINE Pay`.
4. Configure credentials and save.
5. Keep sandbox enabled until full test is passed.

## Supported currencies (default)

- `TWD`
- `JPY`
- `THB`

If your merchant account supports additional currencies, extend the list in gateway class.

## Recommended pre-go-live checklist

- Verify channel credentials in production mode.
- Test mobile and desktop payment flow end-to-end.
- Test paid/cancel/fail states.
- Test full and partial refund from WooCommerce.
- Enable debug logging during UAT, then disable for normal operations.
- Verify duplicate callback does not create duplicated payment capture.

## QA docs in this package

- `QA-CHECKLIST.md`
- `UAT-SCRIPT.md`
- `CS-FINANCE-SOP.md`
- `LINE-CREDENTIALS-GUIDE.md`
