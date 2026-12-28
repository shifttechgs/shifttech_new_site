# The PostSeeder entry

Append to the array returned by `posts()` in `database/seeders/PostSeeder.php`, after the last post.
`run()` uses `firstOrCreate` on the slug, so seeding is safe to repeat and never overwrites a post
edited in the admin. `posts:refresh-content` can push later edits from the seeder onto a live post.

## Skeleton

```php
[
    'title'            => 'Website Traffic but No Enquiries? The Four Places Customers Leave',
    'meta_title'       => 'Website Traffic but No Enquiries? Where It Leaks | ShiftTech',
    'slug'             => 'website-traffic-but-no-enquiries',
    'category'         => 'Design',
    'author_name'      => 'Prosper Tinarwo',
    'excerpt'          => 'Two or three sentences: the problem, the promise, what makes this post different.',
    'meta_description' => '140 to 160 characters with the main phrasing in it.',
    'published_at'     => '2026-12-14 09:00:00',
    'is_published'     => true,
    'faqs'             => [
        [
            'question' => 'The main question, as people search it?',
            'answer'   => 'A self-contained answer of 2 to 4 sentences.',
        ],
        // 4 to 6 in total, one per alternative phrasing
    ],
    'body'             => <<<'HTML'
<h2>The question people search?</h2>
<p>The direct answer in 2 to 4 sentences.</p>

<p>Set-up paragraph.</p>

<h2>Section</h2>
<p>...</p>

<blockquote>One line worth quoting.</blockquote>

<div class="section-cta">
<h2>A question that leads to the next step?</h2>
<p>One sentence.</p>
<a class="btn btn-lime" href="/potential-check">Start the free check <span aria-hidden="true">&rarr;</span></a>
</div>
HTML,
],
```

## Field rules

| Field | Rule |
|---|---|
| `title` | Contains the primary phrasing. Shown as the H1 and on cards. |
| `meta_title` | Up to 60 characters, ends `\| ShiftTech`. Becomes `<title>`. |
| `slug` | The primary phrasing, lowercase-hyphenated. Free to change until the post is live; after that, changing it breaks links. |
| `category` | One of `Post::CATEGORIES`: Engineering, Design, AI, Process, Company. Sets the default drawing. |
| `excerpt` | Shown under the title and on /blog. |
| `meta_description` | 140 to 160 characters. Search snippet. |
| `published_at` | Posts with a future date stay hidden until then (the `published` scope). |
| `faqs` | Rendered as an accordion and as FAQPage schema. |
| `body` | HTML in a nowdoc, so no escaping. Use `&rarr;` and `&amp;` entities where needed. Never an em dash (`—` or `&mdash;`), anywhere in a post. |
| `cover_image` | Optional and rarely needed: the drawing and card (see drawing.md) replace it. |

## Body HTML the stylesheet handles

`h2`, `h3`, `p`, `ul`/`ol`/`li`, `b`, `a`, `blockquote` (a quote with `<br>Name, Role` for
attribution), and `div.section-cta` with `a.btn.btn-lime`. Links inside the body are relative.

Reading time is computed from the body at 200 words a minute; 6 to 8 minutes is typical.
