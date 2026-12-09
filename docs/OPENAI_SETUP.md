# OpenAI configuration

OpenAI remains configured for unrelated application features, including
learning-material and memorization workflows. It is not used to judge
Tajweed, produce recitation grades, or replace Quran Lab's documented engine.

Set `OPENAI_API_KEY` in the ignored Laravel `.env` file. Laravel reads it from
`config/services.php`; after changing configuration on a deployed app, clear
the configuration cache with `php artisan config:clear`.

Quran Lab browser feedback uses the separate `VITE_QURANLAB_KEY` setting and
the SDK's origin and consent requirements. Do not put either provider key in
source control or use an LLM or transcript comparison to decide whether a
recitation contains a Tajweed error.
