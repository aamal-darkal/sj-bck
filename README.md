# Smart Journey

A web platform for planning trips inside Syria: tourism, medical and educational trips. Tourists build their trip plans, explore public places and provider services on an interactive map, and send booking requests to service providers. Providers manage their services and booking integration, and tourism offices publish group trips.

Graduation project, Al-Sham Private University, Faculty of Informatics Engineering, 2026/2027.

## Project structure

| Folder | Description | Stack |
| --- | --- | --- |
| backend/ | REST API, database, booking integration | PHP, Laravel, MySQL |
| frontend/ | Responsive web app, Arabic RTL | React, TypeScript, Vite |
| virtual-booking/ | Virtual Booking Provider: a stand-in for the providers' own booking systems, used in development and the demo | PHP, Laravel, SQLite |

## Getting started

### Backend

Requirements: PHP 8.3+ with the curl extension (booking calls are refused without it, since curl is what pins each call to the checked address), Composer, MySQL.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# create the database, then set DB_DATABASE, DB_USERNAME, DB_PASSWORD and FRONTEND_URL in .env
php artisan migrate --seed
php artisan serve
# in a second terminal: queued emails and booking requests
php artisan queue:work
# in a third terminal: booking status checks (every minute)
php artisan schedule:work
```

The API runs at http://localhost:8000/api. Run the tests with `php artisan test`.

`php artisan migrate` also flags the tourism office category for group trips and adds an index on the bookings table (status and creation time) for the admin dashboard and booking follow-up, so an existing database needs no extra step. A database created before complaints about providers, before bookings were linked to their plan or before providers could define their own booking fields also needs only `php artisan migrate`; bookings of plan items are linked to their plan by the migration, and older bookings of a plan's chosen entity stay unlinked.

The seeders are split in two:

| Seeder | What it creates | Where it runs |
| --- | --- | --- |
| `ReferenceSeeder` | What the platform needs to work: governorates, categories, interests, transport modes, complaint reasons, service templates, public places with their photos, and the main admin | Everywhere |
| `DemoSeeder` | Demo providers (the approved ones with an illustrative photo, some also with an album), services, tourists, trip plans, group trips with their photos, bookings, ratings, complaints and the notifications they lead to | Local and testing only; it refuses to run in production |

`php artisan db:seed` runs both in `local` and `testing`, and only the reference data in any other environment. In local development the demo accounts and the main admin use the password `password`.

The main admin's address is `ADMIN_EMAIL` (default `admin@smartjourney.test`). It is used when the account is first created: an existing main admin is kept, so there is never a second one.

In production, set `ADMIN_EMAIL` to a real address and `ADMIN_PASSWORD` in `.env` before seeding (`php artisan db:seed --force`): the main admin is not created without it. Seeding again never changes the password of an existing admin.

A database seeded before demo services had locations can add them with `php artisan db:seed --class=ServiceSeeder`, so their distances and routes can be calculated. In the same way, `php artisan db:seed --class=NotificationSeeder` adds the demo notifications to an older database; it does nothing when the demo accounts already have notifications, and it sends no email. `php artisan db:seed --class=PlanSeeder` adds the sample trip plans of `tourist@smartjourney.test` when that account has none, and `php artisan db:seed --class=GroupTripImageSeeder` adds photos to the demo group trips that have none, and `php artisan db:seed --class=ProviderImageSeeder` does the same for the approved demo providers, and fills the albums of those that have one and no album images yet (run `php artisan migrate` first).

In development, emails (verification and password reset links) are written to `storage/logs/laravel.log`. They are sent in Arabic, right to left; set `APP_NAME` in `.env` to the platform name shown in their salutation and footer. Their texts live in `lang/ar.json`.

### Virtual Booking Provider

Requirements: PHP 8.3+, Composer. It hosts eight independent providers (hotels, a hospital, clinics, an institute, car rental and a tourism office), each with its own API under `/providers/{code}` (its own token) and its own page at `/p/{code}` (a login for its staff); the seeded provider integrations point to it.

```bash
cd virtual-booking
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001
```

An installation made before providers could define their own booking fields needs `php artisan migrate` in `virtual-booking` as well, or booking requests that carry such fields fail. An installation made before the provider pages existed needs `php artisan migrate` and then `php artisan db:seed --class=ProviderSeeder`; until then every provider answers "Unknown provider". Running the provider seeder again resets all tokens and the password to their base values.

- The backend reaches it at `VIRTUAL_BOOKING_URL` (default http://127.0.0.1:8001). Set it before seeding, since the seeded integrations store this address.
- Open http://127.0.0.1:8001 and choose a provider, or go straight to `/p/{code}` (for example `/p/beit-alward`). Each provider page has its name, logo and color, and a login: after logging in, a provider sees only its own booking requests and confirms or rejects the pending ones, as it would in its own system. Another provider's booking is never shown or reachable.
- All providers log in with one password, `password`. It is fixed in `virtual-booking/database/seeders/ProviderSeeder.php`: change it there, and run the provider seeder again, before any public deployment. Failed logins are limited to 5 per minute per provider and IP address.
- API tokens are stored as hashes and are never shown. Each is `vbp-demo-{code}`, the value the backend's seeded integrations use.
- `VBP_DELAY_MS` delays every answer and `VBP_FAILURE_RATE` (0–100) answers that share of requests with 503, to show slow or failing providers.
- Run its tests with `php artisan test`.

### Frontend

Requirements: Node.js 22+. Start the backend first; the dev server forwards `/api` to http://localhost:8000.

```bash
cd frontend
npm install
cp .env.example .env.local
# VITE_THEME=a or b picks the visual theme
npm run dev
```

The app runs at http://localhost:5173 (set the backend's `FRONTEND_URL` to this address so email links open the app).

| Command | Purpose |
| --- | --- |
| `npm test` | Run the tests |
| `npm run build` | Type-check and build for production into `dist/` |
| `npm run lint` | Lint the code |

The code is organised by feature in `src/features/` (each with its `api/`, `hooks/`, `components/` and `pages/`), with shared code in `src/shared/` and routing in `src/app/`. All colors, fonts, sizes, radii and spacing are CSS variables in `src/shared/theme/tokens.css`, with one block per theme.

The look follows the final design: theme `a` is the main design (blue accents, pill buttons and fields, rounded cards) and theme `b` keeps the same layout with a green accent and sharper corners. The Tajawal and El Messiri fonts are bundled with the app through `@fontsource` (no external font service). Tourists get a one-row top header that stays in view, with the email and sign-out in a menu under the account name; provider and admin accounts get a sidebar from 768px wide, which stays in place while the page scrolls, with the name of the account and the notification bell in the opposite corner. On phones the menu opens from a button. Pages use the shared `Page` (with an optional `subtitle`), `Card`, `Button` and `LinkButton` components, so a restyle is made in `src/shared/` and the theme file.

## Features

### Web app pages

| Who | Pages |
| --- | --- |
| Everyone | Login, tourist sign-up, provider sign-up, forgot and reset password, the result of the email verification link (verified, already verified, or invalid or expired) |
| Unverified accounts | "Verify your email": the address the link was sent to, resend the link (with the rate-limit message when asked too often), "I verified, continue" (tells the user if the email is still unverified), correct a mistyped email, and logout |
| Everyone | Group trips: the list of trips of tourism offices (open, full and closed ones, filtered by status, with search) and a trip page with its photos, program, dates, price per person and free seats; the list can also be filtered by date range |
| Everyone | Places and service providers on one page, with boxes for the trip types (tourism at first, medical and educational when added) and for places and services: each provider card opens the provider's page with its services; search and filter by interest, service category and its sub-categories, governorate, indoor/outdoor and free entry; a place page with visiting hours and photo credits; a service page with the details the provider filled in and the provider's public contacts, working hours and images; both show the average rating and visitors' ratings by first name |
| Everyone | Map: an OpenStreetMap map of public places and service providers in the visible area (up to 300 points, zoom in to see more), with filters by kind, search and interest, a "near me" option with a distance from 5 to 50 km, governorate, indoor/outdoor and free entry for places, category, sub-category and bookable for services (choosing a category shows providers only), a list of the points in view, a details card with a link, and a "my location" button that works inside Syria; the map zooms with its buttons, a two-finger pinch or Ctrl and the mouse wheel, so scrolling the page never zooms it |
| Tourist (map) | From the details card: add the place, or one of the provider's services, to one of the tourist's plans with a day and times, and draw the route to it, starting from a plan's start point, else the plan's first item that has a location, or the tourist's own location (inside Syria). A plan's start point is chosen by tapping the map |
| Provider and admin (locations) | Business, service and place locations are chosen with a map picker (tap the map, or use "my location"); the admin can also search a place name. A service location is required only for templates that need one |
| Tourist | Home page with quick links and, until the tourist has saved any answer, a prompt to answer the interest questions; "my profile": a primary phone number and yes/no answers to the interest questions (a question can be left unanswered); "my plans": create a trip plan (the interest questions can be answered or changed in the same form) and fill its days with places, services, stays and free time, with the estimated cost range, road distances and warnings; in medical and educational plans, choose the anchor service (and, for a medical trip, the day the treatment starts, with the activity allowed on each treatment day), see its appointments or study periods in each day, and add your own appointments; book linked services from a plan (dates and people pre-filled, plus any extra fields the provider asks for) or straight from a service page (you enter the dates and people; the booking stands on its own, outside any plan) and follow them in "my bookings", with their status history and cancellation; register for group trips with a number of persons (1 to 10), see the total, change it or cancel until the day before the trip, and follow them in "my group trips"; rate places and services (stars and an optional comment, editable and deletable, with a notice when the admin hid the comment); file a complaint about a service or its provider from a service page, or about a tourism office from its trip page, and follow the admin's reply in "my complaints" |
| Provider | Review status page (under review, rejected with the admin's note, or approved); "my profile" with business details, location, sub-categories, interests, contacts, working hours and images (editable while pending or approved, read-only once rejected); once approved, a dashboard with the counts of the bookings of their services (total, confirmed and upcoming, last 30 days and per status, each linking to the filtered bookings list) and the service templates they can use, and "my services": create a service from a template (the form follows the template's fields), edit it, hide or show it, delete it while unused, and manage its schedule periods; "bookings": the bookings of their services with status filter, tourist details and history (read-only, since they accept or reject them in their own system); "booking integration": the booking system settings with a write-only token (optional; a pencil opens an empty field to replace it, a separate button removes it after confirmation, and a warning shows while none is saved), a connection test and removal, plus booking settings in each service's editor (create path and method, the fixed fields to send and the extra fields the tourist is asked for, each with a type, an optional required mark and, for a list, its options) and a "bookable" badge on the services list; for tourism offices, "group trips": publish, edit, close or reopen registration, cancel (with a reason) or delete a trip, see its registrants with their phone and email, and book services of other providers for the trip (one form and one list, with cancellation, asking for the booking fields of the chosen service); "ratings": the average, count and stars distribution of each service and tourists' ratings, filterable by service |
| Admin | A dashboard as the landing page after login: every number opens its table already filtered (accounts, provider requests, all bookings, tourists' plans, services, places, group trips, complaints and rating comments); current totals of accounts, provider requests, services, places, plans, open complaints, hidden rating comments and group trips, and a line chart of the bookings of the last 7, 30 or 90 days (the range changes only the recent booking figures, and the page says so); "booking follow-up": late, rejected and failed bookings with their age and last error, filterable by reason and provider (read-only), and a notification (in-app and email) to every active admin when a booking fails for good; users (search, filter, block and unblock; the main admin also promotes tourists to admin and removes admins, each after a confirmation), provider review (approve, or reject with a note), both showing whether each account's email is verified, catalog (categories with trip types, sub-categories and a mark for categories that publish group trips, interests, transport modes, complaint reasons, service templates with an editor for their fields and field order, and public places with visiting hours and credited images); rating comments with hide and restore; complaints about services or providers (each marked with its type), filterable by status and provider, with a link to the provider's account and resolve or reject with a note shown to the tourist |
| Signed-in users | Notifications, with a bell that shows the unread count on every page |

Pages are protected by role: guests are sent to the login page, signed-in users whose email is not verified are sent to "verify your email" (public pages show them a banner linking to it, without the account menu, notifications, own rating or complaint form), and providers whose account is not yet approved only reach their review status page.

### Authentication

The API uses bearer tokens (Laravel Sanctum). Send `Authorization: Bearer <token>` on protected requests.

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | /api/auth/register | Register a tourist account |
| POST | /api/auth/register/provider | Register a provider account (pending admin review) |
| POST | /api/auth/login | Log in and receive a token |
| POST | /api/auth/logout | Revoke the current token |
| GET | /api/auth/me | Current user, with provider profile and review status |
| POST | /api/auth/email/verification-notification | Resend the email verification link |
| PUT | /api/auth/email | Correct the email of an account that is not verified yet; a new link goes to the new address |
| GET | /api/auth/email/verify/{id}/{hash} | Signed link from the email; redirects to the web app's `/email-verified?status=success\|already\|invalid` |
| POST | /api/auth/forgot-password | Send a password reset link |
| POST | /api/auth/reset-password | Set a new password with the emailed token |

- Roles: tourist, provider, admin. Blocked accounts cannot log in or use existing tokens.
- Login is limited to 5 attempts a minute per email and IP address, and 30 a minute per IP address.
- Email verification: an account can log in before verifying its email, but every protected endpoint answers 403 with `reason: email_unverified` until it is verified. Only the current user, logout, resend and the email correction stay open. The verification link works without being logged in, and an expired, altered or foreign link redirects with `status=invalid`.
- Sending a verification link (resend or email correction) is limited to one a minute and six an hour per account (429 with `reason: verification_throttled`). Only links actually sent count: a rejected correction (invalid, taken or unchanged email) or a failed send counts nothing, and two requests at the same moment cannot both send. Correction attempts themselves are limited to 10 a minute and 30 an hour (`reason: too_many_attempts`).
- Registration (tourist and provider together) is limited to 5 a minute and 30 an hour per IP, with an Arabic 429 message (`reason: too_many_attempts`).
- Changing an account's email always clears its verification and drops pending password reset links of the old address. A verified email cannot be changed.
- Providers can log in while their account is under review, but provider features stay locked until an admin approves the account. Verification and review are separate: an unverified provider is first asked to verify the email, whatever the review status.
- The seeded demo accounts, including the main admin, are verified; re-running the seeders verifies an existing main admin.

### Administration

Admin-only endpoints under `/api/admin`:

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/admin/users | List users; filter by `role`, `status`, `search` (name or email) |
| GET | /api/admin/users/{user} | User details with provider profile |
| PATCH | /api/admin/users/{user}/status | Block or unblock a user (`status`: active, blocked) |
| PATCH | /api/admin/users/{user}/role | Main admin only: promote a tourist (`role`: admin) or return an admin to tourist (`role`: tourist) |
| GET | /api/admin/bookings | Every booking, newest first; filter by `status` and `days` (created in the last N days) |
| GET | /api/admin/plans | Tourists' plans without their title or contents; filter by `trip_type` |
| GET | /api/admin/services | Services of all providers; filter by `is_visible` |
| GET | /api/admin/group-trips | Trips of all offices, cancelled ones included; filter by `status` (open, full, closed, cancelled) |
| GET | /api/admin/statistics | Dashboard numbers; optional `days` (7, 30 or 90, default 30), which also sets the days counted one by one in `bookings.recent.by_day` |
| GET | /api/admin/bookings/attention | Late, rejected and failed bookings, oldest first; filter by `kind` (late, rejected, failed) and `provider_id`; answers `counts` for each kind |
| GET | /api/admin/providers | List providers by `account_status` (pending by default) |
| PATCH | /api/admin/providers/{provider}/review | Approve or reject a pending provider (`review_note` required on rejection) |

- Blocking a user signs them out of every device. Admin accounts cannot be blocked.
- The main admin is the seeded admin account (`users.is_main_admin`); no endpoint sets or changes that flag, and nobody can change the main admin's role or block it.
- Only the main admin promotes or removes admins; other admins get 403 and keep every other admin permission. Promotion takes a verified, active tourist without an active booking (sending, pending, confirmed or cancel requested, ending today or later). Removal returns any other admin to tourist without blocking or deleting it. Each refusal answers 422 with its reason.
- Both actions keep the account's data and sign it out everywhere, so it logs in again with the new role.
- Statistics are current totals (users by role and blocked, providers by account status, visible and hidden services, open complaints, hidden rating comments, group trips by shown status and registered persons) plus the bookings per status, all time and created in the last `days` days; only the recent booking figures depend on `days`. Counts are grouped queries with no per-day series, and every status is present in a fixed order.
- A booking is late when it has been `sending` or `pending` for more than 24 hours since it was created; `rejected` and `failed` bookings are always listed, however old. The follow-up is read-only: providers decide in their own systems. Each item shows the reason (`kind`), the age in hours, the provider, the tourist and the last delivery error.
- An admin cannot hide or restore the comment of their own rating, or resolve or reject their own complaint (403); another admin handles them.

### Catalog

Public endpoints (no login needed). Public reads (catalog, places, services, ratings and group trips) share a limit of 120 requests a minute per IP address; map points have their own limit of 600.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/categories | Categories with their trip types and sub-categories |
| GET | /api/interests | Active interests with their questions |
| GET | /api/transport-modes | Transport modes with the estimated price per km |
| GET | /api/governorates | Governorates with coordinates |
| GET | /api/complaint-reasons | Reasons available in the complaint form |

Admin endpoints under `/api/admin`:

| Method | Endpoint | Description |
| --- | --- | --- |
| POST, PUT, DELETE | /api/admin/categories | Manage categories, the trip types they serve and `offers_group_trips` (providers of such a category, tourism offices, may publish group trips) |
| POST | /api/admin/categories/{category}/sub-categories | Add a sub-category |
| PUT, DELETE | /api/admin/sub-categories/{id} | Rename or delete a sub-category |
| GET, POST, PUT | /api/admin/interests | List all interests (including inactive), create and edit them |
| POST, PUT, DELETE | /api/admin/transport-modes | Manage transport modes and their price per km |
| POST, PUT, DELETE | /api/admin/complaint-reasons | Manage complaint reasons |

- A category marks which trip types it serves (tourism, medical, educational); in medical and educational trips it can be the anchor chosen first when planning.
- `offers_group_trips` is on for the tourism office category (set by the migration and the seeder). Turning it off is refused with 409 while any provider of that category has a group trip.
- Records still in use cannot be deleted: categories and sub-categories used by providers or service templates, transport modes used by plans, and complaint reasons used by complaints.
- Interests are deactivated instead of deleted, so saved answers are kept.

### Tourist profile

Tourist accounts only (verified email), always about the signed-in tourist; there is no id in the URL.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/profile/interests | The active interests with the tourist's `answer`: `true`, `false`, or `null` when unanswered |
| PUT | /api/profile/interests | Replace the answers: `answers: [{interest_id, answer}]` |
| GET | /api/profile/phone | The primary phone contact, or `data: null` |
| PUT | /api/profile/phone | Save the primary phone as `value`; an empty value removes it |

- Unanswered interests have no stored row. `PUT` replaces the whole set, so an interest left out of the list becomes unanswered. Ids must be active, unique interests (422 otherwise).
- A deactivated interest is hidden from the list, but the saved answer is kept and shows again if the interest is reactivated.
- The phone is a single contact of type `phone` marked primary and not public; other contacts are never touched. The format is an optional `+` then 7 to 20 digits, spaces or hyphens. The primary phone is sent to booking providers with a booking request and shown to the office of a group trip the tourist registered for.

Example:

```
PUT /api/profile/interests
{ "answers": [ { "interest_id": 1, "answer": true }, { "interest_id": 3, "answer": false } ] }
```

### Trip plans

Endpoints for tourists; each tourist reaches only their own plans.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET, POST, PUT, DELETE | /api/plans | Manage plans: title, trip type, start date, duration (1–30 days), travellers (1–50), budget, transport mode, start point |
| GET | /api/plans/{plan} | The plan with its items and a cost summary (`cost`) |
| POST | /api/plans/{plan}/items | Add an item: `place`, `service`, `stay` (accommodation from `day_no` to `end_day_no`) or `free_time` |
| PUT, DELETE | /api/plan-items/{item} | Edit (move to another day or time) or remove an item |
| GET | /api/plans/{plan}/anchor-services | Services that can anchor a medical or educational plan (`search` by name or provider) |
| PUT, DELETE | /api/plans/{plan}/anchor | Set (`service_id`, plus `treatment_day` in a medical plan) or remove the plan's anchor service |
| POST | /api/plans/{plan}/commitments | Add a manual commitment: title, kind (`medical_appointment`, `study_period`, `other`), `day_no`, start and end time |
| PUT, DELETE | /api/plan-commitments/{commitment} | Edit or remove a manual commitment |

- Only active places and visible services of approved providers can be added. Timed items and commitments on the same day cannot overlap, and a plan cannot be shortened while items use the removed days.
- The estimated cost covers entry prices per traveller, services by pricing unit, stays per night, and transport along each day's route (from the previous night's accommodation or the trip start, through the stops in time order and back) at the transport mode's price per km. The range applies ±10% to transport.
- The cost is calculated and stored whenever the plan, its items or its commitments change. Reading a plan returns the stored cost, and recalculates it only when a place, service or transport mode in it changed since, or when approximate distances are due for a new road lookup.
- Warnings explain unknown prices, a missing transport mode, approximate distances, exceeding the budget, visits outside opening hours, and items that clash with commitments.

#### Medical and educational trips

- The tourist picks an anchor service (for example a hospital or a school) from the categories marked as anchors for the trip type.
- In an educational trip, all the anchor's commitment periods that fall inside the trip are copied into the plan as study periods: weekly periods on each matching weekday, dated periods on each day of their range.
- In a medical trip, the tourist chooses the day the treatment starts, and the anchor's first appointment on that day is added; a day without appointments is refused with the days that have some.
- The treatment is one continuous period from that day, described by the provider in phases (days and the highest activity level allowed, or no activity at all), in its worst case. The plan warns about places and services above the level allowed on their day, stays that include complete-rest days, and a treatment longer than the trip. Warnings never block anything; places and services without an activity level are not checked, except on complete-rest days.
- These commitments are rebuilt when the anchor or the plan dates change, and can only be changed through the anchor. Changing the trip type removes an anchor that no longer fits.
- Tourists can add their own commitments; the plan dates cannot move away from them.
- If the anchor's commitments clash with items already in the plan, the items are kept and a warning names them.
- Each commitment is a stop at the anchor's location on the day's route; consecutive stops at the same place add no distance. The anchor is priced by its unit: per session for each commitment, per day for each commitment day, per person for each traveller, otherwise once. A medical trip has one appointment, so a price per session covers the first session only, with a notice; a price per day or night covers the treatment days within the trip.

#### Road distances (OSRM)

Road distances come from an [OSRM](https://project-osrm.org) server set by `OSRM_URL` in `backend/.env`. Results are cached in the `distance_cache` table (places and services) and the application cache (other points). If the server cannot be reached, the distance is estimated from the straight line (× 1.3, 50 km/h), marked as approximate, and asked from the server again after a minute.

The default, `https://router.project-osrm.org`, is the public demo server: fine for development and demos, but rate-limited and without guarantees. For production, run your own server with a Syria map extract (requires Docker, about 1 GB of disk):

```bash
mkdir osrm && cd osrm
curl -LO https://download.geofabrik.de/asia/syria-latest.osm.pbf
docker run -t -v "${PWD}:/data" ghcr.io/project-osrm/osrm-backend osrm-extract -p /opt/car.lua /data/syria-latest.osm.pbf
docker run -t -v "${PWD}:/data" ghcr.io/project-osrm/osrm-backend osrm-partition /data/syria-latest.osrm
docker run -t -v "${PWD}:/data" ghcr.io/project-osrm/osrm-backend osrm-customize /data/syria-latest.osrm
docker run -d -p 5000:5000 -v "${PWD}:/data" ghcr.io/project-osrm/osrm-backend osrm-routed --algorithm mld /data/syria-latest.osrm
```

Then set `OSRM_URL=http://localhost:5000`. Re-run the first three commands after downloading a newer extract to update the roads.

### Public services

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/providers | Approved providers with at least one visible service, best rated first, with the number of services and their joint rating; filters `category_id`, `sub_category_id`, `trip_types[]` (tourism, medical, educational), `governorate_id` (the provider's or a service's), `interest_id` and `search` (the provider's or a service's name) |
| GET | /api/providers/{provider} | A provider with its public details and visible services |
| GET | /api/services | Visible services of approved providers; filters `category_id`, `sub_category_id`, `search`, and `near=lat,lng` with `radius_km` |
| GET | /api/services/{service} | A service with its template values (`details` lists the filled ones with their labels) and the provider's public details: business name, main image, public contacts, working hours and images |

Services and places include `avg_rating` and `ratings_count`; `avg_rating` is `null` until the first rating.

### Public places

Public endpoints (no login), active places only:

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/places | Paginated list; filters `governorate_id`, `interest_id`, `search`, `outdoor`, `free`, and `near=lat,lng` with `radius_km` (default 25), sorted by distance with `distance_km` |
| GET | /api/places/{place} | Details with working hours, interests and images with their credits |

Admin endpoints under `/api/admin`:

| Method | Endpoint | Description |
| --- | --- | --- |
| GET, POST, PUT, DELETE | /api/admin/places | Manage places, each with a required `activity_level` (`calm`, `normal`, `active`) (filter by `governorate_id`, `is_active`, `search`) |
| POST | /api/admin/places/{place}/images | Upload an image (`image`, `author`, `license`, optional `license_url`, `source_url`) |
| PUT, DELETE | /api/admin/place-images/{image} | Edit an image's credits or delete it |
| PUT | /api/admin/places/{place}/images/order | Reorder images (`image_ids`) |
| PUT | /api/admin/places/{place}/main-image | Pick the main image from the gallery (`image_id`) |

- Coordinates must be inside Syria (latitude 32–37.5, longitude 35.5–42.5); the same rule applies to provider and service locations.
- Weekly hours follow the same rules as provider hours and are not needed for always-open places.
- A place with ratings or in tourists' plans cannot be deleted, only deactivated.
- Every image keeps its author and license; the first image becomes the main image, and deleting the main image promotes the next one.

### Map

Interactive map built with [Leaflet](https://leafletjs.com) and OpenStreetMap tiles.

| Method | Endpoint | Who | Description |
| --- | --- | --- | --- |
| GET | /api/map/points | Everyone | Located active places and approved providers with a visible service (one point each, at the provider's location), as a light list (`id`, `type`, `name`, `latitude`, `longitude`, rating, `tags`). Params: `type` (`places`, `services` or `both`), `bounds=south,west,north,east`, `search`, `interest_id`, `governorate_id`, and the place filters (`outdoor`, `free`) or the service filters (`category_id`, `sub_category_id`, `bookable`) |
| GET | /api/route | Verified tourists | `from=lat,lng&to=lat,lng`, both inside Syria. Returns the road route as a GeoJSON line with `distance_km`, `duration_minutes` and `approximate`; 30 requests a minute per user |
| GET | /api/geocode | Admins and providers | `q`: a place name searched inside Syria; returns up to 5 results (`display_name`, `latitude`, `longitude`) and a `status` (`ok`, `busy` or `unavailable`); 1 request a second per user |

- The map shows at most 300 points; `meta.truncated` tells the page to ask the user to zoom in. Providers without a location are not shown.
- A filter that belongs to one kind only (for example `outdoor` for places) leaves the other kind out; sending filters of both kinds returns nothing.
- With both `near` and `bounds`, a point must satisfy both, and the closest come first.
- If the road routing server cannot be reached or finds no route, `/api/route` returns a straight line marked `approximate: true`.
- Locations are never typed: forms use a map picker. Coordinates must still be inside Syria (checked by the server).

#### Map services in production

The tiles, the road routing (OSRM, see "Road distances") and the place search use public servers that are meant for development and demos:

- **Tiles**: the page loads tiles from `tile.openstreetmap.org` and shows the required attribution. The [tile usage policy](https://operations.osmfoundation.org/policies/tiles/) does not allow heavy or commercial use; for production use a tile provider or serve your own tiles.
- **Place search**: [Nominatim](https://nominatim.org) at `NOMINATIM_URL` (default `https://nominatim.openstreetmap.org`). Its [usage policy](https://operations.osmfoundation.org/policies/nominatim/) allows about one request per second and requires an identifying `User-Agent`, set with `NOMINATIM_USER_AGENT`. The backend already keeps to one request per second across all users, caches answers for a day, and searches only when the user presses Enter or the search button. For production, host Nominatim yourself or use a geocoding provider and change `NOMINATIM_URL`.
- **Routing**: `OSRM_URL`, see "Road distances (OSRM)".

### Service templates

Admins define a template for each kind of service; providers fill its fields when they create a service.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/admin/service-templates | List templates (filter by `category_id`) with field and service counts |
| GET, POST, PUT, DELETE | /api/admin/service-templates | Show, create, edit and delete templates |
| POST | /api/admin/service-templates/{template}/fields | Add a field |
| PUT, DELETE | /api/admin/template-fields/{field} | Edit or delete a field |
| PUT | /api/admin/service-templates/{template}/field-order | Reorder fields (`field_ids` in the new order) |
| GET | /api/provider/service-templates | Templates an approved provider can use; `requires_treatment` marks those of medical services |

- A field has a key (`snake_case`), a label, a type (text, number, boolean, date, time, select, url), a required flag and, for select fields, a list of options.
- A template belongs to a category and optionally a sub-category. Providers see the templates of their main category that have no sub-category or one of their own sub-categories.
- Once services use a template, its category and sub-category cannot change and it cannot be deleted. Once services fill in a field, its key and type are locked, options in use cannot be removed, and the field cannot be deleted.

### Provider profile

Endpoints under `/api/provider` for the signed-in provider's own profile. Pending and approved providers can edit it; a rejected provider can only view it.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/provider/profile | Full profile: details, category, sub-categories, interests, contacts, working hours, images |
| PUT | /api/provider/profile | Business name, description, governorate, location, sub-categories, interests; the governorate also fills the services that have none, or moves all of them with `apply_governorate_to_services` |
| PUT | /api/provider/contacts | Replace the contact list |
| PUT | /api/provider/working-hours | Replace the weekly opening hours |
| POST, DELETE | /api/provider/main-image | Upload (`image`, multipart) or remove the main image |
| POST | /api/provider/images | Add a gallery image |
| DELETE | /api/provider/images/{image} | Remove a gallery image |
| PUT | /api/provider/images/order | Reorder the gallery (`image_ids` in the new order) |

- The main category cannot change, and a sub-category used by the provider's services cannot be removed.
- Contacts are phone, WhatsApp, Telegram or website, each checked for its format; one primary per type, at most ten; `is_public` marks the contacts shown to tourists on the provider's service pages. The account email, private contacts and booking settings are never shown.
- Working hours use 0 = Saturday … 6 = Friday, with up to two non-overlapping shifts per day; a day without hours is closed.
- Images are JPG, PNG or WebP (checked by content), at most 2 MB and 200–6000 pixels; the gallery holds up to ten. Files are stored in `backend/public/uploads`.

### Provider services

Endpoints for approved providers under `/api/provider`; a provider reaches only their own services.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/provider/services | My services, with whether each is in use |
| GET, POST, PUT, DELETE | /api/provider/services | Show, create, edit and delete a service; a new one takes the provider's `governorate_id` unless another is sent; `activity_level` is optional, and a medical service needs `treatment_phases` (1 to 10, each with `days` and `max_activity`, null for no activity) |
| PATCH | /api/provider/services/{service}/visibility | Hide or show a service (`is_visible`) |
| POST | /api/provider/services/{service}/periods | Add a schedule period |
| PUT, DELETE | /api/provider/periods/{period} | Edit or delete a period |

- A service is created from a template available to the provider; the template cannot change afterwards. Field values are sent as `values: {field_key: value}` and checked against the template's required fields and data types.
- Price is in USD with a pricing unit (per night, per person, per session, per day, fixed). A location is required when the template asks for one. Services can be tagged with active interests.
- A service with bookings, ratings, complaints or a place in tourists' plans cannot be deleted, only hidden.
- Periods are `commitment` (appointments, classes) or `free` (breaks, holidays): weekly (0 = Saturday … 6 = Friday), a date range, or weekly within a range, with a time window. Periods of the same kind on one service may not overlap.

### Booking integration settings

Approved providers link their services to their own booking system.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET, PUT, DELETE | /api/provider/integration | The booking system: base URL, status path and method, optional cancel path and method, and token |
| POST | /api/provider/integration/test | Test the connection with the saved settings |
| GET, PUT, DELETE | /api/provider/services/{service}/booking-config | How a service is booked: create path and method (POST or PUT), request fields, extra response fields and the extra booking fields the tourist is asked for |

- The status and cancel paths contain `{reference}`, replaced by the booking reference. The token is optional and is stored encrypted; it is never returned (`has_token` says whether one is saved). Leaving it empty keeps the saved one; only `remove_token: true` removes it, keeping the rest of the integration (calls are then sent without an `Authorization` header).
- Base URLs pointing to private, loopback, link-local or reserved addresses are refused, except in local development (`BOOKING_ALLOW_PRIVATE_HOSTS`, on by default when `APP_ENV=local`) so the Virtual Booking Provider on 127.0.0.1 can be used. The host is checked again on every call (create, status, cancel and the connection test) and the connection goes to the exact address that was checked, so a DNS change after saving cannot reach the internal network. Redirects from booking systems are never followed.
- Request fields are chosen from `customer_name`, `customer_email`, `customer_phone` (sent only when the tourist has a phone contact), `start_date`, `end_date` and `persons`. Answers always need `reference` and `status` as strings; up to ten extra fields (string, integer or date) can be declared.
- The connection test sends a status request for a made-up reference: "not found" means the system was reached and the token accepted; it also reports an unreachable system, a refused token, a redirect or a server error. Each provider can run ten tests a minute.
- Changing the base URL while bookings are active is saved with a warning; removing the integration is refused while bookings still need it. A service can be booked once both its booking settings and the provider integration exist.

### Bookings

Tourists send booking requests for services linked to a booking system; the provider accepts or rejects them in its own system, and the platform follows the status.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/bookings | The tourist's bookings, newest first |
| POST | /api/bookings | Send a booking request: `service_id`, `start_date`, `end_date`, `persons`, optional `plan_item_id` and `answers` (the provider's own booking fields, by key; answers 202 while it is sent) |
| GET | /api/bookings/{booking} | A booking with its status history |
| POST | /api/bookings/{booking}/cancel | Cancel a booking |
| GET | /api/provider/bookings | Bookings of the provider's services (`status` filter), read-only |
| GET | /api/provider/bookings/summary | Counts for the provider's own services: `total`, `by_status`, `upcoming_confirmed`, `last_30_days` and `by_day` (the bookings created on each of those days) |
| GET | /api/provider/bookings/{booking} | One of them, with the tourist and the history |

- Only visible services whose provider has a booking integration and whose service has booking settings can be booked; public services show this as `bookable`.
- Booking fields: besides the fixed request fields, a provider defines up to 10 extra fields per service that the tourist fills in when booking (`booking_fields`: a `key` in lowercase letters, digits and underscores, a `label`, a `type` of `text`, `number`, `date`, `select` or `boolean`, whether it is `required`, and up to 20 `options` for a `select`). The keys of the fixed request fields, `reference` and `status` are reserved. Public services, plan items and the plan's chosen entity carry their `booking_fields`, so the booking form is drawn from them, for tourists and for tourism offices booking for a group trip. Required fields and types are checked on the server; an answer for a field the service does not define is refused (422).
- Each booking keeps a snapshot of the answers (`answers`: key, label, type and value as they were when it was made), so changing or removing a field later never alters an existing booking, and a retry sends the same values. The answers are sent to the provider's system as extra keys of the request body, named after the field keys, and shown to the tourist and to the provider in the booking's details.
- Statuses: `sending` → `pending` → `confirmed` or `rejected`; `cancel_requested` → `cancelled`; `failed` means the request could not be sent.
- Sending runs in the queue: a first attempt and 3 retries after 30 s, 2 min and 10 min, then `failed`. No connection, timeouts, server errors and malformed answers are retried; other client errors fail at once. Every attempt carries the booking's `Idempotency-Key`, so a request that reached the provider but lost its answer does not create a second booking.
- Status checks and cancellations are retried the same way. Status checks run every 5 minutes during a booking's first hour, then hourly, until a final status. When the checks fail, the booking keeps its status and checking continues. Checking stops once the booking's end date has passed; the booking keeps its status with a note (`polling_stopped`).
- Cancelling: an unconfirmed booking at any time, a confirmed one until 7 days before it starts. A booking still being sent is cancelled at once; otherwise `cancelled` is set only when the provider confirms it, and a cancellation that cannot be sent returns the booking to its previous status.
- A medical or educational plan is built in two steps: first the anchor service (hospital or institute), which is required before anything else can be added to the plan, also from the map; then, optionally, tourist places and other services.
- In medical and educational plans, services can be booked in any order. While no service of the plan is booked, booking one other than the anchor service first shows advice to book the anchor service (through the platform or directly with its provider); the tourist can go on, or hide the advice for that plan in this browser. The plan answers `has_booked_service` for this.
- A plan item with an active booking cannot be edited or removed, and a plan with active bookings cannot be deleted, until the bookings are cancelled.
- `upcoming_confirmed` counts confirmed bookings starting today or later, where today is the UTC date; the booking dates themselves are plain dates.
- Provider tokens are stored encrypted and never returned by the API.
- The request body holds the fields the service's booking settings ask for; the optional `customer_phone` is the tourist's primary phone contact and is left out when they have none.

### Group trips

Tourism offices publish group trips with dates, a price per person (in USD, no payment on the platform) and a capacity. Tourists register with a number of persons; the office books the services of the trip through the same booking flow tourists use.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/group-trips | Trips of approved, active offices (`status` = open, full or closed, `from`, `to`, `search`), soonest first, with `seats_left` |
| GET | /api/group-trips/{trip} | One trip |
| GET | /api/group-trip-registrations | The tourist's active registrations |
| GET, PUT, DELETE | /api/group-trips/{trip}/my-registration | The tourist's registration: read, register or change `persons` (1 to 10), cancel |
| GET, POST | /api/provider/group-trips | The office's trips; publish one (`title`, `program`, `start_date`, `end_date`, `price`, `capacity`) |
| GET, PUT, DELETE | /api/provider/group-trips/{trip} | Read, edit or delete the office's own trip |
| POST | /api/provider/group-trips/{trip}/images | Add a photo (`image`: JPG, PNG or WebP, up to 2 MB, 10 per trip) |
| PUT | /api/provider/group-trips/{trip}/images/order | Reorder the photos (`image_ids`, all of them); the first one is shown on the trip's card |
| DELETE | /api/provider/group-trips/{trip}/images/{image} | Delete a photo and its file |
| PATCH | /api/provider/group-trips/{trip}/status | Close registration or reopen it (`status` = closed or open) |
| POST | /api/provider/group-trips/{trip}/cancel | Cancel a trip with a `reason` |
| GET | /api/provider/group-trips/{trip}/registrations | Registrants: name, email, primary phone, persons and price |
| GET, POST | /api/provider/group-trips/{trip}/bookings | The trip's bookings; book a service for it (`service_id`, `start_date`, `end_date`, `persons`; answers 202) |
| GET | /api/provider/group-trips/{trip}/bookings/{booking} | One of them, with its status history |
| POST | /api/provider/group-trips/{trip}/bookings/{booking}/cancel | Cancel one |

- Only providers whose category has `offers_group_trips` and whose account is approved can publish trips (403 otherwise); an office reaches only its own trips (404 for another's). Public routes never return registrant data.
- The shown status is `open`, `full` (no seats left), `closed` (registration closed by the office, or the trip started) or `cancelled`. Full and closed trips stay in the public list; cancelled and finished ones do not.
- Registration is immediate while seats remain. Seats are counted under a lock on the trip, so two tourists cannot take the last seats together. A closed trip takes no new persons, but a registered tourist can still lower the number or cancel, until the day before the trip starts.
- Price rule: each registration keeps the price per person it was made at. Changing the number of persons keeps that price. Cancelling and registering again reuses the same registration and takes the trip's current price.
- A trip cannot be edited once it started or was cancelled. Its capacity cannot go below the persons already registered, and its dates are fixed once anyone registered or a booking exists. A trip with registrations or bookings cannot be deleted.
- An office cannot cancel a trip while it has active bookings (409); it can only close registration, which notifies nobody. A trip without active bookings can be cancelled with a reason, and its registrants are notified.
- Office bookings use visible, bookable services of other providers, with dates inside the trip, not in the past, for 1 to 500 persons. The booking belongs to the office's account, and its status notifications link to the trip page.
- Known limitation (version 2): the quote of a `per_night` service ignores the number of persons, so booking many people into one room service is priced as one room. The office booking form shows a warning; the pricing is unchanged.

### Ratings

Any tourist can rate an active place or a visible service of an approved provider, no booking needed (many services are booked outside the platform): 1–5 stars and an optional comment of up to 1000 characters, one rating per place or service, which they can edit or delete.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/places/{place}/ratings, /api/services/{service}/ratings | Public ratings, newest first, with the author's first name only |
| GET, PUT, DELETE | /api/places/{place}/my-rating, /api/services/{service}/my-rating | The tourist's own rating: read, create or update (`stars`, `comment`), delete |
| GET | /api/provider/ratings | Ratings of the provider's services (`service_id` filter) |
| GET | /api/provider/ratings/summary | Average, count and stars distribution per service |
| GET | /api/admin/ratings | Rating comments (`hidden` filter) |
| PATCH | /api/admin/ratings/{rating}/hide, /restore | Hide or restore a comment |

- The average and count are recalculated from the ratings on every change, while the place or service row is locked, so concurrent ratings stay consistent.
- A place or service that is no longer available cannot be rated, but its author can still read and delete their rating.
- An admin can hide a comment: it disappears from public and provider pages while the stars still count. Its author still sees it, marked as hidden; until an admin restores it, the author can change the stars but cannot edit the comment (422) or delete the rating (409).

### Complaints

Tourists complain about a service, or about a provider as a whole, to the platform admin; providers do not see complaints.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/complaints | The tourist's complaints with the admin's note |
| POST | /api/complaints | File a complaint: `service_id` or `provider_id`, `reason_id`, `text` (up to 255 characters); 5 an hour |
| GET | /api/admin/complaints | All complaints (`status` and `provider_id` filters) |
| GET | /api/admin/complaints/{complaint} | A complaint with the tourist, the service and the provider's account |
| PATCH | /api/admin/complaints/{complaint} | Resolve or reject an open complaint (`status`, `admin_note` up to 1000 characters, required to reject) |

- With `service_id`, the service must be publicly visible and the provider is taken from it; with only `provider_id`, the provider must be approved and active. Every complaint carries its `type` (`service` or `provider`). Complaints stay listed if the service is hidden later.
- Statuses: `open` → `resolved` or `rejected`, once. A complaint already closed (also by another admin at the same time) answers 409.
- The admin's note is shown to the tourist. Any action against the provider goes through user and provider management.

### Notifications

Notifications are stored in the database and also sent by email.

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | /api/notifications | Your notifications, newest first, with `unread_count` |
| PATCH | /api/notifications/{id}/read | Mark a notification as read |
| POST | /api/notifications/read-all | Mark all notifications as read |

- Admins are notified when a new provider registers; providers are notified when their account is approved or rejected.
- Tourists are notified when a booking changes status or a cancellation cannot be sent; providers are notified of new and cancelled bookings.
- Offices are notified in the app when a tourist registers for or cancels a registration in one of their trips; registered tourists are notified (app and email) when the office cancels a trip. Closing or editing a trip notifies nobody.
- Admins are notified of new complaints; tourists are notified when their complaint is resolved or rejected.
- When an admin goes back to tourist, their admin notifications (new providers, new complaints) are deleted; their own notifications and other admins' copies stay.
