<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\VacationPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VacationPeriodController extends Controller
{
    public function index()
    {
        return view('owner.vacations', ['periods' => VacationPeriod::orderByDesc('start_date')->paginate(12)]);
    }

    public function conflicts(Request $request)
    {
        $data = $request->validate(['start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'vacation_id' => ['nullable', 'integer']]);

        $reservations = $this->affectedReservations($data['start_date'], $data['end_date'], $data['vacation_id'] ?? null);

        return response()->json(['reservations' => $reservations, 'review_token' => hash('sha256', json_encode($reservations))]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $period = VacationPeriod::create($data);

        return redirect()->route('owner.vacations')->with('success', 'Vacation schedule created.');
    }

    public function update(Request $request, VacationPeriod $vacation)
    {
        $vacation->update($this->validated($request));

        return redirect()->route('owner.vacations')->with('success', 'Vacation schedule updated.');
    }

    public function toggle(VacationPeriod $vacation)
    {
        $vacation->update(['is_active' => ! $vacation->is_active]);

        return back()->with('success', 'Vacation schedule '.($vacation->is_active ? 'activated' : 'deactivated').'.');
    }

    public function destroy(VacationPeriod $vacation)
    {
        $vacation->delete();

        return back()->with('success', 'Vacation schedule deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        unset($data['confirm_conflicts']);
        $conflicts = $this->affectedReservations($data['start_date'], $data['end_date'], $request->route('vacation')?->id);
        $reviewToken = hash('sha256', json_encode($conflicts));
        if ($conflicts && (! $request->boolean('conflicts_reviewed') || ! hash_equals($reviewToken, (string) $request->input('review_token')))) {
            throw ValidationException::withMessages(['conflicts' => 'Review affected reservations and confirm before saving.']);
        }
        return $data;
    }

    private function affectedReservations(string $start, string $end, ?int $excludeId = null): array
    {
        return Reservation::with(['customer', 'items.gown'])
            ->whereIn('status', ['pending', 'awaiting_payment', 'confirmed'])
            ->whereDate('pickup_date', '<=', $end)->whereDate('return_date', '>=', $start)
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->orderBy('pickup_date')->get()->map(fn ($reservation) => [
                'code' => $reservation->reservation_code,
                'customer' => $reservation->customer?->full_name,
                'dates' => $reservation->pickup_date->format('M d, Y').' – '.$reservation->return_date->format('M d, Y'),
                'gowns' => $reservation->items->pluck('gown.name')->filter()->implode(', '),
                'status' => $reservation->status,
            ])->all();
    }
}
