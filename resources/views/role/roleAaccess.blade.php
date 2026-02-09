@extends('layout.layout')
@php
$title='Role & Access';
$script = <<<'SCRIPT'
<script>
$(document).on("click", ".remove-item-btn", function(e) {
    e.preventDefault();
    const form = $(this).closest('form');
    const roleName = $(this).closest('tr').find('td:nth-child(3)').text();
    
    SweetAlert.confirmDelete(roleName, function() {
        form.submit();
    });
});

// Add Role: Select all + search
$(document).on('change', '#perm_select_all', function(){
  const checked = $(this).is(':checked');
  $('#perm_list input[type="checkbox"]').prop('checked', checked);
});
$(document).on('input', '#perm_search', function(){
  const q = $(this).val().toString().toLowerCase();
  $('#perm_list .perm-item').each(function(){
    const name = $(this).data('perm-name');
    $(this).toggle(name.indexOf(q) !== -1);
  });
});

// Edit Role: open modal and hydrate form
const editModal = document.getElementById('editRoleModal');
editModal && editModal.addEventListener('show.bs.modal', function (event) {
  const button = event.relatedTarget;
  if (!button) return;
  const roleId = button.getAttribute('data-role-id');
  const roleName = button.getAttribute('data-role-name');
  const rolePerms = JSON.parse(button.getAttribute('data-role-permissions') || '[]');

  const form = document.getElementById('editRoleForm');
  if (!form) return;
  form.action = `${window.location.origin}/dashboard/roles/${roleId}`;
  document.getElementById('role_id').value = roleId;
  document.getElementById('role_name').value = roleName;

  // clear then set
  $('#edit_perm_list input[type="checkbox"]').prop('checked', false);
  rolePerms.forEach(function(id){
    const el = document.getElementById(`edit_perm_${id}`);
    if (el) el.checked = true;
  });
});

// Edit Role: Select all + search
$(document).on('change', '#edit_perm_select_all', function(){
  const checked = $(this).is(':checked');
  $('#edit_perm_list input[type="checkbox"]').prop('checked', checked);
});
$(document).on('input', '#edit_perm_search', function(){
  const q = $(this).val().toString().toLowerCase();
  $('#edit_perm_list .perm-item').each(function(){
    const name = $(this).data('perm-name');
    $(this).toggle(name.indexOf(q) !== -1);
  });
});


</script>
SCRIPT;
@endphp

@section('content')

<div class="card h-100 p-0 radius-12">
    <div
        class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center flex-wrap gap-3 justify-content-between">
        <div class="d-flex align-items-center flex-wrap gap-3">
           
            <form class="navbar-search" method="GET" action="{{ route('roles.index') }}">
                <input type="text" class="bg-base h-40-px w-auto" name="q" value="{{ request('q') }}" placeholder="Search roles">
                <iconify-icon icon="ion:search-outline" class="icon"></iconify-icon>
            </form>
            <a href="{{ route('roles.index') }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1" title="Clear Filter">
                <iconify-icon icon="mdi:filter-off" class="icon"></iconify-icon>
                <span>Clear Filter</span>
            </a>

        </div>
       
        <button type="button"
            class="btn btn-primary text-sm btn-sm px-12 py-12 radius-8 d-flex align-items-center gap-2"
            data-bs-toggle="modal" data-bs-target="#exampleModal">
            <iconify-icon icon="ic:baseline-plus" class="icon text-xl line-height-1"></iconify-icon>
            Add New Role
        </button>
    </div>

    <div class="card-body p-24">
        <div class="table-responsive scroll-sm">
            <table class="table bordered-table sm-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border input-form-dark" type="checkbox"
                                        name="checkbox" id="selectAll">
                                </div>
                                S.L
                            </div>
                        </th>
                        <th scope="col">Create Date</th>
                        <th scope="col">Role </th>
                        <th scope="col">Premissions</th>
                        <th scope="col" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles ?? [] as $index => $role)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-10">
                                <div class="form-check style-check d-flex align-items-center">
                                    <input class="form-check-input radius-4 border border-neutral-400" type="checkbox"
                                        name="checkbox">
                                </div>
                                {{ isset($roles) && $roles instanceof \Illuminate\Pagination\LengthAwarePaginator
                                    ? str_pad($index + 1 + (($roles->currentPage() - 1) * $roles->perPage()), 2, '0', STR_PAD_LEFT)
                                    : str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </div>
                        </td>
                        <td>{{ $role->created_at?->format('d M Y') }}</td>
                        <td>{{ $role->name }}</td>
                        <td>
                            <p class="max-w-500-px mb-0">
                                {{ $role->permissions->pluck('name')->join(', ') ?: '—' }}
                            </p>
                        </td>
                        <td class="text-center">
                            <div class="d-flex align-items-center gap-10 justify-content-center">
                                <button type="button"
                                    class="bg-success-focus text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle"
                                    data-bs-toggle="modal" data-bs-target="#editRoleModal"
                                    data-role-id="{{ $role->id }}" data-role-name="{{ $role->name }}"
                                    data-role-permissions='@json($role->permissions->pluck("id"))'>
                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                </button>
                                <form method="POST" action="{{ route('roles.destroy', $role) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="remove-item-btn bg-danger-focus bg-hover-danger-200 text-danger-600 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle">
                                        <iconify-icon icon="fluent:delete-24-regular" class="menu-icon"></iconify-icon>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-24">
            <span>
                Showing
                @if($roles->count())
                    {{ ($roles->currentPage() - 1) * $roles->perPage() + 1 }}
                    to
                    {{ ($roles->currentPage() - 1) * $roles->perPage() + $roles->count() }}
                    of
                    {{ $roles->total() }}
                    entries
                @else
                    0 entries
                @endif
            </span>
            <x-pagination :paginator="$roles" />
        </div>
    </div>
</div>

<!-- Modal Start -->
<div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="exampleModalLabel">Add New Role</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <form method="POST" action="{{ route('roles.store') }}">
                    @csrf


<div class="col-12 mb-20">
                    <label class="form-label">Role <span class="text-danger">*</span></label>
                    <select name="name" class="form-select radius-8 @error('role') is-invalid @enderror" required>
                        <option value="">Select Role</option>
                         <option value="Project Manager">Project Manager</option>
                          <option value="Staff">Staff</option>
                           <option value="Team">Team</option>
                        {{-- @foreach($roles as $role)
                            <option value="{{ $role }}" {{ old('role') == $role ? 'selected' : '' }}>
                                {{ $role }}
                            </option>
                        @endforeach --}}
                    </select>
                    {{-- @error('role') 
                        <div class="invalid-feedback">{{ $message }}</div> 
                    @enderror --}}
                </div>





                    {{-- <div class="row">
                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Role Name</label>
                            <input type="text" name="name" class="form-control radius-8" placeholder="Enter Role  Name"
                                required>
                        </div> --}}
                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Permissions</label>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="perm_select_all">
                                    <label class="form-check-label" for="perm_select_all">Select All</label>
                                </div>
                                <input type="text" class="form-control w-auto" id="perm_search" placeholder="Search permission">
                            </div>
                            <div class="row" id="perm_list">
                                @foreach(($permissions ?? []) as $permission)
                                <div class="col-md-4 col-sm-4 col-6 mb-2 perm-item" data-perm-name="{{ strtolower($permission->name) }}">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" id="perm_{{ $permission->id }}" value="{{ $permission->id }}">
                                        <label class="form-check-label" for="perm_{{ $permission->id }}">
                                            {{ ucfirst($permission->name) }}
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                            <button type="reset"
                                class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8">
                                Cancel
                            </button>
                            <button type="submit"
                                class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">
                                Save
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!-- Modal End -->


<!-- Modal Start -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 border border-top-0 border-start-0 border-end-0">
                <h1 class="modal-title fs-5" id="editRoleLabel">Edit Role</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-24">
                <!-- Use your real action if needed -->
                <form id="editRoleForm" action="" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="role_id" id="role_id">

                    <div class="row">
                        <!-- Role Name -->
                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Role Name</label>
                            <input type="text" class="form-control radius-8" id="role_name" name="name"
                                placeholder="Enter Role Name">
                        </div>

                        <!-- Permissions (dynamic) -->
                        <div class="col-12 mb-20">
                            <label class="form-label fw-semibold text-primary-light text-sm mb-8">Permissions</label>
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="edit_perm_select_all">
                                    <label class="form-check-label" for="edit_perm_select_all">Select All</label>
                                </div>
                                <input type="text" class="form-control w-auto" id="edit_perm_search" placeholder="Search permission">
                            </div>
                            <div class="row" id="edit_perm_list">
                                @foreach(($permissions ?? []) as $permission)
                                <div class="col-md-4 col-sm-4 col-6 mb-2 perm-item" data-perm-name="{{ strtolower($permission->name) }}">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" id="edit_perm_{{ $permission->id }}" value="{{ $permission->id }}">
                                        <label class="form-check-label" for="edit_perm_{{ $permission->id }}">
                                            {{ ucfirst($permission->name) }}
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>


                        <div class="d-flex align-items-center justify-content-center gap-3 mt-24">
                            <button type="button"
                                class="border border-danger-600 bg-hover-danger-200 text-danger-600 text-md px-40 py-11 radius-8"
                                data-bs-dismiss="modal">
                                Cancel
                            </button>
                            <button type="submit"
                                class="btn btn-primary border border-primary-600 text-md px-48 py-12 radius-8">
                                Save Changes
                            </button>
                        </div>
                    </div><!-- /.row -->
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal End -->


@endsection