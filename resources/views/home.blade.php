@extends('layouts.app')
@section('title', 'Tổng quan | Quản lý kho gạch')
@section('content')
<x-app-shell>
    <div class="page-heading">
        <h1>Xin chào, {{ request()->user()->name }}</h1>
        <p>Bạn đã đăng nhập vào cửa hàng.</p>
    </div>
    <section class="welcome-panel" aria-labelledby="welcome-title">
        <h2 id="welcome-title">Không gian quản lý cửa hàng</h2>
        <p>Các chức năng quản lý sẽ được bổ sung ở các giai đoạn tiếp theo.</p>
    </section>
</x-app-shell>
@endsection
