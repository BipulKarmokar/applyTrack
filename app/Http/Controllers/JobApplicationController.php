<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJobApplicationRequest;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Http\Requests\UpdateJobApplicationRequest;
use App\Models\Company;
use App\Models\JobApplication;
use App\Services\ApplicationStatusService;
use App\Services\ApplicationTimelineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JobApplicationController extends Controller
{
    public function __construct(private readonly ApplicationTimelineService $timeline) {}

    public function index(Request $request): Response
    {
        return $this->renderKanban($request);
    }

    public function table(Request $request): Response
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
            'source' => $request->string('source')->toString(),
        ];
        $sortField = $request->string('sort', 'updated_at')->toString();
        $sortDirection = $request->string('direction', 'desc')->toString() === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['title', 'company', 'status', 'applied_at', 'deadline_at', 'updated_at'];

        if (! in_array($sortField, $allowedSorts, true)) {
            $sortField = 'updated_at';
        }

        $query = JobApplication::query()
            ->whereBelongsTo($request->user())
            ->with('company')
            ->withCount([
                'tasks as open_tasks_count' => fn ($query) => $query->whereNull('completed_at'),
            ])
            ->when($filters['search'], function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('title', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'], fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['source'], fn ($query, string $source) => $query->where('source', $source));

        if ($sortField === 'company') {
            $query->orderBy(
                Company::query()
                    ->select('name')
                    ->whereColumn('companies.id', 'job_applications.company_id'),
                $sortDirection
            );
        } else {
            $query->orderBy($sortField, $sortDirection);
        }

        return Inertia::render('Applications/Index', [
            'applications' => $query
                ->paginate(10)
                ->withQueryString()
                ->through(fn (JobApplication $application): array => $this->applicationSummary($application)),
            'filters' => $filters,
            'sort' => [
                'field' => $sortField,
                'direction' => $sortDirection,
            ],
            'statusOptions' => $this->statusOptions(),
            'sourceOptions' => $this->sourceOptions($request),
        ]);
    }

    public function create(Request $request): Response
    {
        $status = $request->string('status')->toString();

        return Inertia::render('Applications/Create', [
            ...$this->formOptions($request),
            'application' => [
                'status' => in_array($status, JobApplication::STATUSES, true) ? $status : 'applied',
            ],
        ]);
    }

    public function kanban(Request $request): Response
    {
        return $this->renderKanban($request);
    }

    private function renderKanban(Request $request, ?array $initialModal = null): Response
    {
        $applications = JobApplication::query()
            ->whereBelongsTo($request->user())
            ->with('company')
            ->withCount([
                'tasks as open_tasks_count' => fn ($query) => $query->whereNull('completed_at'),
            ])
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->get()
            ->groupBy('status');

        return Inertia::render('Applications/Kanban', [
            'columns' => collect(JobApplication::STATUSES)
                ->map(function (string $status) use ($applications): array {
                    $cards = $applications->get($status, collect())
                        ->map(fn (JobApplication $application): array => $this->applicationSummary($application))
                        ->values();

                    return [
                        'status' => $status,
                        'label' => str($status)->replace('_', ' ')->title()->toString(),
                        'count' => $cards->count(),
                        'applications' => $cards,
                    ];
                })
                ->values(),
            'statusOptions' => $this->statusOptions(),
            'initialModal' => $initialModal,
        ]);
    }

    public function store(StoreJobApplicationRequest $request): RedirectResponse
    {
        $application = $this->persistApplication(new JobApplication, $request->validated());

        return redirect()->route('applications.show', $application);
    }

    public function show(JobApplication $application): Response
    {
        $this->authorize('view', $application);

        return $this->renderKanban(request(), [
            'mode' => 'show',
            'application' => $this->applicationDetail($this->loadApplicationWorkspace($application)),
            ...$this->formOptions(request()),
        ]);
    }

    public function modal(JobApplication $application): JsonResponse
    {
        $this->authorize('view', $application);

        return response()->json([
            'application' => $this->applicationDetail($this->loadApplicationWorkspace($application)),
            ...$this->formOptions(request()),
        ]);
    }

    public function updateModal(UpdateJobApplicationRequest $request, JobApplication $application): RedirectResponse
    {
        $this->persistApplication($application, $request->validated());

        return redirect()->route('applications.show', $application);
    }

    public function edit(JobApplication $application): RedirectResponse
    {
        $this->authorize('update', $application);

        return redirect()->route('applications.show', $application);
    }

    public function update(UpdateJobApplicationRequest $request, JobApplication $application): RedirectResponse
    {
        $this->persistApplication($application, $request->validated());

        return redirect()->route('applications.show', $application);
    }

    public function destroy(JobApplication $application): RedirectResponse
    {
        $this->authorize('delete', $application);

        $application->delete();

        return redirect()->route('applications.index');
    }

    public function updateStatus(
        UpdateApplicationStatusRequest $request,
        JobApplication $application,
        ApplicationStatusService $statusService
    ): RedirectResponse {
        $statusService->updateStatus(
            $application,
            $request->validated('status'),
            $request->validated('ordered_ids', [])
        );

        return back();
    }

    private function persistApplication(JobApplication $application, array $data): JobApplication
    {
        $user = request()->user();
        $company = Company::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'name' => $data['company_name'],
            ],
            [
                'location' => $data['location'] ?? null,
            ],
        );

        $isNewApplication = ! $application->exists;
        $previousStatus = $application->status;

        $application->fill([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'title' => $data['title'],
            'status' => $data['status'],
            'source' => $data['source'] ?? null,
            'employment_type' => $data['employment_type'] ?? null,
            'location' => $data['location'] ?? null,
            'salary_range' => $data['salary_range'] ?? null,
            'posting_url' => $data['posting_url'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'applied_at' => $data['applied_at'] ?? null,
            'deadline_at' => $data['deadline_at'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        if ($isNewApplication || $previousStatus !== $application->status) {
            $application->sort_order = ((int) JobApplication::query()
                ->where('user_id', $user->id)
                ->where('status', $application->status)
                ->max('sort_order')) + 1;
        }

        $application->save();

        if ($isNewApplication) {
            $this->timeline->record($application, 'Application created in '.$this->timeline->statusLabel($application->status).'.');
        } elseif ($previousStatus !== $application->status) {
            $this->timeline->record(
                $application,
                'Moved from '.$this->timeline->statusLabel($previousStatus).' to '.$this->timeline->statusLabel($application->status).'.'
            );
        }

        return $application;
    }

    private function formOptions(Request $request): array
    {
        return [
            'statusOptions' => $this->statusOptions(),
            'priorityOptions' => [
                ['value' => 'low', 'label' => 'Low'],
                ['value' => 'medium', 'label' => 'Medium'],
                ['value' => 'high', 'label' => 'High'],
            ],
            'sourceOptions' => $this->sourceOptions($request),
        ];
    }

    private function sourceOptions(Request $request): array
    {
        $defaults = ['LinkedIn', 'Company site', 'Referral', 'Indeed', 'Recruiter outreach'];
        $existing = JobApplication::query()
            ->whereBelongsTo($request->user())
            ->whereNotNull('source')
            ->distinct()
            ->orderBy('source')
            ->pluck('source')
            ->all();

        return collect([...$defaults, ...$existing])
            ->filter()
            ->unique()
            ->values()
            ->map(fn (string $source): array => ['value' => $source, 'label' => $source])
            ->all();
    }

    private function statusOptions(): array
    {
        return collect(JobApplication::STATUSES)
            ->map(fn (string $status): array => [
                'value' => $status,
                'label' => str($status)->replace('_', ' ')->title()->toString(),
            ])
            ->all();
    }

    private function applicationSummary(JobApplication $application): array
    {
        return [
            'id' => $application->id,
            'title' => $application->title,
            'status' => $application->status,
            'sort_order' => $application->sort_order,
            'source' => $application->source,
            'employment_type' => $application->employment_type,
            'priority' => $application->priority,
            'location' => $application->location,
            'salary_range' => $application->salary_range,
            'posting_url' => $application->posting_url,
            'description' => $application->description,
            'applied_at' => $application->applied_at?->toDateString(),
            'deadline_at' => $application->deadline_at?->toDateString(),
            'updated_at' => $application->updated_at?->toDateString(),
            'open_tasks_count' => (int) ($application->open_tasks_count ?? 0),
            'company' => [
                'id' => $application->company?->id,
                'name' => $application->company?->name,
                'industry' => $application->company?->industry,
            ],
        ];
    }

    private function applicationFormData(JobApplication $application): array
    {
        return [
            ...$this->applicationSummary($application),
            'company_name' => $application->company?->name,
            'employment_type' => $application->employment_type,
            'salary_range' => $application->salary_range,
            'posting_url' => $application->posting_url,
            'description' => $application->description,
        ];
    }

    private function applicationDetail(JobApplication $application): array
    {
        return [
            ...$this->applicationFormData($application),
            'response_received_at' => $application->response_received_at?->toDateString(),
            'contacts' => $application->contacts->map(fn ($contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'title' => $contact->title,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'linkedin_url' => $contact->linkedin_url,
                'notes' => $contact->notes,
            ])->values(),
            'interviews' => $application->interviews->map(fn ($interview): array => [
                'id' => $interview->id,
                'type' => $interview->type,
                'scheduled_at' => $interview->scheduled_at?->toDateTimeString(),
                'location' => $interview->location,
                'outcome' => $interview->outcome,
                'notes' => $interview->notes,
            ])->values(),
            'tasks' => $application->tasks->map(fn ($task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'priority' => $task->priority,
                'due_at' => $task->due_at?->toDateTimeString(),
                'completed_at' => $task->completed_at?->toDateTimeString(),
                'notes' => $task->notes,
            ])->values(),
            'notes' => $application->notes->map(fn ($note): array => [
                'id' => $note->id,
                'kind' => $note->kind,
                'body' => $note->body,
                'created_at' => $note->created_at?->toDateTimeString(),
            ])->values(),
            'attachments' => $application->attachments->map(fn ($attachment): array => [
                'id' => $attachment->id,
                'category' => $attachment->category,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'uploaded_at' => $attachment->created_at?->toDateTimeString(),
            ])->values(),
        ];
    }

    private function loadApplicationWorkspace(JobApplication $application): JobApplication
    {
        return $application->load([
            'company',
            'contacts' => fn ($query) => $query->latest(),
            'interviews' => fn ($query) => $query->orderBy('scheduled_at'),
            'tasks' => fn ($query) => $query->orderByRaw('completed_at is not null')->orderBy('due_at'),
            'notes' => fn ($query) => $query->latest(),
            'attachments' => fn ($query) => $query->latest(),
        ]);
    }
}
