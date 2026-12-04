#!/bin/sh
# Hosting services tell the app which port to use through PORT.
export PORT="${PORT:-10000}"
mkdir -p /var/www/backend/media/uploads
chown -R www-data:www-data /var/www/backend/media 2>/dev/null || true
# One-time image updates (does nothing once applied; never stops the site from starting).
php /var/www/backend/database/migrate_image_updates.php || true
php /var/www/backend/database/migrate_content_updates.php || true
php /var/www/backend/database/migrate_our_work_videos.php || true
php /var/www/backend/database/migrate_clear_social.php || true
php /var/www/backend/database/migrate_contact_details.php || true
php /var/www/backend/database/migrate_founder.php || true
exec apache2-foreground
