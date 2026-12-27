#!/usr/bin/env bash
# Provision (or repair) the local DinkyNews test stack. Idempotent.
set -euo pipefail
cd "$(dirname "$0")"

# Git Bash on Windows rewrites /var/www/html into a Windows path before Docker sees it.
export MSYS_NO_PATHCONV=1

COMPOSE="docker compose -f docker-compose.yml"
J() { $COMPOSE exec -T joomla sh -c "$1"; }

echo "==> shared proxy network"
docker network inspect dev-proxy >/dev/null 2>&1 || docker network create dev-proxy

echo "==> docker compose up -d"
$COMPOSE up -d

# Wait for Apache, not for a Joomla file: the image's entrypoint copies Joomla into the
# html volume first and starts Apache last, so Version.php can exist while the copy is
# still running - the installer then aborts with "run Joomla! from our git repository".
echo "==> waiting for Apache in the joomla container (max 180 s)"
ready=0
for _ in $(seq 1 90); do
  if J 'curl -s -o /dev/null http://localhost/' 2>/dev/null; then ready=1; break; fi
  sleep 2
done
if [ "$ready" -ne 1 ]; then
  echo "Apache did not answer within 180 s. Last log lines:" >&2
  $COMPOSE logs --tail=40 joomla >&2
  exit 1
fi

if J '[ -s /var/www/html/configuration.php ]' 2>/dev/null; then
  echo "==> Joomla already installed"
else
  echo "==> installing Joomla (headless)"
  J 'cd /var/www/html && php installation/joomla.php install \
       --site-name="Dinky Test Site" \
       --admin-user="Admin User" --admin-username=admin --admin-password="admin1234secure" --admin-email=admin@example.com \
       --db-type=mysqli --db-host=db --db-user=joomla --db-pass=joomlapw --db-name=joomla --db-prefix=jos_ \
       -n'
  J 'chown -R www-data:www-data /var/www/html'
fi

echo "==> symlinking module source from /repo"
J '
  set -e
  cd /var/www/html/modules
  rm -rf mod_dinkynews && mkdir mod_dinkynews
  ln -s /repo/mod_dinkynews.xml mod_dinkynews/mod_dinkynews.xml
  ln -s /repo/src               mod_dinkynews/src
  ln -s /repo/services          mod_dinkynews/services
  ln -s /repo/tmpl              mod_dinkynews/tmpl
  ln -s /repo/language          mod_dinkynews/language
  chown -h www-data:www-data mod_dinkynews mod_dinkynews/*

  # <media destination="mod_dinkynews" folder="media"> - discover does not copy media.
  cd /var/www/html/media
  rm -rf mod_dinkynews && ln -s /repo/media mod_dinkynews
  chown -h www-data:www-data mod_dinkynews
'

if J 'cd /var/www/html && php cli/joomla.php extension:list 2>/dev/null | grep -q mod_dinkynews'; then
  echo "==> module already registered"
else
  echo "==> discovering + installing the module"
  J '
    set -e
    cd /var/www/html
    php cli/joomla.php extension:discover -n >/dev/null
    eid=$(php cli/joomla.php extension:discover:list -n 2>/dev/null | awk "/mod_dinkynews/ {print \$2}")
    [ -n "$eid" ] || { echo "could not determine discovered extension id" >&2; exit 1; }
    php cli/joomla.php extension:discover:install --eid="$eid" -n
  '
fi

echo "==> generating placeholder test images"
J 'cd /var/www/html && php -r "
foreach ([[\"images/fx-intro.jpg\",1600,1000,[200,60,60]],[\"images/fx-inline.jpg\",1400,900,[60,160,90]],[\"images/fx-cover.jpg\",1200,1200,[40,80,160]],[\"images/fx-tall.jpg\",800,1400,[160,120,40]],[\"images/fx-small.png\",300,300,[120,120,120]]] as \$s) {
  [\$p,\$w,\$h,\$c]=\$s; if (is_file(\$p)) continue;
  \$im=imagecreatetruecolor(\$w,\$h); imagefill(\$im,0,0,imagecolorallocate(\$im,\$c[0],\$c[1],\$c[2]));
  imagestring(\$im,5,20,20,basename(\$p).\" \".\$w.\"x\".\$h,imagecolorallocate(\$im,255,255,255));
  substr(\$p,-3)===\"png\" ? imagepng(\$im,\$p) : imagejpeg(\$im,\$p,85);
}" && chown -R www-data:www-data images'

echo "==> generating edge-case images (two of them large)"
$COMPOSE exec -T joomla php -d memory_limit=-1 < edge-images.php
J 'chown -R www-data:www-data /var/www/html/images'

echo "==> loading fixtures (categories, articles, two module instances)"
$COMPOSE exec -T db sh -c 'mariadb -ujoomla -pjoomlapw joomla' < fixtures.sql

echo "==> clearing cache"
# No argument: any argument counts as "expired" and only clears expired entries.
J 'cd /var/www/html && php cli/joomla.php cache:clean'

cat <<'EOF'

Ready.

  Site    http://dinkynews.localhost/
  Admin   http://dinkynews.localhost/administrator/   (admin / admin1234secure)

  Module source is symlinked from the working tree: edit src/, tmpl/ or media/ and
  just reload (opcache revalidates within ~2s). After changing mod_dinkynews.xml, run:
      docker compose -f .docker/docker-compose.yml exec joomla \
        php /var/www/html/cli/joomla.php extension:discover
EOF
