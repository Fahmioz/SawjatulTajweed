#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")"

echo "Installing optional standalone memorization-checker dependencies..."
python3 -m pip install -r requirements.txt
echo "Setup complete. These packages are not used for Tajweed feedback."
