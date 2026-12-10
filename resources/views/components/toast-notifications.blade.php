@php
    $toasts = \App\Support\Toast::pullFromSession();
@endphp

@if ($toasts !== [])
    <script data-toast-notifications>
        (() => {
            const toasts = {{ \Illuminate\Support\Js::from($toasts) }};
            const dispatchToasts = () => {
                if (typeof window.Flux?.toast !== 'function') {
                    return;
                }

                requestAnimationFrame(() => {
                    toasts.forEach((toast) => window.Flux.toast(toast));
                });
            };

            if (typeof window.Flux?.toast === 'function') {
                dispatchToasts();
            } else {
                document.addEventListener('livewire:initialized', dispatchToasts, { once: true });
            }
        })();
    </script>
@endif
