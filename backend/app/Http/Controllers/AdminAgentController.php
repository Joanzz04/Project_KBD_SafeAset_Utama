<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\AgentAccountService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class AdminAgentController extends Controller
{
    public function index(AgentAccountService $agentService)
    {
        $agents = User::withActiveRole('AGENT')
            ->orderByDesc('created_at')
            ->paginate(15);

        $agents->getCollection()->transform(function (User $agent) {
            try {
                $email = $agent->email;
                $agent->setAttribute('safe_email', is_string($email) && $email !== '' ? $email : '-');
            } catch (DecryptException) {
                $agent->setAttribute('safe_email', '[tidak dapat didekripsi]');
            }

            return $agent;
        });

        $agentIds = $agents->getCollection()->pluck('id')->all();
        $agentWorkloads = $agentService->workloadsFor($agentIds);
        $replacementAgents = $agentService->activeAgents();

        return view('admin.agents.index', compact('agents', 'agentWorkloads', 'replacementAgents'));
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

    public function destroy(Request $request, User $user, AgentAccountService $agentService)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $request->merge(['delete_agent_id' => $user->id]);

        $validated = $request->validate([
            'delete_reason'        => ['required', 'string', 'min:10', 'max:500'],
            'replacement_agent_id' => ['nullable', 'integer'],
        ], [
            'delete_reason.required'       => 'Alasan penghapusan akun agent wajib diisi.',
            'delete_reason.min'            => 'Alasan penghapusan minimal 10 karakter.',
            'delete_reason.max'            => 'Alasan penghapusan maksimal 500 karakter.',
            'replacement_agent_id.integer' => 'Agent pengganti tidak valid.',
        ]);

        $replacementId = isset($validated['replacement_agent_id'])
            ? (int) $validated['replacement_agent_id']
            : null;

        try {
            $result = $agentService->removeAgent(
                $request->user(),
                $user,
                $validated['delete_reason'],
                $replacementId,
                (string) $request->ip()
            );
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Gagal menghapus akun agent. Silakan coba lagi.');
        }

        if ($result['status'] !== 'ok') {
            $message = match ($result['status']) {
                'self'                     => 'Anda tidak dapat menghapus akun Anda sendiri.',
                'not_agent'                => "Akun {$user->username} bukan akun Agent.",
                'already_removed'          => "Akun agent {$user->username} sudah tidak aktif.",
                'no_role'                  => 'Role AGENT belum tersedia di tabel roles.',
                'replacement_required'     => "Agent {$user->username} masih menangani {$result['active_listings']} listing aktif dan {$result['active_transactions']} transaksi berjalan. Pilih agent pengganti terlebih dahulu.",
                'no_replacement_available' => "Agent {$user->username} masih menangani {$result['active_listings']} listing aktif dan {$result['active_transactions']} transaksi berjalan, sementara belum ada agent aktif lain sebagai pengganti. Buat akun agent baru terlebih dahulu.",
                'invalid_replacement'      => 'Agent pengganti yang dipilih tidak valid atau sudah tidak aktif.',
                'replacement_conflict'     => 'Agent pengganti terlibat sebagai pembeli/penjual pada transaksi terkait sehingga tidak dapat ditugaskan.',
                default                    => 'Akun agent tidak ditemukan.',
            };

            return back()->with('error', $message);
        }

        $username = $result['target_username'];
        $successMessage = $result['mode'] === 'DELETED'
            ? "Akun agent {$username} berhasil dihapus permanen."
            : "Akun agent {$username} berhasil dinonaktifkan dan aksesnya dicabut (akun disimpan berstatus nonaktif karena memiliki riwayat transaksi atau audit log).";

        $reassigned = [];
        if ($result['reassigned_listings'] > 0) {
            $reassigned[] = "{$result['reassigned_listings']} listing properti";
        }
        if ($result['reassigned_transactions'] > 0) {
            $reassigned[] = "{$result['reassigned_transactions']} transaksi aktif";
        }
        if ($reassigned !== [] && $result['replacement']) {
            $successMessage .= ' ' . implode(' dan ', $reassigned) . " dialihkan ke agent {$result['replacement']->username}.";
        }

        return back()->with('success', $successMessage);
    }
}
