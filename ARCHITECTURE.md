# ApplyTrack Architecture

This document summarizes the engineering decisions behind ApplyTrack for interview and portfolio discussion.

## Application Shape

ApplyTrack is a Laravel monolith with an Inertia-powered Vue frontend. Laravel handles routing, authorization, validation, persistence, file storage, and dashboard aggregation. Vue renders page props and handles interaction through Inertia forms and visits.

This gives the app a SPA-like user experience without introducing a separate API authentication layer for the MVP.

## Data Ownership

Every CRM model is scoped to a `user_id`.

The main authorization rule is simple:

> A user can only access or mutate records that belong to that user.

Policies protect direct operations on applications, tasks, and attachments. Nested Form Requests authorize through the parent application before creating notes, contacts, interviews, tasks, or attachments.

## Data Model

- `User` owns the CRM workspace.
- `Company` stores company-level metadata.
- `JobApplication` is the central record and belongs to a company and user.
- `Contact` belongs to a user, company, and optionally one application.
- `Interview` belongs to a user and application.
- `ApplicationTask` belongs to a user and application.
- `ApplicationNote` belongs to a user and application.
- `ApplicationAttachment` belongs to a user and application and stores private file metadata.

## Request Flow

1. The user visits a Laravel route.
2. The controller scopes queries to the authenticated user.
3. Form Requests and policies enforce authorization and validation.
4. The controller returns an Inertia page with structured props.
5. Vue renders the page and submits changes through named routes.

## Dashboard

The dashboard uses server-side aggregation instead of frontend calculation. Laravel computes:

- active applications
- interviews this week
- overdue tasks
- response rate
- applications by status
- recent activity

This keeps sensitive filtering rules on the server and avoids shipping unnecessary records to the browser.

## Kanban

The Kanban board groups applications by status on the server. Moving a card sends a `PATCH` request to the status update route. The `ApplicationStatusService` persists the status and sets `response_received_at` when the new status means the candidate heard back.

## Nested Workspace Records

Notes, contacts, interviews, and tasks are created through nested routes:

```text
POST /applications/{application}/notes
POST /applications/{application}/contacts
POST /applications/{application}/interviews
POST /applications/{application}/tasks
```

This is intentional. These records belong to an application, so the parent application is the authorization boundary.

## Attachments

Attachments are stored on Laravel's private `local` disk. The database stores metadata:

- category
- disk
- path
- original filename
- MIME type
- size

Users do not receive public file paths. Download and delete actions go through authorized controller methods. Deleting an attachment removes both the database row and the stored file.

## Frontend Patterns

- Vue files use JavaScript with `<script setup>`.
- Inertia `useForm` handles forms, validation errors, file uploads, and progress state.
- Shared UI components keep repeated patterns consistent: status badges, empty states, pagination, and application forms.
- shadcn-vue style primitives provide buttons, cards, inputs, labels, dialogs, dropdowns, and layout building blocks.
- Lucide icons make actions scannable without adding heavy visual noise.

## Testing

The feature tests cover:

- authentication redirects
- application CRUD and ownership
- validation errors
- dashboard metric scoping
- Kanban grouping
- nested workspace record creation and authorization
- task completion and deletion
- attachment upload, private download, and delete lifecycle
- seeded demo account completeness

## Interview Talking Points

- Why Inertia? It keeps Laravel as the source of truth while still giving Vue a modern app feel.
- Why nested routes? Child records belong to applications, so nesting makes authorization and domain intent clear.
- Why Form Requests? Validation and authorization stay close to each write action.
- Why services? Workflow rules like status updates and task completion are easier to test and reuse outside controllers.
- Why private file storage? Resume and cover letter files are sensitive and should not be publicly addressable.
