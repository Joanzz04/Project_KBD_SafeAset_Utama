
@extends('layouts.app')

@section('title', 'Kelola Akun Tidak Aktif - SafeAsset')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-navy-dark">Kelola Akun Tidak Aktif</h1>
        <p class="text-gray-600">
            Daftar akun yang tidak melakukan login selama minimal 3 bulan.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-lg bg-green-100 border border-green-200 px-4 py-3 text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-5 rounded-lg bg-red-100 border border-red-200 px-4 py-3 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200">
        <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-2 mb-5">
            <div>
                <h2 class="text-lg font-bold text-navy-dark">Daftar Akun Tidak Aktif</h2>
                <p class="text-sm text-gray-500">
                    Batas ketidakaktifan: {{ $cutoff->format('d M Y') }}
                </p>
            </div>

            <span class="text-sm text-gray-500">
                Total: {{ $users->total() }} akun
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-gray-500 font-semibold">Username</th>
                        <th class="px-4 py-3 text-left text-gray-500 font-semibold">Role</th>
                        <th class="px-4 py-3 text-left text-gray-500 font-semibold">Login Terakhir</th>
                        <th class="px-4 py-3 text-left text-gray-500 font-semibold">Tanggal Dibuat</th>
                        <th class="px-4 py-3 text-left text-gray-500 font-semibold">Status</th>
                        <th class="px-4 py-3 text-center text-gray-500 font-semibold">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse($users as $user)
                        <tr>
                            <td class="px-4 py-3 font-medium text-navy-dark">
                                {{ $user->username }}
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                @forelse($user->roles as $role)
                                    <span class="inline-block bg-gray-100 text-gray-700 px-2 py-1 rounded text-xs mr-1 mb-1">
                                        {{ $role->role_name }}
                                    </span>
                                @empty
                                    -
                                @endforelse
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                @if($user->last_login_at)
                                    {{ $user->last_login_at->format('d M Y, H:i') }}
                                @else
                                    <span class="text-gray-400 italic">Belum pernah login</span>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-gray-600">
                                {{ $user->created_at?->format('d M Y') ?? '-' }}
                            </td>

                            <td class="px-4 py-3">
                                <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-semibold">
                                    {{ $user->status }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-center">
                                <form
                                    action="{{ route('admin.inactive-users.deactivate', $user) }}"
                                    method="POST"
                                    onsubmit="return confirm('Apakah kamu yakin ingin menonaktifkan akun {{ $user->username }}?')"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-lg text-xs font-semibold transition"
                                    >
                                        Nonaktifkan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-400">
                                Tidak ada akun yang memenuhi kriteria tidak aktif selama 3 bulan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $users->links() }}
        </div>
    </div>

    <div class="mt-5 bg-blue-50 border border-blue-100 rounded-xl p-4">
        <h3 class="font-semibold text-navy-dark mb-1">Informasi</h3>
        <p class="text-sm text-gray-600">
            Akun yang dinonaktifkan akan memiliki status SUSPENDED.
            Data transaksi, properti, dan riwayat aktivitas tetap disimpan.
            Akun admin tidak akan ditampilkan dalam daftar ini.
        </p>
    </div>
@endsection
