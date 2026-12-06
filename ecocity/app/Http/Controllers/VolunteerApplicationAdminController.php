<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\DomainException;
use App\Http\Requests\Admin\RejectVolunteerApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VolunteerApplicationAdminController extends Controller
{
    public function __construct(
        private readonly VolunteerApplicationAdminService $service,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('admin');

        $status = (string) $request->query('status', VolunteerApplicationStatus::Pending->value);
        $search = trim((string) $request->query('q', ''));

        $query = VolunteerApplication::query()
            ->with(['direction', 'reviewer', 'createdUser']);

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if ($status === VolunteerApplicationStatus::Pending->value) {
            $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $applications = $query->paginate(15)->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'currentStatus' => $status,
            'search' => $search,
        ]);
    }

    public function approve(Request $request, VolunteerApplication $application): RedirectResponse
    {
        Gate::authorize('admin');

        try {
            $result = $this->service->approve($application, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('applications.index')
                ->with('error', $e->getMessage());
        }

        $redirect = redirect()
            ->route('applications.index')
            ->with('success', __('ecocity.volunteer.approved_success', ['id' => $application->id]));

        if ($result['warning'] !== null) {
            $redirect->with('warning', $result['warning']);
        }

        return $redirect;
    }

    public function reject(RejectVolunteerApplicationRequest $request, VolunteerApplication $application): RedirectResponse
    {
        Gate::authorize('admin');

        try {
            $this->service->reject($application, $request->user(), $request->string('reason')->toString());
        } catch (DomainException $e) {
            return redirect()
                ->route('applications.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('applications.index')
            ->with('success', __('ecocity.volunteer.rejected_success', ['id' => $application->id]));
    }
}
