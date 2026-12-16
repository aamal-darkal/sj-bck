# Virtual Booking Provider

A stand-in for the providers' own booking systems, used by Smart Journey in development and the demo. Setup and settings are described in the root README.

Each hosted provider is reached under `/providers/{code}` with `Authorization: Bearer {token}` (`vbp-demo-{code}`). Providers, their tokens (stored as hashes) and the login password are in the `providers` table, filled by `php artisan db:seed --class=ProviderSeeder`; running it again resets them to the demo values fixed in `database/seeders/ProviderSeeder.php`: the token `vbp-demo-{code}` and, for every provider, the password `password`. A token only works under its own provider's path, and a provider can only see its own bookings (another provider's reference answers 404).

| Method | Path | Answer |
| --- | --- | --- |
| POST | /providers/{code}/services/{service}/bookings | `{reference, status}`; needs an `Idempotency-Key` header, and a repeated key returns the same booking |
| GET | /providers/{code}/bookings/{reference} | `{reference, status}` |
| POST | /providers/{code}/bookings/{reference}/cancel | `{reference, status}` (409 for a rejected booking) |

The request body has `customer_name`, `customer_email`, `start_date`, `end_date`, `persons` and an optional `customer_phone`, plus any extra fields a provider asks the tourist for (up to 10 top-level keys named in lowercase letters, digits and underscores, with a short text, a number or a true/false value): they are kept with the booking and shown on the provider's page. Statuses are `pending`, `confirmed`, `rejected` and `cancelled`; requests are confirmed or rejected by the provider's staff on its page at `/p/{code}` after logging in (`/` lists the providers and shows no bookings). Failed logins are limited to 5 per minute per provider and IP address; change the password in the seeder, and run it again, before any public deployment.
