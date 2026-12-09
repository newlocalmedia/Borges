---
"borges-bibliography-builder": patch
---

**Page locators print in each style's form.** A Cite page number used to print exactly as typed in every style, so "p. 12" typed under APA 7 read "(Illich p. 12)" after a switch to MLA 9. Pages now print with "p."/"pp." in APA 7, Harvard, ABNT, IEEE, and Vancouver, and bare in Chicago, MLA 9, and OSCOLA, whether or not "p." was typed; chapters, sections, and other locators still print as typed. `data-locator` keeps what the writer typed, and **Update citations** corrects citations saved before this change, with no migration. Chicago full notes get bare page numbers too. Styles flag the label with `pageLabel` in `includes/styles.json` (#349).
