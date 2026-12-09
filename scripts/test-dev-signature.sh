#!/bin/sh
# Run inside the backend test image: same shell, filesystem operations and UID as dev.
set -eu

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
# Match the application's default when older dev env files omit the storage setting.
unset DOCUMENT_STORAGE_PATH
sh "$wrapper"
cmp "$source" /app/storage/documents/signatures/dev.expert.png
echo 'Development signature provisioning contracts passed'
