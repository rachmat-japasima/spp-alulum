@if (Session::has('alert.config') || Session::has('alert.delete'))
    @if (config('sweetalert.animation.enabled'))
        <link rel="stylesheet" href="{{ config('sweetalert.animation.animatecss') }}">
    @endif

    @if (! in_array(config('sweetalert.theme', 'default'), ['default', 'light', ''], true))
        <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-{{ config('sweetalert.theme') }}" rel="stylesheet">
    @endif

    @if (config('sweetalert.always_load_js') === false && config('sweetalert.never_load_js') === false)
        <script src="{{ $cdn ?? asset('vendor/sweetalert/sweetalert.all.js') }}"></script>
    @endif
    <script>
        @if (Session::has('alert.delete'))
            @php($deletePayload = json_decode(Session::pull('alert.delete'), true))
            document.addEventListener('click', function(event) {
                if (event.target.matches('[data-confirm-delete]')) {
                    event.preventDefault();
                    Swal.fire({!! json_encode($deletePayload['config'] ?? $deletePayload) !!}).then(function(result) {
                        if (result.isConfirmed) {
                            var form = document.createElement('form');
                            form.action = event.target.href;
                            form.method = 'POST';
                            form.innerHTML = `
                    @csrf
                    @method('DELETE')
                `;
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });
                }
            });
        @endif

        @if (Session::has('alert.config'))
            @php($alertPayload = json_decode(Session::pull('alert.config'), true))
            Swal.fire({!! json_encode($alertPayload['config'] ?? $alertPayload) !!});
        @endif
    </script>
@endif
