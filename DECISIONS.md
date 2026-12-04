# Decisions

## Key choices
- **Facts first, copy second.** The AI extracts facts with a cited source id; generation only sees *confirmed* facts. This is how the "never invent facts" rule is enforced.
- **AI writes only hero + about.** Phone, address, hours, services and prices are copied from facts in code, so they cannot be hallucinated.
- **Ask, don't guess.** Same-name businesses, conflicting values and missing data become questions. Generation is blocked until conflicts and ambiguity are resolved.
- **Blocked sources are first-class.** Instagram/Facebook/Google Maps often block bots. Those sources are marked `blocked` with a clear message and the user pastes the text instead. No evasion tricks.
- **Verifier pass.** Numbers and claims like "best", "award-winning", "10+ years" that are not in the facts are flagged.
- **Prompt-injection hygiene.** Scraped text is wrapped in tags and declared untrusted; URL fetching rejects private/internal IPs.
- **Gemini via REST** with the key from `.env` only; model name configurable.
- **Public pages are server-rendered Blade** at `/s/{slug}`, stored in MySQL as JSON sections.

## What I cut
- Uploaded photos live on the server's temporary disk and can disappear after a redeploy (would use S3 or similar).
- Branch-level data: for multi-branch businesses the app asks the user which address and phone is correct instead of guessing.
- Login/multi-user ownership (anyone with the app URL can edit; fine for a demo, not production).
- Background queue: ingestion runs inside the request (`QUEUE_CONNECTION=sync`), so it can take up to ~1 minute.
- Google Places API and real Instagram/Facebook APIs; Google data comes from search grounding or user paste.
- Custom domains/subdomains, themes, SEO tags, image resizing, multi-language.
- Automated tests.

## What's next
- Move ingestion to queued jobs with progress polling; add auth.
- Places API + official Meta APIs; per-fact source links in the editor.
- Theme choices, SEO/OG tags, sitemap, custom subdomains.
- Tests for the pipeline (conflict, ambiguity, blocked-source fixtures).
