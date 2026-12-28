# Research: keywords and what already ranks

Composio is the user's chosen source for live web and SEO data. Both tools below run on Composio's
instant account (no connection needed) and are billed to the user's Composio wallet. Always report
the cost from the result's `instant_charge`.

## Load the tools

`ToolSearch` with `select:mcp__claude_ai_Email_Campaigns__COMPOSIO_SEARCH_TOOLS,mcp__claude_ai_Email_Campaigns__COMPOSIO_MULTI_EXECUTE_TOOL`.

Then one `COMPOSIO_SEARCH_TOOLS` call with `session: {generate_id: true}`, for example the queries
"keyword search volume data for SEO keywords" and "google search results with people also ask and
related searches". Use the returned session id in the execute call. If a tool now says it needs a
connection, search again with `search_strategy: "tool_search"` for one that runs on the instant
account rather than asking the user to connect.

## The two calls (one `COMPOSIO_MULTI_EXECUTE_TOOL`, run in parallel)

### Keyword metrics: `GETANYAPI_SEO_KEYWORD_OVERVIEW`

```json
{
  "keywords": ["12 to 20 phrasings: the problem as owners say it, 'why is my...', 'how to get more...', the service terms"],
  "location": 2710,
  "language": "en",
  "max_cost_usd": "0.05",
  "idempotency_key": "st-blog-kw-<YYYY-MM-DD>-<topic>",
  "return_fields": "keyword,search_volume,keyword_difficulty,cpc,competition,search_intent"
}
```

- `2710` is South Africa (the default, 2840, is the United States).
- Cost was well under a cent for 18 keywords. Keep `max_cost_usd` as a cap.
- Expect missing `search_volume` for niche South African phrases. Report that as "small", and use
  `cpc`/`competition` on the commercial terms as a sign of value.

### What ranks: `SERPER_BATCH_SEARCH_WEB`

```json
{
  "queries": [
    {"query": "the main phrasing", "country_code": "za"},
    {"query": "the 'why is my...' phrasing", "country_code": "za"},
    {"query": "the 'how to...' phrasing", "country_code": "za"}
  ]
}
```

- 1 to 10 queries, about $0.001 each.
- `people_also_ask` and `related_searches` often come back null for these queries; the organic
  titles and snippets are the useful part.

## Reading the results

Write down, before drafting:

1. **Primary phrasing** (title, slug, opening H2) and **secondary phrasings** (FAQs, headings).
2. **Table stakes:** points nearly every top result covers. Cover them, briefly.
3. **The gap:** what none of them cover, or cover without real examples. Lead with it.
4. **Who ranks:** if the top 10 are South African agencies posting the same listicle, a generic
   post will not stand out; the case studies and the distinct angle carry it.

## Optional: what AI tools cite

To see which sources ChatGPT or Perplexity quote for the question, Composio offers
`GETANYAPI_CHATGPT_SEARCH` and `GETANYAPI_PERPLEXITY_SEARCH`. Check the price with
`GETANYAPI_GET_API_CONTRACT` first and ask the user before running it.

## Reading a source article

Use the `web-fetch` agent with a prompt asking for a paraphrased summary: title, thesis, section
headings translated, key points, how it ends, date, author, length. Ask it not to return long
verbatim passages. Use the summary to understand the topic; never to structure or word the post.
