---
name: borges
description: Read, check, and edit Borges bibliographies on a WordPress site through its Abilities, REST routes, or WP-CLI. Use when a task involves a post's bibliography, citations, citation style, or reference export on a site running the Borges Bibliography Builder plugin.
---

# Borges bibliographies

Borges stores each bibliography as a block in the post. Every citation is a CSL-JSON record, and the plugin formats it with citeproc-php in one of nine styles. Work with the records, never with the formatted HTML: Borges rebuilds the HTML on every write.

## Before you start

1. Confirm the site runs Borges and WordPress 6.9 or later: `GET /wp-json/wp-abilities/v1/abilities` should list `borges/*` abilities in the `bibliography` category. On older WordPress, use the REST routes or WP-CLI below.
2. Work as a signed-in user (an application password over REST, or `--user` with WP-CLI). Reads need what reading the post needs; checks need `edit_post`; writes need `edit_post` and the write switch below.
3. If no `borges/add-citations` ability is listed, writing is off. The site owner turns it on with the `bibliography_builder_enable_write_routes` filter. Do not try to edit post content by hand instead: saved block markup must match what Borges' `save()` produces, or the block breaks in the editor.

## Read and check (always available)

| Ability | Input | Use it to |
| --- | --- | --- |
| `borges/get-bibliographies` | `post_id` | List every bibliography in a post, with each citation's CSL-JSON, ID, and display text. Start here. |
| `borges/export-bibliography` | `post_id`, `index` or `bibliography_id`, `format` (`csl-json` or `text`) | Hand references to a reference manager or another tool. |
| `borges/validate-citations` | `items` (1–200 CSL-JSON records) | Check that records are well-formed and see them sanitized before adding them. It does not flag missing fields; `validate-bibliography` does, once they are added. |
| `borges/validate-bibliography` | `post_id`, `index` or `bibliography_id` | Report errors and warnings per entry. |
| `borges/find-duplicate-citations` | `post_id`, `index` or `bibliography_id` | Find entries that look like the same work. |
| `borges/preview-bibliography-style` | `post_id`, `index` or `bibliography_id`, `style` | Show the bibliography in another style without saving. |

Read-only abilities run with `GET /wp-json/wp-abilities/v1/abilities/<name>/run`, input as query parameters (`input[post_id]=42`). Nested input uses brackets too: `validate-citations` takes `input[items][0][type]=book&input[items][0][title]=…&input[items][0][author][0][family]=Illich`. A POST to a read-only ability is refused with `405`. `index` counts bibliography blocks in the post from 0; `bibliography_id` wins when both are given.

## Write (only when the site enables it)

| Ability | Extra input | Does |
| --- | --- | --- |
| `borges/add-citations` | `items` (1–50 CSL-JSON records) | Adds and formats them; skips and reports duplicates. |
| `borges/update-citation` | `citation_id`, `fields` | Sets CSL-JSON fields (`null` removes one); `id` and `type` cannot change. |
| `borges/delete-citation` | `citation_id` | Removes one entry and returns it. |
| `borges/reorder-citations` | `ids` (every citation ID, in order) | Numeric styles (IEEE, Vancouver, AMA 11, Nature) only; other styles sort themselves. |
| `borges/update-bibliography-settings` | `settings` | Heading and output switches; not the style. |
| `borges/reformat-bibliography` | `style` | Switches the style and reformats every entry. |
| `borges/insert-citation` | `citation_id`, `anchor`, optional `occurrence`, `position`, `placement`, `locator` | Cites one entry in the post's text, or in a new footnote for the notes styles. See below. |
| `borges/bulk-reformat` | `style`, `posts` (up to 25 `{"id": 42}` objects) | Restyles every bibliography in those posts. Needs `edit_others_posts`. |
| `borges/bulk-deduplicate` | `posts` (as above) | Removes repeats within each bibliography, merging their fields. |

Every per-post write also takes `post_id` and `index` or `bibliography_id`. Run write abilities with `POST /wp-json/wp-abilities/v1/abilities/<name>/run` and a JSON body `{"input": {…}}`, except `borges/bulk-deduplicate`: WordPress runs a destructive, idempotent ability only by `DELETE`, with its input in the query string like a read (`input[posts][0][id]=42`).

Borges gives every added citation its own ID. The `id` you send stays inside its CSL-JSON (`csl.id`), but the citation's ID, the one `citation_id`, `ids`, and in-text links use, comes back in the response's `changes.added`.

**Always dry-run first.** Writes default to `dry_run: true` and return the change plus an `etag`. Show the user what will change. To save, send the same input with `dry_run: false` and that `etag`. Bulk writes return one `etag` per post in `results`; to save, put each in its post's object (`{"id": 42, "etag": "…"}`). A stale `etag` is refused: read again, re-run the dry run, and ask again. Bulk writes are rate-limited per user; posts not reached come back in `remaining`, so send those in a later call.

## Adding citations

Borges' write abilities take CSL-JSON, not identifiers. Get the record first, then run it through `borges/validate-citations`, then add it. Borges' own lookup routes return clean CSL-JSON for a signed-in user with `edit_posts`, from the same fixed sources the editor uses:

- `GET /wp-json/bibliography/v1/pmid/<pmid>` and `…/pmcid/<pmcid>` (PubMed, PubMed Central)
- `GET /wp-json/bibliography/v1/arxiv?id=<id>`
- `GET /wp-json/bibliography/v1/isbn/<isbn>` (Open Library, then Google Books)
- `GET /wp-json/bibliography/v1/catalog?id=OCLC:<n>` (also `LCCN:` and `OLID:`)
- `GET /wp-json/bibliography/v1/archive?id=<identifier>` (Internet Archive)
- `GET /wp-json/bibliography/v1/datacite?doi=<doi>` (datasets, software, repository deposits)

For other DOIs, the editor asks Crossref directly: `https://api.crossref.org/works/<doi>/transform/application/vnd.citationstyles.csl+json`. See `references/csl-json.md` for the fields each kind of work needs. Never invent metadata: if a lookup fails, ask the user for the source rather than guessing authors, years, or pages.

## In-text and footnote citations

Citations in the post's paragraphs link to bibliography entries. Insert them with `borges/insert-citation` (Borges 1.27.0 and later, when writing is on), which writes exactly what the editor's Cite button writes:

```json
{ "input": { "post_id": 42, "bibliography_id": "…", "citation_id": "…", "anchor": "tools for conviviality", "locator": "12" } }
```

- `citation_id` is the entry's ID from `borges/get-bibliographies`. Add the entry to the bibliography first.
- `anchor` is a run of the post's text exactly as a reader sees it, without markup. The citation goes after it (`position: "after"`, the default), `before` it, or, with `wrap`, the anchor's own words become the link. The anchor must occur once in the post's paragraphs, headings, and list items; if it occurs more than once, the ability refuses with the count, so send a longer anchor or `occurrence` (1 is the first). To cite before a sentence's period, end the anchor before the period.
- `locator` is an optional page, chapter, or section (`12`, `chap. 3`). Borges prints pages in the style's form.
- `placement` is `text` or `footnote`. For Chicago notes-bibliography and OSCOLA it defaults to `footnote`: Borges adds a core footnote marker, a Footnotes block if the post has none, and a note with the full note the first time a work is cited, then the short note, OSCOLA's "(n X)", or "Ibid." when the block uses it. Other styles always cite in the text, in the style's short form: `(Illich 1973, 12)`, `[3]` in the numeric styles.
- Dry-run first, as with every write: show the user `changes.inserted.after` (the paragraph with the citation) and, for a footnote, `changes.note.content`, then save with `dry_run: false` and the `etag`. Insert one citation per call and read the new `etag` from each response.

Never create or renumber footnotes by hand. If writing is off, or the site runs an older Borges, and you must edit post content yourself, write each in-text citation exactly as Borges' Cite format saves it, so that Borges can find and update it later:

```html
<a class="bibliography-builder-citation h-cite" href="#ref-{id}" data-bibliography-ref="{id}" data-locator="12">(Illich 1973, 12)</a>
```

- `data-locator` holds the locator as typed; leave the attribute out when there is none.
- The link text is the style's short form, for example `(Illich 1973, 12)` in Chicago author-date, `(LeCun and Bengio 2015, p. 437)` in APA, `(Illich 12)` in MLA, `[3]` or `[1, p. 5]` in the numeric styles (IEEE, Vancouver, AMA 11, Nature) (the entry's position in the bibliography), `Illich, <em>Tools for Conviviality</em>, 12` (a book title in `<em>`, an article title in quotation marks) in Chicago notes-bibliography, and `Hart 135` in OSCOLA. If you can't produce the exact form, write the numeric form (`[3]`) and tell the user to run **Update citations**, which turns it into the right form. Links with any other text count as the writer's own wording and are left alone.
- For footnote citations without the ability, place the in-text form and ask the user to convert it with Cite's "In a footnote" in the editor.
- Change only text you were asked to change. Never edit inside an existing citation link except its text and `data-locator`.

After a restyle, reorder, or deletion, citations in footnotes are updated in the same save. Citations in the text are not: tell the user to open the post and choose **Update citations** in the bibliography's settings, which brings every in-text citation into line with the new style and numbering.

## Choosing a style

The style keys are `chicago-notes-bibliography`, `chicago-author-date`, `apa-7`, `mla-9`, `harvard`, `ieee`, `vancouver`, `ama-11`, `nature`, `oscola`, and `abnt`. If the user hasn't named one, pick by field and genre with `references/styles.md`, say which you chose and why, and preview it before reformatting.

## REST routes

Every ability has a REST route under `/wp-json/bibliography/v1`, with the same permissions and the same results. Use them on WordPress before 6.9 or when a tool speaks plain REST.

- Read: `GET /posts/<post_id>/bibliographies` (all blocks), `GET /posts/<post_id>/bibliographies/<ref>?format=json|text|csl-json` (`<ref>` is the index or the `bibliographyId`), and `…/<ref>/validate`, `…/<ref>/duplicates`, `…/<ref>/preview?style=<key>`.
- Write (only when enabled): `POST …/<ref>/citations` adds, `PATCH …/<ref>/citations/<id>` updates, `DELETE …/<ref>/citations/<id>` deletes, `POST …/<ref>/citations/<id>/cite` inserts a citation of that entry in the post's text, `PUT …/<ref>/citations/order` reorders, `PATCH …/<ref>` changes settings, and `POST …/<ref>/reformat` restyles. `POST /bulk/reformat` and `POST /bulk/deduplicate` work across posts.
- Writes are dry runs unless the query has `dry_run=false`, and saving needs the post's ETag in an `If-Match` header, taken from the dry run's response. A `412` means the post changed: read it again.

Full reference: `docs/rest-write-routes.md` in the Borges repository.

## WP-CLI

With a shell on the server:

- `wp borges list <post-id>`, `wp borges export <post-id> [--format=text]`, `wp borges validate <post-id>`, and `wp borges duplicates [<post-id>...]` only read.
- `wp borges reformat <post-id>... --style=<key>` and `wp borges deduplicate <post-id>...` preview until you add `--commit`. They need `--user=<login>` and the write switch, and take `--batch-size` and `--sleep` for large runs. Run without `--commit` first and show the user the summary.

Full reference: `docs/wp-cli.md`.
