<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Http\Requests\Volunteer\StoreVolunteerApplicationRequest;
use App\Models\Direction;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VolunteerController extends Controller
{
    public function __construct(
        private readonly VolunteerApplicationService $service,
    ) {}

    public function index(): View
    {
        $directions = Direction::query()->orderBy('sort_order')->get();

        return view('volunteer.index', [
            'directions' => $directions,
            'preferredTimeOptions' => trans('ecocity.preferred_times'),
        ]);
    }

    public function store(StoreVolunteerApplicationRequest $request): RedirectResponse
    {
        try {
            $application = $this->service->submit($request->validated(), $request);
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->withErrors([$e->field ?? 'email' => $e->getMessage()])
                ->with('existing_user_login_hint', $e->getMessage() === __('ecocity.volunteer.already_registered_email'));
        }

        $number = $application?->id ?? random_int(1000, 9999);

        return redirect()
            ->route('volunteer.thanks')
            ->with('application_number', $number);
    }

    public function thanks(Request $request): View
    {
        $applicationNumber = $request->session()->get('application_number');

        return view('volunteer.thanks', [
            'applicationNumber' => $applicationNumber,
        ]);
    }
}
