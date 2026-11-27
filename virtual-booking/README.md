# Virtual Booking Provider

A stand-in for the providers' own booking systems, used by Smart Journey in development and the demo. Setup and settings are described in the root README.

Each hosted provider is reached under `/providers/{code}` with `Authorization: Bearer {token}` (by default `vbp-demo-{code}`):

| Method | Path | Answer |
| --- | --- | --- |
| POST | /providers/{code}/services/{service}/bookings | `{reference, status}`; needs an `Idempotency-Key` header, and a repeated key returns the same booking |
| GET | /providers/{code}/bookings/{reference} | `{reference, status}` |
| POST | /providers/{code}/bookings/{reference}/cancel | `{reference, status}` (409 for a rejected booking) |

The request body has `customer_name`, `customer_email`, `start_date`, `end_date`, `persons` and an optional `customer_phone`. Statuses are `pending`, `confirmed`, `rejected` and `cancelled`; requests are confirmed or rejected on the page at `/`.
