# Project Roadmap & AI Agent Codebase Map (`omulpotrivit`)

> **Purpose:** This document is a single-source-of-truth architectural map and file index for AI Agents and developers working on **Omul Potrivit**. Consult this map first to jump straight to the exact file, route, model, migration, controller, or view needed for a task without scanning the entire repository.

---

## 1. Project Overview & Tech Stack

- **Domain:** Service Marketplace Platform (*Omul Potrivit*) connecting service providers (`provider_id`) and clients (`requester_id`). Supports service listings, hierarchical categories, user reviews, admin moderation, and pre-built database models for service requests, offers, skills, promotion plans, payments, analytics (`stat_events`), and notifications.
- **Tech Stack:**
  - **Backend:** PHP `^8.2`, Laravel Framework `^12.0`
  - **Auth & API:** Laravel Breeze `^2.4` (session/web auth), Laravel Sanctum (`*`)
  - **Frontend:** Blade templates, Tailwind CSS (`tailwindcss ^3.1.0`, `@tailwindcss/forms ^0.5.2`, `@tailwindcss/vite ^4.0.0`), Alpine.js `^3.4.2`, Axios `^1.11.0`, Vite `^7.0.7`
  - **Database:** SQLite (`database/database.sqlite` configured in `.env.example`) or MySQL (`omulpotrivit_db` documented in `PASI_GENERARE_MODELE_ORM.md`)
  - **Testing & Tooling:** PHPUnit `^11.5.50`, Mockery `^1.6`, Laravel Pint `^1.24`, Laravel Pail `^1.2.2`, Laravel Sail `^1.41`
- **Architectural Pattern:** Multi-layered Laravel MVC extended with:
  - **Services Layer:** `app/Services/` (`ListingService`, `CategoryService`, `ReviewService`) handling business logic, quota enforcement, `Cache::remember`/`Cache::forget`, `Log::info`/`Log::warning`, and logical deletion.
  - **Data Access Layer (Accessors):** `app/Accessors/` (`CategoryAccessor`, `ListingAccessor`, `PromotionPlanAccessor`, `ReviewAccessor`) encapsulating Eloquent queries and CRUD/logical delete operations.
  - **ViewModels:** `app/ViewModels/ListingViewModel.php` formatting `Listing` models for Blade presentation.
  - **API Resources (DTO Mappers):** `app/Http/Resources/ListingResource.php` transforming `Listing` models into Romanian-keyed JSON payloads.

---

## 2. Quick Task-to-File Lookup ("Where to Look First")

| If you need to... | Go directly to | Notes / Key Symbols |
| :--- | :--- | :--- |
| Add or modify public/auth/admin web routes | `routes/web.php` | Public `/`, `/auth-required`; `auth` group; `admin` prefix group |
| Add or modify REST API endpoints | `routes/api.php`, `app/Http/Controllers/Api/*` | Prefixed with `/api` via `bootstrap/app.php` (`AuthController`, `ListingController`, `ReviewController`) |
| Modify auth routes (login/register/reset/verify) | `routes/auth.php`, `app/Http/Controllers/Auth/*` | Standard Laravel Breeze controllers |
| Change unauthenticated guest redirect target | `bootstrap/app.php` | `redirectGuestsTo(fn () => route('auth.required'))` |
| Modify listing browsing, creation, edit, or free-plan limits | `app/Http/Controllers/ListingController.php` | `index()`, `details()`, `myListings()`, `canUserCreateListing()`, `create()`, `store()`, `edit()`, `update()` |
| Modify listing DB queries / DAL methods | `app/Accessors/ListingAccessor.php` | `getAll()`, `getById()`, `getByCategoryId()`, `create()`, `update()`, `delete()`, `addEntity()`, `updateEntity()` |
| Modify category DB queries / DAL methods | `app/Accessors/CategoryAccessor.php` | `getAll()`, `getById()`, `create()`, `update()`, `delete()` |
| Modify listing display formatting in Blade views | `app/ViewModels/ListingViewModel.php` | Formats `priceFormatted`, `priceType`, `city`, `categoryName`, `isFeatured`, `status` |
| Modify JSON DTO output for `/api/listings` or JSON web responses | `app/Http/Resources/ListingResource.php` | Maps fields to Romanian keys (`titlu`, `descriere`, `pret_afisat`, etc.) |
| Modify review listing or submission | `app/Http/Controllers/ReviewController.php` | `index()`, `create()`, `store()` |
| Modify Admin Dashboard, User CRUD, Listing CRUD, Review moderation | `app/Http/Controllers/AdminController.php`, `app/Http/Middleware/AdminMiddleware.php` | Role check: `auth()->user()->role === 'admin'` |
| Modify user profile editing or deletion | `app/Http/Controllers/ProfileController.php`, `app/Http/Requests/ProfileUpdateRequest.php` | `edit()`, `update()`, `destroy()` |
| Inspect Eloquent models & relationships | `app/Models/*` | 13 models (`User`, `Listing`, `Category`, `Review`, etc.) |
| Inspect table columns, foreign keys & constraints | `database/migrations/*` | 19 migration files |
| Inspect or update seed users, categories, listings, reviews, tags | `database/seeders/DatabaseSeeder.php` | Modular seeders (`UserSeeder`, `CategorySeeder`, `ListingSeeder`, `ReviewSeeder`): 15 users, 12 categories (4 subcategories), 40 listings, 20 reviews, 10 tags |
| Inspect ORM / Model generation notes | `PASI_GENERARE_MODELE_ORM.md` | Explains Active Record / Eloquent setup & `Accessors` |
| Update navigation bar or admin sub-nav | `resources/views/layouts/navigation.blade.php`, `resources/views/components/admin-nav.blade.php` | Top nav & Admin panel tabs/breadcrumbs |

---

## 3. Directory & File Inventory

### `app/`
- **`app/Accessors/`** (Data Access Layer)
  - `AppNotificationAccessor.php` — Creates and retrieves `AppNotification` records (`notifications` table).
  - `CategoryAccessor.php` — Eager-loads and manages CRUD for `Category` (`getAll()`, `getAllWithActiveListings()`, `getById()`, `create()`, `update()`, `delete()`).
  - `ListingAccessor.php` — Eager-loads and manages CRUD, active-only/featured-first queries, `countAll()`, user listing queries, and logical deletion (`softDelete()` setting `status = 'inactiv'`).
  - `ListingImageAccessor.php` — Manages CRUD for `ListingImage` (`listing_images` table).
  - `PromotionPlanAccessor.php` — Manages read/CRUD queries for `PromotionPlan`.
  - `ReviewAccessor.php` — Manages visible (`is_hidden = false`) review queries and logical hiding (`setHidden()`, `toggleHidden()`).
  - `StatEventAccessor.php` — Records analytics events in `StatEvent` (`stat_events` table).
  - `UserAccessor.php` — Manages `User` queries (`getAllWithListings()`, `getAll()`, `getById()`, `getByEmail()`, `count()`) and CRUD.
- **`app/Commands/`** (Async Queue Command DTOs)
  - `SendPromotionConfirmationEmailCommand.php` — Immutable JSON-serializable command (`SendPromotionConfirmationEmail`) published to RabbitMQ when a listing is promoted.
- **`app/Events/`** (Domain Events)
  - `ListingPromoted.php` — Dispatched from `ListingService::promoteListing()` when a listing is promoted (`is_featured = true`).
  - `NotificationCreated.php` — `ShouldBroadcastNow` event broadcasting new `AppNotification` records over Reverb to `private-App.Models.User.{id}`.
  - `ReviewCreated.php` — Dispatched from `ReviewService::createReview()` when a new review is created.
- **`app/Listeners/`** (Event Listeners — error-isolated with `try/catch` + `Log::error`)
  - `SendPromotionNotification.php` — Listens to `ListingPromoted` and creates an unread `AppNotification` via `NotificationService`.
  - `RecordPromotionStatEvent.php` — Listens to `ListingPromoted`, records a `'promovare'` `StatEvent` via `ListingAnalyticsService`, and logs the event.
  - `QueuePromotionConfirmationEmail.php` — Listens to `ListingPromoted` and publishes a `SendPromotionConfirmationEmailCommand` to RabbitMQ via `RabbitMqPublisherService`.
  - `PublishListingPromotedToFanout.php` — Listens to `ListingPromoted` and broadcasts the event to the RabbitMQ `fanout` exchange (`omulpotrivit.events.fanout`) for multi-instance cache invalidation.
  - `SendReviewNotification.php` — Listens to `ReviewCreated` and notifies the listing's `provider_id` via `NotificationService`.
- **`app/Services/`** (Business Logic, Cache, Logging & Logical Deletion)
  - `RabbitMqPublisherService.php` — Publishes durable JSON commands to RabbitMQ (`AMQPStreamConnection` / `AMQPSSLConnection` supporting both `RABBITMQ_URL` for CloudAMQP and discrete host/port settings).
  - `EntityCacheService.php` — Centralized versioned-namespace cache manager (`remember()`, `has()`, `invalidate()`, `invalidateAll()`) configured by `config/entity_cache.php` with cross-entity dependency invalidation across `listings`, `categories`, `promotion_plans`, `reviews`, and `users`.
  - `EntityLogService.php` — Centralized entity operation logger writing standardized, sanitized entries (`entity`, `action`, `entity_id`, `actor_id`, `actor_role`, `ip`, `method`, `path`, `details`) to the `entities` stack channel (`entities_file` daily `storage/logs/entities-YYYY-MM-DD.log` + conditional `entities_slack` webhook in `config/logging.php`).
- **`app/Console/Commands/`**
  - `TestSlackLogCommand.php` — Artisan command (`php artisan logs:test-slack`) verifying Slack webhook configuration and sending a test entity log entry.
  - `ConsumeRabbitMqEventsCommand.php` — Per-instance Artisan subscriber (`php artisan rabbitmq:consume-events --instance=...`) binding an exclusive queue to the RabbitMQ `fanout` exchange and invalidating `EntityCacheService::ENTITY_LISTINGS` on `ListingPromoted` events.
  - `ListingService.php` — Core listing CRUD, free-plan quota (`canUserCreateListing`), promotion activation, logical deletion (`status = 'inactiv'` / `'deleted'`), image storage, and delegation to `PromotionPlanService` & `ListingAnalyticsService`.
  - `PromotionPlanService.php` — Dedicated service for `PromotionPlan` CRUD, user active/current plan caching, plan selection, and promotion history.
  - `ListingAnalyticsService.php` — Dedicated service for bulk `home_impression` recording, listing click tracking, and 7-day analytics series.
  - `CategoryService.php` — Injects `CategoryAccessor` & `EntityCacheService`; caches categories (`all`, `active`, `byId`) with cascaded invalidation to `listings` and logging.
  - `ReviewService.php` — Injects `ReviewAccessor` & `EntityCacheService`; caches paginated visible reviews (per page) and listing reviews, filters `is_hidden = true` from public queries, invalidates `reviews` + `listings` on mutations, and logs review creation/moderation/logical hiding.
  - `UserService.php` — Injects `UserAccessor` & `EntityCacheService`; caches user collections, providers, `byId`, and counts; invalidates `users` + `listings` + `reviews` on admin/API/Breeze mutations; handles password hashing, self-deletion guard, API registration/authentication, and logging.
- **`app/Http/Controllers/`**
  - `Controller.php` — Base abstract controller.
  - **`Admin/{Dashboard,User,Listing,Category,Plan}Controller.php`** — Focused admin MVC controllers (dashboard stats, user CRUD & subscriptions, listing CRUD & review moderation, category CRUD, promotion plan CRUD).
  - `ListingController.php` — Web listing index/details (also returns `ListingResource` if `wantsJson()`), `myListings`, `create`/`store`, `edit`/`update`, and free-plan limit enforcement.
  - `ProfileController.php` — Breeze profile edit, update, and account deletion.
  - `ReviewController.php` — Paginated review listing (`index`) and review creation (`create`, `store`).
  - **`Api/AuthController.php`** — JSON REST API controller for Sanctum authentication (`POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`).
  - **`Api/ListingController.php`** — JSON REST API controller for `/api/home`, `/api/categories`, `/api/my-listings`, `/api/listings`, `/api/listings/{id}`, `/api/listings/{id}/own`, `/api/listings/{id}/analytics`, `/api/listings/{id}/promote`, `/api/listings/{id}/toggle-status`, and `DELETE /api/listings/{id}`.
  - **`Api/PlanController.php`** — JSON REST API controller for `GET /api/plans` and `POST /api/plans/select`.
  - **`Api/ReviewController.php`** — JSON REST API controller for `GET /api/reviews`, `POST /api/listings/{id}/reviews`, `PUT /api/reviews/{id}`, and `DELETE /api/reviews/{id}`.
  - **`Auth/*`** — Standard Laravel Breeze auth controllers: `AuthenticatedSessionController.php`, `ConfirmablePasswordController.php`, `EmailVerificationNotificationController.php`, `EmailVerificationPromptController.php`, `NewPasswordController.php`, `PasswordController.php`, `PasswordResetLinkController.php`, `RegisteredUserController.php`, `VerifyEmailController.php`.
- **`app/Http/Middleware/`**
  - `AdminMiddleware.php` — Allows request only if `auth()->check() && auth()->user()->role === 'admin'`; otherwise aborts with `403`.
- **`app/Http/Requests/`**
  - `ProfileUpdateRequest.php` — Validates `name` and unique lowercase `email` for profile updates.
  - `Auth/LoginRequest.php` — Breeze login validation & rate-limiting.
- **`app/Http/Resources/`**
  - `ListingResource.php` — JSON DTO transformer for `Listing`.
  - `ReviewResource.php` — JSON DTO transformer for `Review` (shared across `Api\ReviewController` and `Api\ListingController`).
  - `CategoryResource.php` — JSON DTO transformer for `Category`.
  - `PromotionPlanResource.php` — JSON DTO transformer for `PromotionPlan`.
- **`app/Models/`**
  - `AppNotification.php`, `Category.php`, `Listing.php`, `Offer.php`, `Payment.php`, `Promotion.php`, `PromotionPlan.php`, `Review.php`, `ServiceRequest.php`, `Skill.php`, `StatEvent.php`, `Tag.php`, `User.php`.
- **`app/Providers/`**
  - `AppServiceProvider.php` — Registers `ListingService` as `scoped` in `register()` (with documented `bind` / `scoped` / `singleton` switching) and shares `currentUserPlan` with `layouts.navigation` in `boot()`.
- **`app/View/Components/`**
  - `AppLayout.php` — Renders `layouts.app`.
  - `GuestLayout.php` — Renders `layouts.guest`.
- **`app/ViewModels/`**
  - `ListingViewModel.php` — Presentation wrapper around `Listing` for Blade views.

### `bootstrap/`
- `app.php` — Configures routing (`web.php`, `api.php`, `console.php`, health check `/up`), guest redirect (`auth.required`), and exceptions.
- `providers.php` — Registers `AppServiceProvider`.

### `routes/`
- `web.php` — Public, authenticated, and `/admin` routes.
- `api.php` — Sanctum `/api/user` and `/api/listings` CRUD routes.
- `auth.php` — Breeze guest & authenticated auth routes.
- `console.php` — Default `inspire` Artisan command.

### `database/`
- `migrations/` — 23 migrations (3 Laravel base tables, 12 domain/feature tables, 3 schema/index modification migrations, `personal_access_tokens`).
- `seeders/` — `DatabaseSeeder.php` orchestrating `UserSeeder.php`, `CategorySeeder.php`, `ListingSeeder.php`, and `ReviewSeeder.php`.
- `factories/UserFactory.php` — Standard user factory.
- `database.sqlite` — Local SQLite database file.

### `resources/`
- `css/app.css`, `js/app.js`, `js/bootstrap.js`, `js/lib/dom.js`, `js/lib/api.js`, `js/components/notifications-bell.js` — Frontend asset entry points, shared `window.OmulPotrivit` helpers (`escapeHtml`, `getCsrfToken`, `showFeedback`, `apiFetch`), and the `notificationsBell` Alpine module.
- `views/` — Blade templates (see Section 7 for the full view map).

### `worker/` (Standalone RabbitMQ Worker Application)
- `worker/email-worker.php` — Separate standalone CLI application (`php worker/email-worker.php` or `composer run worker`) connecting directly to RabbitMQ (`omulpotrivit.emails`) with manual `ack`/`nack` without booting the Laravel HTTP framework.
- `worker/PromotionEmailProcessor.php` — Processes `SendPromotionConfirmationEmail` JSON commands, delivering confirmation emails via SMTP (Symfony Mailer) or writing formatted emails to `storage/logs/worker-emails.log`.

### `tests/`
- `TestCase.php`, `Unit/ExampleTest.php`, `Unit/ServiceLifetimeTest.php` (verifies `bind` / `scoped` / `singleton` DI lifetimes), `Feature/ExampleTest.php`, `Feature/ProfileTest.php`, `Feature/ServiceLayerComplexityTest.php`, `Feature/RabbitMqEmailCommandTest.php` (verifies `SendPromotionConfirmationEmailCommand` serialization, RabbitMQ URL/config resolution, `ListingPromoted` command publishing, listener fault isolation, and standalone `PromotionEmailProcessor` execution), `Feature/RabbitMqFanoutEventTest.php` (verifies `ListingPromoted` broadcast to the RabbitMQ `fanout` exchange, multi-instance cache invalidation, and listener fault isolation), `Feature/EntityCachingTest.php` (verifies versioned entity caching, cross-entity invalidation, Breeze hooks, and `views_count` thrashing protection), `Feature/EntityLoggingTest.php` (verifies dedicated `entities` daily channel, structured entity operation logs across all 5 entities, Breeze hooks, and sensitive-field redaction), `Feature/SecurityAndRegressionTest.php` (verifies SPA logout, promotion/quota/image-cap guards, category cycle/delete protection, admin self-protection, and notification unread counts), `Feature/Auth/*` (Breeze default test suite).

### Root Configuration & Docs
- `config/entity_cache.php` (per-entity TTLs and cross-entity cache invalidation dependencies), `config/rabbitmq.php` (RabbitMQ broker & email queue settings), `config/logging.php` (includes dedicated daily `entities` channel), `composer.json`, `package.json`, `vite.config.js`, `tailwind.config.js`, `postcss.config.js`, `phpunit.xml`, `.env.example`, `Dockerfile`, `docker-compose.yml` (RabbitMQ 3 Management broker service), `.dockerignore`, `docker/entrypoint.sh`, `PASI_GENERARE_MODELE_ORM.md`, `README.md`, `docs/LABORATOR_10_DI_LIFETIMES.md` (Romanian Lab 10 Exercise 3 DI lifetimes guide), `docs/DOCUMENTATIE_PROIECT.md` (full technical design, implementation, deployment, and user documentation).

---

## 4. Database Schema & Eloquent Models Map (13 Models + Pivot/Auth Tables)

### Entity-Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ LISTINGS : "provider_id"
    USERS ||--o{ REVIEWS : "author_id"
    USERS ||--o{ REQUESTS : "requester_id"
    USERS ||--o{ OFFERS : "provider_id"
    USERS ||--o{ PROMOTIONS : "user_id"
    USERS ||--o{ PAYMENTS : "user_id"
    USERS ||--o{ STAT_EVENTS : "viewer_id"
    USERS ||--o{ NOTIFICATIONS : "user_id"

    CATEGORIES ||--o{ CATEGORIES : "parent_id"
    CATEGORIES ||--o{ LISTINGS : "category_id"
    CATEGORIES ||--o{ REQUESTS : "category_id"

    LISTINGS ||--o{ REVIEWS : "listing_id"
    LISTINGS }o--o{ SKILLS : "listing_skills"
    LISTINGS ||--o{ PROMOTIONS : "listing_id"
    LISTINGS ||--o{ STAT_EVENTS : "listing_id"

    REQUESTS ||--o{ OFFERS : "request_id"
    REQUESTS ||--o{ PROMOTIONS : "request_id"
    REQUESTS ||--o{ STAT_EVENTS : "request_id"

    PROMOTION_PLANS ||--o{ PROMOTIONS : "plan_id"
    PROMOTIONS ||--o{ PAYMENTS : "promotion_id"
```

### Active vs. Schema-Ready Models

#### A. Actively Used Models (Wired to Controllers, Routes & Views)

| Model (`app/Models/`) | Table | Mass-Assignable (`$fillable`) & Key Columns | Relationships | Notes |
| :--- | :--- | :--- | :--- | :--- |
| `User` | `users` | `name`, `email` (unique), `password` (hashed cast), `phone`, `city`, `avatarUrl`, `role` (default `'user'`, values `'user'`/`'admin'`) | `listings()` (`hasMany` via `provider_id`) | Uses `HasFactory`, `Notifiable` |
| `Category` | `categories` | `name` (unique), `description`, `parent_id` (nullable FK -> `categories.id`, `nullOnDelete`) | `subcategories()`, `parent()`, `listings()` | Recursive parent/child tree |
| `Listing` | `listings` | `provider_id`, `category_id`, `title`, `description` (`longText`), `price` (decimal 10,2), `priceType`, `city`, `imageUrl`, `status` (default `'activ'`), `views_count` (uint, default `0`), `is_featured` (bool, default `false`) | `provider()` (`belongsTo` User), `category()`, `skills()` (`belongsToMany` via `listing_skills`), `reviews()` | Core entity; `views_count` & `is_featured` added in `modify_listings_table` |
| `Review` | `reviews` | `listing_id`, `author_id`, `rating` (unsigned tinyInt), `comment`, `is_hidden` (bool, default `false`) | `listing()`, `author()` (`belongsTo` User) | DB unique constraint on `['listing_id', 'author_id']`; `is_hidden` added later |
| `Tag` | `tags` | `name`, `slug` (unique) | *None defined* | Seeded in `DatabaseSeeder` and read on `/laborator` |

#### B. Schema-Ready / Unwired Domain Models (Migrations & Models Exist, No Controllers/Routes Yet)

| Model (`app/Models/`) | Table | Mass-Assignable (`$fillable`) & Key Columns | Relationships | Notes |
| :--- | :--- | :--- | :--- | :--- |
| `ServiceRequest` | `requests` | `requester_id`, `category_id`, `title`, `description`, `budget` (unsigned decimal 10,2), `city`, `deadline` (date), `status` (default `'activ'`) | `requester()`, `category()`, `offers()` (`hasMany` via `request_id`) | Explicit `protected $table = 'requests';` |
| `Offer` | `offers` | `request_id`, `provider_id`, `message`, `proposedPrice` (decimal 10,2), `status` (default `'in_asteptare'`) | `request()` (`ServiceRequest`), `provider()` (`User`) | DB unique constraint on `['request_id', 'provider_id']` |
| `Skill` | `skills` | `name` (unique) | `listings()` (`belongsToMany` via `listing_skills`) | Uses composite PK pivot `listing_skills` |
| `PromotionPlan` | `promotion_plans` | `name`, `price`, `currency` (default `'RON'`), `durationDays` (uint), `maxItems` (nullable uint) | `promotions()` (`hasMany` via `plan_id`) | Pricing plans for paid promotions |
| `Promotion` | `promotions` | `plan_id`, `user_id`, `listing_id` (nullable), `request_id` (nullable), `startsAt`, `endsAt`, `status` (default `'PENDING'`) | `plan()`, `payment()` (`hasMany(Payment::class, 'promotion_id')`) | Links a plan/user to either a listing or request |
| `Payment` | `payments` | `user_id`, `promotion_id`, `amount` (unsigned decimal), `currency` (default `'RON'`), `method`, `status` (default `'PENDING'`), `providerRef`, `paidAt` | `promotion()` | Tracks Stripe/payment attempts for a `Promotion` |
| `StatEvent` | `stat_events` | `viewer_id` (nullable, `nullOnDelete`), `listing_id` (nullable), `request_id` (nullable), `eventType`, `searchQuery`, `resultPosition` | `viewer()` (`User`) | Impression/view/contact analytics events |
| `AppNotification` | `notifications` | `user_id`, `kind`, `message`, `isRead` (bool, default `false`) | `user()` | Explicit `protected $table = 'notifications';` |

#### C. Pivot & System Migrations (`database/migrations/`)
- `0001_01_01_000000_create_users_table.php` (`users`, `password_reset_tokens`, `sessions`)
- `0001_01_01_000001_create_cache_table.php` (`cache`, `cache_locks`)
- `0001_01_01_000002_create_jobs_table.php` (`jobs`, `job_batches`, `failed_jobs`)
- `2026_10_12_101510_create_listing_skills_table.php` (pivot `listing_skills` with composite PK `['listing_id', 'skill_id']`)
- `2026_10_19_152857_modify_listings_table.php` (alters `listings.description` to `longText`, adds `views_count` & `is_featured`)
- `2026_11_02_172609_add_is_hidden_to_reviews_table.php` (adds `reviews.is_hidden`)
- `2026_11_09_161443_create_personal_access_tokens_table.php` (Sanctum tokens)

---

## 5. Complete Routing Map (Web, Admin, Auth, API)

> **Guest Redirect Behavior (`bootstrap/app.php`):** Unauthenticated users hitting any `auth`-protected route are redirected to `route('auth.required')` (`GET /auth-required` -> `resources/views/auth/auth-required.blade.php`) instead of `/login`.

### 5.1 Public Web Routes (`routes/web.php`)

| Method | URI | Route Name | Handler / Target | View / Behavior |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `home` | `ListingController@home` | Delegates to `ListingService` & `CategoryService` (cached active/featured listings + active categories) -> `welcome.blade.php` |
| `GET` | `/auth-required` | `auth.required` | Closure | Renders `auth/auth-required.blade.php` |

### 5.2 Authenticated Web Routes (`middleware(['auth'])` in `routes/web.php`)

| Method | URI | Route Name | Handler | View / Behavior |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/laborator` | `laborator` | `ListingController@laborator` | Delegates to `CategoryService` & `ListingService` -> `laborator.blade.php` |
| `GET` | `/dashboard` | `dashboard` | Closure (`verified` middleware) | Redirects `role === 'admin'` to `admin.dashboard`; other users to `home` |
| `GET` | `/listings` | `listings.index` | `ListingController@index` | Returns `ListingResource::collection` if `wantsJson()`, else `listings/index.blade.php` (`ListingViewModel` collection) |
| `GET` | `/listings/{id}` | `listings.details` | `ListingController@details` | Constrained by `whereNumber('id')`; returns `ListingResource` if `wantsJson()`, else `listings/details.blade.php` |
| `GET` | `/my-listings` | `listings.my` | `ListingController@myListings` | User's listings (`category`, `reviews`) + `$canCreateMore` -> `listings/my-listings.blade.php` |
| `GET` | `/listings/create` | `listings.create` | `ListingController@create` | Checks `canUserCreateListing()`; renders `listings/create.blade.php` |
| `POST` | `/listings` | `listings.store` | `ListingController@store` | Checks `canUserCreateListing()`, validates, creates via `ListingAccessor`, redirects to `listings.details` |
| `GET` | `/listings/{id}/edit` | `listings.edit` | `ListingController@edit` | Loads listing & categories -> `listings/edit.blade.php` |
| `POST` | `/listings/{id}/edit` | `listings.update` | `ListingController@update` | Validates, updates via `ListingAccessor`, redirects to `listings.details` |
| `GET` | `/reviews` | `reviews.index` | `ReviewController@index` | Paginated (`10`) reviews with `listing` & `author` -> `reviews/index.blade.php` |
| `GET` | `/reviews/create` | `reviews.create` | `ReviewController@create` | Passes all listings -> `reviews/create.blade.php` |
| `POST` | `/reviews` | `reviews.store` | `ReviewController@store` | Validates & creates `Review`, redirects to `reviews.index` |
| `GET` | `/profile` | `profile.edit` | `ProfileController@edit` | Renders `profile/edit.blade.php` |
| `PATCH` | `/profile` | `profile.update` | `ProfileController@update` | Uses `ProfileUpdateRequest`, resets `email_verified_at` if email changed |
| `DELETE` | `/profile` | `profile.destroy` | `ProfileController@destroy` | Validates `current_password`, logs out, deletes user, invalidates session |

### 5.3 Admin Routes (`middleware(['auth', AdminMiddleware::class])->prefix('admin')->name('admin.')`)

| Method | URI | Route Name | Handler | View / Behavior |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/admin` | `admin.dashboard` | `AdminController@dashboard` | Platform user & listing counts via `UserService` & `ListingService` -> `admin/dashboard.blade.php` |
| `GET` | `/admin/users` | `admin.users.index` | `AdminController@index` | Lists users with eager-loaded `listings` -> `admin/users/index.blade.php` |
| `GET` | `/admin/users/create` | `admin.users.create` | `AdminController@createUser` | User create form -> `admin/users/create.blade.php` |
| `POST` | `/admin/users` | `admin.users.store` | `AdminController@storeUser` | Validates & creates user via `UserService` |
| `GET` | `/admin/users/{id}/edit` | `admin.users.edit` | `AdminController@edit` | User edit form -> `admin/users/edit.blade.php` |
| `PUT` | `/admin/users/{id}` | `admin.users.update` | `AdminController@updateUser` | Updates `name`, `email`, `role` (`admin\|user`), `city` |
| `DELETE` | `/admin/users/{id}` | `admin.users.destroy` | `AdminController@destroyUser` | Blocks self-deletion; deletes user via `UserService` |
| `GET` | `/admin/listings` | `admin.listings.index` | `AdminController@listingsIndex` | Lists all listings (`category`, `provider`) -> `admin/listings/index.blade.php` |
| `GET` | `/admin/listings/{id}/edit` | `admin.listings.edit` | `AdminController@editListing` | Listing moderation edit form with `category_id` & `provider_id` dropdowns -> `admin/listings/edit.blade.php` |
| `PUT` | `/admin/listings/{id}` | `admin.listings.update` | `AdminController@updateListing` | Updates `title`, `category_id`, `provider_id`, `status`, `is_featured` |
| `DELETE` | `/admin/listings/{id}` | `admin.listings.destroy` | `AdminController@destroyListing` | Deletes listing |
| `GET` | `/admin/categories` | `admin.categories.index` | `AdminController@categoriesIndex` | Lists categories with parent & listing counts -> `admin/categories/index.blade.php` |
| `GET` | `/admin/categories/create` | `admin.categories.create` | `AdminController@createCategory` | Category create form -> `admin/categories/create.blade.php` |
| `POST` | `/admin/categories` | `admin.categories.store` | `AdminController@storeCategory` | Validates & creates category via `CategoryService` |
| `GET` | `/admin/categories/{id}/edit` | `admin.categories.edit` | `AdminController@editCategory` | Category edit form -> `admin/categories/edit.blade.php` |
| `PUT` | `/admin/categories/{id}` | `admin.categories.update` | `AdminController@updateCategory` | Updates `name`, `description`, `parent_id` via `CategoryService` |
| `DELETE` | `/admin/categories/{id}` | `admin.categories.destroy` | `AdminController@destroyCategory` | Deletes category (if no listings attached) via `CategoryService` |
| `GET` | `/admin/listings/{id}/reviews` | `admin.listings.reviews` | `AdminController@listingReviews` | Lists reviews for listing -> `admin/listings/reviews.blade.php` |
| `PATCH` | `/admin/reviews/{id}/toggle-visibility` | `admin.reviews.toggle` | `AdminController@toggleReviewVisibility` | Toggles `is_hidden` boolean |
| `DELETE` | `/admin/reviews/{id}` | `admin.reviews.destroy` | `AdminController@destroyReview` | Deletes review |
| `GET` | `/admin/plans` | `admin.plans.index` | `AdminController@plansIndex` | Lists platform promotion plans via `ListingService::getPromotionPlans()` -> `admin/plans/index.blade.php` |

### 5.4 Auth Routes (`routes/auth.php`)
- **Guest (`middleware('guest')`):** `register` (`GET`/`POST`), `login` (`GET`/`POST`), `forgot-password` (`GET`/`POST`, `password.request` / `password.email`), `reset-password/{token}` (`GET`, `password.reset`), `reset-password` (`POST`, `password.store`).
- **Authenticated (`middleware('auth')`):** `verify-email` (`verification.notice`), `verify-email/{id}/{hash}` (`verification.verify`), `email/verification-notification` (`verification.send`), `confirm-password` (`password.confirm`), `PUT password` (`password.update`), `POST logout` (`logout`).

### 5.5 REST API Routes (`routes/api.php`, prefixed with `/api`)

| Method | URI | Middleware | Handler | Notes |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | *None* | `Api\AuthController@register` | Registers user via `UserService` & issues Sanctum token (`201`) |
| `POST` | `/api/login` | *None* | `Api\AuthController@login` | Authenticates user via `UserService` & issues Sanctum token (`200` / `401`) |
| `POST` | `/api/logout` | `auth:sanctum` | `Api\AuthController@logout` | Revokes current access token (`200`) |
| `GET` | `/api/user` | `auth:sanctum` | `Api\AuthController@me` | Returns `$request->user()` |
| `GET` | `/api/home` | *None* | `Api\ListingController@home` | Returns featured home listings + active categories |
| `GET` | `/api/categories` | *None* | `Api\ListingController@categories` | Returns all cached categories |
| `GET` | `/api/listings` | *None* | `Api\ListingController@index` | Returns `200` with `ListingResource::collection` |
| `GET` | `/api/listings/{id}` | *None* | `Api\ListingController@show` | Returns `200` with `ListingResource` + visible `reviews`, or `404` JSON |
| `GET` | `/api/plans` | *None* | `Api\ListingController@plans` | Returns cached `PromotionPlan` list (`200` JSON) |
| `POST` | `/api/plans/select` | `auth:sanctum` | `Api\ListingController@selectPlan` | Activates a `PromotionPlan` for the authenticated user and returns updated quotas |
| `GET` | `/api/reviews` | *None* | `Api\ReviewController@index` | Returns paginated visible reviews (`200` JSON) |
| `GET` | `/api/my-listings` | `auth:sanctum` | `Api\ListingController@myListings` | Returns authenticated user's listings, `can_create_more`, `active_plan_id`, and plans |
| `GET` | `/api/listings/{id}/own` | `auth:sanctum` | `Api\ListingController@showOwn` | Returns owner's listing (including inactive) for edit form; enforces ownership (`403`) |
| `GET` | `/api/listings/{id}/analytics` | `auth:sanctum` | `Api\ListingController@analytics` | Returns 7-day home impressions vs. clicks, CTR %, avg home position, and plan priority for promoted owner listings |
| `POST` | `/api/listings` | `auth:sanctum` | `Api\ListingController@store` | Validates, checks quota, & creates via `ListingService`; returns `201` JSON (`403` for admin/quota) |
| `PUT` | `/api/listings/{id}` | `auth:sanctum` | `Api\ListingController@update` | Partial (`sometimes\|required`) update via `ListingService` with ownership check; returns `200`, `403`, or `404` |
| `POST` | `/api/listings/{id}/promote` | `auth:sanctum` | `Api\ListingController@promote` | Promotes owner's listing via `ListingService::promoteListing()`; returns `200`, `403`, `404`, or `422` |
| `PATCH` | `/api/listings/{id}/toggle-status` | `auth:sanctum` | `Api\ListingController@toggleStatus` | Toggles owner's listing between `'activ'` and `'inactiv'` via `ListingService::toggleListingStatus()` |
| `DELETE` | `/api/listings/{id}` | `auth:sanctum` | `Api\ListingController@destroy` | Permanent (`confirm_delete=delete`) or logical deletion (`status = 'inactiv'`) of owner's listing |
| `DELETE` | `/api/listings/{id}/images/{imageId}` | `auth:sanctum` | `Api\ListingController@destroyImage` | Deletes a gallery image owned by the listing provider (or admin) |
| `POST` | `/api/listings/{id}/reviews` | `auth:sanctum` | `Api\ReviewController@store` | Creates review for active listing via `ReviewService` (`201` / `422` duplicate) |
| `PUT` | `/api/reviews/{id}` | `auth:sanctum` | `Api\ReviewController@update` | Updates author's own review (`200` / `403`) |
| `DELETE` | `/api/reviews/{id}` | `auth:sanctum` | `Api\ReviewController@destroy` | Deletes author's own review (`200` / `403`) |

---

## 6. Business Logic, Data Access & Presentation Layers

### Data Access Layer (`app/Accessors/`)
- **`CategoryAccessor`** (`app/Accessors/CategoryAccessor.php`):
  - `getAll(): Collection` — `Category::with('listings')->get()`
  - `getById(int|string $id): ?Category` — `Category::with('listings')->find($id)`
  - `create(array $data): Category`
  - `update(int|string $id, array $data): bool`
  - `delete(int|string $id): bool`
- **`ListingAccessor`** (`app/Accessors/ListingAccessor.php`):
  - `getAll(): Collection` — `Listing::with('category')->get()`
  - `getById(int|string $id): ?Listing` — `Listing::with('category')->find($id)`
  - `getByCategoryId(int|string $categoryId): Collection` — `Listing::where('category_id', $categoryId)->get()`
  - `create(array $data): Listing` / `addEntity(array $data): Listing`
  - `update(int|string $id, array $data): bool` / `updateEntity(int|string $id, array $data): bool`
  - `delete(int|string $id): bool`

### ViewModel (`app/ViewModels/ListingViewModel.php`)
Transforms a `Listing` Eloquent model into read-only display properties for Blade templates:
- `int $id`
- `string $title`
- `string $description`
- `string $priceFormatted` — `number_format($listing->price, 2) . ' RON'`
- `string $priceType` — `ucfirst($listing->priceType ?? 'fix')`
- `string $city` — `$listing->city ?? 'Nespecificat'`
- `string $categoryName` — `$listing->category ? $listing->category->name : 'Fără categorie'`
- `bool $isFeatured` — `(bool) $listing->is_featured`
- `string $status` — `ucfirst($listing->status ?? 'activ')`

### API Resource / DTO (`app/Http/Resources/ListingResource.php`)
Transforms a `Listing` model into a localized Romanian JSON payload:
- Keys: `id`, `titlu`, `descriere`, `pret`, `pret_afisat` (`"X.XX RON"`), `tip_pret`, `tip_pret_raw`, `oras`, `category_id`, `categorie`, `provider_id`, `este_promovat` (bool), `status`, `views_count`.

### Key Business Rules
1. **Free vs. Promoted Listing Quota (`ListingController::canUserCreateListing()`):**
   - Users with `0` listings may create 1 free listing.
   - Once a user has `>= 1` listing, creating another listing is permitted **only** if at least one of their existing listings has `is_featured = true`. Otherwise `create()` and `store()` redirect to `listings.my` with an error flash message.
2. **Analytics Gating (`resources/views/listings/my-listings.blade.php`):**
   - When `$listing->is_featured` is `true`, the card displays performance metrics (`views_count`, review count, average rating, search rank).
   - When `$listing->is_featured` is `false`, statistics are hidden behind a locked banner prompting the user to promote the listing via `listings.edit`.

---

## 7. Views & Frontend Map (`resources/views/`)

### Layout & Navigation Hierarchy
- **`layouts/app.blade.php`** (`<x-app-layout>` via `AppLayout.php`): Main authenticated shell; includes `layouts/navigation.blade.php`, optional `$header` slot, and `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
- **`layouts/navigation.blade.php`**: Top navigation with links to `home`, `listings.index`, `listings.my`, `listings.create`, conditional `admin.dashboard` (when `Auth::user()?->role === 'admin'`), and user dropdown (`profile.edit`, `logout`).
- **`layouts/guest.blade.php`** (`<x-guest-layout>` via `GuestLayout.php`): Centered card shell used for auth pages and `auth/auth-required.blade.php`.
- **`components/admin-nav.blade.php`** (`<x-admin-nav :breadcrumbs="..." />`): Admin sub-navigation bar linking `admin.dashboard`, `admin.users.index`, `admin.listings.index`, public site shortcut (`url('/')`), and optional breadcrumbs.
- **`components/{alert,validation-errors,badge,confirm-delete-modal,listing-card}.blade.php`**: Shared application UI components for flash alerts, validation error summaries, status/featured badges, Jira-style delete confirmation modals, and listing cards.
- **`components/*`**: Standard Breeze Blade UI components (`application-logo`, `auth-session-status`, `danger-button`, `dropdown`, `dropdown-link`, `input-error`, `input-label`, `modal`, `nav-link`, `primary-button`, `responsive-nav-link`, `secondary-button`, `text-input`).

### Page Views & Styling Split

| View Path | Layout / Styling | Controller / Route |
| :--- | :--- | :--- |
| `welcome.blade.php` | Standalone Tailwind (`@vite`) + client-side `fetch('/api/home')` | `GET /` (`home`) |
| `auth/auth-required.blade.php` | `<x-guest-layout>` (Tailwind) | `GET /auth-required` (`auth.required`) |
| `auth/{login,register,forgot-password,reset-password,confirm-password,verify-email}.blade.php` | `<x-guest-layout>` (Tailwind) | `routes/auth.php` |
| `profile/edit.blade.php` + `profile/partials/*` | `<x-app-layout>` (Tailwind) | `ProfileController@edit` |
| `listings/index.blade.php` | `<x-app-layout>` (Tailwind) + client-side `fetch('/api/listings', '/api/categories')` | `ListingController@index` |
| `listings/details.blade.php` | `<x-app-layout>` (Tailwind) + client-side `fetch('/api/listings/{id}', '/api/reviews')` | `ListingController@details` |
| `listings/my-listings.blade.php` | `<x-app-layout>` (Tailwind) + quota summary + client-side `fetch('/api/listings/*')` | `ListingController@myListings` |
| `plans/index.blade.php` | `<x-app-layout>` (Tailwind) + price-tiered list + client-side `fetch('/api/plans', 'POST /api/plans/select')` | `ListingController@plans` (`/my-plan`) |
| `listings/create.blade.php` | `<x-app-layout>` (Tailwind) + client-side `fetch('/api/categories', 'POST /api/listings')` | `ListingController@create` |
| `listings/edit.blade.php` | `<x-app-layout>` (Tailwind) + client-side `fetch('/api/listings/{id}/own', 'PUT /api/listings/{id}')` | `ListingController@edit` |
| `reviews/index.blade.php` | `<x-app-layout>` (Tailwind) + client-side `fetch('/api/reviews')` | `ReviewController@index` |
| `reviews/create.blade.php` | `<x-app-layout>` (Tailwind) + client-side `fetch('/api/listings', 'POST /api/listings/{id}/reviews')` | `ReviewController@create` |
| `laborator.blade.php` | `<x-app-layout>` (Tailwind) | `GET /laborator` |
| `admin/dashboard.blade.php` | `<x-app-layout>` + `<x-admin-nav>` | `AdminController@dashboard` |
| `admin/users/index.blade.php`, `admin/users/create.blade.php`, `admin/users/edit.blade.php`, `admin/users/_form.blade.php` | `<x-app-layout>` + `<x-admin-nav>` | `Admin\UserController@index`, `create`, `edit` |
| `admin/listings/index.blade.php`, `admin/listings/edit.blade.php`, `admin/listings/reviews.blade.php` | `<x-app-layout>` + `<x-admin-nav>` | `AdminController@listingsIndex`, `editListing`, `listingReviews` |
| `admin/categories/index.blade.php`, `admin/categories/create.blade.php`, `admin/categories/edit.blade.php` | `<x-app-layout>` + `<x-admin-nav>` | `AdminController@categoriesIndex`, `createCategory`, `editCategory` |
| `dashboard.blade.php` | `<x-app-layout>` (Tailwind) | *Currently unused* (`GET /dashboard` redirects to `admin.dashboard` or `home`) |

---

## 8. Seeded Test Accounts & Development Commands

### Seeded Data (`database/seeders/DatabaseSeeder.php`)
Orchestrates modular seeders (`UserSeeder`, `CategorySeeder`, `ListingSeeder`, `ReviewSeeder`). All seeded users share the password **`parola123`**:
- **Users (15):**
  - **Admin:** `eduard@master.usv` (`Eduard-Valentin Aparaschivei`, `role: 'admin'`, Suceava, 2 IT listings)
  - **Core test users:** `andrei@example.com` (`Andrei Popescu`, Suceava, Pro plan), `maria@example.com` (`Maria Ionescu`, Botoșani, Business plan)
  - **12 additional Romanian users** across Iași, Cluj-Napoca, București, Brașov, Timișoara, Suceava, Sibiu, Oradea, Constanța, and Botoșani (including free-plan 1-listing users and 0-listing client accounts for quota & review testing)
- **Categories (12):** 8 top-level (`IT & Programare`, `Gaming & Game Dev`, `Gastronomie`, `Curățenie & Casă`, `Design & Foto-Video`, `Educație & Meditații`, `Auto & Transport`, `Sănătate & Fitness`) + 4 subcategories (`Dezvoltare Web & Mobile`, `Meditații IT & Rețelistică`, `Instalații & Reparații`, `Fotografie & Editare Video`)
- **Listings (40):** 36 active (8 promoted with active `Pro 7 Days` / `Business 30 Days` `Promotion` records and 7-day `StatEvent` analytics) + 4 logically deleted (`status: 'inactiv'`)
- **Reviews (20):** 18 visible + 2 hidden (`is_hidden: true`) for admin moderation testing
- **Tags (10):** `Programare`, `Gaming`, `Remote`, `La Domiciliu`, `Meditații`, `Design`, `Foto-Video`, `Reparații`, `Transport`, `Fitness`
- **Promotion Plans (3):** `Free` (`0.00 RON`, `0` days, `1` item), `Pro 7 Days` (`29.00 RON`, `7` days, `5` items), `Business 30 Days` (`79.00 RON`, `30` days, unlimited)

### Common Commands
```powershell
# Initial setup (composer, .env, key, migrate, npm install & build)
composer run setup

# Start full dev environment (php artisan serve, queue, pail logs, vite)
composer run dev

# Rebuild database and seed test data
php artisan migrate:fresh --seed

# Run test suite
composer run test

# Build frontend assets for production
npm run build
```

---

## 9. Known Quirks, Pitfalls & Future Roadmap for AI Agents

1. **Resolved in Services Layer Refactor:**
   - `ReviewController@store` now uses `auth()->id()` instead of hardcoded `1`, and `ReviewController@index` / `ListingAccessor::getByUserId()` filter out `is_hidden = true` reviews.
   - `ListingController@edit` and `update` now enforce ownership (`$listing->provider_id === auth()->id()`) or `admin` role.
   - `GET /` now routes through `ListingController@home` -> `ListingService` & `CategoryService`.
4. **Route Ordering & `whereNumber('id')` Constraint (`routes/web.php`):**
   - `GET /listings/{id}` is declared at line 58 *before* `GET /listings/create` at line 72, relying on `->whereNumber('id')` so `/listings/create` is not captured as `{id}`. Keep `->whereNumber('id')` intact (or move `/listings/create` above `/listings/{id}`) when refactoring routes.
   - Note HTTP methods for updates differ across layers: web user edit uses `POST /listings/{id}/edit`, admin uses `PUT /admin/listings/{id}`, and API uses `PUT /api/listings/{id}`.
5. **Hybrid MVC (Admin) + Client-Side API (User Section):**
   - `/admin/*` routes remain 100% server-side MVC (`AdminController` + Blade forms).
   - Normal user sections (`welcome`, `listings/*`, `reviews/*`) render Tailwind Blade shells and interact client-side via `fetch()` against Sanctum-protected `/api/*` endpoints (`Api\AuthController`, `Api\ListingController`, `Api\ReviewController`). `POST /api/listings` and `PUT /api/listings/{id}` enforce `auth:sanctum` and ownership/role checks.
6. **Migration `down()` Table Name Mismatches:**
   - `2026_10_12_100647_create_service_requests_table.php` creates table `requests`, but `down()` calls `Schema::dropIfExists('service_requests')`.
   - `2026_10_12_102151_create_app_notifications_table.php` creates table `notifications`, but `down()` calls `Schema::dropIfExists('app_notifications')`.
7. **Unwired Domain Modules (Ready for Feature Expansion):**
   - Models and migrations already exist for `ServiceRequest` + `Offer` (reverse-marketplace requests and bids), `Skill` + `listing_skills`, `PromotionPlan` + `Promotion` + `Payment`, `StatEvent`, and `AppNotification`. When implementing these features, wire them to new Accessors/Controllers rather than recreating tables.
