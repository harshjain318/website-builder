# AI Builds My Website (Laravel + MySQL + Gemini)

Live demo: https://website-builder-production-3aae686c.up.railway.app


A business owner gives a name + city, links, pasted text, PDFs and photos. The app reads and searches,
extracts **cited facts**, asks the user whenever something is unclear, then generates a website they can
edit, partially regenerate and publish to a public URL.

## Setup
```bash
composer install            # (or ./install.sh on a fresh machine)
cp .env.example .env && php artisan key:generate
# create a MySQL database, then fill DB_* and GEMINI_API_KEY in .env
php artisan migrate
php artisan storage:link
php artisan serve
```
Requires PHP 8.2+, Composer, MySQL. `composer require smalot/pdfparser` is needed for PDF text.
No API key is committed; the key is read from `.env` only.

## Flow
1. **Inputs**: name + city, links (site / Instagram / Facebook / Google listing), pasted text, PDF / photos.
2. **Read**: websites (meta + JSON-LD + text), PDFs (text, Gemini vision fallback for scans), photos (alt text), Gemini + Google Search grounding.
3. **Extract**: Gemini returns facts as JSON, each citing a source id. Uncited facts are dropped.
4. **Ask**: several matching businesses -> user picks; sources disagree -> user picks; blocked social page -> user pastes text; missing phone/hours -> user adds or it is simply omitted.
5. **Generate**: AI writes only hero + about copy. Contact, services and prices come from confirmed facts in code.
6. **Verify**: numbers or boastful claims not in the facts are flagged in the editor.
7. **Edit / regenerate one section / undo / publish** at `/s/{slug}`.

## Tables
`businesses, sources, facts, questions, sites, site_sections` (see the migration).
