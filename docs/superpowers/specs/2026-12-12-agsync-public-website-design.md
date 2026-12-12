# Stage 2 — Public website, CMS and enquiries (design and plan)

The owner asked to start straight away; these are the builder's calls.

## Decisions

- **One CMS engine.** Each content type declares its fields in PHP (`app/Content`); one controller, one
  list screen and one form screen serve all of them. Services, portfolio, project categories,
  technologies, testimonials, FAQs, team, achievements, page sections and pages.
- **Bilingual** `*_en` / `*_ar` columns, falling back to English.
- **Publishing** is `is_published`; changing it needs `content.publish`. Staff with `content.update` can
  preview an unpublished detail page; everyone else gets 404. Home/about sections have visibility only,
  no separate draft copy.
- **SEO without SSR:** controllers pass a `seo` prop which the Blade root renders as meta tags.
- **No invented content.** Seeded: the service categories and technologies from the brief, the supplied
  hero copy, generic process steps. No testimonials, projects, statistics or legal text. Empty sections
  are hidden.
- **Forms** save `leads` (status `new`) and `contact_messages`; honeypot, signed minimum fill time and a
  per-IP rate limit; attachments on the private disk, downloadable only with `leads.view`.
- **Alerts:** queued database + mail notification to people with `leads.view`.
- **Deferred:** linking portfolio entries to internal projects (Stage 4), notification centre (Stage 8),
  lead assignment and conversion (Stage 7).

## Tasks (test first, commit each)

1. Tables, models, permissions (`content.*`, `leads.*`), seeders.
2. CMS engine and admin screens.
3. Public pages and layout.
4. Forms, admin inbox, notifications.
5. Verification in the browser.
