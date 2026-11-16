<x-app-layout>
    <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
        <div class="w-full max-w-md px-6">
            <div class="text-center mb-12">
                <h1 class="text-2xl font-semibold text-white mb-2">Báo cáo</h1>
                <p class="text-slate-400 text-sm">Nhập mã PIN để xem báo cáo</p>
            </div>
            <div class="flex justify-center gap-4 mb-12">
                <div id="pin-dot-1" class="w-3 h-3 rounded-full bg-slate-600 transition-all duration-200"></div>
                <div id="pin-dot-2" class="w-3 h-3 rounded-full bg-slate-600 transition-all duration-200"></div>
                <div id="pin-dot-3" class="w-3 h-3 rounded-full bg-slate-600 transition-all duration-200"></div>
                <div id="pin-dot-4" class="w-3 h-3 rounded-full bg-slate-600 transition-all duration-200"></div>
                <div id="pin-dot-5" class="w-3 h-3 rounded-full bg-slate-600 transition-all duration-200"></div>
                <div id="pin-dot-6" class="w-3 h-3 rounded-full bg-slate-600 transition-all duration-200"></div>
            </div>
            <div id="error-message" class="hidden text-center mb-6">
                <p class="text-red-400 text-sm font-medium">Mã PIN không đúng</p>
            </div>
            <div class="grid grid-cols-3 gap-4 max-w-xs mx-auto"><button type="button" class="pin-btn" data-number="1"><span class="text-3xl font-light">1</span></button><button type="button" class="pin-btn" data-number="2"><span class="text-3xl font-light">2</span></button><button type="button" class="pin-btn" data-number="3"><span class="text-3xl font-light">3</span></button><button type="button" class="pin-btn" data-number="4"><span class="text-3xl font-light">4</span></button><button type="button" class="pin-btn" data-number="5"><span class="text-3xl font-light">5</span></button><button type="button" class="pin-btn" data-number="6"><span class="text-3xl font-light">6</span></button><button type="button" class="pin-btn" data-number="7"><span class="text-3xl font-light">7</span></button><button type="button" class="pin-btn" data-number="8"><span class="text-3xl font-light">8</span></button><button type="button" class="pin-btn" data-number="9"><span class="text-3xl font-light">9</span></button><div></div>
                <button type="button" class="pin-btn" data-number="0"><span class="text-3xl font-light">0</span></button>
                <button type="button" id="delete-btn" class="pin-btn">⌫</button>
            </div>
        </div>
    </div>
    <script>
        let p="";
        document.querySelectorAll(".pin-btn[data-number]").forEach(b=>b.addEventListener("click",function(){
            if(p.length<6){p+=this.dataset.number;u();if(p.length===6)v()}
        }));
        document.getElementById("delete-btn").addEventListener("click",()=>{if(p.length>0){p=p.slice(0,-1);u()}});
        function u(){for(let i=1;i<=6;i++){const d=document.getElementById(`pin-dot-${i}`);i<=p.length?d.classList.add("pin-dot-filled"):d.classList.remove("pin-dot-filled")}}
        async function v(){
            try{
                const r=await fetch("{{ route('reports.verify') }}",{method:"POST",headers:{"Content-Type":"application/json","X-CSRF-TOKEN":"{{ csrf_token() }}"},body:JSON.stringify({passcode:p})});
                const d=await r.json();
                if(d.success)window.location.href="{{ route('reports.index') }}";
                else{document.getElementById("error-message").classList.remove("hidden");document.querySelector(".flex.justify-center.gap-4").classList.add("shake");setTimeout(()=>{p="";u();document.querySelector(".flex.justify-center.gap-4").classList.remove("shake")},500)}
            }catch(e){console.error(e)}
        }
    </script>
</x-app-layout>