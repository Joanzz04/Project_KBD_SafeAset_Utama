<a href="{{ route('properties.show', $prop) }}"
   class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden hover:shadow-lg transition block">
    <div class="h-32 bg-gradient-to-br from-slate-700 via-slate-600 to-[#9a6b4c] flex items-center justify-center">
        <i class="fa-solid fa-house-chimney-window text-3xl text-white/40"></i>
    </div>
    <div class="p-4">
        <span class="text-[10px] font-bold bg-green-100 text-green-800 px-2 py-0.5 rounded uppercase">Terverifikasi</span>
        <h3 class="font-bold text-lg mt-2">{{ $prop->title }}</h3>
        <p class="text-gold font-semibold">Rp {{ number_format((float) $prop->price, 0, ',', '.') }}</p>
        <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-location-dot mr-1"></i>{{ $prop->district }}, {{ $prop->city }}</p>
        @if($prop->description)
            <p class="text-xs text-gray-500 mt-2 line-clamp-2">{{ \Illuminate\Support\Str::limit($prop->description, 110) }}</p>
        @endif
        <span class="inline-block text-xs font-semibold text-[#9a6b4c] mt-3">Lihat Detail &rarr;</span>
    </div>
</a>
