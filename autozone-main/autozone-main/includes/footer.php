<?php
/**
 * includes/footer.php — Shared footer scripts and closing tags.
 *
 * Uses asset_url() helper for consistent asset paths.
 */
if (!function_exists('asset_url')) {
    require_once __DIR__ . '/../app/Core/helpers.php';
}
?>
<script src="<?php echo asset_url('js/dark-mode.js'); ?>"></script>
<script src="<?php echo asset_url('js/toast.js'); ?>"></script>
<script src="<?php echo asset_url('js/search.js'); ?>"></script>

<script>
    document.getElementById('darkModeToggle')?.addEventListener('click', function () {
        if (typeof darkModeManager !== 'undefined') {
            darkModeManager.toggle();
            if (typeof toast !== 'undefined') {
                toast.success(darkModeManager.isDarkMode ? 'Dark mode enabled' : 'Light mode enabled');
            }
        }
    });
</script>

</body>

</html>