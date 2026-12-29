# Sofra Feature Progress Tracker (SRS §4.1 & §7)

| Feature ID | Feature Name | Status | Tests | Notes |
|---|---|---|---|---|
| F-01 | Listing Creation with Safety Validation | Done | `ListingLifecycleAndSafetyTest` | 12h cooked boundary, household disclaimer, Intervention Image resize, pin picker |
| F-02 | Automated Listing Lifecycle & Expiry | Done | `ListingLifecycleAndSafetyTest` | `ExpireListingsJob` (5m), `ArchiveOldListingsJob` (nightly >30d), admin force-expire |
| F-03 | Recurring Donation Scheduling | Done | `ListingLifecycleAndSafetyTest` | `GenerateRecurringListingsJob`, 30m auto-publish, confirm/adjust/skip/pause |
| F-04 | Search with Composite Ranking Algorithm | Done | `CoreServicesUnitTest`, `DiscoveryMapAndDietaryTest` | 40/30/15/15 DB weights, Haversine, filters, 20/page |
| F-05 | Interactive Map View with Privacy Pins | Done | `DiscoveryMapAndDietaryTest`, `CoreServicesUnitTest` | Leaflet + markercluster + ~200m household offset (NFR-10 proven by test) |
| F-06 | Proximity-Based Alert System | Done | `DiscoveryMapAndDietaryTest` | Max 3 WatchZones (0.5–10km), `BatchProximityAlertsJob` (5m window) |
| F-07 | Claiming Workflow with Anti-Hoarding | Done | `ClaimHandoffVolunteerNgoTest` | Max 3 active claims, partial claims, `lockForUpdate`, 3 no-shows/30d => 7d ban |
| F-08 | Pickup Verification & Handoff | Done | `ClaimHandoffVolunteerNgoTest` | 6-digit code, 5-attempt lock + admin alert, 48h `unverified` timeout |
| F-09 | Claim Dispute Resolution | Done | `DisputeDashboardsAndAdminTest` | 48h window, ≤3 photos, admin rulings, 3 lost in 90d => auto-suspension |
| F-10 | Point Earning Engine | Done | `GamificationReputationAndCommsTest` | DB rules, 15m listing age check, daily caps, withheld + AbuseFlag |
| F-11 | Donor Levels & Achievement Badges | Done | `GamificationReputationAndCommsTest` | Bronze–Diamond DB thresholds, level-up alert, idempotent BadgeAward |
| F-12 | Dynamic Leaderboard | Done | `GamificationReputationAndCommsTest` | Top 50 + own rank, period/category filters, 15m cache, anonymous alias |
| F-13 | Volunteer Delivery Assignment | Done | `ClaimHandoffVolunteerNgoTest` | Max 2 active, Code A + Code B, 1h pickup timeout release |
| F-14 | NGO Bulk Collection Scheduling | Done | `ClaimHandoffVolunteerNgoTest`, `CoreServicesUnitTest` | Nearest-neighbour routing, 24h confirm job, per-stop code, partial completion |
| F-15 | Mutual Rating & Reputation | Done | `GamificationReputationAndCommsTest`, `CoreServicesUnitTest` | 1–5 stars + 500c within 72h, exponential decay last 30, <2.5 admin flag |
| F-16 | Food Safety Compliance & Incidents | Done | `AuthAndRbacTest`, `ListingLifecycleAndSafetyTest` | Caution badge, registration disclaimer, 2 confirmed in 90d => auto-suspend |
| F-17 | Automated Moderation & Fraud Detection | Done | `ListingLifecycleAndSafetyTest` | Duplicate, velocity >5/h, keywords, household qty >50, review queue |
| F-18 | Smart Notification Engine | Done | `GamificationReputationAndCommsTest` | In-app + email + SMS(log), quiet hours => 07:00 digest, 4h low-priority batch |
| F-19 | In-Platform Messaging with Privacy | Done | `GamificationReputationAndCommsTest`, `CoreServicesUnitTest` | Claim-scoped, 5s Alpine polling, contact redaction, read-only after handoff |
| F-20 | Donor Impact Dashboard | Done | `DisputeDashboardsAndAdminTest`, `CoreServicesUnitTest` | kg saved, 2.5× CO₂e, meals, streaks, Chart.js, 90d heatmap, 1h cache |
| F-21 | Platform Analytics Dashboard | Done | `DisputeDashboardsAndAdminTest` | Role breakdown, claim rate, density map, date filter, Maatwebsite CSV export |
| F-22 | Dietary & Allergen Filtering | Done | `DiscoveryMapAndDietaryTest` | 9 FDA allergens, auto-exclude in search, override toggle with ⚠ warning |
| F-23 | Admin Console | Done | `DisputeDashboardsAndAdminTest`, `AuthAndRbacTest` | Queue, user mgmt, disputes, live DB config editor, immutable audit log |

**Total Completed:** 23 / 23 features Done.
