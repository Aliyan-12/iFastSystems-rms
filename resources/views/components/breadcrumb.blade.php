<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div class="d-flex flex-column">
        <h6 class="fw-semibold mb-0"><?php echo $title; ?></h6>
        @if(isset($pageDescription) && !empty($pageDescription))
            <small class="text-muted mt-1">
                {{ strip_tags($pageDescription) }}
            </small>
        @endif
    </div>
    <ul class="d-flex align-items-center gap-2">
        <li class="fw-medium">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-1 hover-text-primary">
                <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                Dashboard
            </a>
        </li>
        <li>-</li>
        <li class="fw-medium"><?php echo $subTitle; ?></li>
    </ul>
</div>