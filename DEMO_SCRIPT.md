# ApplyTrack Demo Script

Use this script for a 5-7 minute recruiter or hiring-manager walkthrough.

## Opening

ApplyTrack is a job application tracker for candidates. I built it with Laravel 12, Vue 3, Inertia, JavaScript, Tailwind, shadcn-vue style components, and Lucide icons. The goal was to make a realistic SaaS-style dashboard, not a simple CRUD demo.

The core idea is that Laravel owns the business rules and data safety, while Vue owns the interaction layer.

## Login

Use:

- Email: `demo@example.com`
- Password: `password`

Say:

> The seeded account is designed to show a realistic job search pipeline with active roles, interviews, overdue follow-ups, contacts, notes, and private files.

## Dashboard

Show:

- Active applications
- Interviews this week
- Overdue tasks
- Response rate
- Pipeline by status
- Recent activity

Say:

> These metrics are calculated server-side in Laravel. Vue receives already-scoped Inertia props, so the browser is not responsible for calculating sensitive or user-owned data.

## Applications

Show:

- Kanban as the default view
- View toggle between Kanban and Table
- Drag-and-drop status changes
- Card menu as the accessible fallback

Say:

> Applications opens to the Kanban pipeline because status movement is the main workflow. The table is still one click away when I need search, sorting, and dense review.

## Applications Table

Show:

- Search by title or company
- Status filter
- Source filter
- Sorting
- Pagination
- Row action menu

Say:

> The list is server-filtered and paginated. That means it scales better than loading every record into Vue and filtering client-side.

## Kanban

Show:

- Columns grouped by status
- Drag an application card to another status
- Use the card menu as the accessible fallback

Say:

> Dragging a card sends a PATCH request to Laravel. The status change persists in the database, and the status workflow service can apply extra rules, like setting the response timestamp when the candidate hears back. The dropdown menu stays available as a keyboard and mobile-friendly fallback.

## Application Detail

Open one application and show:

- Summary cards
- Timeline notes
- Interviews
- Tasks
- Contacts
- Attachments

Say:

> The application detail page acts like the workspace for one job opportunity. Notes, contacts, interviews, tasks, and attachments are nested under the parent application.

## Quick Add Flows

Show one quick-add dialog, preferably Notes or Tasks.

Say:

> These forms use Inertia's `useForm`, so validation errors from Laravel appear inline without building a separate API response layer.

## Attachments

Show:

- Upload dialog
- Category selector
- Download link
- Delete confirmation

Say:

> Attachments are private. The app stores file metadata in the database and the actual file on Laravel's private disk. Users do not receive public file paths; downloads and deletes go through authorized controller actions.

## Strong Technical Answers

### Why Laravel + Inertia instead of a separate API?

For this MVP, Inertia keeps the architecture simpler while still giving a modern Vue experience. Laravel remains the source of truth for routing, auth, validation, policies, and database queries.

### How do you prevent users from seeing someone else's data?

Every CRM model has a `user_id`. Controllers scope queries to the authenticated user, and policies/Form Requests enforce ownership before mutation.

### Why are notes/tasks/interviews nested under applications?

They only make sense in the context of a specific application. Nesting the route makes the domain relationship clear and lets the parent application become the authorization boundary.

### What does the service layer do?

Small services hold workflow behavior that should not live directly inside controllers, such as application status transitions and task completion.

### How are files handled safely?

Files are stored privately, and the database stores only metadata. Download and delete requests go through Laravel authorization, so files are not publicly addressable.

### What would you improve next?

- Drag-and-drop Kanban with optimistic UI.
- More complete edit/delete flows for contacts, interviews, and notes.
- Email or calendar reminders.
- Screenshot-backed README.
- Hosted deployment with persistent production file storage.

## Closing

Say:

> I built this to show full-stack product thinking: database design, authorization, validation, workflow modeling, private file handling, test coverage, and a UI that feels closer to an internal SaaS tool than a student CRUD app.
