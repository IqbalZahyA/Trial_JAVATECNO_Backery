<x-app-layout>
<div class="bg-[#F2F4FF] min-h-screen pb-12">    
    <div class="py-6 px-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
            <div class="bg-[#5A81FA] max-w-7xl mx-auto relative overflow-hidden rounded-xl shadow-lg h-19">
                <div class="p-3 text-gray-900">
                    <h1 class="text-white text-4xl font-extrabold tracking-tight"> 
                        {{ __("List Order") }} 
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <div class="py-6 px-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
            <div class="bg-[#5A81FA] overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6">
                        
    <table class="rounded-t-lg w-full text-left border-collapse">
        <thead class="rounded-t-lg">
            <tr class="bg-[#F2F4FF] bg-[#404040] text-[#5A81FA] rounded-t-lg">
                <th class="px-4 py-3 font-semibold">Produk</th>
                <th class="px-4 py-3 font-semibold">Jumlah</th>
                <th class="px-4 py-3 font-semibold">Total Harga</th>
                <th class="px-4 py-3 font-semibold">Status</th>
                <th class="px-4 py-3 font-semibold">Tanggal</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-700">
            @forelse ($orders as $order)
                <tr class="hover:bg-[#3d3c42] transition">
                    <td class="text-white px-4 py-4 flex items-center">
                        <img src="{{ asset('images/' . $order->cake->image) }}" class="w-10 h-10 object-cover rounded mr-3">
                        {{ $order->cake->name }}
                    </td>
                    <td class="text-white px-4 py-4">{{ $order->quantity }}</td>
                    <td class="px-4 py-4 text-white font-medium">
                        Rp {{ number_format($order->total_price, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-4">
                        @if($order->status == 'success')
                            <span class="bg-green-900 text-green-300 text-xs px-2 py-1 rounded-full uppercase">Success</span>
                        @else
                            <span class="bg-yellow-900 text-yellow-300 text-xs px-2 py-1 rounded-full uppercase">Pending</span>
                        @endif
                    </td>
                    <td class="text-white px-4 py-4 text-sm text-gray-400">
                        {{ $order->created_at->format('d M Y, H:i') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                        Belum ada pesanan yang dibuat.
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

    <div class="py-6 px-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
            <div class="bg-[#5A81FA] max-w-7xl mx-auto relative overflow-hidden rounded-xl shadow-lg h-19">
                <div class="p-3 text-gray-900">
                    <h1 class="text-white text-4xl font-extrabold tracking-tight"> 
                        {{ __("Statistics") }} 
                    </h1>
                </div>
            </div>
        </div>
    </div>

    <div class="py-6 px-4">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-4">
            <div class="bg-[#5A81FA] overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-green-500">
                            <p class="text-gray-500 text-sm font-medium">Total Pendapatan</p>
                            <h2 class="text-2xl font-bold text-gray-800">Rp {{ number_format($totalRevenue) }}</h2>
                        </div>

                        <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-500">
                            <p class="text-gray-500 text-sm font-medium">Total Pesanan</p>
                            <h2 class="text-2xl font-bold text-gray-800">{{ $totalOrders }} Pesanan</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</x-app-layout>