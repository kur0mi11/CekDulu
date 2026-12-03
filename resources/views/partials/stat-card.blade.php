<div class="stat-item">
    <dt class="stat-label">
        <span>{{ $label }}</span>
        @if(!empty($icon))
            <i class="bi bi-{{ $icon }} text-{{ $color ?? 'primary' }} flex-shrink-0" aria-hidden="true"></i>
        @endif
    </dt>
    <dd class="stat-value">{{ $value }}</dd>
</div>
