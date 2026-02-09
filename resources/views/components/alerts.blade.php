@props(['padding' => 'mb-16'])

@if (session('status'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '{{ session('status') }}',
                    timer: 3000,
                    showConfirmButton: false,
                    customClass: {
                        title: 'swal-title-small'
                    }
                });
            } else {
                console.error('SweetAlert2 not loaded');
                alert('{{ session('status') }}');
            }
        });
    </script>
@endif

@if (session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '{{ session('success') }}',
                    timer: 3000,
                    showConfirmButton: false,
                    customClass: {
                        title: 'swal-title-small'
                    }
                });
            } else {
                console.error('SweetAlert2 not loaded');
                alert('{{ session('success') }}');
            }
        });
    </script>
@endif

@if (session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: '{{ session('error') }}',
                    timer: 4000,
                    showConfirmButton: true,
                    customClass: {
                        title: 'swal-title-small'
                    }
                });
            } else {
                console.error('SweetAlert2 not loaded');
                alert('{{ session('error') }}');
            }
        });
    </script>
@endif

@if ($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error!',
                    html: `
                        <ul style="text-align: left; margin: 0; padding-left: 140px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    `,
                    showConfirmButton: true,
                    customClass: {
                        title: 'swal-title-small'
                    }
                });
            } else {
                console.error('SweetAlert2 not loaded');
                alert('Validation errors occurred');
            }
        });
    </script>
@endif


