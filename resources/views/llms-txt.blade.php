{{-- Plain text for AI assistants (served as text/plain): {!! !!} throughout, so quotes and
     apostrophes stay as characters instead of HTML entities. --}}
# ShiftTech

> Founder-led studio in Cape Town, South Africa (also working in Harare, Zimbabwe). ShiftTech finds where a business loses customers, gets it found on Google and named in AI answers, builds the website that turns a visit into an enquiry, and the custom software that runs the work behind it. No account managers: you work directly with the founder, Prosper Tinarwo, who scopes and builds every project.

## Quick facts

- Location: Milnerton, Cape Town, Western Cape, South Africa. Serves South Africa and Zimbabwe, remote or on site.
- Founder: Prosper Tinarwo.
- Services: strategy workshops, AI visibility and SEO, websites and web apps, custom software (B2B systems, CRMs, workflow automation).
- Pricing: websites from R 12 000, with a CRM (useLuminii) included. Custom software and AI visibility are quoted at a fixed price after a free discovery call.
- Contact: sales@shifttechgs.com, +27 81 430 3023 (also WhatsApp). Free 30-minute discovery call; replies within one working day.

## Services

- [All services]({!! url('/services') !!}): Four services, in the order a client usually needs them: a strategy workshop first, then being found before the click (AI visibility), then websites and custom software after it.
@foreach (collect(config('service-pages'))->sortBy('n') as $slug => $s)
- [{!! $s['name'] !!}]({!! url('/services/' . $slug) !!}): {!! $s['description'] !!}
@endforeach

## Free tools

- [Free AI visibility check]({!! url('/ai-visibility-check') !!}): Enter a website address and see the homepage the way ChatGPT, Gemini and Perplexity read it. It runs 20 checks (can AI crawlers get in, does the page say what you do and where, reviews, questions answered, business details marked up), scores them out of 100, and writes out the fixes with ready-to-paste code. Free, no sign-up or email address needed.
- [Free potential check]({!! url('/potential-check') !!}): Seven short questions, about two minutes. Shows whether a business's biggest lever is being found, turning visitors into enquiries, or the work after the sale, with a first step. Free, with an optional free review of the site.

## Company

- [Our work]({!! url('/work') !!}): Case studies from live projects: {!! collect($caseStudies)->pluck('title')->implode(', ') !!}.
- [About ShiftTech]({!! url('/agency') !!}): Why the studio exists and why it has stayed founder-led. One person scopes, builds and stays on every project.
- [Contact]({!! url('/contact') !!}): Book a free discovery call.

## Case studies

@foreach ($caseStudies as $project)
- [{!! $project['title'] !!}]({!! url('/work/' . $project['slug']) !!}): {!! html_entity_decode($project['meta_description'] ?? $project['summary'], ENT_QUOTES | ENT_HTML5) !!}@if (! empty($project['technologies'])) Built with {!! implode(', ', $project['technologies']) !!}.@endif

@endforeach

## Insights

@foreach ($posts as $post)
- [{!! $post->title !!}]({!! url('/blog/' . $post->slug) !!}): {!! html_entity_decode((string) $post->excerpt, ENT_QUOTES | ENT_HTML5) !!}
@endforeach
