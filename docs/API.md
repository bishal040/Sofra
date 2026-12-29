# Sofra JSON / AJAX Endpoints

| Method | Endpoint | Auth | Purpose |
|---|---|---|---|
| `GET` | `/api/map/listings` | Public | F-05 GeoJSON `FeatureCollection` of active listings. Household pins ALWAYS use `approximate_lat`/`approximate_lng` (NFR-10). Supports `category_id` and `delivery_welcome`. |
| `GET` | `/search` (`Accept: application/json`) | Public / Auth | F-04 / F-22 Composite-ranked paginated listings (20/page) with `distance_km`, `composite_score`, and `allergen_warnings`. |
| `GET` | `/api/notifications/poll` | Auth | F-18 Unread notification count and 5 latest items (polled every 15s by nav bar). |
| `GET` | `/api/threads/{thread}/messages?after_id=0` | Participant / Admin | F-19 Polling endpoint (5s interval via Alpine.js) returning new messages and `read_only` status. |
| `POST` | `/threads/{thread}/messages` | Participant (60/min throttle) | F-19 Send text-only message (≤1000 chars); phone numbers, emails, and URLs are redacted to `[Contact info hidden]`. |
| `GET` | `/admin/analytics/export?start_date=&end_date=` | Admin | F-21 Downloads platform analytics CSV generated via Maatwebsite/Laravel-Excel. |
