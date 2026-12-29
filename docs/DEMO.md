# Sofra Demo Credentials & End-to-End Viva Walkthrough

Run `php artisan migrate:fresh --seed` to populate Dhaka demo data. All demo accounts share the password **`password`**.

## Demo Accounts

| Role | Email | Password | Notes |
|---|---|---|---|
| Admin | `admin@sofra.test` | `password` | Full Admin Console, Moderation Queue, Analytics & CSV |
| Restaurant Donor | `restaurant@sofra.test` | `password` | Kacchi Bhai Kitchen (exact pin, NGO opted-in) |
| Household Donor | `household@sofra.test` | `password` | Nadia Rahman (~200m offset privacy pin) |
| Recipient | `recipient@sofra.test` | `password` | Tanvir Ahmed (has active claim, chat thread, watch zone) |
| Volunteer | `volunteer@sofra.test` | `password` | Rafiqul Islam (can accept pending delivery request) |
| NGO Representative | `ngo@sofra.test` | `password` | Dhaka Hope Food Bank (can create & verify bulk routes) |

## End-to-End Demo Script

1. **Donor Posts Food (F-01):** Log in as `household@sofra.test`, visit `/listings/create`, drop a pin in Dhaka, accept the cooked-food disclaimer, and publish.
2. **Privacy Map & Ranked Search (F-04, F-05, F-22):** Visit `/map` and `/search`. Notice the household pin is offset ~200m and its exact address is hidden.
3. **Claim, Chat & Handoff (F-07, F-08, F-19):** Log in as `recipient@sofra.test`, claim the listing, send a message containing a phone number (auto-redacted to `[Contact info hidden]`), then log in as the donor to enter the 6-digit pickup code.
4. **Gamification & Rating (F-10, F-11, F-12, F-15):** View `/points`, `/badges`, `/leaderboard`, and submit a 5-star rating on the fulfilled claim.
5. **Volunteer Two-Code Delivery (F-13):** Log in as `volunteer@sofra.test`, visit `/volunteer/deliveries`, accept the pending delivery, verify Code A (donor) and Code B (volunteer).
6. **NGO Bulk Route (F-14):** Log in as `ngo@sofra.test`, visit `/ngo/collections`, create a route with opted-in donors (sorted by nearest-neighbour), and check in stops.
7. **Admin Console & Analytics (F-09, F-16, F-17, F-21, F-23):** Log in as `admin@sofra.test`, review the seeded moderation flag & open dispute in `/admin/console`, update a live ranking weight, inspect the Audit Log, and export CSV from `/admin/analytics`.
8. **Donor Impact Dashboard (F-20):** Log in as `restaurant@sofra.test` and visit `/dashboard/impact` to view kg saved, 2.5× CO₂e saved, monthly Chart.js bar chart, and 90-day calendar heatmap.
