@extends('layouts.app')

@section('title', 'Đăng ký')

@section('styles')
    <style>
        body {
            margin: 0;
        }
    </style>
@endsection

@section('content')
    <section id="login-form" style="min-height: calc(100vh - 150px); display: flex; align-items: center; justify-content: center;">
        <div class="container-sm">
            <div class="row justify-content-center">
                <div class="col-lg-6" style="font-size: 16px">
                    <h2 class="section-title text-uppercase text-center">Đăng ký</h2>

                    <form action="{{ route('account.register.post') }}" method="post" class="form-group flex-wrap">
                        @csrf
                        <div class="col-lg-12 pb-3">
                            <label for="UserName">Tài khoản *</label>
                            <input class="form-control" id="UserName" name="UserName" type="text"
                                   placeholder="Nhập tên đăng nhập" value="{{ old('UserName') }}" autocomplete="username">
                        </div>
                        <div class="col-lg-12 pb-3">
                            <label for="Email">Email *</label>
                            <input class="form-control" id="Email" name="Email" type="email"
                                   placeholder="Nhập email" value="{{ old('Email') }}" autocomplete="email">
                        </div>
                        <div class="col-lg-12 pb-3">
                            <label for="Password">Mật khẩu *</label>
                            <input class="form-control" id="Password" name="Password" type="password"
                                   placeholder="•••••••••••" autocomplete="new-password">
                        </div>
                        <div class="col-lg-12 pb-3">
                            <label for="Password_confirmation">Xác nhận mật khẩu *</label>
                            <input class="form-control" id="Password_confirmation" name="Password_confirmation" type="password"
                                   placeholder="Nhập lại mật khẩu" autocomplete="new-password">
                        </div>
                        <div>
                            @include('partials.validation-summary')
                        </div>
                        <div class="col-lg-12">
                            <button type="submit" class="btn btn-dark btn-rounded-none fs-6 btn-lg w-100 text-uppercase">Đăng ký
                            </button>
                        </div>
                    </form>

                    <div class="d-flex align-items-center my-3 text-muted">
                        <hr class="flex-grow-1"><span class="px-2">hoặc</span><hr class="flex-grow-1">
                    </div>
                    <a href="{{ route('account.google') }}" class="btn btn-outline-dark btn-rounded-none btn-lg w-100 fs-6 d-flex align-items-center justify-content-center gap-2">
                        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                        Đăng nhập bằng Google
                    </a>


                    <div class="py-3 text-center">
                        <a href="{{ route('account.login') }}">Đã có tài khoản? </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
