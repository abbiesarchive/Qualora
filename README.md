# Qualora

Qualora is a scholarship discovery, eligibility matching, and application tracking platform for students (supporting S1 and postgraduate scholarship tracks). Students can explore verified scholarships, evaluate their eligibility and preference fit against requirements, get AI-powered explanations and profile extraction, prepare required documents, and track external applications with deadline & announcement countdowns.

ALP Cloud Computing, Team 9.

## Team

| Name | Role |
|---|---|
| Graciella Chelsea Lu | Frontend Developer |
| Chrisensia Abigail Gani | Backend Developer |
| Michelle Mercy Phe | Frontend Developer |

## Feature Progress

| Feature | Status | Notes |
|---|---|---|
| Registration, login, email verification (Laravel Breeze) | Completed | Dashboard, scholarship exploration, AI tools, and application tracking require a verified email. |
| Student Profile, Account & Sub-tables | Completed | Personal & academic data in `profiles` (GPA, semester, major, faculty, age, campus, accreditation, financial need, postgraduate fields), dedicated `/account` settings, plus sub-tables for `user_study_plans` (multi-select preferences), `user_language`, and `user_experiences`. |
| Scholarship Catalog & Browsing | Completed | Search by name or provider, filter by status, funding type, and saved view, with pagination, status pills, and countdowns. |
| Scholarship Detail Page & Hero Card | Completed | Top status pills, bookmark toggle, countdown highlight, Deadline & Announcement dates, external portal link, interactive document checklist, and selection stepper timeline. |
| Bookmark / Saved Scholarships | Completed | Quick save/unsave toggle, with saved filter available on the scholarship catalog and dashboard. |
| External Application Tracker & Monitoring | Completed | Dashboard tracker and `POST /scholarships/{scholarship}/apply-track` + `PATCH/DELETE /my-applications/{application}`. Users can log external submissions, update stages (`preparing`, `submitted`, `interview`, `accepted`, `rejected`), track announcement dates, and add registration numbers & notes. |
| Eligibility & Preference Matching Engine | Completed | Standalone `EligibilityService` and `PreferenceMatchService` comparing user profile, study plans, and language certificates against scholarship requirements (with pass/fail/unknown indicators). |
| AI Integration (Google Gemini) | Completed | Server-side `GeminiService` powering free-text/CV profile extraction (`/ai/extract-profile`, `/ai/suggestions`), scholarship explanations (`/ai/explain`), experience fit notes (`/ai/fit-note` cached in `ai_fit_notes`), and admin scholarship extraction (`/admin/ai/extract-scholarships`). |
| Admin Scholarship Management & Import | Completed | Admin CRUD (`/admin/scholarships`), URL/text import (`/admin/scholarships/import`), and AI-assisted extraction into structured scholarship forms, protected by `admin` middleware. |
| Automated Scholarship Discovery (Drafts) | Completed | CLI crawler (`php artisan scholarships:discover`) respecting `robots.txt` (`DISCOVERY_ENABLED=true`) that saves found pages to `scholarship_drafts` for admin review at `/admin/scholarship-drafts`. |
| Supabase Realtime Live Updates | Completed | Short-lived JWT token endpoint (`/realtime/token` via `SupabaseRealtimeToken`) and `@supabase/supabase-js` client for Postgres Changes updates. |
| Multi-language Support (`en` / `id`) | Completed | Language switcher (`POST /language` via `LocaleController`) with English and Indonesian (`lang/id`, `lang/id.json`) translations. |

## Architecture & Database Schema (Supabase PostgreSQL)

Qualora utilizes a normalized, relational domain model on Supabase PostgreSQL:

```
├── 1. USER DOMAIN
│   ├── users (Authentication, role is_admin)
│   ├── profiles (Personal & academic info: GPA, semester, faculty, accreditation, postgraduate fields, etc.)
│   ├── user_study_plans (Desired majors, study fields, preferred destinations & funding)
│   ├── user_language (Language proficiency, certificate type & score)
│   └── user_experiences (Organizational & work experience history)
│
├── 2. SCHOLARSHIP DOMAIN
│   ├── scholarships (Core info, provider, contact info, official_url, application_link, deadline, announcement_date)
│   ├── scholarship_eligibilities (GPA, semester range, age limits, financial need, accreditation, postgraduate requirements)
│   ├── scholarship_study_requirements (Eligible majors, study field categories, study modes)
│   ├── scholarship_language_requirements (Required languages, accepted certificate types & minimum scores)
│   ├── scholarship_benefits (Tuition, living allowance, mentorship, book allowance)
│   ├── scholarship_documents (Required documents, descriptions, and template URLs)
│   ├── scholarship_selections (Stage names, order, and estimated dates for selection timeline)
│   └── scholarship_drafts (AI-discovered scholarship candidates pending admin review)
│
└── 3. INTERACTION, TRACKING & AI DOMAIN
    ├── saved_scholarships (User wishlists/bookmarks)
    ├── user_applications (Application status tracker, submission date, registration number, notes)
    └── ai_fit_notes (Cached AI-generated notes linking student experience to scholarship requirements)
```

## Tech Stack

- **Frontend:** Laravel Blade Templates, Tailwind CSS, Alpine.js, `@supabase/supabase-js` (Vite asset pipeline)
- **Backend:** PHP 8.3+ and Laravel 13 (MVC Architecture)
- **Authentication:** Laravel Breeze
- **Database & Realtime:** Supabase (Managed PostgreSQL + Realtime Postgres Changes) via Laravel Eloquent ORM
- **AI Integration:** Google Gemini API (`GeminiService`, default `gemini-3.5-flash-lite` via server-side HTTP Client)
- **Testing & Code Style:** PHPUnit 12 & Laravel Pint

## Getting Started

### Prerequisites

You need PHP 8.3+ (with `pdo_pgsql`), Composer, and Node.js.

```bash
git clone <repo-url>
cd Qualora
composer install
npm install
cp .env.example .env
php artisan key:generate
```

### Environment Configuration

Edit your `.env` file based on `.env.example`:

#### Database (Supabase PostgreSQL)

```env
DB_CONNECTION=pgsql
DB_HOST=YOUR_SUPABASE_DB_HOST
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres
DB_PASSWORD=
DB_SSLMODE=require
```

#### Google Gemini AI (Server-side only)

```env
GEMINI_API_KEY=
GEMINI_MODEL=gemini-3.5-flash-lite
```

#### Supabase Realtime (Optional — leave empty to disable live updates)

```env
SUPABASE_URL=
SUPABASE_PUBLISHABLE_KEY=
SUPABASE_JWT_SECRET=
SUPABASE_JWT_KID=
```

#### Admin Discovery & Mail

```env
APP_TIMEZONE=Asia/Jakarta
DISCOVERY_ENABLED=false
MAIL_MAILER=log   # Local dev writes emails to storage/logs/laravel.log; use smtp in production
```

### Running the Application

Run the application in two terminal tabs (or `composer run dev`):

```bash
php artisan serve   # http://127.0.0.1:8000
npm run dev         # Compiles Tailwind CSS & Alpine.js
```

### Seeders & Commands

To populate sample scholarships with complete eligibility, benefits, documents, and selection stages:

```bash
php artisan db:seed --class=ScholarshipSeeder
```

To create the default admin account (`admin01@gmail.com`):

```bash
php artisan db:seed --class=AdminUserSeeder
```

To run the scholarship discovery crawler locally (requires `DISCOVERY_ENABLED=true` and `GEMINI_API_KEY`):

```bash
php artisan scholarships:discover <url> --max-pages=25 --depth=2
```

### Running Automated Tests

Qualora runs automated tests on an in-memory SQLite database (configured in `phpunit.xml`) to ensure the Supabase production database is never touched during testing:

```bash
php artisan test
vendor/bin/pint --test   # code style check; run `vendor/bin/pint` to fix
```

The test suite includes Unit and Feature tests covering Authentication, Profile & Sub-tables, Scholarship Catalog & Matching (`EligibilityService`, `PreferenceMatchService`), AI endpoints & `GeminiService`, Admin & Discovery workflows, Supabase Realtime tokens, Localization, and the Application Tracker.

## Important Notes for the Team

- **Shared Database:** The whole team shares one Supabase instance.
  - Run `php artisan migrate` after pulling new commits.
  - **Never** run `migrate:fresh`, `migrate:refresh`, or `db:wipe` against the shared database.
- **External Application Flow:** Qualora acts as an informational aggregator and personal tracking platform. Users apply through the official publisher portal (`Web resmi`), then log their submission on Qualora (`Catat Pendaftaran`) to monitor countdowns and results.
- **Timezone:** All timestamps and countdown calculations use `Asia/Jakarta`.
