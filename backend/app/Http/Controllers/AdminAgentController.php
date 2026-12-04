<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class AdminAgentController extends Controller
{
    public function index()
    {
        $agents = User::whereHas('roles', function ($q) {
            $q->where('role_name', 'AGENT');
        })->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.agents.index', compact('agents'));
    }

    public function create()
    {
        return view('admin.agents.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:100|unique:users,username',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'regex:/^[0-9]+$/', 'min:11', 'max:15'],
        ]);

        $username = trim($validated['username']);
        $email = strtolower(trim($validated['email']));
        $phone = $validated['phone'];
        $emailHash = hash('sha256', $email);

        if (User::where('email_hash', $emailHash)->exists()) {
            return back()->withErrors(['email' => 'Email sudah terdaftar.'])->withInput();
        }

        $tempPassword = Str::password(12, symbols: true);

        try {
            $agent = DB::transaction(function () use ($username, $email, $phone, $emailHash, $tempPassword): User {
                $roleAgent = Role::where('role_name', 'AGENT')->firstOrFail();

                $agent = User::create([
                    'username' => $username,
                    'email' => $email,
                    'email_hash' => $emailHash,
                    'phone' => $phone,
                    'password_hash' => Hash::make($tempPassword),
                    'status' => 'ACTIVE',
                    'must_change_password' => true,
                ]);

                DB::table('user_roles')->insert([
                    'user_id' => $agent->id,
                    'role_id' => $roleAgent->id,
                    'status' => 'ACTIVE',
                ]);

                DB::table('transaction_logs')->insert([
                    'transaction_id' => null,
                    'actor_id' => auth()->id(),
                    'actor_role' => 'ADMIN',
                    'action_name' => 'AGENT_CREATED',
                    'new_value' => json_encode([
                        'agent_id' => $agent->id,
                        'username' => $agent->username,
                    ]),
                    'ip_address' => request()->ip(),
                    'created_at' => now(),
                ]);

                return $agent;
            });

            return redirect()->route('admin.agents.index')
                ->with('success', 'Agent berhasil dibuat.')
                ->with('temp_password', $tempPassword)
                ->with('agent_username', $agent->username);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withErrors(['store' => 'Gagal membuat akun agent. Periksa data dan coba lagi.'])
                ->withInput();
        }
    }
}
