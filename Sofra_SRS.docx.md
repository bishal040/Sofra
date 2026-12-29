**CSE470: Software Engineering**

**Software Requirements Specification (SRS)**

# Sofra \- Sharing Meal, Serving Hope

*A Community Platform for Surplus Food Redistribution*

**Prepared By**

| Student ID | Name |
| :---- | :---- |
| 24301176 | Istiak Ahmmed Bishal |
| 23201639 | Rushnan Hasin Zaman |
| 23201412 | S.M Fahad |
| 22201510 | M.N.U.SAMI |

**Project Information**

| Field | Details |
| :---- | :---- |
| Section | 07 |
| Section Faculty | Md Nafiu Rahman |
| GitHub Repository Link | https\://github.com/bishal040/Sofra.git |
| Tech Stack Used | Laravel 11.x (PHP 8.2+), MySQL 8.0, Redis 7.x, Blade, Alpine.js, Leaflet.js, Chart.js |

# **1\. Introduction**

## **1.1 Purpose**

This Software Requirements Specification (SRS) document describes the functional and non-functional requirements for Sofra — a web-based platform that connects individuals and organizations with surplus food to people who need it. The document serves as the project proposal for CSE470 (Software Engineering) and establishes the foundation for iterative development across four one-week sprints.

## **1.2 Scope**

Sofra is a standalone web application that enables real-time surplus food redistribution. The system allows food donors (restaurants, businesses, and households) to publish surplus food listings with safety metadata, recipients to discover and claim available food via search and interactive map, volunteers to coordinate deliveries, and NGO representatives to schedule bulk collections. The platform includes a gamification engine to incentivize sustained donations, automated food-safety compliance, and administrative moderation tools.

*Out of Scope: Native mobile applications, payment processing, real-time WebSocket chat (polling-based messaging is included), integration with government food safety databases.*

## **1.3 Definitions, Acronyms, and Abbreviations**

| Term | Definition |
| :---- | :---- |
| MVC | Model-View-Controller architectural pattern |
| SRS | Software Requirements Specification |
| RBAC | Role-Based Access Control |
| OSM | OpenStreetMap — free map tile and geocoding service |
| ORM | Object-Relational Mapping (Eloquent in Laravel) |
| FR / NFR | Functional Requirement / Non-Functional Requirement |
| CO₂e | Carbon dioxide equivalent (environmental impact metric) |

## **1.4 References**

* Laravel 11.x Documentation — https\://laravel.com/docs/11.x  
* Leaflet.js Documentation — https\://leafletjs.com/reference.html  
* OpenStreetMap Wiki — https\://wiki.openstreetmap.org  
* Chart.js Documentation — https\://www\.chartjs.org/docs  
* CSE470 Project Outline

## **1.5 Overview**

Section 2 provides the overall product description, user classes, and constraints. Section 3 details the system architecture, technology stack, and entity relationships. Section 4 lists all 23 functional requirements with feature descriptions, actors, and MVC components. Section 5 covers non-functional requirements. Section 6 documents external interfaces. Section 7 records sprint history. Sections 8–11 cover testing, AI disclosure, individual contributions, and the pre-submission checklist.

# **2\. Overall Description**

## **2.1 Product Perspective**

One-third of all food produced globally is wasted, while millions face food insecurity. In urban Bangladesh, restaurants and households routinely discard edible surplus because no real-time redistribution channel exists. Sofra addresses this gap by providing a time-sensitive, location-aware, trust-enforced web platform where donors publish surplus food with safety metadata, recipients discover and claim it via interactive map and ranked search, and the system enforces expiry, verifies handoffs, and rewards consistent participation.

## **2.2 Product High-Level Summary**

* Listing Management: Donors publish surplus food with safety metadata; system enforces expiry and lifecycle rules.  
* Discovery & Map: Recipients find nearby food via ranked search and interactive map with privacy-preserving pins.  
* Claiming & Verification: Recipients claim food with anti-hoarding controls; dual-party code verification at handoff.  
* Gamification: Points, levels, badges, and leaderboard incentivize sustained donations with anti-abuse safeguards.  
* Volunteer & NGO Coordination: Volunteers accept delivery assignments; NGOs schedule recurring bulk collections.  
* Trust & Safety: Mutual ratings, food-safety compliance with incident reporting, automated moderation for fraud detection.  
* Communication: Multi-channel notifications and in-platform messaging with contact-info privacy protection.  
* Analytics: Donor impact dashboard (CO₂ savings, streaks) and admin analytics dashboard with CSV export.

## **2.3 Users and Characteristics**

* Donor (Restaurant/Business): Food businesses with regular surplus. Require efficient bulk listing creation and recurring schedules.  
* Donor (Household/Individual): Individuals with occasional surplus. Less tech-savvy; require simple listing flow with safety disclaimers. Note: Restaurant and household donors share one role with a donor\_type attribute — not two separate roles.  
* Recipient: People facing food insecurity — students, low-income families. Need fast discovery and claiming with minimal friction.  
* Volunteer: Individuals willing to pick up and deliver food. Need delivery dashboard and clear verification workflow.  
* NGO Representative: Food bank/shelter staff collecting food in bulk on scheduled routes.  
* Administrator: Platform operators responsible for moderation, user management, dispute resolution, and system configuration.

## **2.4 Operating Environment**

* Web Application: Accessible on modern browsers (Chrome, Firefox, Edge, Safari).  
* Mobile Compatibility: Responsive design supporting 375px (mobile) to 1920px (desktop) viewports.  
* Server-Side: PHP 8.2+ with Laravel 11.x, running via Laravel Sail (Docker) or XAMPP.  
* Database: MySQL 8.0+ with JSON column support and spatial functions.  
* Cache/Queue: Redis 7.x for caching and background job queue processing.

## **2.5 Design and Implementation Constraints**

This project follows the constraints defined in the CSE470 Project Outline, including mandatory MVC architecture and the approved tech-stack policy:

* Primary Stack: Laravel 11.x (PHP 8.2+) \+ MySQL 8.0 \+ Redis 7.x.  
* MVC Structure: Models in app/Models/, Views in resources/views/ (Blade templates), Controllers in app/Http/Controllers/. Business logic separated into Service classes in app/Services/.  
* Frontend: Blade \+ Alpine.js 3.x (reactive UI) \+ Leaflet.js 1.9 (maps) \+ Chart.js 4.x (dashboards).  
* MERN stack is NOT used (prohibited by course outline).  
* Python is NOT used for the main application. Optional Python microservice only for AI/ML image classification, communicating via REST API.  
* Packages flagged for faculty approval: Laravel Breeze (auth scaffolding), Intervention Image (photo processing), Maatwebsite/Laravel-Excel (CSV export).

## **2.6 Assumptions and Dependencies**

* Users have internet access sufficient for map tile loading and form submission.  
* OpenStreetMap tile servers and Nominatim geocoding API remain available (free, community-maintained).  
* Mailtrap (development) and Mailgun (production) free tiers are sufficient for email volume.  
* Faculty approves listed third-party packages before Sprint 1\.

# **3\. System Architecture**

## **3.1 Architectural Overview**

Sofra uses a monolithic MVC architecture built on Laravel 11.x with an additional Service layer for business logic separation:

* Model Layer (app/Models/): 25+ Eloquent ORM models with relationships, scopes, accessors, and mutators.  
* View Layer (resources/views/): Blade templates for server-side rendering. Alpine.js for client-side interactivity. Leaflet.js for maps. Chart.js for dashboards.  
* Controller Layer (app/Http/Controllers/): Thin controllers — receive request → validate via Form Requests → delegate to Service → return response.  
* Service Layer (app/Services/): ALL business logic lives here. Controllers never contain business rules. Key services: ListingService, ClaimService, PointEngine, RankingService, GeoService, NotificationEngine, ModerationEngine, ReputationService, ImpactCalculator, AnalyticsService.  
* Job Layer (app/Jobs/): Background tasks via Redis queue — ExpireListingsJob (every 5 min), RefreshLeaderboardCacheJob (every 15 min), SendNotificationJob (on demand), etc.

## **3.2 Technology Stack**

| Layer | Technology | Version | Purpose |
| :---- | :---- | :---- | :---- |
| Language | PHP | 8.2+ | Server-side programming |
| Framework | Laravel | 11.x | MVC framework (routing, ORM, auth, queues, scheduler) |
| Template Engine | Blade | Built-in | Server-side view rendering (View layer in MVC) |
| Frontend JS | Alpine.js | 3.x | Lightweight reactive UI (dropdowns, modals, toggles) |
| Map | Leaflet.js \+ OpenStreetMap | 1.9.x | Interactive map, markers, clustering, geolocation |
| Map Clustering | Leaflet.markercluster | 1.5.x | Pin clustering at wide zoom levels |
| Charts | Chart.js | 4.x | Dashboard visualizations (bar, line, pie, heatmap) |
| Database | MySQL | 8.0+ | Relational DB with JSON columns and spatial functions |
| Cache / Queue | Redis | 7.x | Caching (leaderboard, analytics) \+ queue driver |
| Auth | Laravel Breeze | Latest | Login, register, email verification, password reset |
| Email | Mailtrap / Mailgun | — | SMTP email delivery (dev/prod) |
| Geocoding | Nominatim (OSM) | — | Free address-to-coordinates API (1 req/sec) |
| Image Processing | Intervention Image | 3.x | Photo resize/optimize for food listings |
| CSV Export | Laravel-Excel | 3.x | Admin analytics data export |
| VCS | Git \+ GitHub | — | Version control; faculty added as collaborator |
| AI (Optional) | Python \+ Flask | 3.10+ | Stock photo detection microservice via REST API |

## **3.3 Entity Relationship Overview**

The database contains 25+ primary entities. Key entities:

| Entity | Key Attributes | Relationships |
| :---- | :---- | :---- |
| User | name, email, role, donor\_type, phone, is\_verified, is\_suspended, total\_points, reputation\_score | Has many: Listings, Claims, Ratings, Points, Badges, WatchZones |
| FoodListing | user\_id, title, category\_id, quantity, is\_cooked, prepared\_at, safe\_until, lat/lng, approximate\_lat/lng, status, delivery\_welcome | Belongs to: User, Category. Has many: Claims, AllergenTags, ModerationFlags |
| FoodCategory | name, max\_safe\_hours, is\_high\_risk | Has many: FoodListings |
| Claim | listing\_id, user\_id, quantity\_claimed, verification\_code, pickup\_deadline, status, confirmed\_at | Belongs to: Listing, User. Has: ChatThread, Disputes, Ratings |
| VerificationCode | claim\_id, code, type (pickup/delivery), is\_used, attempts | Belongs to: Claim |
| PointTransaction | user\_id, rule\_id, claim\_id, points, status (awarded/withheld), reason | Belongs to: User, PointRule |
| PointRule | action\_key, points, daily\_limit, is\_active | Has many: PointTransactions |
| Level | name (Bronze–Diamond), min\_points, max\_points | Has many: Users |
| Badge / BadgeAward | badge criteria; user\_id, awarded\_at | Many-to-many: User ↔ Badge |
| Rating | claim\_id, rater\_id, rated\_id, score (1–5), feedback | Belongs to: Claim, User×2 |
| DonationSchedule | user\_id, template\_data (JSON), recurrence\_days (JSON), auto\_post\_time, status | Belongs to: User. Generates: FoodListings |
| WatchZone | user\_id, center\_lat/lng, radius\_km | Belongs to: User |
| Notification / Preference | user\_id, type, channel, event\_category, quiet\_start, quiet\_end | Belongs to: User |
| ChatThread / Message | claim\_id, sender\_id, body, is\_redacted, is\_read\_only | Thread belongs to: Claim |
| Dispute / Evidence | claim\_id, reporter\_id, respondent\_id, reason, status, resolution | Belongs to: Claim |
| ModerationFlag | listing\_id, rule\_triggered, severity, status | Belongs to: FoodListing |
| IncidentReport / Strike | listing\_id, reporter\_id, reason, status | Belongs to: Listing |
| DeliveryAssignment | claim\_id, volunteer\_id, status | Belongs to: Claim, User |
| CollectionSchedule / Stop | ngo\_user\_id, donor\_id, recurrence, capacity, sort\_order | NGO → Stops → Donors |
| AuditLog | admin\_id, action\_type, target\_type, target\_id, notes | Polymorphic target |
| SystemSetting | key, value, description | Standalone config |

# **4\. Requirements and Features**

All features below are coherent, testable workflows. Simple CRUD operations, individual buttons, login/registration/logout, and password reset are NOT counted as separate features per the Project Outline (Section 3). Each Feature ID is unique and referenced consistently across this document and Git history.

| Req. ID | Requirement | Feature Description | Actor | MVC Components Touched | Sprint Planned | Status |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| R1 | Donors can create food listings with safety validation | F-01: Listing Creation with Safety Validation — Donor submits food name, category (cooked/raw/packaged/baked/beverage), quantity, preparation time, safe-until time, allergen tags, optional photo, pickup location (map pin or address). System validates safe-until within category max (cooked ≤12h). Household cooked food requires safety disclaimer. Listing publishes as "active" and triggers proximity alerts. | Donor | Model: FoodListing, FoodCategory, AllergenTag, LocationView: listings/create.blade.phpController: ListingControllerService: ListingService, FoodSafetyService | Sprint 1–2 |  |
| R2 | System manages listing lifecycle and expiry automatically | F-02: Automated Listing Lifecycle & Expiry — State machine: active→claimed→fulfilled→archived/expired. Background job (every 5 min) expires overdue listings, releases associated claims, notifies donors. Nightly job archives listings \>30 days old. Admin can force-expire any listing with an audit note. | System, Donor, Admin | Model: FoodListing, Claim, ArchiveLogController: ListingControllerService: ListingServiceJob: ExpireListingsJob, ArchiveOldListingsJob | Sprint 2 |  |
| R3 | Donors can define recurring donation schedules | F-03: Recurring Donation Scheduling — Donor creates schedule template (food details, recurrence days, auto-post time, default safe-until duration). System auto-generates listing at scheduled time and notifies donor to confirm/adjust/skip. No response within 30 min → auto-publish. Templates can be paused or deleted. | Donor | Model: DonationScheduleController: ScheduleControllerService: ListingServiceJob: GenerateRecurringListingsJob | Sprint 3 |  |
| R4 | System provides multi-criteria search with composite ranking | F-04: Search with Composite Ranking Algorithm — Results ranked by: score \= 40%·proximity(Haversine) \+ 30%·urgency \+ 15%·quantity \+ 15%·reputation. Weights admin-configurable. Filters: category, dietary tags, distance radius, time remaining. Paginated at 20/page. | Recipient, Volunteer, NGO | Model: FoodListing, DietaryTagView: search/index.blade.phpController: SearchControllerService: RankingService, GeoService | Sprint 2 |  |
| R5 | System displays listings on map with privacy protection | F-05: Interactive Map View with Privacy Pins — Leaflet.js \+ OpenStreetMap map shows active listings as clustered pins. Household donor pins offset randomly ≈200m (precise address revealed only to confirmed claimant). Restaurant pins exact. Expired/claimed pins auto-removed. Clicking pin shows detail panel. | All | View: map/index.blade.phpController: MapControllerService: GeoServiceJS: Leaflet.js \+ markercluster | Sprint 2 |  |
| R6 | System sends proximity alerts for new nearby food | F-06: Proximity-Based Alert System — Users save up to 3 watch zones (center \+ radius 0.5–10km on map). New listings within zone trigger alert via preferred channel. 5-min batch window prevents alert storms. Quiet hours → morning digest at 7AM. | Recipient, Volunteer | Model: WatchZone, NotificationController: AlertControllerService: GeoService, NotificationEngineJob: BatchProximityAlertsJob | Sprint 3 |  |
| R7 | Recipients can claim food with anti-hoarding controls | F-07: Claiming Workflow with Anti-Hoarding — Max 3 active claims per user. Pickup deadline (default 2h, donor-adjustable). Auto-release on timeout. 3 no-shows in 30 days → 7-day restriction. Partial claims supported. 6-digit verification code generated on claim creation. | Recipient, NGO, Donor | Model: Claim, VerificationCode, NoShowRecordController: ClaimControllerService: ClaimService | Sprint 1 (backend), Sprint 4 (polish) |  |
| R8 | System requires code-based handoff verification | F-08: Pickup Verification & Handoff — Recipient shows 6-digit code; donor enters it. Valid → listing "fulfilled", points triggered, rating prompt. Max 5 attempts (then locked \+ admin notified). Volunteer: two codes (Code A pickup, Code B delivery). 48h no confirmation → "unverified", no points. | Donor, Recipient, Volunteer | Model: Claim, VerificationCode, PointTransactionController: HandoffControllerService: ClaimService | Sprint 2 |  |
| R9 | Users can raise disputes with admin resolution | F-09: Claim Dispute Resolution — Either party raises within 48h (reason, description, up to 3 photos). Admin reviews in moderation console. Rules: favor reporter / favor respondent / warn both. Consequences: point deduction, strike, or no action. 3 lost disputes in 90 days → auto-suspension. | Donor, Recipient, Volunteer, Admin | Model: Dispute, DisputeEvidence, AdminActionController: DisputeControllerService: DisputeService | Sprint 3 |  |
| R10 | System awards points with anti-abuse validation | F-10: Point Earning Engine — Points per rules: standard fulfillment (10 pts), large qty ≥10 (15), 7-day streak (+25), weekly first (+5), volunteer delivery (10), high-rated ≥4.5 (+5). Anti-abuse: no self-claim, daily caps, listing active ≥15 min, spike detection. Failed → withheld \+ flagged. | Donor, Volunteer, System | Model: PointTransaction, PointRule, AbuseFlagController: PointControllerService: PointEngine | Sprint 2 |  |
| R11 | System assigns progressive levels and badges | F-11: Donor Levels & Achievement Badges — Levels: Bronze (0–99), Silver (100–499), Gold (500–1499), Platinum (1500–4999), Diamond (5000+). Milestone badges ("First Donation", "50 Meals", "30-Day Streak"). Thresholds and badges admin-editable in DB. Level-up triggers notification. | Donor, Volunteer | Model: Level, Badge, BadgeAwardController: BadgeControllerService: GamificationService | Sprint 2 |  |
| R12 | System provides dynamic filterable leaderboard | F-12: Dynamic Leaderboard — Top 50 shown publicly; user sees own rank if outside top 50\. Filters: time period (week/month/all-time), category (restaurant/household/volunteer). Cache refreshed every 15 min. Anonymous display option for privacy. | All authenticated | Model: LeaderboardCacheController: LeaderboardControllerService: GamificationServiceJob: RefreshLeaderboardCacheJob | Sprint 3 |  |
| R13 | Volunteers can accept delivery assignments | F-13: Volunteer Delivery Assignment — Listings flagged "delivery welcome" appear on volunteer dashboard. Accept (max 2 simultaneous). Two-code verification: Code A (donor→volunteer pickup), Code B (volunteer→recipient delivery). 1h pickup timeout → released. | Volunteer, Donor, Recipient | Model: DeliveryAssignment, VerificationCodeController: VolunteerControllerService: ClaimService | Sprint 3 |  |
| R14 | NGOs can schedule recurring bulk collections | F-14: NGO Bulk Collection Scheduling — NGO creates recurring route with opted-in donors. 24h confirmation request to donors. Route sorted geographically (nearest-neighbor). Per-stop code verification. Partial completion supported. | NGO, Donor | Model: CollectionSchedule, CollectionStopController: NgoControllerService: GeoService | Sprint 3 |  |
| R15 | Users can rate each other after handoff | F-15: Mutual Rating & Reputation — Post-handoff 1–5 star rating \+ optional feedback (500 chars, within 72h). Rolling reputation \= weighted average of last 30 ratings with exponential decay. Score \<2.5 → admin flag. | Donor, Recipient, Volunteer | Model: RatingController: RatingControllerService: ReputationService | Sprint 2 |  |
| R16 | System enforces food safety with incident reporting | F-16: Food Safety Compliance & Incidents — Risk rules by donor type/category. High-risk items (raw seafood, dairy) → caution badge. Incident reports → admin priority queue. 2 confirmed incidents in 90 days → auto-suspension \+ listings cancelled. Safety disclaimer at registration. | Donor, Recipient, Admin | Model: FoodSafetyRule, IncidentReport, StrikeController: IncidentControllerService: FoodSafetyService | Sprint 3 |  |
| R17 | System auto-detects fraudulent/spam listings | F-17: Automated Moderation & Fraud Detection — Rules: (a) duplicate within 2h, (b) velocity \>5/hour, (c) keyword blacklist, (d) impossible qty (household \>50). Flagged listings enter admin review queue. Admin: approve, remove+warn, remove+strike. | System, Admin | Model: ModerationFlag, ModerationRuleController: AdminControllerService: ModerationEngine | Sprint 3 |  |
| R18 | System sends multi-channel context-aware notifications | F-18: Smart Notification Engine — Centralized engine: in-app (always), email (configurable), SMS (optional). Context-aware channel per event type. User preferences per category. Quiet hours → digest. Low-priority batched every 4h. All logged. | All authenticated, System | Model: Notification, NotificationPreference, NotificationLogController: NotificationControllerService: NotificationEngineJob: SendNotificationJob, SendDigestJob | Sprint 3 |  |
| R19 | Users can message within claims without exposing contacts | F-19: In-Platform Messaging with Privacy — Claim-scoped chat auto-created. Text only, 1000 chars. Phone/email/URL auto-redacted: "\[Contact info hidden\]". Read-only after transaction concludes. 90-day retention for disputes. | Donor, Recipient, Volunteer | Model: ChatThread, MessageController: MessageControllerService: ContentFilterService | Sprint 3 |  |
| R20 | Donors can view their environmental impact dashboard | F-20: Donor Impact Dashboard — Total donations, calendar heatmap, streaks, food saved (kg), CO₂ saved (1kg ≈ 2.5kg CO₂e), equivalent meals, level/badges, comparison vs. average. Chart.js visualizations. Cached 1h. | Donor | View: dashboard/impact.blade.phpController: DashboardControllerService: ImpactCalculatorJS: Chart.js | Sprint 4 |  |
| R21 | Admin can view platform-wide analytics | F-21: Platform Analytics Dashboard — Users by role, listings/claims/expired, claim rate %, food redistributed (kg), avg time-to-claim, geographic density heatmap, disputes, queue depth, point distribution. Date-range filter \+ CSV export. | Admin | View: admin/analytics.blade.phpController: AdminAnalyticsControllerService: AnalyticsService | Sprint 4 |  |
| R22 | Recipients can filter by dietary/allergen preferences | F-22: Dietary & Allergen Filtering — Recipients set dietary prefs and allergen exclusions (9 FDA allergens). Donors tag listings. Profile auto-filters search; override toggle shows excluded items with ⚠ warning badge. | Recipient, Donor | Model: DietaryProfile, AllergenTag, DietaryTagController: DietaryControllerService: integrated into RankingService | Sprint 4 |  |
| R23 | Admin can moderate and configure the platform | F-23: Admin Console — (a) Moderation queue (severity→age sorted), (b) user mgmt (warn/suspend/ban with reason), (c) dispute resolution, (d) system config (point rules, level thresholds, moderation rules — no code deploy), (e) audit log of all admin actions with timestamp, admin ID, target, notes. | Admin | Model: AuditLog, SystemSetting, AdminActionController: AdminControllerView: admin/\*Service: AuditService | Sprint 4 |  |

## **4.1 Feature Count Summary**

| Item | Count |
| :---- | :---- |
| Minimum features required (per Project Outline) | 20 |
| Total features listed in Section 4 above | 23 |
| Total features fully completed ("Done") | \[To be filled at end of Sprint 4\] |

# **5\. External Interface Requirements**

| Interface Type | Description |
| :---- | :---- |
| User Interface | Responsive web interface (Blade \+ Alpine.js) with role-specific dashboards. Interactive Leaflet.js map for food discovery. Chart.js dashboards for donor impact and admin analytics. |
| Hardware Interface | None specific; runs on standard server hardware or cloud instances. Client requires modern browser with JavaScript enabled. |
| Software Interface (APIs, services) | OpenStreetMap Tiles (map rendering), Nominatim API (geocoding), Mailgun API (email), Redis (cache/queue). Optional: Twilio (SMS), Python Flask (AI image classification). |
| Communication Interface | RESTful HTTP endpoints for AJAX (map GeoJSON, search, notifications). Standard form submissions for CRUD. Laravel Queue (Redis) for async job processing. |

# **6\. Non-Functional Requirements**

| Category | Requirement |
| :---- | :---- |
| Performance | NFR-1: Page load ≤3s at p95. NFR-2: Search API ≤2s with 10K listings. NFR-3: Map renders 500 pins at ≥30 fps. NFR-4: Expiry staleness ≤5 min. NFR-5: ≥200 concurrent users. |
| Security | NFR-6: Passwords bcrypt ≥10. NFR-7: HTTPS TLS 1.2+. NFR-8: RBAC → 403 on unauthorized. NFR-9: Input sanitized (XSS/SQLi). NFR-10: Household coords never in public API. |
| Usability | NFR-11: Responsive 375px–1920px. NFR-12: Listing creation ≤5 min. NFR-13: Search-to-claim ≤3 min. |
| Reliability / Availability | NFR-14: Uptime ≥99%. NFR-15: Critical writes use DB transactions. |
| Maintainability | NFR-16: No business logic in Controllers/Views — all in Services. NFR-17: Unit \+ integration tests for critical paths. |

# **7\. Sprint History and Review Ceremony Log**

Record the goals and attainment shared during each weekly sprint review ceremony, per Section 10 of the Project Outline.

| Sprint | Goals Set (Start of Week — Saturday) | Attainment Reported (End of Week — Friday) | Features Completed This Sprint |
| :---- | :---- | :---- | :---- |
| Sprint 1 | Repo setup \+ GitHub \+ faculty collaborator. Breeze auth with roles. DB Phase 1 (users, listings, claims, categories, allergens). F-01 listing creation (backend \+ basic UI). F-07 claiming (backend). DB Phase 2 (points, badges, flags). | \[To be filled\] | \[To be filled\] |
| Sprint 2 | F-05 map view. F-01 map embed. F-04 search \+ ranking. F-02 expiry job. F-08 handoff verification. F-10 point engine. F-11 levels \+ badges. F-15 ratings. | \[To be filled\] | \[To be filled\] |
| Sprint 3 | F-18 notifications. F-19 messaging. F-06 alerts. F-13 volunteer delivery. F-14 NGO collection. F-09 disputes. F-16 safety. F-17 moderation. F-03 recurring. F-12 leaderboard. | \[To be filled\] | \[To be filled\] |
| Sprint 4 | F-20 impact dashboard. F-21 admin analytics. F-22 dietary filtering. F-23 admin console. UI/UX polish. Integration testing. Unit tests. Demo data seeding. Demo preparation. | \[To be filled\] | \[To be filled\] |

## **7.1 Deviations and Lessons Learned**

*\[To be filled at the end of each sprint. Explain any sprint where attainment did not match planned goals, why it happened, and what was adjusted for the following sprint.\]*

# **8\. Testing Summary**

*\[To be filled during Sprints 3–4. Describe how each major feature was tested, including test scenarios for normal, invalid, and boundary cases. A table or list format is acceptable.\]*

# **9\. AI Tool Usage Disclosure**

Per the Project Outline's Academic Integrity & AI Usage Policy (Section 8), disclose every instance where a generative AI tool was used during development. Leave the table empty (do not delete it) if no AI tools were used.

| Feature / Task | AI Tool Used | How It Was Used (be specific) | I Can Fully Explain This Code (Yes/No) |
| :---- | :---- | :---- | :---- |
| SRS Document Drafting | Google Gemini, Claude | Assisted with structuring the SRS, generating feature descriptions, formatting tables, and ensuring compliance with the CSE470 Project Outline template. | Yes |
| \[To be filled during development\] |  |  |  |
| \[To be filled during development\] |  |  |  |

*By submitting this document, we confirm that we are able to personally explain, modify, and debug every piece of code listed above during the viva.*

# **10\. [Individual Contribution Summary](https://docs.google.com/spreadsheets/u/0/d/1CiOUwXkWgeeA5F1oCULXvgpZgoh9M0mH/edit)**

| Member | Features Owned (End-to-End) | Domain & Responsibilities |
| :---- | :---- | :---- |
| Istiak Ahmmed Bishal(24301176) | F-01, F-02, F-04, F-05 F-16, F-23 | Listing creation, lifecycle/expiry, recurring scheduling, food safety compliance, dietary filtering. Database schema lead — designs and creates all migrations with team input. |
| Rushnan Hasin Zaman(23201639) | F-03, F-06, F-18, F-19, F-22 | Search \+ ranking algorithm, map view with privacy pins, proximity alerts, notification engine, in-platform messaging. Frontend lead for Leaflet.js integration. |
| S.M Fahad(23201412) | F-07, F-08, F-09, F-13, F-14, F-15 | Claiming workflow, pickup verification, dispute resolution, volunteer delivery, NGO bulk collection, rating & reputation. Backend logic lead for transactional workflows. |
| M.N.U.SAMI(22201510) | F-10, F-11, F-12, F-17, F-20, F-21 | Point engine, levels & badges, leaderboard, automated moderation, donor impact dashboard, admin analytics, admin console. Gamification and Chart.js dashboard lead. |

# **11\. Pre-Submission Checklist**

| Checklist Item | Confirmed (Yes/No) |
| :---- | :---- |
| The application implements the MVC architecture | Yes (Laravel 11.x — Models, Views/Blade, Controllers, Service layer) |
| At least 20 features are listed and each is correctly counted per the Project Outline | Yes (23 features — no CRUD, auth, or buttons counted separately) |
| No forbidden framework (e.g., Django, Flask as primary backend, MERN) is used | Yes (Laravel — not MERN, not Python main backend) |
| All four sprints' goals and attainment are recorded in Section 7 | \[To be filled after Sprint 4\] |
| The GitHub repository is up to date and the section faculty is a collaborator | \[To be confirmed during Sprint 1\] |
| The AI Usage Disclosure table (Section 9\) is complete and honest | Yes (SRS drafting disclosed) |
| Every team member can personally explain and defend every feature listed in this document | \[To be confirmed at viva\] |

## **Feature List and Task Distribution**

---

### **1\. Istiak Ahmmed Bishal (24301176)**

**Module: Food Posts & Discovery**

#### **Complex Features**

**1\. Nearby Food Map**  
An interactive map displays available food donations as pins based on the user's location. Users can click a pin to view food details and claim it. For home donors, only the approximate location is displayed until a claim is confirmed to ensure privacy.

**2\. Food For You Recommendations**  
A personalized recommendation feed suggests available food based on the user's location, dietary preferences, and previous food claims.

**3\. Food Request Board**  
NGOs and shelters can post food requirements (e.g., "50 meals needed for Friday"). Donors can pledge part or all of the requested amount. A progress bar displays the fulfillment status of each request.

#### **Simple Features**

**4\. Food Listing Management**  
Donors can create, edit, and delete food listings by providing details such as food name, photo, quantity, pickup location, and expiration or "safe until" time. Expired food listings are automatically hidden.

**5\. Admin User Management**  
Administrators can search for users and issue warnings, suspensions, or bans with a specified reason.

---

### **2\. Rushnan Hasin Zaman (23201639)**

**Module: Communication**

#### **Complex Features**

**6\. Real-Time Chat**  
Donors and recipients can communicate instantly regarding food claims, pickup schedules, and directions. Phone numbers shared in chat messages are automatically hidden to protect user privacy.

**7\. Group Chat for Volunteers & NGOs**  
Each NGO or volunteer team has a dedicated group chat to coordinate food pickups and deliveries. Group administrators can add or remove members.

**8\. Live Notifications**  
A notification bell provides instant alerts for newly available nearby food, claim status updates, pickup reminders, and incoming messages. Users can customize their notification preferences.

#### **Simple Features**

**9\. Dietary & Allergen Preferences**  
Recipients can save dietary preferences (e.g., halal, vegetarian) and allergy information. Food that does not match their preferences is either hidden or clearly marked with a warning.

**10\. Follow Favourite Donors**  
Users can follow their favourite restaurants or donors and receive priority updates when they publish new food listings.

---

### **3\. S. M. Fahad (23201412)**

**Module: Claims & Delivery**

#### **Complex Features**

**11\. Food Claiming**  
Recipients can claim all or part of an available food listing. Each recipient can have a maximum of three active claims at a time. Claims are automatically cancelled if the food is not collected within the specified time limit.

**12\. Pickup Slots & Handover Confirmation**  
Donors set pickup time slots, and recipients book one when they claim. At handover, the donor types the recipient's 6-digit pickup code on the website to confirm the food was collected, and a missed slot is recorded as a no-show.

**13\. Volunteer Delivery with Live Tracking**  
Verified volunteers can collect food from donors and deliver it to recipients who cannot travel to the pickup location. Recipients can track the volunteer's real-time location on a map, similar to a ride-sharing application.

#### **Simple Features**

**14\. Ratings & Reviews**  
After a successful pickup or delivery, donors and recipients can rate each other on a 1–5 star scale and leave comments. Average ratings are displayed on user profiles.

**15\. Reports & Complaints**  
Users can report issues such as spoiled food, unsafe donations, or missed pickups and attach supporting photos. Administrators review reports and take appropriate action.

---

### **4\. M. N. U. Sami (22201510)**

**Module: Rewards & Dashboards**

#### **Complex Features**

**16\. Points, Badges & Leaderboard**  
Donors and volunteers earn points for every successful donation or delivery. They can unlock achievement badges (e.g., "50 Meals Shared") and appear on weekly or monthly leaderboards.

**17\. Donor Impact Dashboard**  
A personalized dashboard displays visual statistics about a donor's contributions, including total meals shared, food saved (in kilograms), estimated CO₂ emissions reduced, and monthly donation trends.

**18\. Admin Analytics Dashboard**  
Administrators can monitor platform-wide statistics through interactive charts showing users, donations, claims, and high-activity areas. The dashboard includes date filters and CSV export functionality.

#### **Simple Features**

**19\. Saved Donation Templates**  
Donors can save frequently donated food items as reusable templates (e.g., "Daily Leftover Rice") and repost them with a single click.

**20\. NGO & Volunteer Verification**  
NGOs and volunteers can upload identification documents and verification materials. Administrators review and approve or reject applications. Approved accounts receive a verified badge.

