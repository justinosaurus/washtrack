@extends('layouts.app')

@section('title', 'Profile & Password')
@section('page-title', 'Profile & Password Change')

@section('content')
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="wt-card p-4">
                <h2 class="h6 fw-bold mb-1">Account Information</h2>
                <p class="text-muted small mb-3">Update your display name and optional email address.</p>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label small fw-medium">Username</label>
                        <input type="text" value="{{ $user->username }}" class="form-control" disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-medium">Role</label>
                        <input type="text" value="{{ $user->role->label() }}" class="form-control" disabled>
                    </div>

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-medium">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-medium">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control">
                    </div>

                    <button type="submit" class="btn btn-primary">Save Profile</button>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="wt-card p-4">
                <h2 class="h6 fw-bold mb-1">Change Password</h2>
                <p class="text-muted small mb-3">Choose a strong password of at least 8 characters.</p>

                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-medium">Current Password <span class="text-danger">*</span></label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-medium">New Password <span class="text-danger">*</span></label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label small fw-medium">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-dark">Change Password</button>
                </form>
            </div>
        </div>
    </div>
@endsection
