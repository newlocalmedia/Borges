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

No ability or route writes in-text citations yet: they live in the post's own paragraphs, not in the bibliography block. When you edit a post's content yourself (through `/wp/v2/posts`, or any tool that edits post content), write each in-text citation exactly as Borges' Cite format saves it, so that Borges can find and update it later:

```html
<a class="bibliography-builder-citation h-cite" href="#ref-{id}" data-bibliography-ref="{id}" data-locator="12">(Illich 1973, 12)</a>
```

- `{id}` is the citation's ID from `borges/get-bibliographies`. Add the entry to the bibliography first; a link to an ID that isn't there is broken.
- `data-locator` holds the locator exactly as it prints, such as `12` (MLA, Chicago, OSCOLA) or `p. 12` (APA, IEEE); leave the attribute out when there is none. Borges keeps it as written in every style, so after a switch between styles that do and don't use "p.", edit `data-locator` and the link text to match (OSCOLA alone drops a leading "p." itself).
- The link text is the style's short form, for example `(Illich 1973, 12)` in Chicago author-date, `(LeCun and Bengio 2015, p. 437)` in APA, `(Illich 12)` in MLA, `[3]` or `[1, p. 5]` in the numeric styles (IEEE, Vancouver, AMA 11, Nature) (the entry's position in the bibliography), `Illich, <em>Tools for Conviviality</em>, 12` (a book title in `<em>`, an article title in quotation marks) in Chicago notes-bibliography, and `Hart 135` in OSCOLA.
- **Update citations** rewrites only links whose text matches one of these short forms; anything else counts as the writer's own wording and is left alone. If you can't produce the exact form, write the numeric form (`[3]`, the entry's position) and tell the user to run Update citations, which turns it into the right form for the style.
- Change only text you were asked to change. Never edit inside an existing citation link except its text and `data-locator`.

Footnote citations (Chicago notes-bibliography and OSCOLA) are core WordPress footnotes, stored in the post's `footnotes` meta with numbered markers in the text. Do not create or renumber footnotes by hand. Place the in-text form instead and ask the user to convert it with Cite's "In a footnote" in the editor, or tell them where a note belongs.

After any restyle, reorder, or deletion, tell the user to open the post and choose **Update citations** in the bibliography's settings: it brings every in-text and footnote citation into line with the new style and numbering.

## Choosing a style

The style keys are `chicago-notes-bibliography`, `chicago-author-date`, `apa-7`, `mla-9`, `harvard`, `ieee`, `vancouver`, `ama-11`, `nature`, `oscola`, and `abnt`. If the user hasn't named one, pick by field and genre with `references/styles.md`, say which you chose and why, and preview it before reformatting.

## REST routes

Every ability has a REST route under `/wp-json/bibliography/v1`, with the same permissions and the same results. Use them on WordPress before 6.9 or when a tool speaks plain REST.

- Read: `GET /posts/<post_id>/bibliographies` (all blocks), `GET /posts/<post_id>/bibliographies/<ref>?format=json|text|csl-json` (`<ref>` is the index or the `bibliographyId`), and `…/<ref>/validate`, `…/<ref>/duplicates`, `…/<ref>/preview?style=<key>`.
- Write (only when enabled): `POST …/<ref>/citations` adds, `PATCH …/<ref>/citations/<id>` updates, `DELETE …/<ref>/citations/<id>` deletes, `PUT …/<ref>/citations` reorders, `PATCH …/<ref>` changes settings, and `POST …/<ref>/reformat` restyles. `POST /bulk/reformat` and `POST /bulk/deduplicate` work across posts.
- Writes are dry runs unless the query has `dry_run=false`, and saving needs the post's ETag in an `If-Match` header, taken from the dry run's response. A `412` means the post changed: read it again.

Full reference: `docs/rest-write-routes.md` in the Borges repository.

## WP-CLI

With a shell on the server:

- `wp borges list <post-id>`, `wp borges export <post-id> [--format=text]`, `wp borges validate <post-id>`, and `wp borges duplicates [<post-id>...]` only read.
- `wp borges reformat <post-id>... --style=<key>` and `wp borges deduplicate <post-id>...` preview until you add `--commit`. They need `--user=<login>` and the write switch, and take `--batch-size` and `--sleep` for large runs. Run without `--commit` first and show the user the summary.

Full reference: `docs/wp-cli.md`.
