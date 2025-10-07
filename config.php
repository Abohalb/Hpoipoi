<?php
// config.php - Configuration for IPTV Control Panel
return array(
    // ADMIN password to access the web UI (change immediately)
    'ADMIN_PASS' => getenv('ADMIN_PASS') ?: 'ChangeThisAdminPass!',

    // API token that the mobile app will use to authenticate requests
    'API_TOKEN' => getenv('API_TOKEN') ?: 'ChangeThisApiToken!',

    // Database (SQLite) file
    'DB_FILE' => __DIR__ . '/data.sqlite',

    // Dynu / DNS integration (optional)
    'DYNU_API_KEY' => getenv('DYNU_API_KEY') ?: '',
    'DYNU_DOMAIN' => getenv('DYNU_DOMAIN') ?: '',

    // Default Xtream host template (use {user} placeholder if you plan DNS per user)
    'XTREAM_HOST' => getenv('XTREAM_HOST') ?: 'http://YOUR_XTREAM_HOST:8000',

    // Save M3U files on disk
    'SAVE_M3U' => true
);
