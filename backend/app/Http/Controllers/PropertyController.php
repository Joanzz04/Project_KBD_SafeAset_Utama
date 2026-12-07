<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Property;
use App\Models\PropertyPhoto;
use App\Models\UploadedFile as UploadedFileRecord;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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
            'property_photos'      => ['required', 'array', 'min:1', 'max:5'],
            'property_photos.*'    => ['file', 'max:5120', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png'],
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
            'property_photos.required'    => 'Minimal satu foto properti wajib diunggah.',
            'property_photos.array'       => 'Data foto properti tidak valid.',
            'property_photos.min'         => 'Minimal satu foto properti wajib diunggah.',
            'property_photos.max'         => 'Maksimal 5 foto properti.',
            'property_photos.*.file'      => 'Setiap item foto harus berupa file.',
            'property_photos.*.max'       => 'Ukuran foto maksimal 5 MB per file.',
            'property_photos.*.mimes'     => 'Foto hanya boleh berformat JPG atau PNG.',
            'property_photos.*.mimetypes' => 'Tipe foto tidak dikenali. Gunakan JPG atau PNG.',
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
        $storedPaths = [];

        DB::beginTransaction();

        try {
            $storedPath = $file->store('certificates', 'local');

            if (! $storedPath) {
                throw new \RuntimeException('File sertifikat gagal disimpan.');
            }

            $storedPaths[] = $storedPath;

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

            foreach ($request->file('property_photos') as $photo) {
                $photoPath = $photo->store('property_photos', 'local');

                if (! $photoPath) {
throw new \RuntimeException('Foto properti gagal disimpan.');
                }
                $storedPaths[] = $photoPath;

                $photoUpload = UploadedFileRecord::create([
                    'file_name' => mb_substr(basename($photo->getClientOriginalName()), 0, 255),
                    'mime_type' => $photo->getMimeType() ?: 'image/jpeg',
                    'file_size' => (int) $photo->getSize(),
                    'file_path' => $photoPath,
                ]);

                PropertyPhoto::create([
                    'property_id' => $property->id,
                    'file_id'     => $photoUpload->id,
                ]);
            }

            DB::commit();
        } catch (QueryException $e) {
            DB::rollBack();

            foreach ($storedPaths as $storedPath) {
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

            foreach ($storedPaths as $storedPath) {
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
            'Properti berhasil diajukan. Menunggu verifikasi agent.'
        );
    }

    /**
     * Halaman publik daftar seluruh properti terverifikasi (AVAILABLE).
     */
    public function catalog(Request $request)
    {
        $filters = [
            'q'           => trim((string) $request->query('q', '')),
            'location'    => trim((string) $request->query('location', '')),
            'city'        => trim((string) $request->query('city', '')),
            'price_range' => (string) $request->query('price_range', ''),
            'sort'        => (string) $request->query('sort', 'latest'),
        ];

        if (! DB::getSchemaBuilder()->hasTable('properties')) {
            $properties = new LengthAwarePaginator([], 0, 9);
            $cities = collect();

            return view('properties.catalog', compact('properties', 'cities', 'filters'));
        }

        $query = Property::available()->with('seller');

        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('district', 'like', $like);
            });
        }

        if ($filters['location'] !== '') {
            $locLike = '%' . addcslashes($filters['location'], '%_\\') . '%';
            $query->where(function ($sub) use ($locLike) {
                $sub->where('city', 'like', $locLike)
                    ->orWhere('district', 'like', $locLike);
            });
        }

        if ($filters['city'] !== '') {
            $query->where('city', $filters['city']);
        }

        match ($filters['price_range']) {
            'under_500m' => $query->where('price', '<', 500000000),
            '500m_1b'    => $query->whereBetween('price', [500000000, 1000000000]),
            '1b_3b'      => $query->whereBetween('price', [1000000000, 3000000000]),
            'above_3b'   => $query->where('price', '>', 3000000000),
            default      => null,
        };

        match ($filters['sort']) {
            'price_asc'  => $query->orderBy('price', 'asc')->latest('id'),
            'price_desc' => $query->orderBy('price', 'desc')->latest('id'),
            default      => $query->latest('id'),
        };

        $properties = $query->paginate(9)->withQueryString();
        $cities = Property::available()
            ->select('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        return view('properties.catalog', compact('properties', 'cities', 'filters'));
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
                ->whereIn('status', [Offer::STATUS_SUBMITTED, Offer::STATUS_COUNTERED])
                ->where('expires_at', '>', now())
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

}
