#!/bin/sh
set -eu

# The existing command validates the actual database suffix before any provisioning.
php yii dev/seed

signature_directory="${DOCUMENT_STORAGE_PATH:-/app/storage/documents}/signatures"
destination="$signature_directory/dev.expert.png"
if [ -e "$destination" ] || [ -L "$destination" ]; then
  echo 'Существующая подпись эксперта сохранена.'
  exit 0
fi

umask 077
mkdir -p "$signature_directory"
temporary=$(mktemp "$signature_directory/.dev-expert-XXXXXXXX")
trap 'rm -f "$temporary"' EXIT HUP INT TERM
cp /app/deployment/dev-signatures/dev.expert.png "$temporary"
chmod 600 "$temporary"
# Same-volume hard link publishes complete bytes without replacing operator files.
if ln -T "$temporary" "$destination" 2>/dev/null; then
  echo 'Демонстрационная подпись эксперта установлена.'
elif [ -e "$destination" ] || [ -L "$destination" ]; then
  echo 'Существующая подпись эксперта сохранена.'
else
  echo 'Не удалось установить демонстрационную подпись эксперта.' >&2
  exit 1
fi
