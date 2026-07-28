<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organizer;
use Illuminate\Http\Request;

class OrganizerController extends Controller
{
    public function index()
    {
        // Show only pending organizer registrations for admin approval.
        $organizers = Organizer::pendingVerification()->latest()->paginate(15);
        return view('admin.organizers.index', compact('organizers'));
    }

    public function approve(Request $request, Organizer $organizer)
    {
        $organizer->approve(auth()->user(), $request->input('notes'));

        // Activate owner user if present
        $owner = $organizer->getOwner();
        if ($owner) {
            $owner->is_active = true;
            $owner->save();
        }

        return redirect()->route('admin.organizers.index')->with('success', 'Organizer approved successfully.');
    }

    public function reject(Request $request, Organizer $organizer)
    {
        $organizer->suspend($request->input('reason'));
        return redirect()->route('admin.organizers.index')->with('success', 'Organizer rejected.');
    }
}
