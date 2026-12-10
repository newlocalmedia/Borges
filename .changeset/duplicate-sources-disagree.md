---
"borges-bibliography-builder": patch
---

**Works that only share a title are no longer merged as duplicates.** Two citations with the same title and year counted as one work even when their authors differed, so pasting NINDS's and MedlinePlus's pages on one condition silently dropped the second. Now different DOIs never match, and two citations with one title are kept apart when their URLs differ (a `doi.org` link does not count), their first authors differ, or, when either lacks an author, their publishers differ. Different years also keep two citations apart, even with the same title and first author, so a new edition is no longer taken for a copy of the old one. A field missing on one side still matches, so a sparse record of a work is still caught as a copy of a fuller one. The rule is shared by the editor's paste and field-edit checks, the add and edit REST routes, the `…/duplicates` review route, bulk deduplicate, and `wp borges duplicates`.
