# ADR-022 — One external photo source per editor search

2026-12-16 · B2 candidate for local verification, not a release.

## Why remove automatic work?

Opening the picker is not consent to search. A single click used to be able to
cause additional searches with different terms or background completion.
That obscures which source supplied a result and makes latency and cost hard
to attribute. A partial result is preferable to silently expanding the request.

## Decision and ownership

- Start with site media. Only the external tab offers Pexels (default),
  Unsplash and Pixabay. Remember just the source ID in origin-local browser
  storage, not a site-wide account preference. Invalid or blocked storage
  falls back to Pexels on a fresh load. Never store queries there.
- Opening, prefilling, changing source and blank submissions do not initiate
  image search. A deliberate search sends one fast-first request on a miss.
  Keep the five-minute in-page cache partitioned by provider and context.
  Explicit refresh bypasses it. Empty, partial and error responses must not
  trigger query rewrites, retries, other providers or background completion.
  This is not a promise of zero unrelated editor requests (e.g. feedback).
- The editor passes the source, not credentials. Cloud enforces availability
  and policy. Legacy auto/cloud inputs are not a fourth menu item. Do not
  depend on the old `auto_strategy` response field. Keep photographer,
  source URL, license review and Unsplash `download_location` intact.
- Site media still uses Site Knowledge plus Toolkit attachment checks. AI
  generation stays separate. No import, publication or governance changes.

## Verification and reversal

Check the three sources with the same query, provider switching, cache reuse,
explicit refresh, reload, empty/error responses and a real fixture attachment.
Test Cloud enforcement separately: a mocked WordPress dispatch does not
establish vendor behavior. Revert the scoped patch on a matching source tree
if selection, attribution or media isolation regresses. No migration is needed;
the old picker ignores the preference. Restore automatic fan-out only after
explicit product approval with evidence of benefit, bounded cost and a defined
user trigger. Do not restore it as an implicit error fallback.
