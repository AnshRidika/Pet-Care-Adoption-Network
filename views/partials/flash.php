<?php
$flash = flash_get();
if ($flash !== null):
    $cls = match ($flash['type']) {
        'success' => 'flash-success',
        'error'   => 'flash-error',
        default   => 'flash-info',
    };
?>
    <div class="flash <?= e($cls) ?>" role="alert">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>
