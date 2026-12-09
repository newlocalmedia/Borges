---
"borges-bibliography-builder": patch
---

**OSCOLA journal names are roman.** OSCOLA 5 sets journal names and their abbreviations in roman type, but Borges italicized them in OSCOLA bibliographies and in the full footnotes **Cite** writes ("71 *Harvard Law Review* 630", "*LQR*"). They are now roman; book titles, newspapers, and magazines stay italic, as OSCOLA wants. A journal name that also appears in an article's title is no longer italicized there either. Existing OSCOLA blocks update when the post is next edited and saved (a block deprecation keeps them valid), and **Update citations** refreshes existing footnotes. Styles list such types in `romanContainerTitles` in `includes/styles.json` (#339).
