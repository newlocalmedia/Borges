---
"borges-bibliography-builder": minor
---

**AI agents and scripts can insert citations.** With the write routes turned on, a new `borges/insert-citation` ability and its REST route (`POST …/bibliographies/{ref}/citations/{citation_id}/cite`) cite a bibliography entry in the post's text, exactly as the editor's Cite button does, so agents no longer hand-write citation markup. The place is named by a few words of the post (`anchor`, with `occurrence` when they repeat), and the citation goes after or before them, or turns them into the link. In Chicago Notes-Bibliography and OSCOLA it adds a real footnote by default, with the full note the first time a work is cited, then the short note, OSCOLA's "(n X)", or "Ibid."; other styles get their in-text short form, such as "(Illich 1973, 12)" or "[3]". Like every write it previews first and saves only with the post's ETag. The Borges agent skill now uses it.
