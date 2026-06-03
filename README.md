# ApplyTrack

ApplyTrack is a polished job application tracking dashboard built with Laravel 12, Vue 3, Inertia, JavaScript, Tailwind CSS, shadcn-vue style components, and Lucide icons.

The goal of the project is to feel like a serious SaaS workflow tool for candidates, not a basic CRUD demo. Candidates can manage applications, pipeline stages, recruiter contacts, interviews, follow-up tasks, notes, deadlines, and private resume or cover-letter attachments from one authenticated workspace.

## Demo Login

```text
Email: demo@example.com
Password: password
```

Run the database seeder to create a realistic demo account with companies, applications, contacts, interviews, tasks, notes, activity, and attachment records.

## Key Features

- Dashboard with active applications, interviews this week, overdue tasks, response rate, status breakdown, and recent activity.
- Kanban pipeline as the default application view.
- Drag-and-drop application status changes with persisted card order.
- Quick add from Kanban stages so a new application can be created directly in a specific status.
- Table view with live search, status/source filters, sorting, pagination, and row actions.
- Application detail modal with route persistence, so `/applications/{id}` can be refreshed without losing context.
- In-place editing for role title, company, job type, priority, source, salary, applied date, deadline, and role details.
- Nested records for timeline notes, contacts, interviews, tasks, attachments, and activity history.
- Task complete/reopen workflow.
- Attachment UX with category editing, file type icons, uploaded date, file size, download, and delete actions.
- Server-side authorization so users can only access and mutate their own data.
- Mobile and tablet responsive dashboard, Kanban, table, and detail workflows.

## Tech Stack

- **Backend:** Laravel 12, PHP 8.2+
- **Frontend:** Vue 3, Inertia, JavaScript
- **UI:** Tailwind CSS, shadcn-vue style primitives, Lucide icons
- **Database:** SQLite locally, production-ready for Postgres or MySQL
- **Testing:** PHPUnit feature tests, Laravel Pint, ESLint, Vite build checks

## Local Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Open:

```text
http://127.0.0.1:8000
```

Then log in with the demo account.

## Useful Commands

```bash
php artisan test
php vendor/bin/pint --test
npm run lint
npm run build
php artisan migrate:fresh --seed
```

## Architecture Overview

ApplyTrack uses Laravel and Inertia together instead of a separate API backend plus SPA frontend.

Laravel owns:

- routing
- authentication
- authorization policies
- form request validation
- database relationships
- workflow services
- dashboard aggregation
- private file access

Vue owns:

- interactive dashboard UI
- Kanban drag-and-drop behavior
- modal detail workflows
- inline editing states
- table filtering controls
- responsive page composition

This architecture gives the app a modern SPA-like feel while keeping Laravel as the source of truth for security and business rules.

## Core Data Model

- `Company`
- `JobApplication`
- `Contact`
- `Interview`
- `ApplicationTask`
- `ApplicationNote`
- `ApplicationAttachment`

Every CRM record is scoped to a `user_id`. Controllers, policies, and form requests enforce the rule that users can only view or mutate their own records.

## Recruiter Talking Points

**Why Inertia?**

Inertia keeps the product simple for an MVP. Laravel still handles routing, authentication, validation, authorization, and database queries, while Vue renders a rich interactive interface.

**How is data protected?**

Every main record belongs to a user. Queries are scoped to the authenticated user, and policies/form requests prevent cross-user access or mutation.

**Why nested routes?**

Notes, contacts, interviews, tasks, and attachments only make sense inside a specific application. Nesting those routes makes the domain relationship clear and gives Laravel a clean authorization boundary.

**Why service classes?**

Workflow behavior such as status changes and task completion is kept out of controllers so it is easier to test and reuse.

**How are attachments handled?**

Attachment metadata is stored in the database. File download and delete actions go through authorized controller methods, so users do not receive public file paths.

## Deployment Notes

Recommended deployment path:

1. Host the Laravel app as a Render Docker web service.
2. Use Supabase Free Postgres for the production database.
3. Deploy from GitHub using the included `Dockerfile`.
4. Set production environment variables in Render.
5. Let the container run migrations on startup through `docker/entrypoint.sh`.

Required Render environment variables:

```env
APP_NAME=ApplyTrack
APP_ENV=production
APP_KEY=base64:your-generated-key
APP_DEBUG=false
APP_URL=https://your-render-service.onrender.com

DB_CONNECTION=pgsql
DB_HOST=your-supabase-pooler-host
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.your-project-ref
DB_PASSWORD=your-supabase-password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
LOG_CHANNEL=stderr
PORT=10000
RUN_MIGRATIONS=true
RUN_SEEDER=false
```

Set `RUN_SEEDER=true` only for the first demo deployment if you want the seeded demo account created automatically. After the first successful seed, set it back to `false` before redeploying.

Render notes:

- Create a **Web Service** from the GitHub repository.
- Choose **Docker** as the runtime.
- Use branch `main`.
- The included Docker entrypoint reads Render's `PORT` variable and points Apache at that port.
- Use the Supabase session pooler connection values for `DB_HOST`, `DB_USERNAME`, and `DB_PASSWORD`.

Important production note: free app hosts usually have non-persistent local filesystems. For a stronger production setup, attachment files should move to object storage such as Supabase Storage or S3 while keeping metadata in the database.

## Documentation

- [Architecture notes](ARCHITECTURE.md)
- [Demo walkthrough script](DEMO_SCRIPT.md)

## Test Coverage

The feature tests cover:

- guest access protection
- application CRUD
- ownership authorization
- validation errors
- dashboard metrics
- Kanban grouping and status changes
- task completion
- nested note/contact/interview/task records
- attachment upload, download, update, and delete privacy
- seeded demo account readiness

## Future Improvements

- Production object storage for uploaded files.
- Calendar reminder integration.
- Email notifications for follow-up tasks.
- More advanced analytics for application response rates.
- Saved filters and custom pipeline stages.
- README screenshots from the hosted demo.
