@extends('layouts.app')

@section('title', 'User Management')
@section('page-title', 'User Management')

@section('content')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="wt-card p-4">
                <h2 class="h6 fw-bold mb-1">Create Account</h2>
                <p class="text-muted small mb-3">Add a new Staff or Administrator account.</p>

                <form method="POST" action="{{ route('users.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label for="user_name" class="form-label small fw-medium">Full Name <span class="text-danger">*</span></label>
                        <input type="text" id="user_name" name="name" value="{{ old('name') }}" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label for="user_username" class="form-label small fw-medium">Username <span class="text-danger">*</span></label>
                        <input type="text" id="user_username" name="username" value="{{ old('username') }}" class="form-control" required>
                    </div>

                    <div class="mb-2">
                        <label for="user_email" class="form-label small fw-medium">Email (optional)</label>
                        <input type="email" id="user_email" name="email" value="{{ old('email') }}" class="form-control">
                    </div>

                    <div class="mb-2">
                        <label for="user_role" class="form-label small fw-medium">Role <span class="text-danger">*</span></label>
                        <select id="user_role" name="role" class="form-select" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->value }}" {{ old('role', 'staff') === $role->value ? 'selected' : '' }}>
                                    {{ $role->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label for="user_password" class="form-label small fw-medium">Password <span class="text-danger">*</span></label>
                        <input type="password" id="user_password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="user_password_confirmation" class="form-label small fw-medium">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" id="user_password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>

                    <div class="form-check mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="user_active" checked>
                        <label class="form-check-label small fw-medium" for="user_active">Active account</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-person-plus me-1"></i> Create Account
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="wt-card">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">System Accounts</h2>
                    <span class="badge bg-secondary">{{ $users->count() }} accounts</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name &amp; Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $account)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $account->name }}</div>
                                        <small class="text-muted">
                                            {{ $account->username }}
                                            @if($account->email)
                                                &middot; {{ $account->email }}
                                            @endif
                                        </small>
                                    </td>
                                    <td><span class="badge {{ $account->role->badgeClass() }}">{{ $account->role->label() }}</span></td>
                                    <td>
                                        @if($account->is_active)
                                            <span class="badge badge-status-completed">Active</span>
                                        @else
                                            <span class="badge badge-status-cancelled">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $account->id }}">
                                                Edit
                                            </button>
                                            <button type="button" class="btn btn-outline-warning text-dark btn-sm" data-bs-toggle="modal" data-bs-target="#resetPassModal{{ $account->id }}">
                                                Reset Password
                                            </button>
                                            <form method="POST" action="{{ route('users.toggle-status', $account) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm {{ $account->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                    onclick="return confirm('{{ $account->is_active ? 'Deactivate' : 'Activate' }} account {{ addslashes($account->username) }}?')"
                                                >
                                                    {{ $account->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit User Modal -->
                                <div class="modal fade" id="editUserModal{{ $account->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('users.update', $account) }}" class="modal-content">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Account: {{ $account->username }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">Full Name <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" value="{{ $account->name }}" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">Username <span class="text-danger">*</span></label>
                                                    <input type="text" name="username" value="{{ $account->username }}" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">Email</label>
                                                    <input type="email" name="email" value="{{ $account->email }}" class="form-control">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">Role <span class="text-danger">*</span></label>
                                                    <select name="role" class="form-select" required>
                                                        @foreach($roles as $role)
                                                            <option value="{{ $role->value }}" {{ $account->role === $role ? 'selected' : '' }}>
                                                                {{ $role->label() }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="form-check">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editUserActive{{ $account->id }}" {{ $account->is_active ? 'checked' : '' }}>
                                                    <label class="form-check-label small fw-medium" for="editUserActive{{ $account->id }}">Active</label>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- Reset Password Modal -->
                                <div class="modal fade" id="resetPassModal{{ $account->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('users.reset-password', $account) }}" class="modal-content">
                                            @csrf
                                            @method('PATCH')
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Reset Password: {{ $account->username }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-medium">New Password <span class="text-danger">*</span></label>
                                                    <input type="password" name="password" class="form-control" required>
                                                </div>
                                                <div class="mb-0">
                                                    <label class="form-label small fw-medium">Confirm Password <span class="text-danger">*</span></label>
                                                    <input type="password" name="password_confirmation" class="form-control" required>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-warning text-dark btn-sm fw-semibold">Update Password</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
