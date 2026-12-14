# Documentație Tehnică și de Utilizare — *Omul Potrivit*

> **Platformă Marketplace pentru Servicii Locale**  
> **Tehnologii principale:** PHP 8.2+ · Laravel 12 · Eloquent ORM · Laravel Sanctum · Laravel Reverb · Blade · Tailwind CSS · Alpine.js · Vite · SQLite / MySQL / PostgreSQL

---

## 1. Proiectare

### 1.1. Paradigme utilizate

Aplicația **Omul Potrivit** combină un set coerent de paradigme software moderne, aplicate consecvent pe întreg codul sursă:

1. **Arhitectură stratificată pe 4 niveluri (4-Layer Architecture — `Controller → Service → Accessor → Model`):**
   - Separare strictă a responsabilităților între stratul HTTP (`app/Http/Controllers/`), logica de business (`app/Services/`), accesul la date / DAL (`app/Accessors/`) și reprezentarea entităților (`app/Models/`).
2. **Arhitectură hibridă MVC + REST API:**
   - **MVC clasic (Server-Side Rendering cu Blade):** utilizat pentru panoul de administrare (`/admin/*`), autentificare (Laravel Breeze) și scheletul paginilor web.
   - **REST API JSON (cu Laravel Sanctum — `statefulApi` + Bearer Tokens):** expus sub `/api/*` (`routes/api.php`), consumat dinamic din interfața utilizator prin `fetch` (`resources/js/lib/api.js`) pentru operațiuni interactive fără reîncărcarea paginii (promovare anunțuri, comutare status, selecție planuri, recenzii, grafice analytics, notificări) și disponibil pentru clienți externi (aplicații mobile / SPA).
3. **ORM Code First (Eloquent Active Record + Migrări versionate):**
   - Schema bazei de date este definită declarativ în cod PHP prin **23 de migrări** (`database/migrations/`), împreună cu **14 modele Eloquent** (`app/Models/`) și seedere modulare (`database/seeders/`).
   - Proiectul documentează comparativ și abordarea **ORM Database First** (reverse-engineering din MySQL, descrisă în `PASI_GENERARE_MODELE_ORM.md`), dar fluxul activ și reproductibil al aplicației este **Code First**, garantând sincronizarea automată a schemei între medii (SQLite, MySQL, PostgreSQL).
4. **Dependency Injection (Inversion of Control — Container IoC Laravel):**
   - Toate dependențele dintre controllere, servicii, listeneri și accesori sunt injectate prin constructor (*Constructor Injection*).
   - Durata de viață a serviciilor (`bind` / Transient, `scoped` / Scoped, `singleton` / Singleton) este configurată explicit în `app/Providers/AppServiceProvider.php` și verificată prin teste unitare (`tests/Unit/ServiceLifetimeTest.php`).
5. **Arhitectură orientată pe evenimente (Event-Driven Architecture) și Real-Time Broadcasting:**
   - Operațiunile cheie de domeniu emit evenimente decuplate (`ListingPromoted`, `ReviewCreated`), procesate de consumatori independenți (`SendPromotionNotification`, `RecordPromotionStatEvent`, `SendReviewNotification`).
   - Notificările nou create declanșează evenimentul `NotificationCreated` (`ShouldBroadcastNow`), transmis în timp real prin **Laravel Reverb** (WebSockets) pe canale private autentificate (`private-App.Models.User.{id}`).
6. **Pattern-uri de prezentare și mapare a datelor (ViewModel & DTO / API Resources):**
   - `ListingViewModel` (`app/ViewModels/ListingViewModel.php`) izolează formatarea datelor pentru template-urile Blade (preț formatat, etichete implicite, galerie imagini).
   - Clasele `JsonResource` (`ListingResource`, `ReviewResource`, `CategoryResource`, `PromotionPlanResource`) acționează ca mappere DTO explicite între modelele Eloquent și contractul JSON al API-ului.

---

### 1.2. De ce au fost alese aceste paradigme?

| Paradigmă | Motivația alegerii în contextul *Omul Potrivit* |
| :--- | :--- |
| **4-Layer (`Controller → Service → Accessor → Model`)** | Previne fenomenul de „Fat Controllers” și cuplarea directă cu Eloquent. Permite refolosirea aceleiași logici de business (cote gratuite, promovări, cache, logging) atât din controllerele Web, cât și din cele API și din panoul Admin, fără duplicare și cu testabilitate ridicată. |
| **Hibrid MVC + REST API** | Panoul de administrare necesită formulare CRUD robuste și rapide de întreținut (MVC server-side), în timp ce zona utilizatorului (promovare anunțuri, comutare status, recenzii, clopoțel notificări, statistici 7 zile) beneficiază de UX fluid prin API REST. În plus, autentificarea duală Sanctum (sesiuni cookie `statefulApi` + token-uri Bearer) permite extinderea imediată către o aplicație mobilă. |
| **ORM Code First (Eloquent + Migrări)** | Oferă versionare completă a schemei bazei de date în Git, rulare automată în CI/CD și Docker (`php artisan migrate --force`), portabilitate între SQLite (dezvoltare/teste rapide) și MySQL/PostgreSQL (producție), precum și definirea clară a relațiilor, indecșilor și cast-urilor de tip. |
| **Dependency Injection (IoC)** | Elimină instanțierile hardcodate (`new ...`), facilitează înlocuirea implementărilor (ex. mocking în teste) și controlează precis ciclul de viață al serviciilor (`singleton` pentru `EntityCacheService` / `EntityLogService`, `scoped` per cerere pentru `ListingService` / `PromotionPlanService`). |
| **Event-Driven + WebSockets (Reverb)** | Decuplează efectele secundare (crearea notificărilor in-app, salvarea evenimentelor de analytics, broadcast-ul live) de fluxul principal de promovare sau recenzare. Adăugarea unui nou consumator (ex. trimitere email) nu necesită modificarea serviciului care emite evenimentul. |
| **ViewModel & API Resources** | Previne expunerea accidentală a coloanelor interne ale bazei de date în JSON/Blade, elimină logica de formatare din view-uri și previne interogările N+1 prin verificarea `relationLoaded()` / `whenLoaded()`. |

---

### 1.3. Arhitectura aplicației

Aplicația este structurată modular, cu flux unidirecțional de dependențe de la interfața client până la persistență și procesare asincronă/evenimente:

```mermaid
flowchart TD
    Client["Client Browser / Mobile\n(Blade + Tailwind + Alpine.js + Echo WS + fetch)"]

    subgraph HTTP["Stratul HTTP & Securitate"]
        Routes["Routing\n(web.php, api.php, auth.php, channels.php)"]
        MW["Middleware\n(auth, auth:sanctum, AdminMiddleware, throttle)"]
    end

    subgraph Presentation["Stratul de Controlere & Prezentare"]
        WebCtrl["Web Controllers\n(ListingController, ReviewController, ProfileController)"]
        AdminCtrl["Admin Controllers\n(Dashboard, User, Listing, Category, Plan)"]
        ApiCtrl["API Controllers\n(Auth, Listing, Plan, Review, Notification)"]
        VM["ViewModels & API Resources\n(ListingViewModel, *Resource)"]
    end

    subgraph Business["Business Layer (app/Services/)"]
        LS["ListingService"]
        PPS["PromotionPlanService"]
        LAS["ListingAnalyticsService"]
        CS["CategoryService"]
        RS["ReviewService"]
        US["UserService"]
        NS["NotificationService"]
        ECS["EntityCacheService"]
        ELS["EntityLogService"]
    end

    subgraph Events["Event Bus & Real-Time"]
        Ev["Domain Events\n(ListingPromoted, ReviewCreated)"]
        List["Listeners\n(SendPromotionNotification, RecordPromotionStatEvent, SendReviewNotification)"]
        Reverb["Laravel Reverb (WebSockets)\nNotificationCreated"]
    end

    subgraph DAL["Data Access Layer (app/Accessors/)"]
        Acc["8 Accessors\n(Listing, ListingImage, Category, PromotionPlan,\nReview, User, StatEvent, AppNotification)"]
    end

    subgraph Storage["Persistență & Infrastructură"]
        Models["14 Modele Eloquent (app/Models/)"]
        DB[("Baza de date\n(SQLite / MySQL / PostgreSQL)")]
        Cache[("Cache Store\n(Database / Redis)")]
        Logs["Fișiere Log Zilnice\n(entities-YYYY-MM-DD.log) + Slack"]
        FS["Public Disk\n(storage/app/public/listings/)"]
    end

    Client --> Routes --> MW
    MW --> WebCtrl & AdminCtrl & ApiCtrl
    WebCtrl & ApiCtrl --> VM
    WebCtrl & AdminCtrl & ApiCtrl --> LS & PPS & LAS & CS & RS & US & NS

    LS & PPS & CS & RS & US --> ECS & ELS
    LS & RS --> Ev --> List
    List --> NS & LAS
    NS --> Reverb --> Client

    LS & PPS & LAS & CS & RS & US & NS --> Acc
    Acc --> Models --> DB
    ECS --> Cache
    ELS --> Logs
    LS --> FS
```

#### Interacțiunea modulelor pe un flux complet (exemplu: promovarea unui anunț)

1. **Interfața client (`resources/views/listings/my-listings.blade.php`):** utilizatorul apasă „Promovează”, iar clientul trimite `POST /api/listings/{id}/promote` cu `plan_id` și header-ul CSRF/Sanctum.
2. **Routing & Middleware (`routes/api.php`):** middleware-ul `auth:sanctum` autentifică sesiunea sau token-ul Bearer.
3. **Controller (`Api\ListingController::promote`):** validează `plan_id`, verifică existența anunțului și proprietarul, interoghează `ListingService::checkPromotionPlanLimit()` și apelează `ListingService::promoteListing()`.
4. **Business Layer (`ListingService`):** verifică validitatea planului (non-șters, non-ascuns), execută într-o tranzacție `DB::transaction()` actualizarea anunțului (`is_featured = true`, `status = 'activ'`) și salvarea promoției + plății prin `PromotionPlanAccessor::recordUserPromotion()`. Invalidează cache-ul versionat (`EntityCacheService`) și înregistrează operațiunea în `EntityLogService`.
5. **Evenimente decuplate (`ListingPromoted`):**
   - `SendPromotionNotification` delegă către `NotificationService::createNotification()`, care salvează notificarea în `notifications` și transmite `NotificationCreated` live prin **Laravel Reverb** către clopoțelul din bara de navigare (`notifications-bell.js`).
   - `RecordPromotionStatEvent` delegă către `ListingAnalyticsService::recordPromotionEvent()`, care înregistrează evenimentul `'promovare'` în `stat_events`.
6. **Răspuns DTO:** controller-ul serializează anunțul actualizat prin `ListingResource` împreună cu cotele actualizate (`getUserQuotas`), iar interfața actualizează badge-urile și graficul analytics fără reîncărcarea paginii.

---

## 2. Implementare

### 2.1. Business Layer — explicat

Stratul de business (`app/Services/`) conține **9 servicii specializate**, fiecare cu responsabilități clar delimitate și injectate prin constructor:

1. **`ListingService` (`app/Services/ListingService.php`):**
   - **Regula cotei planului gratuit:** fiecare utilizator poate avea cel mult **1 anunț gratuit activ** (`is_featured = false`, `status = 'activ'`). Crearea unui al doilea anunț gratuit sau reactivarea unui anunț inactiv care ar depăși cota este blocată (`canUserCreateListing()`, `toggleListingStatus()`).
   - **Promovare & cote de plan (`getUserQuotas()`, `checkPromotionPlanLimit()`, `promoteListing()`):** validează că planul există, nu este șters logic (`is_deleted = false`) și nu este ascuns (`is_hidden = false`), verifică limita `maxItems` (sau nelimitat pentru `maxItems = null`), împiedică ocolirea cotei gratuite la retrogradarea unui anunț promovat și execută atomic actualizarea anunțului + înregistrarea promoției/plății.
   - **Autorizare fail-closed (`authorizeListingAction()`):** verifică centralizat existența anunțului și permisiunea (`$isAdmin` sau proprietarul `provider_id === $actingUserId`), eliminând câmpurile privilegiate (`is_featured`, `provider_id`, `status`, `views_count`) pentru non-admini și jurnalizând încercările neautorizate.
   - **Ștergere logică pe 2 niveluri:** dezactivare temporară (`status = 'inactiv'` prin `deleteListing()` / `toggleListingStatus()`) și ștergere logică definitivă (`status = 'deleted'` prin `markListingAsDeleted()`, care închide automat promoțiile active și păstrează istoricul financiar/analytics).
   - **Management sigur al galeriei de imagini:** impune limita totală de **8 imagini per anunț** (`MAX_IMAGES_PER_LISTING`), șterge fișierele încărcate în caz de excepție DB la `uploadListingImages()` și șterge rândul DB înaintea fișierului de pe disc la `deleteListingImage()`.
   - **Mod previzualizare Admin (`getAdminPreviewMockupListings()`):** furnizează anunțuri nepersistate (cu relații `category`, `images`, `provider`, `reviews` pre-populate) pentru ca administratorul să poată inspecta UI-ul utilizatorului fără a altera date reale.

2. **`PromotionPlanService` (`app/Services/PromotionPlanService.php`):**
   - Gestionează CRUD-ul planurilor (`Free`, `Pro 7 Days`, `Business 30 Days` etc.), comutarea vizibilității (`is_hidden`) și ștergerea logică (`is_deleted`).
   - Determină planul curent al utilizatorului (`getUserCurrentPlan()`), ignorând promoțiile expirate (`endsAt <= now()`) și folosind `getByIdIncludingDeleted()` pentru a nu retrograda abonații activi atunci când un plan vechi este retras din ofertă.
   - Activează abonamentele selectate (`selectUserPlan()`) cu înregistrare automată a plății și invalidarea cache-ului.

3. **`ListingAnalyticsService` (`app/Services/ListingAnalyticsService.php`):**
   - Înregistrează bulk afișările pe pagina principală (`recordHomeImpressions()` cu `resultPosition` 1..6) și accesările paginii de detalii (`recordListingClick()`), excluzând propriile vizualizări ale proprietarului.
   - Calculează seria zilnică pe 7 zile (`getListingAnalytics()`), rata de click (`ctr_percent`, plafonată corect la `100%`) și poziția medie pe Home, utilizând o singură amprentă temporală (`$now`) și constantele din `StatEvent`.

4. **`CategoryService` (`app/Services/CategoryService.php`):**
   - Administrează categoriile ierarhice (`parent_id`), previne crearea de cicluri în arbore (`getSelfAndDescendantIds()`, validat în `updateCategory()` și `getParentCandidatesFor()`).
   - Blochează ștergerea unei categorii dacă are listări asociate (inclusiv cele cu `status = 'deleted'`) sau cereri de servicii (`hasAnyListings()`, `hasServiceRequests()`), protejând integritatea istoricului și a plăților împotriva ștergerilor în cascadă.

5. **`ReviewService` (`app/Services/ReviewService.php`):**
   - Verifică eligibilitatea direct în baza de date (`checkReviewEligibility()` + `ReviewAccessor::existsByListingAndAuthor()`): anunțul trebuie să fie activ, autorul nu poate fi proprietarul anunțului și nu poate exista o recenzie duplicat.
   - Emite `ReviewCreated` la creare, restricționează actualizările autorului la `['rating', 'comment']`, blochează editarea recenziilor ascunse de moderatori și expune operații de moderare logică (`toggleVisibility()`, `hideReview()`).

6. **`UserService` (`app/Services/UserService.php`):**
   - Centralizează gestionarea utilizatorilor pentru Admin, API Sanctum și Laravel Breeze (înregistrare, autentificare, actualizare profil cu filtrare strictă a câmpurilor permise, schimbare/resetare parolă cu revocarea token-urilor Sanctum, verificare email cu invalidare cache).
   - Protejează integritatea administrării prin blocarea auto-ștergerii și a auto-retrogradării rolului de administrator, și oferă rutarea unificată post-autentificare (`homeRouteFor()`).

7. **`NotificationService` (`app/Services/NotificationService.php`):**
   - Centralizează crearea notificărilor (`createNotification()`), marcarea ca citite, ștergerea și calculul exact în baza de date al notificărilor necitite (`countUnread()`).
   - Încapsulează transmiterea `NotificationCreated::dispatch()` într-un bloc `try/catch`, astfel încât indisponibilitatea serverului WebSocket (Reverb) să nu provoace erori HTTP 500 în fluxurile de business.

8. **`EntityCacheService` (`app/Services/EntityCacheService.php`):**
   - Implementează un sistem centralizat de **cache versionat** pe 5 namespace-uri (`listings`, `categories`, `promotion_plans`, `reviews`, `users`), configurat în `config/entity_cache.php`.
   - Utilizează operații atomice (`Cache::add` + `Cache::increment`) și **invalidare tranzitivă** (parcurgere BFS a grafului de dependențe) pentru a garanta prospețimea datelor fără `Cache::flush()`.

9. **`EntityLogService` (`app/Services/EntityLogService.php`):**
   - Scrie intrări structurate (`entity`, `action`, `entity_id`, `actor_id`, `actor_role`, `ip`, `method`, `path`, `details`) pe canalul dedicat zilnic `entities` (`storage/logs/entities-YYYY-MM-DD.log`, retenție 14 zile) și opțional pe Slack prin variabila separată `LOG_ENTITIES_SLACK_WEBHOOK_URL`.
   - Rezolvă corect actorul atât din garda `web`, cât și din garda `sanctum`, și maschează recursiv orice cheie care conține `password`, `token`, `secret`, `api_key` sau `authorization` cu `[REDACTED]`.

---

### 2.2. Librării suplimentare utilizate

#### Backend (`composer.json`)

| Pachet | Versiune | Rol în aplicație |
| :--- | :--- | :--- |
| `laravel/framework` | `^12.0` | Framework-ul PHP principal (Routing, Eloquent ORM, IoC Container, Cache, Logging, Validation, Events, Queues). |
| `laravel/sanctum` | `*` | Autentificare duală API: sesiuni stateful bazate pe cookie-uri pentru SPA/Blade (`statefulApi`) și token-uri Bearer personale (`personal_access_tokens`). |
| `laravel/reverb` | `^1.0` | Server WebSocket nativ Laravel pentru transmiterea în timp real a notificărilor (`NotificationCreated`) pe canale private. |
| `laravel/breeze` | `^2.4` (dev) | Schelet de autentificare web (login, register, resetare parolă, verificare email, profil) integrat cu Blade și Tailwind CSS. |
| `laravel/tinker` | `^2.10.1` | Consolă REPL interactivă pentru inspectarea modelelor, serviciilor și cache-ului. |
| `phpunit/phpunit` | `^11.5.50` (dev) | Motor de testare automată (87 de teste, 461 de aserțiuni unitare și de integrare). |
| `mockery/mockery` | `^1.6` (dev) | Librărie de mocking pentru izolarea dependențelor în teste. |
| `fakerphp/faker` | `^1.23` (dev) | Generare de date sintetice pentru `UserFactory` și teste. |
| `laravel/pint` | `^1.24` (dev) | Formatter de cod PHP conform standardelor PSR-12 / Laravel. |
| `laravel/pail` | `^1.2.2` (dev) | Vizualizare live în terminal a logurilor aplicației. |
| `laravel/sail` | `^1.41` (dev) | Mediu opțional Docker Compose pentru dezvoltare locală. |
| `nunomaduro/collision` | `^8.6` (dev) | Raportare detaliată și lizibilă a erorilor CLI / PHPUnit. |

#### Frontend (`package.json`)

| Pachet | Versiune | Rol în aplicație |
| :--- | :--- | :--- |
| `tailwindcss` & `@tailwindcss/forms` | `^3.1.0` / `^0.5.2` | Framework CSS utility-first și stilizare consistentă a formularelor în toate paginile Blade. |
| `alpinejs` | `^3.4.2` | Reactivitate ușoară în Blade (meniu navigare, dropdown-uri, modulul interactiv `notificationsBell`). |
| `laravel-echo` & `pusher-js` | `^2.6.3` / `^8.6.0` | Client WebSocket în browser conectat la Laravel Reverb pentru recepția notificărilor live. |
| `vite` & `laravel-vite-plugin` | `^7.0.7` / `^2.0.0` | Bundler rapid cu HMR în dezvoltare și optimizare asset-uri CSS/JS pentru producție. |
| `axios` | `^1.11.0` | Client HTTP preconfigurat cu header-ul `X-Requested-With` în `resources/js/bootstrap.js`. |
| `concurrently` | `^9.0.1` | Rularea simultană a celor 4 procese de dezvoltare (`server`, `queue`, `vite`, `reverb`) prin `composer run dev`. |

---

### 2.3. Secțiuni de cod sau abordări deosebite

#### 1. Cache versionat atomic cu invalidare tranzitivă cross-entity

În loc de ștergerea manuală a zeci de chei dinamice (ex. `reviews:page:1`, `listings:home:6`, `listings:user:5:all`), `EntityCacheService` încorporează un număr de versiune în fiecare cheie (`entity_cache:{entity}:v{version}:{subKey}`). La orice mutație, versiunea entității și a tuturor dependențelor sale tranzitive (calculate prin BFS) este incrementată atomic cu `Cache::increment()`, invalidând instantaneu toate cheile asociate:

```php
// app/Services/EntityCacheService.php
public function invalidate(string $entity, array $context = []): array
{
    $allDependencies = config('entity_cache.dependencies', []);
    $targets = [];
    $queue = [$entity];

    while (!empty($queue)) {
        $current = array_shift($queue);
        if (in_array($current, $targets, true)) {
            continue;
        }
        $targets[] = $current;

        foreach ((array) ($allDependencies[$current] ?? []) as $dep) {
            if (!in_array($dep, $targets, true)) {
                $queue[] = $dep;
            }
        }
    }

    foreach ($targets as $target) {
        $this->bumpVersion($target);
    }

    return $targets;
}

protected function bumpVersion(string $entity): int
{
    $versionKey = $this->versionKey($entity);
    Cache::add($versionKey, 1);
    $nextVersion = Cache::increment($versionKey);

    if (!is_int($nextVersion) && !is_numeric($nextVersion)) {
        $nextVersion = $this->getVersion($entity) + 1;
        Cache::forever($versionKey, $nextVersion);
    }

    return (int) $nextVersion;
}
```

#### 2. Prioritizarea anunțurilor pe Home printr-o subinterogare corelată (`selectSub`)

Pe pagina principală și în catalog, anunțurile nu sunt sortate doar după flag-ul `is_featured`, ci și după **cel mai valoros plan de promovare activ și neexpirat** (`Business 30 Days` înainte de `Pro 7 Days`), rezolvat direct la nivel SQL într-o singură interogare:

```php
// app/Accessors/ListingAccessor.php
protected function applyPlanPriorityOrder($query)
{
    $maxPlanPriceSubquery = PromotionPlan::selectRaw('COALESCE(MAX(promotion_plans.price), 0)')
        ->join('promotions', 'promotions.plan_id', '=', 'promotion_plans.id')
        ->where('promotions.status', 'ACTIVE')
        ->where(function ($q) {
            $q->whereColumn('promotions.listing_id', 'listings.id')
              ->orWhere(function ($q2) {
                  $q2->whereNull('promotions.listing_id')
                     ->whereColumn('promotions.user_id', 'listings.provider_id');
              });
        })
        ->where(function ($q) {
            $q->whereNull('promotions.endsAt')
              ->orWhere('promotions.endsAt', '>', now());
        });

    return $query
        ->select('listings.*')
        ->selectSub($maxPlanPriceSubquery, 'plan_priority_price')
        ->orderByDesc('is_featured')
        ->orderByDesc('plan_priority_price')
        ->latest('listings.created_at');
}
```

#### 3. Activare tranzacțională de promoții & plăți (`DB::transaction`)

`PromotionPlanAccessor::activatePromotion()` unifică promovarea la nivel de anunț și abonamentul la nivel de utilizator într-o singură tranzacție SQL atomică (închiderea promoțiilor active anterioare ca `'REPLACED'`, crearea noii promoții `'ACTIVE'` și înregistrarea plății `'COMPLETED'` pentru planurile plătite), eliminând stările parțiale în caz de eroare.

#### 4. Evenimente decuplate și Broadcast WebSocket rezilient la erori

La promovarea unui anunț, `ListingService` emite `ListingPromoted`, ascultat independent de `SendPromotionNotification` (care persistă notificarea și o difuzează live prin Reverb) și `RecordPromotionStatEvent` (care înregistrează evenimentul de analytics). Atât pe backend (`NotificationService::createNotification()` cu `try/catch`), cât și pe frontend (`resources/js/echo.js` cu gardă pe `VITE_REVERB_APP_KEY`), broadcast-ul degradează grațios atunci când serverul WebSocket nu este configurat, fără a afecta funcționalitatea de bază.

#### 5. Conversie automată a imaginilor la WebP în browser + protecție la upload

Componenta `resources/views/components/webp-converter-script.blade.php` redimensionează și convertește imaginile selectate (JPG/PNG) în format **WebP** direct pe client (Canvas API) înainte de trimiterea prin `FormData`, reducând semnificativ traficul și spațiul de stocare. Pe server, `ListingService::uploadListingImages()` impune limita cumulativă de 8 imagini per anunț și șterge fișierele salvate dacă inserarea în baza de date eșuează.

#### 6. Validare automată prin 87 de teste (461 aserțiuni)

Proiectul include o suită extinsă de teste PHPUnit în `tests/Unit/` și `tests/Feature/` care verifică:
- ciclurile de viață DI (`ServiceLifetimeTest`),
- caching versionat & invalidare cross-entity (`EntityCachingTest`),
- logare structurată și redactare chei sensibile (`EntityLoggingTest`),
- evenimente de promovare, notificări și broadcast (`ListingPromotionEventTest`, `ReviewNotificationEventTest`, `NotificationBroadcastTest`),
- prioritizare planuri și analytics pe 7 zile (`AnalyticsAndPriorityTest`),
- CRUD Admin, planuri API și securitate/regresii (`AdminCrudTest`, `UserPlansApiTest`, `SecurityAndRegressionTest`).

---

## 3. Utilizare

### 3.1. Pașii de instalare

#### 3.1.1. Instalare și configurare pentru programator (mediu de dezvoltare)

**Cerințe preliminare:**
- **PHP `>= 8.2`** (cu extensiile `pdo_sqlite`, `pdo_mysql`, `mbstring`, `exif`, `bcmath`, `gd`, `zip`, `fileinfo`, `openssl`)
- **Composer `>= 2.x`**
- **Node.js `>= 20.x`** și **npm**
- **Git**

**Pași de instalare:**

1. **Clonarea repository-ului și accesarea directorului:**
   ```bash
   git clone <URL_REPOSITORY> omulpotrivit
   cd omulpotrivit
   ```

2. **Configurarea inițială automată (dependințe PHP/JS, `.env`, cheie aplicație, migrări, build Vite):**
   ```bash
   composer run setup
   ```
   *(Alternativ, pas cu pas:)*
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configurarea bazei de date și a mediului (`.env`):**
   - Implicit aplicația folosește **SQLite** (`DB_CONNECTION=sqlite` cu fișierul `database/database.sqlite` — ideal pentru pornire imediată).
   - Pentru **MySQL**, actualizați `.env`:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=omulpotrivit_db
     DB_USERNAME=root
     DB_PASSWORD=
     ```
   - Opțional, pentru **notificări live prin Laravel Reverb**, adăugați în `.env`:
     ```env
     BROADCAST_CONNECTION=reverb
     REVERB_APP_ID=omulpotrivit
     REVERB_APP_KEY=local-key
     REVERB_APP_SECRET=local-secret
     REVERB_HOST=127.0.0.1
     REVERB_PORT=8080
     REVERB_SCHEME=http
     VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
     VITE_REVERB_HOST="${REVERB_HOST}"
     VITE_REVERB_PORT="${REVERB_PORT}"
     VITE_REVERB_SCHEME="${REVERB_SCHEME}"
     ```
   - Opțional, pentru **alerte Slack pe canalul de loguri ale entităților**:
     ```env
     LOG_ENTITIES_SLACK_WEBHOOK_URL=https://hooks.slack.com/services/...
     ```

4. **Crearea legăturii simbolice pentru imagini și popularea bazei de date cu date demo:**
   ```bash
   php artisan storage:link
   php artisan migrate:fresh --seed
   ```

5. **Pornirea mediului complet de dezvoltare (server HTTP, queue worker, Vite HMR, Reverb):**
   ```bash
   composer run dev
   ```
   Aplicația va fi disponibilă la `http://127.0.0.1:8000`.

6. **Verificarea integrității codului (teste & stil):**
   ```bash
   composer run test
   ./vendor/bin/pint --test
   ```

---

#### 3.1.2. Instalare și configurare la beneficiar (mediu de producție)

Aplicația poate fi instalată în producție prin două variante principale:

##### Varianta A (Recomandată): Instalare containerizată cu Docker / Cloud PaaS (ex. Render)

Proiectul include `Dockerfile` (bazat pe `php:8.3-apache` + Node 20 pentru build-ul Vite) și scriptul automat `docker/entrypoint.sh`.

1. **Construirea imaginii Docker:**
   ```bash
   docker build -t omulpotrivit:latest .
   ```

2. **Configurarea variabilelor de mediu de producție:**
   ```env
   APP_NAME="Omul Potrivit"
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:<CHEIE_GENERATA_CU_php_artisan_key:generate_--show>
   APP_URL=https://domeniul-beneficiarului.ro
   TRUSTED_PROXIES=*          # sau lista IP-urilor reverse proxy-ului (ex. 10.0.0.0/8)

   DB_CONNECTION=mysql        # sau pgsql / sqlite (pe volum persistent)
   DB_HOST=<HOST_DB>
   DB_PORT=3306
   DB_DATABASE=omulpotrivit
   DB_USERNAME=<USER_DB>
   DB_PASSWORD=<PAROLA_PUTERNICA>

   SESSION_DRIVER=database
   CACHE_STORE=database       # sau redis pentru trafic ridicat
   QUEUE_CONNECTION=database  # sau redis
   RUN_SEED=true              # setați true DOAR la prima pornire pentru datele inițiale, apoi false
   ```

3. **Pornirea containerului (cu volum persistent pentru imaginile încărcate și loguri):**
   ```bash
   docker run -d --name omulpotrivit \
     -p 80:10000 \
     --env-file .env.production \
     -v omulpotrivit_storage:/var/www/html/storage/app/public \
     omulpotrivit:latest
   ```
   Scriptul `docker/entrypoint.sh` configurează automat portul Apache, setează permisiunile pe `storage/` și `bootstrap/cache/`, rulează `php artisan migrate --force` (și `db:seed --force` dacă `RUN_SEED=true`), generează cache-urile de producție (`config:cache`, `route:cache`, `view:cache`) și pornește serverul web.

##### Varianta B: Instalare pe server dedicat / VPS Linux (Nginx sau Apache + PHP-FPM + MySQL/PostgreSQL)

1. Copiați codul sursă pe server (ex. `/var/www/omulpotrivit`) și configurați `DocumentRoot` / `root` al serverului web să indice exclusiv către directorul **`/var/www/omulpotrivit/public`**.
2. Instalați dependințele fără pachete de dezvoltare și compilați resursele frontend:
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   npm ci && npm run build
   ```
3. Configurați fișierul `.env` de producție (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `TRUSTED_PROXIES`, credențiale DB și HTTPS pe `APP_URL`).
4. Setați permisiunile și inițializați baza de date + storage:
   ```bash
   chown -R www-data:www-data storage bootstrap/cache
   chmod -R 775 storage bootstrap/cache
   php artisan storage:link
   php artisan migrate --force
   php artisan db:seed --force   # doar la instalarea inițială, dacă se doresc categorii/planuri/cont admin
   ```
5. Activați optimizările de producție Laravel:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
6. Configurați **Supervisor** / **systemd** pentru procesele persistente (dacă se utilizează cozi și notificări live Reverb):
   - `php artisan queue:work --sleep=3 --tries=3`
   - `php artisan reverb:start --host=0.0.0.0 --port=8080`
7. Activați certificat SSL/TLS (ex. Let's Encrypt / Certbot) și planificați backup-ul periodic al bazei de date și al directorului `storage/app/public/`.

---

### 3.2. Mod de utilizare

#### Conturi demo pre-încărcate (după `php artisan migrate:fresh --seed`)

Toate conturile seed-uite folosesc parola **`parola123`**:

| Rol | Email | Descriere |
| :--- | :--- | :--- |
| **Administrator** | `eduard@master.usv` | Acces complet la Panoul Admin (`/admin`) și previzualizare mockup pentru zona utilizator. |
| **Prestator (Pro 7 Days)** | `andrei@example.com` | Utilizator cu plan plătit activ, anunțuri promovate și statistici pe 7 zile. |
| **Prestator (Business 30 Days)** | `maria@example.com` | Utilizator cu plan Business (promovări nelimitate) și istoric de recenzii. |
| **Prestator (Free) / Client** | `raluca.diaconu@example.com` etc. | Utilizatori suplimentari pentru testarea cotelor gratuite, promovărilor și recenziilor. |

---

#### Ghid de utilizare pe roluri

##### 1. Vizitator (neautentificat)
- **Pagina principală (`/`):** afișează cele mai relevante 6 anunțuri active (cu prioritate pentru anunțurile promovate după nivelul planului) și lista categoriilor active.
- **Accesare resurse protejate:** accesarea directă a paginilor protejate redirecționează către `/auth-required`, cu opțiuni rapide de autentificare (`/login`) sau înregistrare (`/register`).

##### 2. Utilizator autentificat (Prestator / Client)
- **Explorare anunțuri (`/listings`):** listă completă a serviciilor active, cu căutare instantanee după titlu/descriere/oraș și filtrare după categorie (inclusiv pre-filtrare prin `?category_id=`).
- **Detalii anunț (`/listings/{id}`):** afișează descrierea completă, prețul, galeria foto interactivă, datele de contact ale prestatorului și secțiunea de recenzii. Clienții (alții decât proprietarul) pot adăuga, edita și șterge propria recenzie direct din pagină prin REST API.
- **Publicare anunț (`/listings/create`):** formular validat pentru titlu, descriere, preț, tip preț (`fix`, `pe ora`, `negociabil`), oraș, categorie și galerie foto (până la 8 imagini convertite automat în WebP). Utilizatorii fără plan plătit pot avea 1 anunț gratuit activ.
- **Anunțurile mele (`/my-listings`):** panou central interactiv (API REST) pentru prestator:
  - vizualizarea cotelor curente (sloturi gratuite și promovări disponibile);
  - **Editare (`/listings/{id}/edit`):** actualizare date și gestionare galerie imagini;
  - **Activare / Dezactivare (`PATCH /api/listings/{id}/toggle-status`):** ascundere sau reactivare temporară cu verificarea cotelor;
  - **Promovare / Anulare promovare (`POST /api/listings/{id}/promote`):** activarea statutului *Featured* folosind planul activ;
  - **Statistici 7 zile (`GET /api/listings/{id}/analytics`):** grafic cu bare pentru afișări Home vs. click-uri, CTR și poziție medie (deblocat pentru anunțurile promovate);
  - **Ștergere cu confirmare (`DELETE /api/listings/{id}`):** modal de confirmare în care utilizatorul tastează `delete` (ștergere logică definitivă cu păstrarea istoricului).
- **Planul meu (`/my-plan`):** compararea și activarea planurilor de promovare (`Free`, `Pro 7 Days`, `Business 30 Days`) cu simularea fluxului de plată (`Card` / `Google Play`) și actualizarea instantanee a badge-ului de plan din bara de navigare.
- **Recenzii (`/reviews`, `/reviews/create`):** consultarea recenziilor publice paginate și adăugarea de recenzii pentru servicii ale altor prestatori.
- **Notificări în timp real & Profil (`/profile`):** clopoțelul din bara de navigare primește live notificările de promovare și recenzie, permite marcarea ca citite sau golirea listei; pagina `/profile` permite editarea numelui/email-ului, schimbarea parolei și ștergerea contului.

##### 3. Administrator (`/admin`)
- **Dashboard (`/admin`):** rezumat rapid al numărului de utilizatori, anunțuri și categorii din platformă.
- **Gestionare Utilizatori (`/admin/users`):** CRUD complet (creare, editare rol/oraș, ștergere cu protecție împotriva auto-ștergerii și auto-retrogradării) + vizualizarea istoricului de abonamente și plăți (`/admin/users/{id}/subscriptions`).
- **Moderare Anunțuri (`/admin/listings`):** editare titlu, categorie, furnizor, status și promovare; comutare status; ștergere logică cu confirmare `delete`; moderarea recenziilor fiecărui anunț (comutare *Vizibil* / *Ascuns* pe `/admin/listings/{id}/reviews`).
- **Gestionare Categorii (`/admin/categories`):** CRUD complet pentru categorii și subcategorii (cu prevenirea ciclurilor și protecția categoriilor care conțin anunțuri).
- **Gestionare Planuri de Promovare (`/admin/plans`):** CRUD complet, ascundere temporară (`is_hidden`) și ștergere logică (`is_deleted`) fără afectarea abonaților existenți.
- **Previzualizare interfață utilizator:** accesând `/my-listings` sau `/my-plan`, administratorul vizualizează aplicația în mod *read-only* cu anunțuri și statistici mockup, fără a putea crea anunțuri sau achiziționa planuri.
