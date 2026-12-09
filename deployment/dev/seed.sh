#!/bin/sh
set -eu

# The existing command validates the actual database suffix before any provisioning.
php yii dev/seed

signature_directory="${DOCUMENT_STORAGE_PATH:-/app/storage/documents}/signatures"
destination="$signature_directory/dev.expert.png"
legacy=/app/deployment/dev-signatures/legacy/dev.expert-v1.png
upgrade=0
if [ -e "$destination" ] || [ -L "$destination" ]; then
  if [ -f "$destination" ] && [ ! -L "$destination" ] && cmp -s "$legacy" "$destination"; then
    upgrade=1
  else
    echo 'Существующая подпись эксперта сохранена.'
    exit 0
  fi
fi

umask 077
mkdir -p "$signature_directory"
temporary=$(mktemp "$signature_directory/.dev-expert-XXXXXXXX")
trap 'rm -f "$temporary"' EXIT HUP INT TERM
cp /app/deployment/dev-signatures/dev.expert.png "$temporary"
chmod 600 "$temporary"
# Recheck known legacy bytes after staging; manual writes must wait for dev-up to finish.
if [ "$upgrade" = 1 ]; then
  if [ -f "$destination" ] && [ ! -L "$destination" ] && cmp -s "$legacy" "$destination"; then
    mv -f "$temporary" "$destination"
    echo 'Демонстрационная подпись эксперта обновлена.'
  else
    echo 'Существующая подпись эксперта сохранена.'
  fi
  exit 0
fi
# Same-volume hard link publishes complete bytes without replacing operator files.
if ln -T "$temporary" "$destination" 2>/dev/null; then
  echo 'Демонстрационная подпись эксперта установлена.'
elif [ -e "$destination" ] || [ -L "$destination" ]; then
  echo 'Существующая подпись эксперта сохранена.'
else
  echo 'Не удалось установить демонстрационную подпись эксперта.' >&2
  exit 1
fi
