# local_ragassistant — RAG plugin for Moodle 4.5 and LM Studio (OpenAI API)

Document and site page search with answer generation by a local model via LM Studio.  
Vectors are stored directly in MySQL (JSON field `embedding`), search uses cosine similarity in PHP plus a hybrid with MySQL FULLTEXT.

## Components

- `db/install.php` — creates tables `{local_rag_chunks}` (chunks + embeddings + FULLTEXT) and `{local_rag_pages}` (hashes for incremental indexing).
- `classes/embedder.php` — handles requests to LM Studio endpoints `/v1/embeddings` and `/v1/chat/completions`.
- `classes/chunker.php` — splits content into chunks with overlap.
- `classes/crawler.php` — crawls `sitemap.xml` (including sitemap indexes), extracts page text.
- `classes/indexer.php` — indexes site and Moodle content (course descriptions, mod_page, mod_label) incrementally using md5 hashes.
- `classes/retriever.php` — hybrid search: vector + FULLTEXT (RRF fusion) + optional FAQ layer based on your custom table.
- `classes/external/rag_query.php` — provides the `local_ragassistant_query` web service for AJAX/REST calls.
- `settings.php` — configuration: LM Studio URL, models, top‑k, threshold, chunk size, sitemap, FAQ table.
- `cli/index.php` — command‑line indexer.

## Installation

1. Copy the `ragassistant` folder to `{moodle}/local/ragassistant`.
2. Log in to Moodle as an admin — the plugin will install automatically (Site → Site administration → Notifications).
3. In LM Studio, load an embedding model (e.g., `qwen3-embedding-0.6b`) and a chat model; start the server (port 1234).  
   3a. If LM Studio has API key authentication enabled (Authentication in server settings), enter it in the plugin settings under “API key (Bearer token)” — the plugin will add it to all requests in the `Authorization: Bearer <key>` header.
4. Configure the plugin: Site → Plugins → Locally installed plugins → RAG Assistant:
   - LM Studio API URL: `http://127.0.0.1:1234/v1`
   - Embedding model: `qwen3-embedding-0.6b` (changing the model requires a full reindex with `--full`)
   - Chat model: ID of your model in LM Studio
   - Sitemap URL: `https://your-site.ru/sitemap.xml`
5. Initial indexing:

   ```bash
   php local/ragassistant/cli/index.php --all
   ```

6. Schedule incremental updates via cron (every 15 minutes; fast incremental runs):

   ```bash
   */15 * * * * php /path/to/moodle/local/ragassistant/cli/index.php --site
   ```

7. Create a web service token: Site → Server → Web services → Manage tokens.  
   The user must have the `local/ragassistant:use` capability (by default, all users and guests are allowed).

## Calling from JavaScript (on any Moodle page)

```js
fetch(M.cfg.wwwroot + '/webservice/rest/server.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
  body: new URLSearchParams({
    wstoken: 'YOUR_TOKEN',
    wsfunction: 'local_ragassistant_query',
    moodlewsrestformat: 'json',
    question: 'How do I sign up for an appointment?'
  })
}).then(r => r.json()).then(d => {
  if (d.exception) { console.error(d.message); return; }
  console.log(d.answer);     // answer text
  console.log(d.sources);    // [{title, url}, ...]
});
```

## Calling from your PHP backend

```
POST http://moodle.example.ru/webservice/rest/server.php
  wstoken=...&wsfunction=local_ragassistant_query&moodlewsrestformat=json&question=...
```

## FAQ Table

If you already have a table with question‑answer pairs (e.g., for a bot with 200 questions), specify it in the settings (without the Moodle prefix). Exact question matches will be returned as predefined answers without generation — saving GPU resources and providing instant responses for common questions.

## Limitations

- Up to ~20–30 thousand chunks, vector scanning in PHP takes tens of milliseconds. For larger volumes, switch to Qdrant/pgvector or MySQL 9 VECTOR.
- Changing the embedding model alters vector dimensionality: always run `--full` after switching models.
- MySQL FULLTEXT by default does not index words shorter than 3 characters and uses stop words; the vector search compensates for this limitation.
