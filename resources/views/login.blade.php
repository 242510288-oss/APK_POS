@extends('layouts.app')

@section('title', 'Login POS')

@section('content')

<div class="d-flex justify-content-center align-items-center vh-100">
    <div class="card shadow" style="width: 24rem;">
        
        <div class="card-header text-center">
            <h5 class="mb-0">Login POS</h5>
        </div>

        <div class="card-body">
            <form action="{{ route('auth') }}" method="POST">
                @csrf

                {{-- Email --}}
                <div class="mb-3">
                    <label class="form-label">Email address</label>
                    <input 
                        type="email" 
                        name="email" 
                        class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}"
                        placeholder="example@mail.com"
                    >
                    @error('email')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Password --}}
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="••••••••"
                    >
                    @error('password')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                {{-- Error login --}}
                @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                @endif

                <button type="submit" class="btn btn-primary w-100">
                    Login
                </button>

            </form>
        </div>
    </div>
</div>

@endsection