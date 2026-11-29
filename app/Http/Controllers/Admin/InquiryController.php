<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $inquiries = Inquiry::with('property', 'assignee', 'user')
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.inquiries', [
            'inquiries' => $inquiries,
            'agents' => User::whereIn('role', ['agent', 'admin'])->active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'response' => ['nullable', 'string', 'max:3000'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:new,responded,closed'],
        ]);
        if (! empty($data['response']) && $data['response'] !== $inquiry->response) {
            $data['responded_at'] = now();
            $data['status'] = $data['status'] === 'new' ? 'responded' : $data['status'];
        }
        $inquiry->update($data);

        return back()->with('success', 'Inquiry updated.');
    }

    public function convert(Inquiry $inquiry)
    {
        $exists = Lead::where('phone', $inquiry->phone)->where('property_id', $inquiry->property_id)->exists();
        if (! $exists) {
            Lead::create([
                'name' => $inquiry->name, 'email' => $inquiry->email, 'phone' => $inquiry->phone ?? 'N/A',
                'source' => 'inquiry', 'property_id' => $inquiry->property_id, 'client_id' => $inquiry->user_id,
                'assigned_to' => $inquiry->assigned_to, 'notes' => $inquiry->subject."\n".$inquiry->message,
            ]);
        }

        return back()->with('success', $exists ? 'A lead for this contact already exists.' : 'Lead created from inquiry.');
    }
}
