#!/bin/sh
# Run inside the backend test image: same shell, filesystem operations and UID as dev.
set -eu

actual_php=$(command -v php)
task_root=$(mktemp -d)
trap 'rm -rf "$task_root"' EXIT HUP INT TERM
mkdir "$task_root/bin"
cat >"$task_root/bin/php" <<'PHP'
#!/bin/sh
[ "$*" = 'yii dev/seed' ] || exit 99
exit "${SEED_TEST_STATUS:-0}"
PHP
chmod +x "$task_root/bin/php"
PATH="$task_root/bin:$PATH"
export PATH
DOCUMENT_STORAGE_PATH="$task_root/documents"
export DOCUMENT_STORAGE_PATH
wrapper=/app/deployment/dev-seed.sh
source=/app/deployment/dev-signatures/dev.expert.png
signature="$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png"

# Verify the delivered bitmap, including the original white-background regression fixture.
cat >"$task_root/check-alpha.php" <<'PHP'
<?php
$image = imagecreatefrompng($argv[1]);
$w = imagesx($image); $h = imagesy($image); $transparent = 0;
for ($y = 0; $y < $h; ++$y) {
    for ($x = 0; $x < $w; ++$x) {
        $pixel = imagecolorat($image, $x, $y);
        $alpha = ($pixel >> 24) & 127;
        if (($x < 5 || $y < 5 || $x >= $w - 5 || $y >= $h - 5) && $alpha !== 127) exit(1);
        if ($alpha === 127) ++$transparent;
        elseif (min(($pixel >> 16) & 255, ($pixel >> 8) & 255, $pixel & 255) > 220) exit(2);
    }
}
exit($transparent < $w * $h * 0.75 || $transparent > $w * $h * 0.99 ? 3 : 0);
PHP
"$actual_php" "$task_root/check-alpha.php" "$source"
if "$actual_php" "$task_root/check-alpha.php" /app/deployment/dev-signatures/legacy/dev.expert-v1.png; then
  echo 'The original opaque background must fail the transparency regression check' >&2
  exit 1
fi

# A refused/failed seed must never install a signature.
if SEED_TEST_STATUS=1 sh "$wrapper"; then
  echo 'Expected seed failure' >&2
  exit 1
fi
[ ! -e "$DOCUMENT_STORAGE_PATH" ]

sh "$wrapper"
cmp "$source" "$signature"
[ "$(stat -c '%a' "$signature")" = 600 ]
[ "$(stat -c '%a' "$(dirname "$signature")")" = 700 ]

# An exact bundled v1 sample upgrades; arbitrary operator signatures must not.
cp /app/deployment/dev-signatures/legacy/dev.expert-v1.png "$signature"
sh "$wrapper"
cmp "$source" "$signature"
[ "$(stat -c '%a' "$signature")" = 600 ]

# Repeated startup preserves operator data byte-for-byte, even if the fixture changes.
printf 'operator signature' >"$signature"
sh "$wrapper"
[ "$(cat "$signature")" = 'operator signature' ]

# A second clean volume installs independently; concurrent starts cannot truncate the PNG.
DOCUMENT_STORAGE_PATH="$task_root/concurrent"
export DOCUMENT_STORAGE_PATH
sh "$wrapper" &
first_pid=$!
sh "$wrapper" &
second_pid=$!
wait "$first_pid"
wait "$second_pid"
cmp "$source" "$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png"
[ "$(find "$task_root" -name '.dev-expert-*' | wc -l | tr -d ' ')" = 0 ]
# Parallel upgrades publish a complete new PNG and remove both staging files.
cp /app/deployment/dev-signatures/legacy/dev.expert-v1.png "$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png"
sh "$wrapper" &
first_pid=$!
sh "$wrapper" &
second_pid=$!
wait "$first_pid"
wait "$second_pid"
cmp "$source" "$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png"
[ "$(find "$task_root" -name '.dev-expert-*' | wc -l | tr -d ' ')" = 0 ]

# A symlink to old demo bytes is still operator configuration and must be preserved.
DOCUMENT_STORAGE_PATH="$task_root/symlink"
export DOCUMENT_STORAGE_PATH
mkdir -p "$DOCUMENT_STORAGE_PATH/signatures"
ln -s /app/deployment/dev-signatures/legacy/dev.expert-v1.png "$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png"
sh "$wrapper"
[ -L "$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png" ]

# Non-regular operator paths must be preserved without attempting to read them.
DOCUMENT_STORAGE_PATH="$task_root/fifo"
export DOCUMENT_STORAGE_PATH
mkdir -p "$DOCUMENT_STORAGE_PATH/signatures"
mkfifo "$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png"
timeout 5 sh "$wrapper"
[ -p "$DOCUMENT_STORAGE_PATH/signatures/dev.expert.png" ]

# Match the application's default when older dev env files omit the storage setting.
unset DOCUMENT_STORAGE_PATH
sh "$wrapper"
cmp "$source" /app/storage/documents/signatures/dev.expert.png
echo 'Development signature provisioning contracts passed'
