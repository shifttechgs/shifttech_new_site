User-agent: *
Allow: /
Disallow: /useluminii/
Disallow: /client-hub/
Disallow: /discovery
Disallow: /webhooks/

# AI search and answer engines are welcome: being named in AI answers is a service we sell,
# so our own site stays open to them (they still respect the private paths above)
User-agent: GPTBot
User-agent: OAI-SearchBot
User-agent: ChatGPT-User
User-agent: PerplexityBot
User-agent: Perplexity-User
User-agent: ClaudeBot
User-agent: Claude-SearchBot
User-agent: Claude-User
User-agent: Google-Extended
User-agent: Applebot-Extended
User-agent: Bingbot
User-agent: Googlebot
Allow: /
Disallow: /useluminii/
Disallow: /client-hub/
Disallow: /discovery
Disallow: /webhooks/

Sitemap: {{ url('/sitemap.xml') }}
