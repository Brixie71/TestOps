# Z.AI prompt — TestOps system announcement email

Paste the section below into Z.AI as a single request. Attach or paste the current
plain-text announcement email if the tool asks for a reference.

---

## Role

You are a senior email designer and HTML email developer who builds transactional
email for B2B SaaS products. You care about deliverability, Outlook rendering,
dark mode, and accessible contrast more than visual trends.

## Product context

TestOps is a self-hosted test-management platform. Teams organise work as:

projects → suites → test cases → test runs → results → defects → reports.

It is an internal, operational tool. Emails are sent from `no-reply@testops.site`
to active accounts. The tone is calm, precise and trustworthy — closer to a
status page than to a marketing campaign. No hype, no emoji, no stock photography.

## What you are designing

One reusable HTML email template for **system announcements**: scheduled
maintenance notices and release announcements composed by a Super Admin and sent
to every active account.

The email currently ships as plain text only. Your design replaces that with a
branded HTML version **plus** a matching plain-text alternative. It must look
correct in Gmail (web + Android/iOS), Outlook desktop (Word rendering engine),
Apple Mail and Thunderbird.

## Fixed content (do not invent additional sections or fields)

The template receives exactly these values:

| Placeholder | Meaning | Notes |
|---|---|---|
| `{{ subject }}` | Administrator-authored subject | ≤ 255 chars, plain text, already final |
| `{{ preheader }}` | First ~100 chars of the body | Hidden preview line, must not duplicate the subject |
| `{{ body_html }}` | Administrator-authored body | Paragraphs, line breaks and URLs; wording is final and must not be rewritten |
| `{{ profile_url }}` | Link to the recipient's notification preferences | Used only in the footer |
| `{{ app_name }}` | "TestOps" | Wordmark text if no logo is supplied |
| `{{ app_url }}` | Base application URL | Used by an optional secondary link only |
| `{{ year }}` | Current year | Footer copyright |

Rules for the body:

- Preserve the administrator's wording and paragraph order exactly.
- Render blank lines as paragraph breaks; single line breaks as `<br>`.
- Auto-link bare URLs (https/http) inside the body with the accent colour and an underline.
- Never add a call-to-action button that the administrator did not write. If the
  body contains no link, the email has no button at all.
- Do not add greetings, signatures, legal disclaimers, social icons or "unsubscribe"
  marketing language. This is an operational message, not a newsletter.

## Structure

1. **Header** — compact: logo or `TestOps` wordmark left, small muted label
   "System announcement" right (or below on mobile).
2. **Main card** — announcement title (the subject repeated as `h1`, 20–22px) and
   the body content.
3. **Footer** — small muted text, centred or left-aligned, separated by a hairline:
   - "You are receiving this because system announcements are enabled for your
     TestOps account."
   - "Turn them off or back on from your profile." with `{{ profile_url }}` as the link.
   - `© {{ year }} {{ app_name }}` and the `{{ app_url }}` host.

## Visual direction

- Modern B2B SaaS, restrained and legible. Inspired by Linear, Stripe and GitHub
  notification email, not by e-commerce templates.
- Page background: very light neutral (`#f1f5f9` / `#f8fafc`). Card: white.
- Card max width 600px, 1px border `#e2e8f0`, 12–16px radius, generous 32px inner padding.
- Accent: indigo `#4f46e5` (TestOps default accent). Use it for links and the thin
  top accent rule only. Keep red/amber/emerald out of this template — they carry
  status meaning elsewhere in the product.
- Typography: system stack only —
  `-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif`.
  Heading 20–22px / 600 weight / `#0f172a`. Body 15–16px / `#475569` / line-height 1.55.
  Footer 12–13px / `#64748b`.
- Spacing scale: 8 / 12 / 16 / 24 / 32px. No decorative shadows beyond a 1px border.
- One optional logo image at the top (max height 32px, PNG or SVG avoided because
  Outlook); if the image is blocked the wordmark text must still read correctly.

## Technical constraints (non-negotiable)

- Table-based layout, all CSS inline. No `<style>` block except a small
  `prefers-color-scheme` dark-mode block.
- `<!DOCTYPE html>`, `lang="en"`, `<meta charset="utf-8">`,
  `<meta name="viewport" content="width=device-width, initial-scale=1">`,
  `color-scheme` and `supported-color-schemes` meta tags.
- Width 100% outer table, 600px inner table, single column at ≤ 600px.
- Outlook: `mso-line-height-rule:exactly`, conditional comments only if a button
  is present, no flexbox/grid, no `border-radius` relied on for legibility.
- Links: visible underline, accent colour, `target="_blank"`, no bare icons.
- Contrast: WCAG AA (4.5:1) for body text and links on both light and dark backgrounds.
- Dark mode: include a `@media (prefers-color-scheme: dark)` block that flips the
  page background to `#0f172a`, card to `#1e293b`, body text to `#cbd5e1`,
  heading to `#f8fafc`, footer to `#94a3b8`, keeping indigo links ≥ 4.5:1.
  Do not rely on client auto-inversion.
- No tracking pixels, no external stylesheets, no web fonts, no JavaScript,
  no background images.
- Minimal total HTML size (target under 30 KB) so Gmail does not clip the message.

## Deliverables

1. `announcement.html` — complete email with inline CSS and this sample content:

   > Subject: Scheduled maintenance on 20 December
   > Body: TestOps will be unavailable on 20 December from 22:00 to 23:30 (Asia/Manila)
   > while we upgrade the database. Runs started before the window will resume
   > automatically. Track progress at https://status.testops.site.

2. `announcement.txt` — plain-text alternative that mirrors the HTML: subject,
   body, profile preference line with URL, copyright.
3. A rendered preview: desktop 600px and mobile 375px screenshots, plus one
   dark-mode screenshot.
4. A short implementation note listing every placeholder, the exact HTML
   fragment for the body loop, and any Outlook-specific hacks you used.

Do not output Laravel Blade or PHP. Deliver the static HTML, the plain-text
version and the previews; the template will be ported into Blade afterwards.
