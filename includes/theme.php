<?php
// includes/theme.php - reads the "theme" cookie so the page renders in the right mode with no flash.
$theme = (($_COOKIE['theme'] ?? '') === 'dark') ? 'dark' : 'light';
