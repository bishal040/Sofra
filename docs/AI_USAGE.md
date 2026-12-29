# AI Tool Usage Disclosure (SRS §9)

| Feature / Task | AI Tool Used | How It Was Used | Can I Fully Explain This Code? |
|---|---|---|---|
| SRS Document Drafting | Google Gemini, Claude | Assisted with structuring the SRS, feature descriptions, and CSE470 template alignment. | Yes |
| Project Scaffolding, Migrations & Models | Antigravity AI Assistant | Generated Laravel 11 schema migrations, backed PHP 8.2 enums, Eloquent models, and factories from `diagram2.drawio` and SRS §3.3. | Yes |
| Service Layer & Background Jobs (F-01 – F-23) | Antigravity AI Assistant | Implemented all 15 domain services (`ListingService`, `ClaimService`, `RankingService`, `GeoService`, `PointEngine`, `GamificationService`, `ReputationService`, `FoodSafetyService`, `ModerationEngine`, `NotificationEngine`, `ContentFilterService`, `DisputeService`, `ImpactCalculator`, `AnalyticsService`, `AuditService`) and 11 scheduled jobs. | Yes |
| Thin Controllers, Blade/Alpine/Leaflet/Chart.js UI | Antigravity AI Assistant | Built 21 thin controllers, Form Requests, RBAC routes, and responsive Blade templates with Leaflet markercluster, Alpine.js polling chat, and Chart.js dashboards. | Yes |
| Automated Test Suite & Demo Seeder | Antigravity AI Assistant | Authored 56 PHPUnit unit/feature/job tests covering happy, invalid, and boundary cases plus the Dhaka demo seeder. | Yes |
