@props([
    // Accepts a StepStatus enum instance, or its string value ('green', ...).
    'status',
])

@php
    use App\Enums\StepStatus;

    $enum = $status instanceof StepStatus
        ? $status
        : StepStatus::tryFrom((string) $status) ?? StepStatus::Gray;
@endphp

{{-- Accessible: color + dot + visible text label (never color alone, spec §5.7) --}}
<span class="traffic-pill is-{{ $enum->value }}" role="status">
    <span class="dot" aria-hidden="true"></span>
    <span>{{ $enum->label() }}</span>
</span>
