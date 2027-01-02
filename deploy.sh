#!/usr/bin/env bash
set -euo pipefail

unset CDPATH
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
cd "$ROOT_DIR"

die() {
  echo "$*" >&2
  exit 1
}

ASSUME_YES=0
BUILD_ONLY=0
UPLOAD_ONLY=0
for arg in "$@"; do
  case "$arg" in
    --yes|-y)
      ASSUME_YES=1
      ;;
    --build-only)
      BUILD_ONLY=1
      ;;
    --upload-only)
      UPLOAD_ONLY=1
      ;;
    --help|-h)
      cat <<'USAGE'
Usage: ./deploy.sh [--build-only | --upload-only] [--yes|-y]

Build Adin Portal from this working tree with PHP >=8.4.1, Composer, Node and npm.
By default, upload to an existing verified Portal, then run Artisan migrate --force
(changes the database), optimize and queue:restart in order, stopping on failure.
Requires a readable, nonempty server .env and remote CLI PHP >=8.4.1 before upload.
  --build-only   Verify and discard the temporary build. No SSH settings or upload.
  --upload-only  Upload and prepare runtime directories without remote Artisan.
                 Use for first installs or to defer database changes.
  --yes, -y      Confirm the selected mode, including migrations by default.

Set environment variables or use .env.deploy (KEY=value; environment wins):
  SSH_HOST                       SSH host, e.g. portal.example.com (required)
  SSH_USER                       SSH account username (required)
  SSH_PORT                       SSH port, default 22
  SSH_KEY                        Private key path, default ~/.ssh/adin_portal_deploy
  SSH_SERVER_DIR                 Existing absolute or home-relative path (required)
  SSH_PHP_BIN                    Remote CLI name or absolute path (default php;
                                 e.g. /opt/cpanel/ea-php84/root/usr/bin/php)
  SSH_ALLOW_UNVERIFIED_TARGET    yes to overlay a non-empty non-app directory (default no)

Root, SSH home and other Laravel apps are never valid targets. Empty or unverified
directories require --upload-only. Only a verified Portal can receive rsync --delete;
tar only overlays.
Preserves root .htaccess, the server public/.htaccess cPanel handler, .env*,
storage (including Passport keys), uploads, logs and server configuration.
USAGE
      exit 0
      ;;
    *)
      echo "Unknown argument: $arg (use --help)" >&2
      exit 2
      ;;
  esac
done
if (( BUILD_ONLY && UPLOAD_ONLY )); then
  die 'Choose either --build-only or --upload-only, not both.'
fi

load_env_file() {
  local file="$1" line key value
  while IFS= read -r line || [ -n "$line" ]; do
    case "$line" in
      ''|'#'*)
        continue
        ;;
    esac
    case "$line" in
      *=*) ;;
      *)
        echo "Invalid line in $file (expected KEY=value)" >&2
        exit 1
        ;;
    esac
    key="${line%%=*}"
    value="${line#*=}"
    value="${value%$'\r'}"
    case "$key" in
      SSH_HOST|SSH_USER|SSH_PORT|SSH_KEY|SSH_SERVER_DIR|SSH_PHP_BIN|SSH_ALLOW_UNVERIFIED_TARGET)
        ;;
      *)
        echo "Unknown or invalid setting in $file: $key" >&2
        exit 1
        ;;
    esac
    case "$value" in
      \"*\"|\'*\')
        value="${value:1:${#value}-2}"
        ;;
    esac
    if [ -z "${!key+x}" ]; then
      printf -v "$key" '%s' "$value"
    fi
  done < "$file"
}

if [ -f "$ROOT_DIR/.env.deploy" ]; then
  load_env_file "$ROOT_DIR/.env.deploy"
fi

SSH_KEY="${SSH_KEY:-~/.ssh/adin_portal_deploy}"
PORTAL_MARKER=app/Livewire/Auth/StaffLogin.php
[[ -f artisan && -f composer.json && -f $PORTAL_MARKER ]] || die 'Not an Adin Portal source directory.'

# An unpacked release can live inside another checkout. Never use its parent's index.
GIT_SOURCE=0
if [[ -e .git || -L .git ]]; then
  top="$(git rev-parse --show-toplevel)" || die 'Cannot identify the Git working tree.'
  [[ $top -ef . ]] || die 'Git root does not match the script directory.'
  conflicts="$(git ls-files --unmerged)"
  [[ -z $conflicts ]] || die 'Resolve all unresolved Git conflicts before building.'
  GIT_SOURCE=1
  revision="$(git rev-parse --short HEAD 2>/dev/null || echo unknown)"
  changes="$(git --no-optional-locks status --porcelain)"
  echo "Source: revision $revision${changes:+ (including uncommitted changes)}"
else
  echo 'Source: local directory (no Git index).'
fi

if (( ! BUILD_ONLY )); then
  for var in SSH_HOST SSH_USER SSH_SERVER_DIR; do
    [[ -n ${!var:-} ]] || die "Missing required setting: $var (set in .env.deploy or environment)"
  done
  SSH_PORT="${SSH_PORT:-22}"
  SSH_ALLOW_UNVERIFIED_TARGET="${SSH_ALLOW_UNVERIFIED_TARGET:-no}"
  [[ $SSH_HOST =~ ^[A-Za-z0-9._:][A-Za-z0-9._:-]*$ ]] || die 'Invalid SSH_HOST.'
  [[ $SSH_USER =~ ^[A-Za-z0-9._][A-Za-z0-9._-]*$ ]] || die 'Invalid SSH_USER.'
  [[ $SSH_PORT =~ ^[0-9]{1,5}$ ]] && (( 10#$SSH_PORT >= 1 && 10#$SSH_PORT <= 65535 )) || die 'Invalid SSH_PORT.'
  [[ $SSH_ALLOW_UNVERIFIED_TARGET =~ ^(yes|no)$ ]] || die 'SSH_ALLOW_UNVERIFIED_TARGET must be yes or no.'
  if [[ $SSH_SERVER_DIR == '~/'* ]]; then
    SSH_SERVER_DIR="./${SSH_SERVER_DIR#\~/}"
  fi
  case "$SSH_SERVER_DIR" in
    ''|-*|*[!A-Za-z0-9._/-]*|*..*|/|.|./) die 'Unsafe SSH_SERVER_DIR: specify a directory other than root or home.' ;;
  esac
  case "$SSH_KEY" in
    '~/'*) SSH_KEY="$HOME/${SSH_KEY#\~/}" ;;
    /*) ;;
    *) SSH_KEY="$ROOT_DIR/$SSH_KEY" ;;
  esac
  [[ -f $SSH_KEY && -r $SSH_KEY ]] || die 'SSH_KEY must be a readable file.'
  command -v ssh >/dev/null || die 'Missing required command: ssh'
  echo "Deploy target: $SSH_USER@$SSH_HOST:$SSH_SERVER_DIR (port $SSH_PORT)"
  if (( UPLOAD_ONLY )); then
    echo 'Upload only: no remote Artisan commands or database migrations.'
  else
    SSH_PHP_BIN="${SSH_PHP_BIN:-php}"
    [[ $SSH_PHP_BIN =~ ^([A-Za-z0-9][A-Za-z0-9._-]*|(/[A-Za-z0-9_][A-Za-z0-9._-]*)+)$ ]] ||
      die 'SSH_PHP_BIN must be a command name or absolute path without arguments.'
    echo 'After upload, Artisan migrate --force will apply pending database changes, followed by optimize and queue:restart.'
    echo 'Use --upload-only to defer these commands. --yes confirms database changes by default.'
  fi
  if (( ! ASSUME_YES )); then
    [[ -t 0 ]] || die 'Non-interactive run requires --yes'
    read -r -p 'Deploy now? [y/N] ' answer
    [[ $answer =~ ^(y|Y|yes|YES)$ ]] || die 'Aborted.'
  fi
fi

for cmd in php composer node npm tar mktemp; do
  command -v "$cmd" >/dev/null || die "Missing required command: $cmd"
done
php -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' || die 'PHP 8.4.1 or later is required.'

TEMP_ROOT="$(cd "${TMPDIR:-/tmp}" && pwd -P)"
[[ $TEMP_ROOT/ != "$ROOT_DIR/"* ]] || die 'TMPDIR must be outside the source tree.'
WORK_DIR="$(mktemp -d "$TEMP_ROOT/adin-portal-deploy.XXXXXX")"
trap 'rm -rf -- "$WORK_DIR"' EXIT
STAGING_DIR="$WORK_DIR/release"
mkdir -p "$STAGING_DIR"

# Leading slash means release root for rsync; both tar inputs use ./ paths.
PROTECTED=(
  /.htaccess /storage /bootstrap/cache /database/portal /public/storage /public/hot
  /public/fonts-manifest.dev.json /public/build.zip /node_modules
  '.env*' .npmrc auth.json '.git*' .agent-work .ssh .gnupg
  .well-known cgi-bin '.cpanel*' .ftpquota .user.ini php.ini .htpasswd .htpasswds
  logs uploads 'error_log*' '*.log' '*.log.*' '*.sqlite*' '*.db' '*.db-*'
  '*.sql' '*.sql.*' '*.dump' '*.dump.*' '*.zip' '*.tar' '*.tar.*' '*.tgz' '*.7z' '*.rar'
  '*.key' '*.pem' '*.p12' '*.pfx' '*.ppk' '*.pub' 'id_rsa*' 'id_ed25519*' 'id_ecdsa*' 'id_dsa*'
  '*_deploy' '*.priv' '*.private' '*.jks' '*.keystore'
)
# Also omit a custom key with a nonstandard name, without opening it in build-only mode.
key_name="${SSH_KEY##*/}"
if [[ -n $key_name ]]; then
  PROTECTED+=("$key_name")
fi
RSYNC_EXCLUDES=()
TRANSFER_EXCLUDES=()
for pattern in "${PROTECTED[@]}"; do
  RSYNC_EXCLUDES+=("--exclude=$pattern")
  if [[ $pattern == /* ]]; then
    pattern=".$pattern"
  fi
  TRANSFER_EXCLUDES+=("--exclude=$pattern")
done

SOURCE_EXCLUDES=(
  ./vendor ./public/build node_modules .agents .ai .claude .codex .cursor .factory
  .qoder .zed .idea .vscode .mcp.json AGENTS.md CLAUDE.md opencode.json boost.json
  deploy.sh 'phpunit.xml*' .phpactor.json '.phpunit*' 'playwright*.config.ts'
  docs design-system scripts tests test-results
)
TAR_EXCLUDES=()
# Git supplies individual paths, so exclude descendants even without a directory entry.
for pattern in "${TRANSFER_EXCLUDES[@]#--exclude=}" "${SOURCE_EXCLUDES[@]}"; do
  TAR_EXCLUDES+=("--exclude=$pattern" "--exclude=$pattern/*")
done

echo "Copying working tree to a temporary build directory..."
if (( GIT_SOURCE )); then
  git ls-files -z --cached --others --exclude-standard |
    while IFS= read -r -d '' file; do
      if [[ -f $file || -L $file ]]; then
        printf './%s\0' "$file"
      fi
    done | tar --no-recursion --null "${TAR_EXCLUDES[@]}" -cf - -T - |
    tar -xf - -C "$STAGING_DIR"
else
  tar --sort=name "${TAR_EXCLUDES[@]}" -cf - . | tar -xf - -C "$STAGING_DIR"
fi

cd "$STAGING_DIR"
source_link="$(find . -type l -print -quit)"
[[ -z $source_link ]] || die 'Refusing symlinks in staged source.'
for required in artisan composer.json composer.lock package.json package-lock.json "$PORTAL_MARKER" public/.htaccess; do
  [[ -f $required ]] || die "Missing staged source: $required"
done
# Composer runs package discovery; provide disposable writable directories only.
mkdir -p bootstrap/cache storage/framework/{cache/data,sessions,views} storage/logs
echo 'Installing production PHP dependencies...'
composer install --no-interaction --no-dev --prefer-dist --optimize-autoloader
echo 'Installing npm dependencies and building frontend assets...'
npm ci --include=dev --ignore-scripts --no-audit
npm run build
rm -rf node_modules storage bootstrap/cache

for required in artisan composer.json "$PORTAL_MARKER" vendor/autoload.php public/.htaccess public/build/manifest.json; do
  [[ -f $required ]] || die "Build verification failed: missing $required"
done
for forbidden in .htaccess .npmrc storage bootstrap/cache database/portal public/storage public/hot public/build.zip .git .agent-work node_modules; do
  [[ ! -e $forbidden && ! -L $forbidden ]] || die "Forbidden release path: $forbidden"
done
if compgen -G '.env*' >/dev/null; then
  die 'Build verification failed: .env file present in release.'
fi
if (( BUILD_ONLY )); then
  echo 'Adin Portal build verified. No SSH connection or upload attempted.'
  exit 0
fi

SSH_OPTIONS=(-p "$SSH_PORT" -i "$SSH_KEY" -o IdentitiesOnly=yes -o ConnectTimeout=20)
SSH_TARGET="$SSH_USER@$SSH_HOST"
echo "Connecting to $SSH_HOST over SSH..."
remote() {
  ssh "${SSH_OPTIONS[@]}" "$SSH_TARGET" "$1"
}

# Repeat the physical path and application checks in the actual transfer process.
probe="target='$SSH_SERVER_DIR'; marker='$PORTAL_MARKER'
$(cat <<'REMOTE'
set -e
unset CDPATH
cd -P "${HOME:?}" || exit 1
home=$(pwd -P)
cd -P "$target" || exit 1
path=$(pwd -P)
if [ . -ef / ] || [ . -ef "$home" ]; then
  echo 'Refusing root or SSH home.' >&2
  exit 1
fi
for entry in artisan composer.json app app/Livewire app/Livewire/Auth "$marker" public public/.htaccess bootstrap bootstrap/cache; do
  if [ -L "$entry" ]; then
    echo 'Refusing symlinked application paths.' >&2
    exit 1
  fi
done
if [ -f artisan ] && [ -f composer.json ] && [ -f "$marker" ]; then
  state=portal
elif [ -e artisan ] || [ -e composer.json ] || [ -e "$marker" ]; then
  echo 'Refusing another application or incomplete Portal, even with override.' >&2
  exit 1
else
  entries=$(ls -A)
  if [ -z "$entries" ]; then
    state=empty
  else
    state=unknown
  fi
fi
REMOTE
)"
remote_info="$(remote "$probe
printf '%s:%s\\n' \"\$path\" \"\$state\"")" || die 'SSH target verification failed.'
[[ $remote_info =~ ^(/[A-Za-z0-9._/-]+):(portal|empty|unknown)$ ]] || die 'Unrecognized SSH target response.'
remote_path="${BASH_REMATCH[1]}"
target_state="${BASH_REMATCH[2]}"
[[ $remote_path != //* && $remote_path != *..* ]] || die 'Invalid remote path.'
if (( ! UPLOAD_ONLY )) && [[ $target_state != portal ]]; then
  die 'Automatic migrations require an existing verified Portal. Use --upload-only for initial setup.'
fi
RSYNC_DELETE=()
case "$target_state" in
  portal) RSYNC_DELETE=(--delete) ;;
  empty) echo 'Initializing empty directory without deletion.' ;;
  unknown)
    [[ $SSH_ALLOW_UNVERIFIED_TARGET == yes ]] || die 'Unverified target. Check SSH_SERVER_DIR or set SSH_ALLOW_UNVERIFIED_TARGET=yes for overlay only.'
    echo "Warning: overlaying unverified directory without deletion: $remote_path" >&2
    ;;
esac
same_path="$probe
[ \"\$path\" = '$remote_path' ] || exit 1"
guard="$same_path
[ \"\$state\" = '$target_state' ] || exit 1"

if (( ! UPLOAD_ONLY )); then
  artisan_guard="$guard
php_bin='$SSH_PHP_BIN'
$(cat <<'PREFLIGHT'
if [ ! -f .env ] || [ ! -r .env ] || [ ! -s .env ]; then
  echo 'Portal requires a readable, nonempty .env. Use --upload-only to defer Artisan.' >&2
  exit 1
fi
if ! check=$("$php_bin" -r 'echo PHP_SAPI === "cli" && PHP_VERSION_ID >= 80401 ? "ready" : "unsupported";') || [ "$check" != ready ]; then
  echo 'Remote CLI PHP >=8.4.1 required. Check SSH_PHP_BIN or use --upload-only.' >&2
  exit 1
fi
PREFLIGHT
)"
  remote "$artisan_guard" || die 'Portal preflight failed before upload.'
fi

remote "$guard
if [ -f public/.htaccess ]; then cat public/.htaccess; fi" > "$WORK_DIR/server.htaccess"
# Only import the handler, never the server's rewrite rules. No remote block means no change.
awk '
  FILENAME == ARGV[1] {
    if (/^# php -- BEGIN cPanel-generated handler/) {
      if (handler != "") exit 1
      inside = 1
    }
    if (inside) handler = handler $0 ORS
    if (/^# php -- END cPanel-generated handler/) {
      if (!inside) exit 1
      inside = 0
    }
    next
  }
  inside { exit 1 }
  handler && /^# php -- BEGIN cPanel-generated handler/ { skip = 1 }
  !skip { print }
  skip && /^# php -- END cPanel-generated handler/ { skip = 0 }
  END {
    if (inside || skip) exit 1
    printf "%s", handler
  }
' "$WORK_DIR/server.htaccess" public/.htaccess > "$WORK_DIR/merged.htaccess" || die 'Malformed cPanel handler.'
mv "$WORK_DIR/merged.htaccess" public/.htaccess

remote_rsync=0
if command -v rsync >/dev/null 2>&1; then
  if remote 'command -v rsync >/dev/null 2>&1'; then
    remote_rsync=1
  elif (( $? == 255 )); then
    die 'SSH connection failed while checking rsync.'
  fi
fi

if [ "$remote_rsync" -eq 1 ]; then
  printf -v SSH_RSH 'ssh -p %q -i %q -o IdentitiesOnly=yes -o ConnectTimeout=20' "$SSH_PORT" "$SSH_KEY"
  rsync_target="$SSH_TARGET"
  if [[ $SSH_HOST == *:* ]]; then
    rsync_target="$SSH_USER@[$SSH_HOST]"
  fi
  echo "Pushing built files over SSH with rsync..."
  rsync -az "${RSYNC_DELETE[@]}" --human-readable --info=progress2 \
    -e "$SSH_RSH" --rsync-path="$guard
exec rsync" "${RSYNC_EXCLUDES[@]}" \
    "$STAGING_DIR/" "$rsync_target:$remote_path/"
else
  echo "Remote rsync unavailable; streaming built files over SSH with tar..."
  tar -C "$STAGING_DIR" "${TRANSFER_EXCLUDES[@]}" -czf - . | remote "$guard
exec tar -xzf -"
fi

remote_storage_dirs=(
  bootstrap/cache
  storage
  storage/framework
  storage/framework/cache
  storage/framework/cache/data
  storage/framework/sessions
  storage/framework/views
  storage/app
  storage/app/private
  storage/app/public
  storage/logs
)
echo 'Ensuring Laravel runtime directories exist on the server...'
remote "$same_path
[ \"\$state\" = portal ] || exit 1
mkdir -p ${remote_storage_dirs[*]}
if [ '$target_state' = portal ]; then rm -f bootstrap/cache/*.php; fi"

if (( UPLOAD_ONLY )); then
  echo 'Upload complete. Remote migrations, optimization and queue restart deferred.'
  exit 0
fi

echo 'Rechecking Portal and running remote Artisan commands...'
remote "$artisan_guard
$(cat <<'ARTISAN'
"$php_bin" artisan migrate --force --no-interaction &&
"$php_bin" artisan optimize --no-interaction &&
"$php_bin" artisan queue:restart --no-interaction
ARTISAN
)" || die 'Post-upload checks or Artisan failed. Files were uploaded; verify database and application state before retrying.'
echo 'Adin Portal deployment complete.'
