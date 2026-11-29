<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->input('tab', 'upcoming');

        if ($tab === 'calendar') {
            $month = rescue(fn () => \Illuminate\Support\Carbon::createFromFormat('Y-m', (string) $request->input('month'))->startOfMonth(), now()->startOfMonth(), false);
            $gridStart = $month->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
            $gridEnd = $month->copy()->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
            $byDay = $request->user()->agentAppointments()->with('property', 'client')
                ->whereBetween('scheduled_at', [$gridStart, $gridEnd->copy()->endOfDay()])
                ->where('status', '!=', 'cancelled')->orderBy('scheduled_at')->get()
                ->groupBy(fn ($a) => $a->scheduled_at->toDateString());

            return view('shared.appointments-calendar', compact('tab', 'month', 'gridStart', 'gridEnd', 'byDay'));
        }

        $appointments = $request->user()->agentAppointments()->with('property', 'client')
            ->when($tab === 'upcoming', fn ($q) => $q->whereIn('status', ['pending', 'confirmed'])->orderBy('scheduled_at'))
            ->when($tab === 'past', fn ($q) => $q->whereIn('status', ['completed', 'cancelled'])->latest('scheduled_at'))
            ->paginate(15)->withQueryString();

        return view('shared.appointments', compact('appointments', 'tab'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->agent_id === $request->user()->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:confirmed,completed,cancelled'],
            'scheduled_at' => ['nullable', 'date'],
            'agent_notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $appointment->update(array_filter($data, fn ($v) => $v !== null));

        [$title, $icon, $tone] = match ($data['status']) {
            'confirmed' => ['Viewing confirmed', 'calendar-check', 'success'],
            'completed' => ['Viewing completed', 'check2-circle', 'navy'],
            default => ['Viewing cancelled', 'calendar-x', 'danger'],
        };
        alert_users($appointment->client_id, $title, '“'.$appointment->property->title.'” · '.$appointment->scheduled_at->format('D d M, H:i').($appointment->agent_notes ? ' — '.$appointment->agent_notes : ''),
            route('client.appointments'), $icon, $tone);

        return back()->with('success', 'Appointment '.$data['status'].'.');
    }
}
