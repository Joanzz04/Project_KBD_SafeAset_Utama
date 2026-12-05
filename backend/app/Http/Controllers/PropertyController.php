<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Property;
use App\Models\UploadedFile as UploadedFileRecord;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PropertyController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /**
     * Daftar listing milik SELLER yang sedang login.
     */
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user?->isSeller(), 403, 'Halaman ini hanya untuk Seller.');

        $properties = Property::with('certificate')
            ->where('seller_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        $stats = [
            'total'     => Property::where('seller_id', $user->id)->count(),
            'pending'   => Property::where('seller_id', $user->id)->where('status', 'PENDING_REVIEW')->count(),
            'available' => Property::where('seller_id', $user->id)->where('status', 'AVAILABLE')->count(),
            'sold'      => Property::where('seller_id', $user->id)->where('status', 'SOLD')->count(),
        ];

        return view('properties.index', compact('properties', 'stats'));
    }

    /**
     * Form tambah listing. Hanya SELLER aktif.
     */
    public function create(Request $request)
    {
        abort_unless($request->user()?->isSeller(), 403, 'Halaman ini hanya untuk Seller.');

        // Seller memilih agent penanggung jawab dari daftar agent aktif.
        $agents = User::withActiveRole('AGENT')->orderBy('username')->get(['id', 'username']);

        return view('properties.create', compact('agents'));
    }

    /**
     * Simpan listing baru + sertifikat.
     *
     * Alamat lengkap dienkripsi oleh cast model. Nomor sertifikat tidak
     * disimpan mentah; hanya blind index HMAC untuk pengecekan duplikat.
     */
    public function store(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user?->isSeller(), 403, 'Halaman ini hanya untuk Seller.');

        $validated = $request->validate([
            'title'              => ['required', 'string', 'max:255'],
            'price'              => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
            'city'               => ['required', 'string', 'max:100'],
            'district'           => ['required', 'string', 'max:100'],
            'full_address'       => ['required', 'string', 'max:1000'],
            'description'        => ['nullable', 'string', 'max:5000'],
            'certificate_number' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9.\-\/\s]+$/'],
            'agent_id'           => ['required', 'integer'],
            'certificate_file'   => [
                'required',
                'file',
                'max:5120',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
            ],
        ], [
            'title.required'              => 'Judul properti wajib diisi.',
            'title.max'                   => 'Judul maksimal 255 karakter.',
            'price.required'              => 'Harga wajib diisi.',
            'price.numeric'               => 'Harga harus berupa angka.',
            'price.min'                   => 'Harga harus lebih dari 0.',
            'city.required'               => 'Kota wajib diisi.',
            'district.required'           => 'Kecamatan wajib diisi.',
            'full_address.required'       => 'Alamat lengkap wajib diisi.',
            'certificate_number.required' => 'Nomor sertifikat wajib diisi.',
            'agent_id.required'           => 'Pilih agent yang akan memverifikasi listing Anda.',
            'agent_id.integer'            => 'Agent yang dipilih tidak valid.',
            'certificate_number.regex'    => 'Nomor sertifikat hanya boleh huruf, angka, titik, garis miring, dan spasi.',
            'certificate_file.required'   => 'File sertifikat wajib diunggah.',
            'certificate_file.max'        => 'Ukuran file maksimal 5 MB.',
            'certificate_file.mimes'      => 'File harus berupa PDF, JPG, JPEG, atau PNG.',
            'certificate_file.mimetypes'  => 'Tipe file tidak dikenali. Gunakan PDF, JPG, JPEG, atau PNG.',
        ]);

        // Agent yang dipilih harus agent aktif (cegah memilih user sembarang lewat request manual).
        $agent = User::withActiveRole('AGENT')->whereKey($validated['agent_id'])->first();
        if (! $agent) {
            return back()->withErrors([
                'agent_id' => 'Agent yang dipilih tidak valid atau tidak aktif.',
            ])->withInput();
        }

        $normalizedCertificate = preg_replace(
            '/[^A-Z0-9]/',
            '',
            Str::upper($validated['certificate_number'])
        );

        if ($normalizedCertificate === '') {
            return back()->withErrors([
                'certificate_number' => 'Nomor sertifikat tidak valid.',
            ])->withInput();
        }

        $blindIndex = hash_hmac(
            'sha256',
            $normalizedCertificate,
            (string) config('app.key')
        );

        if (Property::where('certificate_number_blind_index', $blindIndex)->exists()) {
            return back()->withErrors([
                'certificate_number' => 'Nomor sertifikat ini sudah terdaftar pada listing lain.',
            ])->withInput();
        }

        $file = $request->file('certificate_file');
        $storedPath = null;

        DB::beginTransaction();

        try {
            $storedPath = $file->store('certificates', 'local');

            if (! $storedPath) {
                throw new \RuntimeException('File sertifikat gagal disimpan.');
            }

            $upload = UploadedFileRecord::create([
                'file_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'file_size' => (int) $file->getSize(),
                'file_path' => $storedPath,
            ]);

            $property = Property::create([
                'seller_id'                     => $user->id,
                'title'                         => $validated['title'],
                'price'                         => $validated['price'],
                'city'                          => $validated['city'],
                'district'                      => $validated['district'],
                'full_address_encrypted'        => $validated['full_address'],
                'description'                   => $validated['description'] ?? null,
                'certificate_number_blind_index' => $blindIndex,
                'certificate_file_id'           => $upload->id,
                'agent_id'                      => $agent->id,
                'status'                        => 'PENDING_REVIEW',
            ]);

            DB::commit();
        } catch (QueryException $e) {
            DB::rollBack();

            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return back()->withErrors([
                    'certificate_number' => 'Nomor sertifikat ini sudah terdaftar pada listing lain.',
                ])->withInput();
            }

            Log::error('Listing properti gagal disimpan', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->withErrors([
                'property' => 'Listing gagal disimpan. Coba lagi beberapa saat.',
            ])->withInput();
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            Log::error('Listing properti gagal disimpan', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return back()->withErrors([
                'property' => 'Listing gagal disimpan. Coba lagi beberapa saat.',
            ])->withInput();
        }

        $this->audit->log('PROPERTY_SUBMITTED', null, $user->id, null, null, [
            'property_id' => $property->id,
            'status'      => 'PENDING_REVIEW',
            'title'       => $property->title,
            'price'       => $property->price,
            'city'        => $property->city,
            'district'    => $property->district,
        ], $request->ip());

        app(\App\Services\Notifier::class)->listingSubmitted($property);

        return redirect()->route('properties.index')->with(
            'success',
            'Properti berhasil diajukan. Menunggu verifikasi admin.'
        );
    }

    /**
     * Detail listing. Publik hanya boleh melihat yang AVAILABLE.
     */
    public function show(Request $request, Property $property)
    {
        $user = $request->user();

        // Listing tayang terbuka untuk umum. Listing lain hanya untuk pihak yang terlibat
        // (seller, agent pilihan seller, admin, dan pembeli/agent pada transaksinya).
        $canView = $property->status === 'AVAILABLE'
            || ($user && (
                (int) $user->id === (int) $property->seller_id
                || (int) $user->id === (int) $property->agent_id
                || $user->isAdmin()
                || DB::table('transactions')
                    ->where('property_id', $property->id)
                    ->where('buyer_id', $user->id)
                    ->exists()
            ));

        abort_unless($canView, 404);

        $property->load(['seller', 'certificate']);

        // Penawaran aktif milik buyer yang sedang melihat (untuk panel tawar).
        $myOffer = null;
        if ($user && $property->status === 'AVAILABLE' && $user->hasRole('BUYER')) {
            $myOffer = Offer::where('property_id', $property->id)
                ->where('buyer_id', $user->id)
                ->where('status', Offer::STATUS_SUBMITTED)
                ->first();
        }

        return view('properties.show', compact('property', 'myOffer'));
    }

    /**
     * Unduh sertifikat. Hanya pemilik listing atau ADMIN.
     */
    public function certificate(Request $request, Property $property)
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->id === $property->seller_id || $user->isAdmin()),
            403,
            'Akses ditolak.'
        );

        $file = $property->certificate;

        abort_unless($file && Storage::disk('local')->exists($file->file_path), 404);

        return Storage::disk('local')->download($file->file_path, $file->file_name);
    }

    /**
     * Halaman verifikasi properti untuk ADMIN.
     */
    public function adminIndex(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $properties = Property::with(['seller', 'certificate'])
            ->orderByRaw("FIELD(status, 'PENDING_REVIEW', 'AVAILABLE', 'RESERVED', 'SOLD', 'REMOVED')")
            ->orderByDesc('created_at')
            ->paginate(15);

        $stats = [
            'pending'   => Property::where('status', 'PENDING_REVIEW')->count(),
            'available' => Property::where('status', 'AVAILABLE')->count(),
            'removed'   => Property::where('status', 'REMOVED')->count(),
            'total'     => Property::count(),
        ];

        return view('admin.properties', compact('properties', 'stats'));
    }

    /**
     * Setujui listing: PENDING_REVIEW -> AVAILABLE.
     */
    public function approve(Request $request, Property $property)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        if ($property->status !== 'PENDING_REVIEW') {
            return back()->withErrors([
                'property' => 'Listing ini sudah diproses.',
            ]);
        }

        DB::transaction(function () use ($property, $request) {
            $locked = Property::whereKey($property->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'PENDING_REVIEW') {
                abort(409, 'Listing sudah diproses.');
            }

            $locked->update(['status' => 'AVAILABLE']);
        });

        $this->audit->log('PROPERTY_APPROVED', null, $request->user()->id, null, [
            'property_id' => $property->id,
            'seller_id'   => $property->seller_id,
            'status'      => 'PENDING_REVIEW',
        ], [
            'property_id' => $property->id,
            'seller_id'   => $property->seller_id,
            'status'      => 'AVAILABLE',
        ], $request->ip());

        app(\App\Services\Notifier::class)->listingApproved($property);

        return back()->with('success', 'Properti disetujui dan sekarang tayang.');
    }

    /**
     * Tolak listing: PENDING_REVIEW -> REMOVED.
     */
    public function reject(Request $request, Property $property)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Akses ditolak.');

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ], [
            'review_note.required' => 'Alasan penolakan wajib diisi.',
            'review_note.max'      => 'Alasan maksimal 500 karakter.',
        ]);

        if ($property->status !== 'PENDING_REVIEW') {
            return back()->withErrors([
                'property' => 'Listing ini sudah diproses.',
            ]);
        }

        DB::transaction(function () use ($property) {
            $locked = Property::whereKey($property->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'PENDING_REVIEW') {
                abort(409, 'Listing sudah diproses.');
            }

            $locked->update(['status' => 'REMOVED']);
        });

        $this->audit->log('PROPERTY_REJECTED', null, $request->user()->id, null, [
            'property_id' => $property->id,
            'seller_id'   => $property->seller_id,
            'status'      => 'PENDING_REVIEW',
        ], [
            'property_id' => $property->id,
            'seller_id'   => $property->seller_id,
            'status'      => 'REMOVED',
            'review_note' => $validated['review_note'],
        ], $request->ip());

        app(\App\Services\Notifier::class)->listingRejected($property, $validated['review_note']);

        return back()->with('success', 'Properti ditolak dan tidak tayang.');
    }
}
