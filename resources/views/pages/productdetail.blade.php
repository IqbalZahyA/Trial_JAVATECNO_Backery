<x-app-layout>
<div class="bg-[#F2F4FF] min-h-screen pb-12">
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-[#5A81FA] overflow-hidden sm:rounded-lg">
                <div class="py-12 max-w-7xl mx-auto px-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                        <img src="{{ asset('images/' . $cake->image) }}" class="w-full rounded-2xl shadow-lg">
                            <div>
                            <h1 class="text-white text-4xl font-bold">{{ $cake->name }}</h1>
                            <p class="text-white text-2xl font-bold mt-4">Rp {{ number_format($cake->price) }}</p>
                            <p class="mt-6 text-white">{{ $cake->description }}</p>
                            <p class="mt-4 text-white">Sisa Stok: {{ $cake->stock }}</p>
            
                            <form action="{{ route('order.store') }}" method="POST">
                                @csrf

                                @if(session('error'))
                                    <div style="color: red; padding: 10px; border: 1px solid red;">
                                    {{ session('error') }}
                                    </div>
                                @endif

                                @if ($errors->any())
                                    <div style="color: orange;">
                                        <ul>
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <input type="hidden" name="cake_id" value="{{ $cake->id }}">

                                <div class="mt-6 flex items-center gap-4">
                                    <p class="text-white font-semibold text-gray-700">Jumlah:</p>
                                    <div class="flex items-center border border-gray-300 rounded-lg">
                                        <button type="button" onclick="decrement()" class="px-4 py-2 border-r hover:bg-gray-100">-</button>
                                        <input type="number" name="quantity" id="quantity" value="1" min="1" max="{{ $cake->stock }}" 
                                            class="w-16 text-center border-none focus:ring-0">
                                        <button type="button" onclick="increment()" class="px-4 py-2 border-l hover:bg-gray-100">+</button>
                                    </div>
                                </div>

                                <button type="submit" class="mt-8 bg-green-600 text-white px-10 py-3 rounded-xl font-bold hover:bg-green-700 w-full md:w-auto">
                                    Pesan Sekarang
                                </button>

                                <script>
                                    const qtyInput = document.getElementById('quantity');
                                    const maxStock = {{ $cake->stock }};

                                    function increment() {
                                        if (parseInt(qtyInput.value) < maxStock) {
                                            qtyInput.value = parseInt(qtyInput.value) + 1;
                                        }
                                    }

                                    function decrement() {
                                        if (parseInt(qtyInput.value) > 1) {
                                            qtyInput.value = parseInt(qtyInput.value) - 1;
                                        }
                                    }
                                </script>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>  
</x-app-layout>