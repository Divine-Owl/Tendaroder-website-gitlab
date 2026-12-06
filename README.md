<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Using This Application

The application follows the roles, screens and permissions documented in `concept/01-overview.md` through `concept/12-seo-content.md`. `concept/02-roles-permissions.md` is the authority on what each role may and may not do; this section describes how each role gets in, what each role sees, and what each action does. The app's UI copy is Indonesian first, with an English companion on most screens, so the strings named here follow that order where an English companion exists.

### Signing In

All signed-in roles — Client, Staff, Manager, Owner and Web Manager — sign in at `/signin` with their email and password:

- Fields: email, password.
- Validation: the email-and-password pair must match, and the account must be active.
- Sign-in failures show one of two messages: "Email atau password salah" (Email or password incorrect) or "Akun Anda dinonaktifkan" (Your account is disabled).
- Sign-in success lands the visitor on the dashboard of their own role.

  | Role | Landing screen |
  |---|---|
  | Client | `/client` |
  | Staff, Manager | `/dashboard` |
  | Owner | `/owner` |
  | Web Manager | `/admin` |

- A Client account is created either at `/register` (name, email, phone, password of at least 8 characters, password confirmation) — the registration lands the account straight into the site — or by the Web Manager from the account list at `/admin/users`. Every new account the Web Manager creates — and every password it resets — carries an initial password the account must replace at its first sign-in, on the `/password/awal` screen, before it may reach anything else.
- Only the Owner may open the Owner screens, and the first Owner account comes into existence through the console, described below, because the role is the one that creates the other roles.

#### Signing up

A Client signs up at `/register`: name, email, phone, password (minimum 8 characters) and the password confirmation. The account takes the Client role immediately, the visitor is signed in, and they are sent to the booking or consultation they came to make. Every registration is written to the audit log.

#### Signing up in two factors

The Web Manager is the only role whose sign-in has a second factor:

- `/two-factor/enrol` — the first sign-in of the Web Manager account. The QR code and the secret are generated on this page; the Owner never sees the secret.
- `/two-factor/challenge` — every later sign-in of the Web Manager account, code only.

Both routes are deliberately open: the sign-in is not fully authenticated before the code is answered, and the guard is the pending enrolment state in the session. A six-digit code is a small space, so every attempt is counted and throttled.

#### The first Owner account

Only the Owner may create Manager and Web Manager accounts, but nothing inside the app can create the first Owner — an account whose only job is to create other accounts. The application answers that gap with the `tendaroder:create-owner` console command (`--name`, `--email`, `--telepon`, `--password`), which refuses to run once an active Owner account exists.

#### Signing out

The sign-out link in the navigation bar of every authenticated screen posts to `/logout` and returns the visitor to `/signin`. Signing out ends the session.

### Roles and Access

#### Guest

A Guest is any visitor who has not signed in. Guests may read the public register only: the home page `/`, catalogue, gallery, testimonials, promotions, service areas, blog, about, contact, permits, how, FAQ, terms and privacy pages. A Guest may also register for a Client account at `/register`, and submit a booking at `/booking` and a consultation at `/consultation`.

Guests may not open any operational screen, and the operational screens guard themselves: every route behind the sign-in wall sends the guest to `/signin`, and the `/client` dashboard refuses a guest outright with a 401. A signed-in account that is not the right role answers 403 on every one.

#### Client

A Client is the customer. After signing in, the Client lands on `/client`, the Client's own dashboard.

The Client's dashboard shows only the orders (bookings and consultations) the Client submitted, plus a read-only budget summary of the events that belong to the Client. Every read carries `client_id = auth()->id()`: the scoping is the query, never the view. The Client is not charged any module toggle: the event, vendor and budgeting registers are closed to the Client, and the operational reports and the audit log are as well. The orders the Client submits travel through the Manager and Staff's order queue at `/inquiries` (described under Staff).

#### Staff

A Staff account is created by the Manager at `/manager/staff`, with name, email, phone, a first password, its confirmation, the sub-class and the per-module read/write toggles. A Staff account carries no module access until the Manager turns a toggle on; `write` implies `read`.

Four sub-classes exist, each with a different operational focus:

- **Admin Event** — manages the event and the need (Kebutuhan) data.
- **Keuangan (Finance)** — manages the budget plans and the expenses.
- **Vendor** — manages the vendor records and the event-vendor relations.
- **Marketing** — manages the public content (the catalogue, gallery, blog and the service areas).

The toggles are rendered on the one permission screen: `Event`, `Vendor`, `Budgeting` and `Content`. The Manager may change the sub-class and the toggles of a Staff account at `/manager/staff/{user}/permissions` (the Ubah Izin / Change a staff member's permissions screen).

A Staff member with the Event module's read toggle open may see the event list at `/events`; `Tambah Event` (Add Event) at `/events/create` needs the Event write toggle. The same gate holds for `/vendors` and `/budgets`. The Staff member with the `Content` write toggle proposes content changes (the content workspace at `/content` — a proposal that is not published until the Owner approves it), and the Manager does the same. The Staff landing page (`/dashboard`) carries the summary cards of the modules the account may read, the pending action queue and the five nearest events.

A Manager, or a Staff member with the Event module's read toggle, handles the orders the Clients submitted at `/inquiries` — confirm an order, reject an order, create an event from the confirmed order, complete the order and add an internal note.

#### Manager

The Manager carries full operational CRUD over Event, Vendor and Budgeting, and presents the Manager's role at `/dashboard` with the full set of summary cards. The Manager may:

- create, edit and revoke Staff accounts at `/manager/staff` (`Tambah Staff` / Add a staff account), including the sub-class and the toggles;
- propose content changes (`Ubah Konten` / Edit content) via the content workspace at `/content`; the proposal lands in the Owner's approval centre at `/owner/approvals`, and the public pages do not publish the row until the Owner approves it;
- read the operational reports on live data at `/reports`;

The Manager may not create or revoke Manager accounts, the Manager may not touch the Owner account, and the Manager may not approve its own content proposals.

#### Owner

The Owner is the company's decision-maker. The Owner's dashboard is `/owner` — a read-only reporting surface: the route has a single GET, no form, no write verb, so the page renders only counts and links. Every card counts the live state on the server, and every link on the page names a screen that exists.

- `Persetujuan` (Approvals) at `/owner/approvals` — the Owner's approval centre. Three queues: the pending budgets, the pending vendor cooperation relations and the pending content changes (the catalogue, the gallery, the promos, the testimonials, the stakeholders, the permits, and the service-area and blog articles). The Owner chooses **Setujui** (Approve) or **Tolak** (Reject) with a reason — optional on the vendor queue, required on the budget and content queues. A budget approval freezes a snapshot of the figures; a rejection returns the plan to the Manager with the reason; the content approval publishes the public row.
- `Laporan` (Reports) at `/owner/reports` — the Owner reads the three reports (event, vendor, budgeting) from the approval snapshots — the budget and vendor reports — plus a variance column that shows what changed since the approval. The event report reads live data, which the screen states plainly. The Owner may export to CSV and print the view (the print view can then be saved as a PDF from the browser's print dialog; the server does not generate a PDF file).
- `Audit` (Audit log) at `/owner/audit` — the full append-only audit log, filterable by actor, entity and period. The log records who did what, when, on which entity and the before/after values. No role may edit or delete a log entry.
- `Manager` (Manager accounts) at `/owner/managers` — create a Manager account (name, email, phone, first password, confirmation), revoke and reactivate Manager accounts.
- `Web Manager` at `/owner/web-manager` — create and revoke the Web Manager account (at most one active Web Manager; creating a new one revokes the old).

The Owner never creates, edits or deletes operational data directly — every mutation happens through the Manager and the Staff.

#### Web Manager

The Web Manager is the technical maintenance account. The Owner creates it at `/owner/web-manager`. The account carries the platform role, requires two-factor enrolment at its first sign-in and lands on `/admin`.

The Web Manager's screens are gated on the platform role on every action, the content module's read on the site screens and the target's role on `/admin/users`:

- `Media` at `/admin/media` — the media library: upload, replace (the file at the same path, so every public page that already points at the image follows the change), edit, delete and the label filter (`contoh` = placeholder, `asli` = proven), each item carrying the alt text and the label.
- `Content` at `/admin/content` — the public pages: the catalogue, gallery, promos, testimonials, stakeholders, permits, service areas and blog articles (create, edit, delete, the history of the row and its restore).
- `Site` at `/admin/site` — the Identitas, Kontak, Navigasi and Bahasa settings.
- `SEO` at `/admin/seo` — the robots.txt, the sitemap and the 301 map of the old site.
- `Users` at `/admin/users` — create, edit (sub-class, toggles), reset the password, revoke and reactivate the Client, Staff and Manager accounts; the Web Manager may not create or touch the Owner or the other Web Manager account.
- `Audit` at `/admin/audit` — read-only, for diagnosis. It is the Web Manager's interface to the audit log.
- `Maintenance` at `/admin/maintenance` — the cache, the backup and its history, the integrity checks, the JSON export and the maintenance mode.

The Web Manager may not create, edit or delete any operational data (Event, Vendor, Budget, Pengeluaran), may not modify any approval snapshot or audit log entry, and may not approve a budget, a vendor cooperation or a content change. `/owner/audit` refuses the Web Manager's request with a 403; the Web Manager reads the audit at `/admin/audit`.

### Key Screens

#### Event Management — /events

The event register at `/events` lists every event with its ID, name, date, location and status. The register holds two state holders in the URL: the search box `Cari` (Search) and the status filter `Status`, whose values are the event statuses (`Direncanakan` / Planned, `Dalam Persiapan` / In preparation, `Berlangsung` / Ongoing, `Selesai` / Completed and `Ditolak` / Rejected). The query lands as `?q=...&status=...`, keeping the state across pages. A Manager or a Staff member with the Event module's write toggle may `Tambah Event` (Add Event) at `/events/create`, and open any row at `/events/{event}` (`Lihat` / View).

The row may be edited at `/events/{event}/edit` (submit `POST /events/{event}`), and `Hapus` (Delete) reaches the confirmation screen at `/events/{event}/delete`: the GET opens the screen that names the event and states what the delete does, the POST performs the soft-delete. Every one of these actions writes its audit row.

The event detail has three tabs, kept as a `tab` parameter in the URL, and a status history — `Riwayat status` / `Status history` — below the tabs, which lists every status the event has passed through.

- **Kebutuhan** (Needs): lists each need's name, quantity, unit price and line total. Under write access, a Manager, or a Staff member with the Event module's write toggle, can add (`Tambah Kebutuhan` / Add need at `/events/{event}/kebutuhan/create`), edit or delete every need; every need mutation carries its audit row on the `event` entity.
- **Vendor** (Vendors): lists the vendors linked to the event's needs; each row names the vendor, the service type, the need it was linked to, the relation status (`Menunggu Persetujuan` / Pending Approval) and the relation action, and links to the vendor detail. A Manager, or a Staff member with the Vendor module's write toggle, adds a link with `Hubungkan Vendor` (Link a vendor) at `/events/{event}/vendor/create`; the link waits for the Owner at `/owner/approvals` to approve it.
- **Anggaran** (Budget): the event's budget trailer — the budgeted amount, the realised spend, the remaining amount and its chips — the status chip shows the approval state (`Menunggu Persetujuan` / Pending Approval, `Disetujui` / Approved, `Ditolak` / Rejected) and the limit chip (`Dalam Batas` / Within Limit, `Melebihi` / Over). A rejected budget line is excluded from the event's totals. A write-capable account may add another budget line (`Tambah Anggaran` / Add budget at `/budgets/create?event=n`) or record an expense (`Catat Pengeluaran` / Record expense at `/budgets/{budget}/pengeluaran/create`).

#### Vendor Management — /vendors

The vendor register at `/vendors` lists every vendor with its ID, name, service type, address, contact and status. The register holds the same two state holders — the search box `Cari` (Search) and the status filter `Status` (`Aktif` / Active, `Nonaktif` / Inactive) — two state holders that live in the URL and survive the page change. Each row shows `Lihat` (View), `Edit` (Edit) and `Hapus` (Delete). The vendor register has no hard delete; the register deletes a vendor only as a soft-delete, and the row survives in the audit log.

A Manager or a Staff member with the Vendor module's write toggle may add a vendor at `/vendors/create`, edit an existing vendor at `/vendors/{vendor}/edit` and deactivate the vendor, setting its status to `Nonaktif`. Each vendor is a record, not an account — a vendor never signs in — and may be linked to an event's needs on the event detail's Vendor tab.

Every vendor detail screen at `/vendors/{vendor}` shows the vendor's ID, name, service type, address and contact, the status chip and the related events — the event, the need it was linked to and the cooperation status.

#### Budgeting — /budgets

Budget management is at `/budgets`. A budget plan is created per event per cost category (e.g. `Penyewaan Tenda` / Tent Rental, `Sound System`, `Konsumsi` / Catering, `Dekorasi` / Decoration, `Biaya Lain-lain` / Other). A Manager or a Staff member with the Budgeting module's write toggle opens `Tambah Anggaran` (Add Budget) at `/budgets/create`; `Edit` at `/budgets/{budget}/edit` sets the revised plan.

When an expense is recorded against a budget, the system calculates:

- Total budget: the sum of all budgeted amounts for the event
- Total realisation: the sum of all recorded expenses
- Remaining: `Total budget − Total realisation`
- Percentage: `Total realisation ÷ Total budget × 100`

The budget trailer always shows all four figures. If the realisation exceeds the budget, the percentage exceeds 100% and the status chip shows the over-budget state in `--rust` (per the locked visual direction). A budget plan goes into the approval queue first (`Menunggu Persetujuan` / Pending Approval); the Owner approves or rejects it at `/owner/approvals`, and every change lands in both the log and the snapshot.

#### Reports — /reports and /owner/reports

The operational reports are at `/reports` — one surface serving the three reports: `event`, `vendor` and `budgeting`, under the `?report=` query parameter. The reports serve the live data, and the Manager and Staff read those live reports. The `Laporan` toggle must be open, by default off: the toggle is the door left of the modules; the Manager, the Owner and the Web Manager read the surface by role alone, every Staff account reads it only with the toggle, and each report is gated on its own module read — an account with the toggle open but no module read opens the surface with no data, and an account with the module read but no toggle opens nothing at all.

Staff and Manager see the reports from live data. The Owner opens `/owner/reports` — the same three reports, but from the figures the Owner approved, read out of the approval snapshots, with the variance column beside them. The event report reads live data and states so. The Owner may export to CSV and print the view (the print view can then be saved as a PDF from the browser's print dialog; the server does not generate a PDF file). Staff and Manager can export to CSV and print the live view.

#### Budget Approvals — /owner/approvals

The approval centre at `/owner/approvals` names every proposal — from the Manager, from the Staff or from the Web Manager — and waits for the Owner's decision. Approving a budget or a vendor relation freezes a snapshot of the values; a rejection returns the proposal to its origin with the reason the Owner wrote. The queues name their own kind: the budget `budget`, the vendor cooperation `vendor`, the content change `content`, each with Approve and Reject.

#### Audit Log — /owner/audit and /admin/audit

The append-only audit log records every mutation: who did it, when, what action, on which entity and the before/after values. Its vocabulary names: `buat` (create), `ubah` (update), `hapus` (delete), `setujui` (approve), `tolak` (reject), `revoke`, `daftar` (register), `masuk` (sign in), `keluar` (sign out), `impor`, `ekspor` (export), `backup` (backup). Every entity is one of these: `event`, `vendor`, `budget`, `konten` (content), `media`, `akun` (account) and `konfigurasi` (configuration). The register may be filtered by actor, entity and period.

`/owner/audit` is the Owner's page and is closed to every other role (the role check answers 403); `/admin/audit` is the Web Manager's read-only copy of the same log, gated on the platform role and the content module's read. No role — not even the Owner — can edit or delete a log entry.

### Signing Out

The sign-out link in the navigation bar on every authenticated screen posts to `/logout`, which ends the session and redirects back to `/signin`.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
