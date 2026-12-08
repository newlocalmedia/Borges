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
| `borges/validate-citations` | `items` (1–50 CSL-JSON records) | Check records before adding them. |
| `borges/validate-bibliography` | `post_id`, `index` or `bibliography_id` | Report errors and warnings per entry. |
| `borges/find-duplicate-citations` | `post_id`, `index` or `bibliography_id` | Find entries that look like the same work. |
| `borges/preview-bibliography-style` | `post_id`, `index` or `bibliography_id`, `style` | Show the bibliography in another style without saving. |

Read-only abilities run with `GET /wp-json/wp-abilities/v1/abilities/<name>/run`, input as query parameters (`input[post_id]=42`). `index` counts bibliography blocks in the post from 0; `bibliography_id` wins when both are given.

## Write (only when the site enables it)

| Ability | Extra input | Does |
| --- | --- | --- |
| `borges/add-citations` | `items` (1–50 CSL-JSON records) | Adds and formats them; skips and reports duplicates. |
| `borges/update-citation` | `citation_id`, `fields` | Sets CSL-JSON fields (`null` removes one); `id` and `type` cannot change. |
| `borges/delete-citation` | `citation_id` | Removes one entry and returns it. |
| `borges/reorder-citations` | `ids` (every citation ID, in order) | Numeric styles (IEEE, Vancouver) only; other styles sort themselves. |
| `borges/update-bibliography-settings` | `settings` | Heading and output switches; not the style. |
| `borges/reformat-bibliography` | `style` | Switches the style and reformats every entry. |
| `borges/bulk-reformat` | `style`, `posts` (up to 25 IDs) | Restyles every bibliography in those posts. Needs `edit_others_posts`. |
| `borges/bulk-deduplicate` | `posts` | Removes repeats within each bibliography, merging their fields. |

Every per-post write also takes `post_id` and `index` or `bibliography_id`. Run write abilities with `POST /wp-json/wp-abilities/v1/abilities/<name>/run` and a JSON body `{"input": {…}}`.

**Always dry-run first.** Writes default to `dry_run: true` and return the change plus an `etag`. Show the user what will change. To save, send the same input with `dry_run: false` and that `etag`. A stale `etag` is refused: read again, re-run the dry run, and ask again. Bulk writes are rate-limited per user; posts not reached come back in `remaining`, so send those in a later call.

## Adding citations

Borges' write abilities take CSL-JSON, not identifiers. Get the record first, then run it through `borges/validate-citations`, then add it. Borges' own lookup routes return clean CSL-JSON for a signed-in user with `edit_posts`, from the same fixed sources the editor uses:

- `GET /wp-json/bibliography/v1/pmid/<pmid>` and `…/pmcid/<pmcid>` (PubMed, PubMed Central)
- `GET /wp-json/bibliography/v1/arxiv?id=<id>`
- `GET /wp-json/bibliography/v1/isbn/<isbn>` (Open Library, then Google Books)
- `GET /wp-json/bibliography/v1/catalog?id=OCLC:<n>` (also `LCCN:` and `OLID:`)
- `GET /wp-json/bibliography/v1/archive?id=<identifier>` (Internet Archive)
- `GET /wp-json/bibliography/v1/datacite?doi=<doi>` (datasets, software, repository deposits)

For other DOIs, the editor asks Crossref directly: `https://api.crossref.org/works/<doi>/transform/application/vnd.citationstyles.csl+json`. See `references/csl-json.md` for the fields each kind of work needs. Never invent metadata: if a lookup fails, ask the user for the source rather than guessing authors, years, or pages.

In-text citations (the Cite format) and footnote citations live in the post's paragraphs and core footnotes, not in the bibliography block, and these abilities do not edit them. After restyling, tell the user to open the post and choose **Update citations** in the bibliography's settings.

## Choosing a style

The style keys are `chicago-notes-bibliography`, `chicago-author-date`, `apa-7`, `mla-9`, `harvard`, `ieee`, `vancouver`, `oscola`, and `abnt`. If the user hasn't named one, pick by field and genre with `references/styles.md`, say which you chose and why, and preview it before reformatting.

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
