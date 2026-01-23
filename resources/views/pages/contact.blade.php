<x-app-layout>
<div class="bg-[#F2F4FF] min-h-screen pb-12">
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-40">
            <div class="bg-[#5A81FA] overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h1 class="text-white text-2xl font-extrabold tracking-tight text-center">
                        {{ __("Our Contact") }}
                    </h1>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div> 
                            <a href="https://wa.me/62895397034494" target="_blank">
                                <img src="{{ URL::asset('images/logo.Whatsapp.png') }}" class="mx-auto w-28 h-28">
                            </a>
                            <h1 class="text-white text-2xl font-extrabold tracking-tight text-center mt-4">
                                {{ __("+62895397034494") }}
                            </h1>
                        </div>

                        <div>
                            <a href="https://www.instagram.com/nao.yuuu" target="_blank">
                                <img src="{{ URL::asset('images/logo.Instagram.png') }}" class="mx-auto w-28 h-28">
                            </a>
                            <h1 class="text-white text-2xl font-extrabold tracking-tight text-center mt-4">
                                {{ __("@nao.yuuu") }}
                            </h1>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</x-app-layout>