@extends('layouts.app')
@section('title', 'Đăng nhập | Quản lý kho gạch')
@section('content')
<main class="login-page">
    <section class="login-intro" aria-label="Giới thiệu hệ thống">
        <a class="brand" href="{{ route('login') }}"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span><span></span></span><span>Kho gạch</span></a>
        <div class="login-intro-copy">
            <h1>Quản lý cửa hàng,<br>rõ ràng mỗi ngày.</h1>
            <p>Hệ thống quản lý nội bộ dành cho cửa hàng gạch men.</p>
        </div>
        <p class="login-intro-note">Từ kho hàng đến quầy bán</p>
    </section>
    <section class="login-main" aria-labelledby="login-title">
        <div class="login-form-wrap">
            <h2 id="login-title">Đăng nhập</h2>
            <p class="login-description">Sử dụng tài khoản được cấp cho cửa hàng.</p>
            @if ($errors->any())
                <x-alert class="login-alert">{{ $errors->first() }}</x-alert>
            @endif
            <form method="post" action="{{ url('/dang-nhap') }}" class="login-form">
                @csrf
                <x-input name="email" label="Email" type="email" autocomplete="username" :value="old('email')" required />
                <div x-data="{ show: false }" class="password-field">
                    <x-input name="password" label="Mật khẩu" type="password" x-bind:type="show ? 'text' : 'password'" autocomplete="current-password" required />
                    <button class="password-toggle" type="button" @click="show = !show" :aria-pressed="show.toString()" aria-label="Hiển thị mật khẩu" x-text="show ? 'Ẩn' : 'Hiện'">Hiện</button>
                </div>
                <x-button type="submit" class="login-submit">Đăng nhập</x-button>
            </form>
            <p class="login-help">Liên hệ người quản lý nếu bạn cần hỗ trợ tài khoản.</p>
        </div>
    </section>
</main>
@endsection
