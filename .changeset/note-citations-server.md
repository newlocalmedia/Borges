---
"borges-bibliography-builder": minor
---

**Footnote citations stay current everywhere, and Chicago can use Ibid.** Reformatting a bibliography through the REST write routes, the bulk routes, their abilities, or `wp borges reformat` and `wp borges deduplicate` now also rewrites the citations in the post's footnotes that Borges wrote, in the same save, so a style switch outside the editor keeps full notes, short notes, and OSCOLA's "(n X)" right. `wp borges validate` and the validation report flag note citations that are out of date, and the read model counts them (`noteCitationCount`). A new block setting, **Use "Ibid." for repeated notes** (`noteIbid`, Chicago Notes-Bibliography only, off by default), writes "Ibid., 40" for a note citing the same work as the note before it. The write routes' ETag now covers the `footnotes` meta when a post has notes; the `bibliography_builder_update_note_citations` filter turns the note update off.
