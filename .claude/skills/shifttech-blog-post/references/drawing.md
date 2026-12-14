# The post's drawing

One line drawing represents a post in four places: the cover on the post page, the card on /blog,
the Insights card on the home page, and the right half of the link-preview card shown when the post
is shared. All of them read `config/redesign-art.php`.

## How the drawing is chosen

`resources/views/redesign/partials/post-art.blade.php` and `scripts/og-cards-manifest.php` both use:

```php
$art['sketches'][$art['posts'][$post->slug] ?? $art['topics'][$post->category] ?? 1]
```

So: the post's own drawing if its slug is in `posts`, otherwise its category's, otherwise drawing 1.
The home page's How we work section uses drawings 0 to 3 by position, so never edit or reorder
those; only append.

## Drawing a new one

Append an SVG string to `sketches`, then add `'<slug>' => <its index>` to `posts`. Put a one-line
comment above it saying what it shows.

Style rules (match the existing drawings, or it will look out of place):

- `<svg class="ap__art2" viewBox="0 0 200 100">`, content centred on the horizontal axis `y = 50`.
- No colours, fills or stroke widths in the SVG. CSS supplies them:
  - plain `path`, `rect`, `circle` outlines: a thin grey line;
  - `class="m"`: white-filled shape with an outline (boxes, cards, gates, envelopes);
  - a plain `circle` with no class: small grey dot (people, items, data points);
  - `class="k"`: the single accent (dark on the page, lime in the preview card). Use exactly one
    and make it the point of the picture.
- Draw the post's idea as a tiny diagram, not an illustration: a flow, a comparison, a before/after,
  a funnel. Few elements, generous spacing, readable at 300 px wide.

Example (the traffic-but-no-enquiries post): visitors as a cluster of dots, a line through four
white "gates", one dot dropping out below each gate, and the accent dot reaching an envelope.

```html
<svg class="ap__art2" viewBox="0 0 200 100"><circle cx="12" cy="42" r="2"/>...<path d="M30 50h130"/>...<rect class="m" x="54" y="37" width="6" height="26" rx="3"/>...<rect class="m" x="164" y="38" width="30" height="24" rx="3"/><path d="M164 41l15 11l15-11"/><circle class="k" cx="157" cy="50" r="3.5"/></svg>
```

(See the full string in `config/redesign-art.php`, index 4.)

## The link-preview card

After the post is seeded locally, generate its card (PHP must be on PATH for the manifest):

```powershell
$env:Path = (Split-Path (Get-Command php).Source) + ";" + $env:Path
node scripts/og-cards.mjs blog-<slug>
```

It writes `public/redesign/v2/img/og/cards/blog-<slug>.jpg` (1200x630) with the headline, summary,
reading time and the drawing. The layout uses it automatically as `og:image`. Open the jpg to check
it, and commit it with the post. Re-run it if the title, summary or drawing changes.
