<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Lead;
use App\Models\Property;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $appointments = $request->user()->clientAppointments()->with('property.images', 'agent')
            ->orderByRaw("FIELD(status, 'confirmed', 'pending', 'completed', 'cancelled')")
            ->orderBy('scheduled_at')->paginate(10);

        return view('client.appointments', compact('appointments'));
    }

    public function store(Request $request, Property $property)
    {
        abort_unless($property->status === 'approved', 404);

        $data = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'client_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment = $request->user()->clientAppointments()->create($data + [
            'property_id' => $property->id,
            'agent_id' => $property->agent_id ?? $property->partner_id,
        ]);

        alert_users($appointment->agent_id, 'New viewing request', $request->user()->name.' wants to view “'.$property->title.'” on '.$appointment->scheduled_at->format('D d M, H:i').'.',
            route($appointment->agent?->isPartner() ? 'partner.appointments.index' : 'agent.appointments.index'), 'calendar-plus', 'orange');

        $this->touchLead($request->user(), $property, 'qualified');

        return redirect()->route('client.appointments')->with('success', 'Viewing requested. The agent will confirm the time with you.');
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->client_id === $request->user()->id, 403);
        abort_if(in_array($appointment->status, ['completed', 'cancelled']), 422);

        $appointment->update(['status' => 'cancelled']);
        alert_users($appointment->agent_id, 'Viewing cancelled', $request->user()->name.' cancelled the viewing of “'.$appointment->property->title.'”.', null, 'calendar-x', 'danger');

        return back()->with('success', 'Appointment cancelled.');
    }

    /** Keep the CRM pipeline in sync with what the client is doing. */
    public static function touchLead($user, Property $property, string $status): void
    {
        $lead = Lead::firstOrNew(['client_id' => $user->id, 'property_id' => $property->id]);
        $order = array_flip(Lead::STATUSES);
        if (! $lead->exists) {
            $lead->fill([
                'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone ?? 'N/A',
                'source' => 'website', 'interest' => $property->purpose === 'rent' ? 'rent' : 'buy',
                'property_type' => $property->type, 'preferred_location' => $property->district, 'budget' => $property->price,
                'assigned_to' => $property->agent_id, 'partner_id' => $property->partner_id,
            ]);
        }
        if (! $lead->exists || $order[$status] > $order[$lead->status]) {
            $lead->status = $status;
        }
        $lead->save();
    }
}
