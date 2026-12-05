<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AgentDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Hanya listing yang dipilihkan seller kepada agent ini.
        $pendingCount = Property::where('status', 'PENDING_REVIEW')
            ->where('agent_id', $user->id)
            ->count();
        $myTransactions = DB::table('transactions')
            ->where('agent_id', $user->id)
            ->count();

        return view('agent.dashboard', compact('pendingCount', 'myTransactions'));
    }

    public function listings()
    {
        $properties = Property::where('status', 'PENDING_REVIEW')
            ->where('agent_id', Auth::id())
            ->orderBy('created_at', 'asc')
            ->paginate(15);

        return view('agent.listings', compact('properties'));
    }

    public function approveListing(Request $request, $id)
    {
        $request->validate(['note' => 'nullable|string|max:500']);

        $property = Property::findOrFail($id);

        // Hanya agent yang dipilih seller yang boleh memverifikasi listing ini.
        abort_unless((int) $property->agent_id === (int) Auth::id(), 403, 'Listing ini bukan tanggung jawab Anda.');

        if ($property->status !== 'PENDING_REVIEW') {
            return back()->withErrors(['msg' => 'Listing tidak dalam status PENDING_REVIEW.']);
        }

        DB::transaction(function () use ($property, $request) {
            $old = $property->status;
            $property->update([
                'status' => 'AVAILABLE',
                'agent_id' => Auth::id(),
            ]);

            DB::table('transaction_logs')->insert([
                'transaction_id' => null,
                'actor_id' => Auth::id(),
                'actor_role' => 'AGENT',
                'action_name' => 'LISTING_APPROVED',
                'old_value' => json_encode(['status' => $old]),
                'new_value' => json_encode(['status' => 'AVAILABLE', 'note' => $request->note]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        app(\App\Services\Notifier::class)->listingApproved($property, Auth::user());

        return back()->with('success', 'Listing disetujui dan kini AVAILABLE.');
    }

    public function rejectListing(Request $request, $id)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $property = Property::findOrFail($id);

        // Hanya agent yang dipilih seller yang boleh memverifikasi listing ini.
        abort_unless((int) $property->agent_id === (int) Auth::id(), 403, 'Listing ini bukan tanggung jawab Anda.');

        if ($property->status !== 'PENDING_REVIEW') {
            return back()->withErrors(['msg' => 'Listing tidak dalam status PENDING_REVIEW.']);
        }

        DB::transaction(function () use ($property, $request) {
            $property->update(['status' => 'REMOVED']);

            DB::table('transaction_logs')->insert([
                'transaction_id' => null,
                'actor_id' => Auth::id(),
                'actor_role' => 'AGENT',
                'action_name' => 'LISTING_REJECTED',
                'old_value' => json_encode(['status' => 'PENDING_REVIEW']),
                'new_value' => json_encode(['status' => 'REMOVED', 'reason' => $request->reason]),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        app(\App\Services\Notifier::class)->listingRejected($property, $request->reason);

        return back()->with('success', 'Listing ditolak.');
    }

    public function transactions()
    {
        $transactions = \App\Models\Transaction::with(['property', 'buyer', 'seller'])
            ->where('agent_id', Auth::id())
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('agent.transactions', compact('transactions'));
    }
}
