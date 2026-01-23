<x-app-layout>
<div class="bg-[#F2F4FF] min-h-screen pb-12">
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-40">
            <div class="bg-[#5A81FA] overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h1 class="text-white text-2xl font-extrabold tracking-tight text-center">
                        {{ __("Creator") }}
                    </h1>
                    
                        <div class="flex justify-center mt-6">
                            <img src="{{ URL::asset('images/Creator.png') }}" class="mx-auto rounded-lg w-60 h-60">
                        </div>
                        
                        <div class="py-6 px-12">
                        <p2 class="text-white leading-relaxed mt-6"> 
                            {{ __("Hello! My name is Iqbal Zahy Adam, and I am a fifth-semester student at UPN Veteran Jawa Timur.. 
                            This website was created to expand the market reach of the bakery business that I own.
                            Through this website, customers can easily access information about the bakery,
                            explore available products, and interact with the business online.
                            I hope this website can help increase visibility, attract more customers,
                            and support the growth of my bakery business.
                            Thank you for using this website!") }}
                        </p2>
                        </div>
                </div>
            </div>
        </div>
    </div>
</div>
</x-app-layout>