# Sofra Testing Summary (SRS §8)

All tests are executed via `composer test` / `php artisan test` (PHPUnit 11) and verified with `./vendor/bin/pint --test`. **63 tests / 281 assertions passing.**

| Feature ID | Scenarios Tested (Normal / Invalid / Boundary) | Test File | Result |
|---|---|---|---|
| Auth / NFR-8 | Donor registration disclaimer (missing vs accepted), 403 on all role boundaries, suspended user lockout | `tests/Feature/AuthAndRbacTest.php` + `tests/Feature/Auth/*` | PASS |
| F-01 | Cooked food exactly 12h (pass) vs 12h 1m (reject), household disclaimer missing (reject) | `tests/Feature/ListingLifecycleAndSafetyTest.php` | PASS |
| F-02 | `ExpireListingsJob` releases claims & notifies; `ArchiveOldListingsJob` (>30d) writes `ArchiveLog` | `tests/Feature/ListingLifecycleAndSafetyTest.php` | PASS |
| F-03 | `GenerateRecurringListingsJob` creates prompt & auto-publishes after 30 min | `tests/Feature/ListingLifecycleAndSafetyTest.php` | PASS |
| F-04 | Composite score 40/30/15/15 unit math, ranked search endpoint, pagination | `tests/Unit/CoreServicesUnitTest.php`, `tests/Feature/DiscoveryMapAndDietaryTest.php` | PASS |
| F-05 / NFR-10 | ~200m offset math; proves household exact lat/lng/address NEVER appear in GeoJSON or search JSON | `tests/Unit/CoreServicesUnitTest.php`, `tests/Feature/DiscoveryMapAndDietaryTest.php` | PASS |
| F-06 | Max 3 watch zones (3 pass, 4th rejected), `BatchProximityAlertsJob` batches multiple listings | `tests/Feature/DiscoveryMapAndDietaryTest.php` | PASS |
| F-07 | 3 active claims (pass) vs 4th (rejected), timeout releases stock, 3 no-shows/30d => 7d restriction | `tests/Feature/ClaimHandoffVolunteerNgoTest.php` | PASS |
| F-08 | 4 wrong attempts (unlocked) vs 5th wrong attempt (locked + admin notified), 48h unverified timeout | `tests/Feature/ClaimHandoffVolunteerNgoTest.php` | PASS |
| F-09 | 3 lost disputes in 90 days => auto-suspension + audit log | `tests/Feature/DisputeDashboardsAndAdminTest.php` | PASS |
| F-10 / F-11 / F-12 | 14 min listing age (withheld + AbuseFlag) vs 15 min (awarded + First Donation badge), anonymous alias on leaderboard | `tests/Feature/GamificationReputationAndCommsTest.php` | PASS |
| F-13 | Volunteer max 2 active (3rd rejected), Code A + Code B handoff + points, 1h pickup timeout release | `tests/Feature/ClaimHandoffVolunteerNgoTest.php` | PASS |
| F-14 | Nearest-neighbour ordering unit test, NGO route creation & partial stop verification | `tests/Unit/CoreServicesUnitTest.php`, `tests/Feature/ClaimHandoffVolunteerNgoTest.php` | PASS |
| F-15 | Exponential decay unit test, score <2.5 admin flag, duplicate rating rejected | `tests/Unit/CoreServicesUnitTest.php`, `tests/Feature/GamificationReputationAndCommsTest.php` | PASS |
| F-16 | 2 confirmed incidents in 90 days => donor auto-suspended & active listings cancelled | `tests/Feature/ListingLifecycleAndSafetyTest.php` | PASS |
| F-17 | Blacklisted keyword + household qty >50 auto-flag & hide listing, admin remove+strike | `tests/Feature/ListingLifecycleAndSafetyTest.php` | PASS |
| F-18 | Quiet hours queues digest (0 emails sent) until 07:00 `SendDigestJob` flush | `tests/Feature/GamificationReputationAndCommsTest.php` | PASS |
| F-19 | Redacts phone/email/URL to `[Contact info hidden]`, read-only after handoff | `tests/Unit/CoreServicesUnitTest.php`, `tests/Feature/GamificationReputationAndCommsTest.php` | PASS |
| F-20 | 2.5× CO₂e conversion unit test, donor impact dashboard render + 1h `DashboardCache` | `tests/Unit/CoreServicesUnitTest.php`, `tests/Feature/DisputeDashboardsAndAdminTest.php` | PASS |
| F-21 | Admin analytics dashboard & Maatwebsite CSV export response | `tests/Feature/DisputeDashboardsAndAdminTest.php` | PASS |
| F-22 | Auto-exclusion of FDA allergen in search + override toggle with `allergen_warnings` | `tests/Feature/DiscoveryMapAndDietaryTest.php` | PASS |
| F-23 | Live DB config update (`SystemSetting`), user suspension + `AuditLog`, NGO org verification, user conduct reports, bulk moderation | `tests/Feature/DisputeDashboardsAndAdminTest.php`, `tests/Feature/ArchitectureCompletenessAndPerformanceTest.php` | PASS |
| NFR-2 / Smoke | Search ≤ 2s with 10,000 seeded listings; full HTTP 200 smoke test across all 5 role dashboards & every Blade view | `tests/Feature/ArchitectureCompletenessAndPerformanceTest.php` | PASS |
