<?php
$content = file_get_contents('resources/views/sales/index.blade.php.bak');
$search1 = '<x-app-layout><x-slot name="header"><div>';
$replace1 = '<x-app-layout><x-slot name="header"><div class="flex items-center justify-between"><div>';
$search2 = '</div></x-slot>';
$replace2 = '</div><a href="{{ route('sales.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-600"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>Tạo đơn hàng</a></div></x-slot>';
$content = str_replace($search1, $replace1, $content);
$content = str_replace($search2, $replace2, $content);
file_put_contents('resources/views/sales/index.blade.php', $content);
echo "Done!\n";
