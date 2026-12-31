@php
    // Error flash can come from a validation redirect (the engine's
    // business-rule failures) or an explicit session('error').
    $toastError = $errors->first() ?: session('error');
    $toastOk = session('status');
@endphp

@if ($toastOk || $toastError)
    <div class="toast-stack" x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition.opacity>
        @if ($toastOk)
            <div class="toast toast-success" @click="show = false" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span>{{ $toastOk }}</span>
                <button type="button" class="toast-close" @click.stop="show = false" aria-label="Cerrar">&times;</button>
            </div>
        @endif
        @if ($toastError)
            <div class="toast toast-error" @click="show = false" role="alert">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <span>{{ $toastError }}</span>
                <button type="button" class="toast-close" @click.stop="show = false" aria-label="Cerrar">&times;</button>
            </div>
        @endif
    </div>
@endif
