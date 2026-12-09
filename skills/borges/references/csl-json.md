# CSL-JSON for Borges citations

Borges stores each citation as a CSL-JSON object (the format Zotero exports as "CSL JSON"). `borges/validate-citations` reports exactly what it rejects; these are the fields that matter most.

## Always

- `type`: a CSL type such as `article-journal`, `book`, `chapter`, `paper-conference`, `report`, `thesis`, `webpage`, `post-weblog`, `dataset`, `software`, `legal_case`, `legislation`. Use `webpage` only for pages that are not articles, books, or posts.
- `title`: as the work prints it. Borges converts to sentence case itself for APA, Harvard, IEEE, and Vancouver, so store title case.
- `author` (or `editor` when there is no author): a list of `{"family": "Hart", "given": "H. L. A."}`. An organization is `{"literal": "World Health Organization"}`. Keep particles in their own fields when you have them (`"non-dropping-particle": "van"`).
- `issued`: `{"date-parts": [[1961]]}`, or `[[2023, 11]]` or `[[2023, 11, 7]]` when known. Never guess a month or day.

## By type

| Type | Add |
| --- | --- |
| `article-journal` | `container-title` (journal), `volume`, `issue`, `page`, `DOI`; `container-title-short` if known (IEEE and Vancouver use it) |
| `book` | `publisher`, `publisher-place`, `edition` (if not first), `ISBN` |
| `chapter` | `container-title` (the book), `editor`, `page`, `publisher` |
| `paper-conference` | `container-title` (proceedings) or `event-title`, `page`, `DOI` |
| `thesis` | `genre` ("PhD thesis"), `publisher` (the university) |
| `webpage`, `post-weblog` | `URL`, `container-title` (site name), `accessed` when the page may change |
| `dataset`, `software` | `publisher` (repository), `version`, `DOI` or `URL` |

## Borges-specific

- `id` is assigned by Borges; leave it out when adding, and never change it.
- `annote` holds the user's annotation for annotated bibliographies.
- `custom: {"borges-keep-title-case": true}` keeps a title's capitals as entered in sentence-case styles (names such as a person or a ship that Borges would otherwise lowercase).
- Protect a single word's capitals with `<span class="nocase">DNA</span>` inside the title.
