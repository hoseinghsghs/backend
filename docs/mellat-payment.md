# Behpardakht Mellat payment integration

## Environment

Configure MELLAT_TERMINAL_ID, MELLAT_USERNAME and MELLAT_PASSWORD in the server's private .env file. Never commit merchant credentials. The PHP SOAP extension is required.

MELLAT_WSDL_URL and MELLAT_STARTPAY_URL default to the production Behpardakht endpoints. A test WSDL/start-pay endpoint must only be configured from the merchant's current official test credentials/instructions; do not guess a test endpoint.

## Flow

1. An authenticated customer calls POST /api/orders/{orderId}/payment with a unique Idempotency-Key.
2. The server creates a payment_attempt record, converts Toman to Rial, and calls bpPayRequest.
3. The customer is transferred to Behpardakht using an auto-submitted POST form containing RefId.
4. Behpardakht posts RefId, ResCode, SaleOrderId, SaleReferenceId and, when provided, FinalAmount to POST /api/payments/mellat/callback.
5. The server validates the token/order/amount, calls bpVerifyRequest, then bpSettleRequest.
6. The order is marked paid only after both verification and settlement succeed.

## API

- POST /api/orders/{orderId}/payment — authenticated; returns an HTML auto-submit form for the bank.
- GET /api/orders/{orderId}/payment-status — authenticated and scoped to the order owner.
- POST /api/payments/mellat/callback — public bank callback; the callback is not trusted until server-side verification and settlement.

Internal amounts are integer Toman. The gateway adapter sends Rial (Toman × 10). Payment attempts retain both values.

## Operational requirements before production

- Enable PHP SOAP and obtain a real merchant terminal, username/password, and IP registration with Behpardakht.
- Validate the full flow using the merchant-provided test environment before production.
- Add scheduled reconciliation and retry for verified-but-not-settled attempts. Such attempts deliberately remain unpaid and block cancellation.
- Add reservation expiry and release rules, then connect payment completion to fulfilment/stock deduction.
- Add monitoring and alerting for callback, verification and settlement failures.

CI uses a fake gateway and does not send real bank requests.