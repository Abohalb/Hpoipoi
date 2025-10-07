IPTV Control Panel - Upgraded for InfinityFree
Features:
- Admin dashboard (admin.php) with stats, create, delete, renew, settings
- REST API (api.php) for mobile app integration (use token)
- SQLite database (data.sqlite)
- Save M3U files in the web folder
Setup:
1. Upload files to your InfinityFree folder (htdocs).
2. Make sure config.php has correct values (ADMIN_PASS, API_TOKEN, XTREAM_HOST).
3. Ensure PHP can write to config.php if you want to use the settings form.
4. Run init_db.php once if DB doesn't exist (you already ran it).
5. Open admin.php and login with ADMIN_PASS.
Security:
- Change ADMIN_PASS and API_TOKEN to strong values.
- Protect admin.php via .htaccess or IP restriction if possible.
