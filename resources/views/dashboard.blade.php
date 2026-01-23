<x-app-layout>
<div class="bg-[#F2F4FF] min-h-screen pb-12">
    <div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-4">
        <div class="bg-[#5A81FA] max-w-7xl mx-auto relative overflow-hidden rounded-xl shadow-lg h-80">
            <div class="absolute inset-0 flex flex-col items-center justify-center text-white p-6">
                <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight text-center drop-shadow-md">
                    Welcome to Our Bakery
                </h1>
                <p class="py-6 mt-2 text-lg md:text-xl text-center font-medium opacity-90">
                    Freshly baked every day, just for you.
                </p>
            </div>
        </div>
    </div>
    
    <div class="py-6 px-4">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
        <div class="bg-[#5A81FA] max-w-7xl mx-auto relative overflow-visible rounded-xl shadow-lg h-19 p-3" 
             x-data="{ search: '', results: [] }" 
             @click.away="search = ''">
            
            <div class="relative">
                <input 
                    type="text" 
                    x-model="search"
                    @input.debounce.300ms="
                        if (search.length > 1) {
                            fetch('/api/search-cakes?q=' + search)
                                .then(res => res.json())
                                .then(data => results = data)
                        } else {
                            results = []
                        }
                    "
                    placeholder="Cari kue favoritmu..." 
                    class="w-full bg-white text-white border-none rounded-lg focus:ring-2 focus:ring-blue-600 placeholder-gray-400"
                >

                <div class="absolute z-50 w-full mt-2 bg-[#343338] border border-gray-700 rounded-xl shadow-2xl overflow-hidden" 
                     x-show="search.length > 1 && results.length > 0" 
                     x-cloak>
                    <template x-for="item in results" :key="item.id">
                        <a :href="'/product/' + item.slug" 
                           class="flex items-center p-3 hover:bg-[#404040] transition border-b border-gray-700 last:border-none">
                            <img :src="'/images/' + item.image" class="w-12 h-12 object-cover rounded-md mr-4">
                            <div>
                                <p class="text-white font-bold" x-text="item.name"></p>
                                <p class="text-green-500 text-sm" x-text="'Rp ' + new Intl.NumberFormat('id-ID').format(item.price)"></p>
                            </div>
                        </a>
                    </template>
                </div>

                <div class="absolute z-50 w-full mt-2 bg-[#343338] p-4 text-gray-400 text-center rounded-xl shadow-2xl"
                     x-show="search.length > 1 && results.length === 0" 
                     x-cloak>
                    Kue tidak ditemukan...
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="py-6 px-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
            <div class="bg-[#5A81FA] max-w-7xl mx-auto relative overflow-hidden rounded-xl shadow-lg h-19">
                <div class="p-3 text-gray-900">
                    <h1 class="text-white text-4xl font-extrabold tracking-tight"> 
                        {{ __("Best Seller") }} 
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto sm:px-6 lg:px-4 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">  
        @foreach ($cakes as $cake)
        @if ($cake->best_seller == 'yes')
        <div class="bg-[#5A81FA] rounded-xl shadow-sm p-4 flex flex-col">
            <img src="{{ asset('images/' . $cake->image) }}" class="w-full h-40 object-cover rounded-lg">
            <h3 class="text-white font-bold mt-2">{{ $cake->name }}</h3>
            <p class="text-green-600 mt-2">Rp {{ number_format($cake->price, 0, ',', '.') }}</p>
            <p class="text-white mb-4">Stock {{ number_format($cake->stock) }}</p>
            <a href="{{ route('product.detail', $cake->slug) }}" 
                class="mt-auto w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition text-center">Pesan
            </a>
        </div>
        @endif
        @endforeach
    </div>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
            <div class="bg-[#5A81FA] max-w-7xl mx-auto relative overflow-hidden rounded-xl shadow-lg h-19">
                <div class="p-3 text-gray-900">
                    <h1 class="text-white text-4xl font-extrabold tracking-tight"> 
                        {{ __("Other Products") }} 
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto sm:px-6 lg:px-4 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">  
        @foreach ($cakes as $cake)
        <div class="bg-[#5A81FA] rounded-xl shadow-sm p-4 flex flex-col">
            <img src="{{ asset('images/' . $cake->image) }}" class="w-full h-40 object-cover rounded-lg">
            <h3 class="text-white font-bold mt-2">{{ $cake->name }}</h3>
            <p class="text-green-600 mt-2">Rp {{ number_format($cake->price, 0, ',', '.') }}</p>
            <p class="text-white mb-4">Stock {{ number_format($cake->stock) }}</p>
            <a href="{{ route('product.detail', $cake->slug) }}" 
                class="mt-auto w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition text-center">Pesan
            </a>
        </div>
        @endforeach
    </div>

    <div class="py-12 px-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
            <div class="bg-[#5A81FA] overflow-hidden shadow-lg rounded-xl">
                <div class="p-6">
                    <h2 class="text-white text-3xl font-extrabold mb-6 tracking-tight">
                        {{ __("Status Pesanan Anda") }}
                    </h2>

                    <div class="overflow-x-auto rounded-lg shadow-inner bg-white/10 p-1">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="text-white border-b border-blue-400/50">
                                    <th class="px-4 py-4 font-bold uppercase text-sm">Produk</th>
                                    <th class="px-4 py-4 font-bold uppercase text-sm text-center">Jumlah</th>
                                    <th class="px-4 py-4 font-bold uppercase text-sm">Pembayaran</th>
                                    <th class="px-4 py-4 font-bold uppercase text-sm">Status</th>
                                    <th class="px-4 py-4 font-bold uppercase text-sm">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="text-white">
                                @forelse ($orders as $order)
                                    <tr class="border-b border-blue-400/20 hover:bg-white/5 transition">
                                        <td class="px-4 py-4 flex items-center">
                                            @if($order->cake)
                                                <img src="{{ asset('images/' . $order->cake->image) }}" class="w-12 h-12 object-cover rounded-md mr-3 shadow-md">
                                                <span class="font-semibold">{{ $order->cake->name }}</span>
                                            @else
                                                <span class="text-white/50 italic">Produk tidak ada</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-center">{{ $order->quantity }}</td>
                                        <td class="px-4 py-4 text-center">
                                            @if($order->status == 'pending')
                                            <div class="flex flex-col gap-2 items-center">
                                                <button onclick="openPaymentModal({{ $order->id }})"
                                                    class="bg-yellow-400 hover:bg-yellow-500 text-blue-900 font-bold py-2 px-4 rounded-lg text-xs transition shadow-lg inline-block text-center">
                                                    DETAIL PEMBAYARAN
                                                </button>
                                                <span class="text-[10px] text-white/60 italic">*Pembayaran dalam satu klik</span>
                                            </div>
                                            @else
                                                <span class="text-green-400 font-bold border border-green-400 px-3 py-1 rounded-full text-xs uppercase">
                                                    Selesai
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4">
                                            @if($order->status == 'success')
                                                <span class="bg-green-500/80 text-white text-xs px-3 py-1 rounded-full font-bold shadow-sm">LUNAS</span>
                                            @else
                                                <span class="bg-yellow-500/80 text-white text-xs px-3 py-1 rounded-full font-bold shadow-sm animate-pulse">MENUNGGU</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-sm text-blue-100">
                                            {{ $order->created_at->format('d M Y, H:i') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-12 text-center text-blue-100 italic">
                                            Belum ada riwayat pesanan. Mulai belanja sekarang!
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function openPayment(url) {
        // Membuka jendela pop-up di tengah layar
        const width = 500;
        const height = 700;
        const left = (screen.width / 2) - (width / 2);
        const top = (screen.height / 2) - (height / 2);
        
        window.open(
            url, 
            'Pembayaran Bakery', 
            `width=${width},height=${height},top=${top},left=${left},scrollbars=yes,resizable=yes`
        );
    }
    </script>

    <!-- Payment Modal Component -->
    <x-payment-modal />
</x-app-layout>
