=== Borges Bibliography Builder – Citations & References ===
Contributors: dpknauss, newlocalmedia
Donate link: https://github.com/sponsors/dknauss
Tags: bibliography, citations, footnotes, academic, zotero
Requires at least: 6.4
Tested up to: 7.2
Stable tag: 1.27.0
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bibliographies and in-text citations in APA, Chicago, MLA, and six more styles. Paste a DOI or citation, and Borges formats and links it.

== Description ==

[Live demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/newlocalmedia/Borges/main/playground/blueprint.json) | [Documentation](https://github.com/newlocalmedia/Borges#readme) | [Inputs & styles](https://github.com/newlocalmedia/Borges/blob/main/docs/supported-input-style-matrix.md) | [Changelog](https://github.com/newlocalmedia/Borges/blob/main/CHANGELOG.md) | [Support](https://wordpress.org/support/plugin/borges-bibliography-builder/) | [Report a bug](https://github.com/newlocalmedia/Borges/issues)

**Structured bibliographies and inline citations in any style.**

Borges turns a DOI, a PubMed ID, an ISBN, an export from Zotero or EndNote, or a citation you copied from somewhere else into a clean, correctly formatted bibliography in the style your field uses. Add in-text citations that link to their entries, switch styles with one click, and everything updates to match.

Borges is for writers, scholars, students, journals, libraries, and anyone publishing with sources on WordPress. There is nothing to configure and no account to create. Your bibliographies are saved as plain HTML in your posts, so they stay readable even if you switch the plugin off.

**[Try it in your browser](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/newlocalmedia/Borges/main/playground/blueprint.json)** before you install. It opens a demo post in a disposable WordPress site.

= What you can do =

**Paste it, done.** Drop in a DOI, a PubMed ID, an arXiv ID, an ISBN, or a citation typed in any style, and Borges looks up the details and fills in the fields. Bring records over from Zotero, Mendeley, EndNote, JabRef, or BibDesk as BibTeX, BibLaTeX, RIS, or CSL-JSON. Paste up to 50 at once.

**Bring your .bib from LaTeX.** Writing your paper in Overleaf or LaTeX? Paste the BibTeX or BibLaTeX entries you cite, up to 50 at a time, and your post gets the same references as your manuscript. Borges keeps the capitals you protected with braces, such as `{DNA}`, and reads the files JabRef, BibDesk, and Better BibTeX write. When you're done, download the bibliography as BibTeX to take it back.

**Use the style your field requires.** Chicago (notes-bibliography and author-date), APA 7, MLA 9, Harvard, Vancouver, AMA, Nature, IEEE, OSCOLA, and ABNT, each following its current manual. Sorting, numbering, and repeated-author rules are handled for you.

**Cite as you write.** Choose Cite in any paragraph to add a short citation, such as "(Illich 1973, 12)" or a Chicago short note, that links to its entry in the bibliography. It works in running text and in margin notes, and readers need no JavaScript to follow it. In Chicago notes-bibliography and OSCOLA, Cite can put the citation in a footnote instead, written out in full the first time and in short after that.

**Change styles without retyping.** Switch from APA to Chicago and the whole bibliography reformats in seconds. Update citations rewrites your in-text citations to match, keeping every page number and leaving any you reworded alone.

**Move over from Academic Blogger's Toolkit.** That plugin is no longer maintained. Open any post you wrote with it, choose Convert to Borges, and its references become a Borges bibliography with linked in-text citations, in the closest matching style. You review the result before saving, and the toolkit's own data is never changed.

**Fix anything by hand.** Edit any field of any entry, or build a citation from scratch with a simple form.

**Write annotated bibliographies.** Add a note of any length under any entry, and turn on Show annotations to publish it. Notes travel with your exports.

**Let readers take your sources with them.** Turn on a Cite / Export button under each entry, and readers can copy that source's citation or download it for Zotero, EndNote, Mendeley, or any reference manager that reads RIS, BibTeX, or CSL-JSON.

= Built right =

**Accessible by default.** Real list markup, full keyboard support (including Alt+Arrow to reorder numbered entries), visible focus, and screen-reader-friendly output. Works with the Block Accessibility Checks plugin.

**Recognized by search engines and research tools.** Each entry carries JSON-LD, COinS, and microformats that Google, Zotero, and citation crawlers read.

**Ready for journals and multisite networks.** Activate Borges on one site or across a whole network. There are no settings for editors to get wrong, and `wp borges` commands let a developer check or restyle every bibliography on a site.

**Ready for AI agents and automation.** On WordPress 6.9 and later, Borges registers WordPress Abilities, so AI assistants and automation tools can read, validate, and export a post's bibliographies. A developer can also turn on abilities that add, edit, and restyle citations in one post or across many, alongside matching REST routes and `wp borges` commands.

**No lock-in, no bloat.** Bibliographies are native blocks saved as plain HTML, with no shortcodes, database tables, or settings, so they read correctly in newsletters and feeds and stay put if you deactivate Borges. Nothing loads on pages without a bibliography, and any bibliography downloads as BibTeX, BibLaTeX, RIS, or CSL-JSON.

**No middleman.** There is no Borges server between you and your sources. What you paste is read in your browser, formatting runs on your own site, and a lookup sends only the identifier to the public registry that holds the record (see External Services).

= Free, and made in the open =

Every feature is free, with no Pro version, upsells, account, or usage limits. Borges is Dan Knauss's project at New Local Media, built in public on [GitHub](https://github.com/newlocalmedia/Borges), and questions in the [support forum](https://wordpress.org/support/plugin/borges-bibliography-builder/) reach the person who wrote the code.

= Why "Borges"? =

Borges is named for Jorge Luis Borges (1899–1986), the Argentine writer and librarian who imagined an infinite library of every possible book. This one is smaller, and it's sorted.

If Borges saves you time and brings a little order to your citations, you can [sponsor its development](https://github.com/sponsors/dknauss).

== Installation ==

1. In your WordPress dashboard, go to Plugins > Add New, search for "Borges Bibliography Builder", and click Install Now. You can also upload the plugin files to `/wp-content/plugins/borges-bibliography-builder/`.
2. Activate the plugin.
3. Add the Bibliography block to any post or page.
4. Paste a DOI or a formatted citation, and Borges does the rest.

== Frequently Asked Questions ==

= Which citation styles does Borges support? =

Eleven: Chicago Notes-Bibliography, Chicago Author-Date, APA 7, MLA 9, Harvard, Vancouver, AMA 11 (the AMA Manual of Style), Nature, IEEE, OSCOLA, and ABNT (NBR 6023:2025). Each follows its manual's current edition, including its sorting, numbering, and repeated-author rules. Every style is a [Citation Style Language](https://citationstyles.org/) file written for Borges.

= What can I paste in? =

Bare DOIs and DOI links, PubMed PMIDs and PubMed Central PMCIDs, arXiv IDs and links, ISBNs, OCLC numbers, LCCNs, Open Library edition IDs, Internet Archive items, BibTeX and BibLaTeX, RIS, CSL-JSON, and formatted citations for books, articles, chapters, webpages, reviews, and theses. You can paste up to 50 entries at once, and each bibliography holds up to 200.

= Can I paste citations from Zotero, EndNote, Mendeley, or Google Scholar? =

Yes. Export BibTeX or RIS from any of them (a single record or a whole `.ris` file) and paste it in. You can also paste a formatted citation copied from Google Scholar, a library catalog, or another document. If it includes a DOI or PubMed ID, Borges looks up the full record; otherwise it reads the citation into fields for you to check.

To take a bibliography back out, download it as BibTeX, BibLaTeX, RIS, or CSL-JSON. Zotero can also pick up entries straight from the published page.

= I used Academic Blogger's Toolkit. Can Borges replace it? =

Yes, and Borges converts your existing posts for you (below). Academic Blogger's Toolkit is no longer maintained, and Borges does the same job in today's block editor: look up sources by DOI, PubMed ID, or ISBN, import RIS and BibTeX, add in-text citations that link to the bibliography, and switch citation styles at any time. Borges adds notes styles (Chicago notes-bibliography and OSCOLA, with real WordPress footnotes), structured data that search engines and Zotero read, and export to BibTeX, RIS, or CSL-JSON.

Here is how. Keep the toolkit's data where it is (you can deactivate the toolkit first) and open a post that used it: Borges offers to convert it. Choose **Convert to Borges**, and the post's cited references become a Borges bibliography in the closest matching style, and each in-text citation becomes a linked Borges citation. Nothing is saved until you review the post and save it, and the toolkit's own data is never changed. The toolkit's footnotes and static bibliographies are left as they are.

= Can Borges write my footnotes? =

Yes, in Chicago notes-bibliography and OSCOLA. Put the cursor where the note belongs, choose Cite, pick the source, add a page if you like, and keep "In a footnote" selected. Borges adds a WordPress footnote holding the citation: in full the first time a note cites a work, such as "HLA Hart, The Concept of Law (Clarendon Press 1961) 135", and in short after that, "Hart (n 1) 140" in OSCOLA or "Hart, The Concept of Law, 140" in Chicago. You can write your own words in the note around it. If you move, add, or delete notes later, choose Update citations in the bibliography's settings to put every full note and note number right again. In Chicago you can also turn on "Use Ibid. for repeated notes" in the bibliography's settings: a note that cites the same book as the note just before then reads "Ibid., 40". It is off by default, because the Chicago Manual of Style now prefers the short note. Footnotes need Borges 1.24.0 or later; Ibid. needs 1.27.0.

= What happens to my bibliographies if I deactivate or delete Borges? =

They stay in your posts. Bibliographies are saved as plain HTML, not in a database table the plugin owns, so they remain readable with Borges switched off. Deleting the plugin removes only its own cached lookup data and leaves your content untouched.

= Can my readers cite or download my sources? =

Yes, if you want them to. Turn on the per-entry Cite / Export panel in the block settings, and readers can copy any citation or download it as RIS, BibTeX, BibLaTeX, or CSL-JSON. It's off by default, uses a tiny script with no dependencies, and stays out of newsletters and feeds.

= Can I edit the bibliography heading and the entries? =

Yes. Set the heading text and level in the block settings, and center it or align it to the start from the block toolbar. Edit any entry field by field, or reorder entries by hand in numbered styles such as IEEE and Vancouver.

= Can my theme change the hanging indent? =

Yes. Entries hang 2em, or 2.75em in numbered styles, and right-to-left sites hang from the right. To change the depth, set the `--bibliography-builder-hang` CSS custom property in your theme's CSS or the Site Editor's Additional CSS, for example `.wp-block-bibliography-builder-bibliography { --bibliography-builder-hang: 0.5in; }`.

= Is Borges accessible? =

Yes. Bibliographies use real list markup and a labeled heading, and every editing action works from the keyboard. Screen readers hear repeated authors' names even where a style prints a dash. With Block Accessibility Checks 4.0 or later active, the block also warns you about a missing heading, citations linked only by a bare URL or DOI, and an empty bibliography.

= Does the ABNT style implement NBR 6023:2025? =

Yes. The ABNT option targets Associação Brasileira de Normas Técnicas bibliography formatting under NBR 6023:2025, uses the `pt-BR` locale, and defaults new ABNT bibliographies to the heading `Referências`. Always verify institutional or journal-specific ABNT variants before submission.

= How does Borges handle OSCOLA's tables of cases and legislation? =

An OSCOLA bibliography that cites cases, legislation, or treaties lists them in a table of cases, a table of legislation, and a table of treaties before the secondary sources, as OSCOLA 5 asks. The tables are not divided by jurisdiction, statutes have no sub-entries for the sections cited, and "R v" cases file under R, which is OSCOLA's rule for works other than criminal-law works.

= Why do some titles keep their capitals in APA, Harvard, IEEE, or Vancouver? =

These styles print titles in sentence case (“The muchness of Madonna”), but Borges leaves alone any word your reference manager marked as protected: BibTeX braces, such as `{Madonna}`, or a CSL-JSON `<span class="nocase">`. Zotero’s built-in BibTeX export braces every capitalized word after the first, so its titles keep title case, as LaTeX would print them. For sentence case from Zotero, export CSL-JSON, which protects only the words Zotero marks, or use Better BibTeX. To keep one entry exactly as entered, tick “Keep title capitalization as entered”.

= ISBN lookups sometimes fail with a Google Books error. What can I do? =

Borges looks ISBNs up in Open Library first and falls back to Google Books, whose free anonymous quota sometimes runs out. Create a Google Books API key and add it to `wp-config.php`:

`define( 'BIBLIOGRAPHY_BUILDER_GOOGLE_BOOKS_API_KEY', 'your-key' );`

Developers can supply it with the `bibliography_builder_google_books_api_key` filter instead.

= Does Borges work with Jetpack Search? =

Yes. Borges keeps a bibliography's structured data and Cite / Export labels out of what Jetpack sends to its search index, so results show your text, not citation data. Your posts and the structured data on your pages are unchanged. Posts indexed before you updated are cleaned the next time you save them; a site administrator can clean them all at once with `wp jetpack sync start --modules=posts`.

= Does Borges work on WordPress Multisite? =

Yes. Activate it on one site or network-activate it for every site. Borges adds no network or site settings, and each site's bibliographies live in its own posts. On the command line, run `wp borges` for one site with WP-CLI's `--url` option. If you run into trouble on a particular network setup, please report it.

= What PHP and WordPress versions are supported? =

PHP 8.1 or later and WordPress 6.4 or later. Borges is tested up to WordPress 7.2.

= Can developers work with bibliographies over the REST API, WP-CLI, or WordPress Abilities? =

Yes. All three share the same permission checks and give the same results:

* **REST API.** Read every bibliography in a post as JSON, plain text, or CSL-JSON, and check it, find duplicates, or preview it in another style, under `/wp-json/bibliography/v1/`.
* **WordPress Abilities** (WordPress 6.9 and later). Six read-only abilities let AI assistants and automation tools list, export, validate, and preview bibliographies.
* **WP-CLI.** `wp borges list`, `export`, `validate`, and `duplicates` read; `wp borges reformat` and `deduplicate` restyle or clean up many posts at once.

Changing bibliographies from outside the editor is off until a developer turns it on with the `bibliography_builder_enable_write_routes` filter. Then REST routes and eight more abilities add, edit, delete, reorder, and restyle citations, in one post or up to 25 posts per request. Every change is a preview unless you ask to save, and a save needs the post's current ETag, so it can't overwrite someone else's edit. See the [REST API section of the README](https://github.com/newlocalmedia/Borges#rest-api) for details.

To teach an AI assistant all of this, install the [Borges agent skill](https://github.com/newlocalmedia/Borges/tree/main/skills/borges) from the repository. It tells the assistant to check before it writes, preview every change, and add citations as verified records rather than invented ones.

= Which translations are available? =

The Languages list on this page shows the published language packs. Borges's interface is translation-ready, and new languages appear as community translations are approved on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/borges-bibliography-builder/). See [Language Support](https://github.com/newlocalmedia/Borges#language-support) in the README for the seed translation files included with the plugin.

== Screenshots ==

1. A finished bibliography on the published page: hanging indents, italic titles, and linked DOIs, styled by your theme.
2. Find the Bibliography block by searching for "Bibliography" in the block inserter.
3. Paste DOIs, PubMed IDs, BibTeX, RIS, or plain citations, and Borges fills in the details. Hover any entry to copy, edit, or delete it.
4. Cite as you write: choose Cite in any paragraph, pick an entry, add a page or chapter, and Borges inserts a short citation that links to its entry.
5. No identifier? Build a citation field by field with Manual Entry.
6. Fix any field of an imported citation in place, without retyping the whole entry.
7. Set the numbering for IEEE and Vancouver by moving entries up and down, with the mouse or Alt+Arrow keys.
8. Pick the citation style, the heading, and what readers and search engines get, all from the block sidebar.
9. Take your bibliography with you: copy it as text, or download CSL-JSON, BibTeX, BibLaTeX, or RIS.
10. Readers can open Cite / Export under any entry to copy the citation or download it for their reference manager.

== Lightweight by design ==

Borges formats your bibliography in the editor and saves it as plain HTML in your post, so published pages do almost no extra work.

* **No added database queries** on published pages, however many citations a page holds.
* **About 4 KB of front-end assets** (a small script and stylesheet), loaded only on pages with a bibliography.
* **Nothing left behind.** No settings, custom tables, post types, or scheduled tasks. Lookups made while editing are cached briefly and cleared on delete.

Details, including installed size, are in the [Footprint & Performance section of the README](https://github.com/newlocalmedia/Borges#footprint--performance).

== Development ==

Developer documentation, source code, the issue tracker, and contribution guidelines are in the [Borges repository on GitHub](https://github.com/newlocalmedia/Borges).

Bug reports, feature requests, and pull requests are welcome. See [`CONTRIBUTING.md`](https://github.com/newlocalmedia/Borges/blob/main/.github/CONTRIBUTING.md) for development setup, coding standards, and the pull request process.

== External Services ==

Borges looks up citation metadata only when you add an identifier in the block editor. Nothing is sent automatically, in the background, or from your site's public pages, and no account is needed. Each lookup sends only the identifier, after Borges checks that it is valid, to a fixed host. Crossref is called from the editor in your browser; every other service is called by your site, through a REST route that only signed-in editors can use.

* **Crossref** (`api.crossref.org`), for DOIs. [Terms of service](https://www.crossref.org/terms/), [privacy policy](https://www.crossref.org/privacy/), [API documentation](https://api.crossref.org/swagger-ui/index.html).
* **DataCite** (`api.datacite.org`), for DOIs Crossref has no record of, such as datasets, software, and Zenodo, figshare, or Dryad deposits. [Terms and conditions](https://datacite.org/terms-and-conditions/), [privacy policy](https://datacite.org/privacy-policy/), [content negotiation documentation](https://support.datacite.org/docs/datacite-content-resolver).
* **NCBI Literature Citation Exporter** (`pmc.ncbi.nlm.nih.gov`), run by the U.S. National Library of Medicine, for PubMed IDs (PMIDs) and PubMed Central IDs (PMCIDs). [NLM web policies](https://www.nlm.nih.gov/web_policies.html), [Citation Exporter documentation](https://pmc.ncbi.nlm.nih.gov/api/ctxp/), [NCBI APIs](https://www.ncbi.nlm.nih.gov/home/develop/api/).
* **arXiv** (`export.arxiv.org`), for arXiv IDs, arxiv.org links, and arXiv DOIs. [API terms of use](https://info.arxiv.org/help/api/tou.html), [privacy policy](https://info.arxiv.org/help/policies/privacy_policy.html), [API documentation](https://info.arxiv.org/help/api/index.html).
* **Open Library** (`openlibrary.org`), run by the Internet Archive, for ISBNs, OCLC numbers, LCCNs, and Open Library edition IDs, and for the author names of an ISBN's book. [Internet Archive terms of use](https://archive.org/about/terms.php), [Books API](https://openlibrary.org/dev/docs/api/books), [Search API](https://openlibrary.org/dev/docs/api/search).
* **Internet Archive** (`archive.org`), for Internet Archive item links, `ia:` identifiers, and ARKs (an ARK is first matched to its item through the Archive's advanced search). When the item lists an Open Library edition, ISBN, or LCCN, Borges then looks that up in Open Library. [Terms of use](https://archive.org/about/terms.php), [developer documentation](https://archive.org/developers/).
* **Google Books** (`www.googleapis.com`), for ISBNs Open Library has no record of or can't answer. Borges sends the ISBN, plus your site's own Google Books API key if you define the `BIBLIOGRAPHY_BUILDER_GOOGLE_BOOKS_API_KEY` constant in `wp-config.php`. The key goes only to Google Books and never to the browser. [Google APIs terms of service](https://developers.google.com/terms), [Google privacy policy](https://policies.google.com/privacy), [Google Books APIs](https://developers.google.com/books).

== Changelog ==

= 1.27.0 =
* **Added:** AMA 11 and Nature citation styles, for medicine and the natural sciences.
* **Added:** an optional "Ibid." for repeated notes in Chicago Notes-Bibliography, off by default.
* **Added:** AI agents and scripts can insert a citation into a post's text, or as a footnote in Chicago and OSCOLA, through the new `borges/insert-citation` ability (write routes only).
* **Improved:** footnote citations stay current when a bibliography is restyled or deduplicated through the REST API, the bulk tools, or WP-CLI, and `wp borges validate` flags notes that are out of date.
* **Improved:** Cite opens on the source you already cited, in view, with its page field.

= 1.26.0 =
* **Added:** a converter for posts written with Academic Blogger's Toolkit, which is no longer maintained. Open such a post and Borges offers to turn its references and in-text citations into a Borges bibliography and linked citations. Review the result, then save or undo.
* **Added:** "Get help" and "Leave a review" links on the Plugins screen, and one dismissible request for a review after you publish a third post with a Borges bibliography. It never asks again.
* **Fixed:** a court case with a neutral citation, such as "2026 ABCA 409", gives its year once in Chicago Notes-Bibliography and OSCOLA, not twice. Saved entries keep their old text until they are formatted again.

= 1.25.0 =
* **Added:** themes can set the depth of the hanging indent with the `--bibliography-builder-hang` CSS custom property.
* **Fixed:** links in an entry stay in place when a theme makes links inline-block.
* **Fixed:** a cited social media post no longer triggers Google Search Console's Discussion forum errors.
* **Fixed:** two citations that only share a title, such as two agencies' pages on one condition, are no longer merged as duplicates.

= 1.24.1 =
* **Fixed:** page numbers in citations print the way each style wants: "p. 12" in APA 7, Harvard, ABNT, IEEE, and Vancouver, and a bare "12" in Chicago, MLA 9, and OSCOLA, whatever was typed. **Update citations** corrects older ones.
* **Fixed:** OSCOLA sets journal names in roman type, as OSCOLA 5 asks, in bibliographies and footnotes. Book titles and newspapers stay italic.
* **Fixed:** a cited dataset with no description no longer triggers Google Search Console's Dataset errors.
* **Fixed:** deleting Borges now clears its cached citation data. The plugin ZIP had been missing its uninstall file.

= 1.24.0 =
* **Added:** footnote citations for Chicago Notes-Bibliography and OSCOLA. **Cite** can add a WordPress footnote at the cursor and fill it in: the full citation the first time a note cites a work, the short form after that (“Hart (n 1) 140” in OSCOLA). **Update citations** keeps every note's form right as notes move.
* **Added:** OSCOLA in-text citations use OSCOLA's own short form (“Hart 135”) instead of Chicago's.
* **Changed:** on sites with Jetpack Search, search results no longer show a bibliography's structured data. The published page is unchanged.
* **Changed:** lookups (arXiv, PubMed, ISBN, library catalogs, Internet Archive, DataCite) now identify Borges to those services instead of sending your site's address, which fixes arXiv lookups that were being refused.
* **Changed:** tested up to WordPress 7.2.

= 1.23.1 =
* **Fixed:** pasting a line with hundreds of initials no longer freezes the editor for several seconds.

= 1.23.0 =
* **Added:** annotations can set titles in italics. In the Annotation field, put a title between asterisks, *Like This*, and it shows in italics under the entry.
* **Added:** ABNT and OSCOLA citations paste as text.
* **Added:** DOIs registered with DataCite, such as datasets and software, now resolve.
* **Changed:** annotations are set off from their citations: a little smaller, in a softer color, and in roman type, lined up under the entry. Themes can restyle them with the `.bibliography-builder-annotation` class.
* **Fixed:** confirmations appear in the editor’s notices at the bottom of the screen, so the citation list no longer jumps.
* **Fixed:** in sentence-case styles, words protected by braces in BibTeX or by Zotero keep their capitals.

= 1.22.0 =
* **Changed:** Borges now requires PHP 8.1 or later. PHP 7.4 and 8.0 no longer get security fixes. Sites on an older PHP version stay on 1.21.0, because WordPress doesn’t offer an update that needs a newer PHP than the server runs.
* **Changed:** a link pasted on its own, such as a PDF or a web page with no DOI, opens Manual Entry as a webpage with the URL filled in, and asks for the title. Borges doesn’t fetch the link.
* **Fixed:** titles in sentence-case styles keep the names of well-known places, such as Babel, London, and Kyoto.
* **Fixed:** software entries print their version and access date in every bundled style, from the editor and the REST write routes alike. Saved entries change when they’re next formatted.
* **Fixed:** a pasted webpage citation keeps a date with no day, such as “November 2023”.
* **Fixed:** no more PHP 8.5 deprecation notices from formatting.
* **Fixed:** book reviews print the work they review (“Review of *Title*, by Author”) in every style, and a newspaper review keeps its full date.
* **Fixed:** a dissertation’s genre keeps its period, so it prints “PhD diss., University of Chicago”.
* **Fixed:** CSL-JSON pasted among other citations imports as CSL-JSON instead of becoming a title.

= 1.21.0 =
* **Fixed:** bibliographies sent by email, such as WordPress.com and Jetpack newsletters, which build emails from the saved post, no longer show bullets and an indent. Saved lists now carry the no-bullet style inline; numbered lists keep their numbers, and nothing changes on the web. Existing posts stay valid and pick up the change when next saved in the editor.
* **Changed:** heading alignment moved from the sidebar to an "Align heading" menu in the block toolbar. The setting and saved markup are unchanged.

= 1.20.0 =
* **Added:** a "Repeated authors" setting. MLA 9 and OSCOLA blocks can write repeated names out instead of using their marks, Chicago blocks can use the 17th edition's 3-em dash ("———."), and ABNT blocks NBR 6023:2002's underscore line ("______."). Screen readers hear the names, and copied text and exports keep them.
* **Added:** Harvard, IEEE, and Vancouver citations can be pasted as text with no DOI or other identifier, and are read into their fields: journal articles, books, chapters, conference papers, preprints, encyclopedia entries, and web pages (and theses in IEEE). Check the fields before publishing, as the note under each such entry asks.
* **Changed:** the bibliography heading is centered again, as APA, MLA, Chicago, Turabian, and ABNT ask, with a new "Heading Alignment" setting to put it at the start of the line. A theme can still set its own alignment.
* **Changed:** clearer wording in the "Citations in this post" panel ("in-text citations", "edited by hand").
* **Fixed:** PubMed and PubMed Central records print cleanly: bare initials get their periods, an issue sent as "Pt 8" prints as "8", and an NLM journal subtitle ("Brain : a journal of neurology") is dropped when the record's short title says so.
* **Fixed:** pasted citations the editor can't read are turned away instead of read wrongly, numbered entries ("[1] …") lose their numbers, and citations read by the parser's less certain patterns ask you to check their fields.
* **Fixed:** `POST /bibliography/v1/format` answers `400` when a request sends no `cslItems` list, instead of an empty bibliography, and accepts `items` as an alias.

= 1.19.1 =
* **Fixed:** OSCOLA tables of legislation and treaties print titles in roman, as OSCOLA 5 asks, not italics.
* **Fixed:** OSCOLA statutory instruments keep their SI number ("Air Navigation Order 2016, SI 2016/765").
* **Fixed:** JSON-LD author names keep their particles ("Ludwig van Beethoven"). Published posts are corrected without being re-saved.
* **Fixed:** after **Update citations**, the "Citation style changed" notice is dismissed.

= 1.19.0 =
* **Added:** in-text and margin citations. A **Cite** control in the toolbar links a short citation in any paragraph, heading, list item, or quote (including a theme's margin-note or gloss style) to an entry in a bibliography on the same post, with an optional page, chapter, or section. The short form follows the bibliography's style: a Chicago short note, "(Author Year, page)", or "[2]". Citations are plain links to their entries, so they work with no script on the page.
* **Added:** **Update citations**. After a style change, a notice and the bibliography's new "Citations in this post" panel rewrite every citation the editor wrote in the new style and numbering, keeping its page, as one step you can undo. Citations you reworded are left alone unless you choose otherwise.
* **Added:** annotated bibliographies. Each entry can carry your own note on the work, stored in CSL `annote`, and a new "Show annotations" setting prints the notes under their entries. They import from BibTeX and BibLaTeX and export to CSL-JSON, BibTeX, BibLaTeX, and RIS.
* **Added:** microformats. Each entry is marked up as an `h-cite`, with authors, date, DOI, URL, container, and publisher, so IndieWeb tools read the bibliography as citations. Nothing visible changes.
* **Added:** journal abbreviations in the RIS export (`J2`), and sentence case in Harvard.
* **Changed:** with Yoast SEO, the page's schema.org `citation` now carries each cited work's full record, so Yoast's schema aggregator and NLWeb receive authors, identifiers, journals, and pages, not just titles. The `bibliography_builder_yoast_citation_records` filter restores the short references.
* **Changed:** the bibliography heading is start-aligned by default.
* **Fixed:** cited works were missing from Yoast SEO graphs built outside the page request, such as NLWeb's answers over MCP.

= 1.18.0 =
* **Added:** sentence case in APA 7, Vancouver, and IEEE. Titles imported in title case print in sentence case, as the manuals ask; the stored title never changes, so switching styles brings the capitals back. Languages, nationalities, countries, provinces, states, months, and days keep their capitals, and the `bibliography_builder_sentence_case_proper_nouns` filter adds your own. Other names can come out lowercase ("Darwin and wallace"), so each entry has a "Keep title capitalization as entered" checkbox. Existing blocks change only when their entries are next formatted.
* **Added:** journal abbreviations in IEEE and Vancouver, from the record's abbreviated title when it has one, with a new "Journal abbreviation" field in the entry editor.
* **Added:** OSCOLA repeated authors. One author's works come oldest first, and after the first the name becomes a double em dash, as OSCOLA 5 asks.
* **Changed:** new bibliographies start with an h2 heading, so they appear in the page's heading outline. Existing blocks keep their level; the `bibliography_builder_new_block_heading_level` filter sets another.
* **Changed:** the heading takes its size and weight from the theme's headings, and stays centred.
* **Changed:** citation links no longer carry `nofollow` or `noreferrer`, which told search engines not to trust the works you cite. They carry `rel="noopener"`, on saved posts too. The new `bibliography_builder_citation_link_rel` filter can restore `nofollow`.
* **Changed:** the bibliography is named by its visible heading (`aria-labelledby`) rather than a copy of it, on saved posts too.
* **Fixed:** the default heading keeps its look in newsletters and feeds, and two undated works by one author sort by title in author-date styles.

= 1.17.0 =
* **Added:** OSCOLA tables of primary sources. An OSCOLA bibliography with cases, legislation, or treaties lists them as OSCOLA 5 asks: a table of cases, then legislation, then treaties, then the bibliography of secondary sources. Existing blocks stay valid and take the new shape the next time they are edited.
* **Added:** on sites without Yoast SEO or Rank Math, the page's own `WebPage` structured data now links the cited works as schema.org `citation`. The new `bibliography_builder_page_citation_node` filter can change or drop it.
* **Changed:** Google's Rich Results Test no longer reports bibliographies as invalid items: each JSON-LD entry carries `item` without `url`. Encyclopedia and dictionary entries name their reference work.
* **Changed:** COinS names each entry's type, so Zotero's browser connector imports a chapter as a book section, a conference paper with its proceedings, and a book with its edition.
* **Fixed:** VoiceOver in Safari reads the bibliography as a list again ("list, 12 items", "7 of 12"). Saved posts need no change.
* **Fixed:** arXiv numbers print once in APA 7 and IEEE, not as "arXiv:arXiv:1706.03762".

= 1.16.0 =
* **Added:** RIS import. Paste a whole `.ris` export or single records from Zotero, Mendeley, EndNote, or another reference manager, alone or mixed with DOIs and formatted citations, and each record imports as a citation.
* **Added:** `wp borges duplicates`, a read-only report of repeated citations within each bibliography and across the bibliographies of one post. Bulk deduplicate now copies any field the kept copy lacks (a DOI, pages, a volume) from the copies it removes.
* **Changed:** richer structured data as pages render: magazine, newspaper, and web citations name their container in JSON-LD, conference papers are part of their proceedings, and COinS lists every author and the PubMed ID, so Zotero's browser connector imports the whole author list. Saved posts are unchanged. The new `bibliography_builder_enrich_coins` filter turns the COinS change off.
* **Fixed:** titles stored with straight apostrophes or quotation marks are now italicized.
* **Fixed:** BC dates. Years before 1000 now print in every style ("334 BCE", "731"; ABNT "334 AEC"), and string BC years in pasted CSL-JSON are kept.
* **Fixed:** sorting. In Chicago notes-bibliography and OSCOLA a single author sorts before co-authored works that begin with the same name, and ABNT files titles without Portuguese leading articles (O, A, Os, As, Um, Uma, Uns, Umas).
* **Fixed:** reference-manager imports: Mendeley's `city` field becomes the place of publication, BibTeX thesis and report types get readable genres, EndNote and Mendeley entries without cite keys import, comments in JabRef files are ignored, and pasted XML exports get a clear notice instead of becoming a citation.

= 1.15.0 =
* **Added:** bulk reformat across posts. With the write routes turned on, `POST /bibliography/v1/bulk/reformat` switches every bibliography in up to 25 posts to one citation style and saves each post once. It needs `edit_others_posts` plus `edit_post` on each post, previews unless `dry_run=false`, and returns the posts it did not reach as `remaining`. The `borges/bulk-reformat` ability and `wp borges reformat <post-id>... --style=<key> --user=<user>` do the same.
* **Added:** bulk deduplicate across posts. `POST /bibliography/v1/bulk/deduplicate`, the `borges/bulk-deduplicate` ability, and `wp borges deduplicate` remove repeated citations within each bibliography, keeping the first copy. A work listed in two bibliographies of one post is reported and left in place.
* **Added:** a rate limit for bulk edits: 250 posts per user per 15 minutes, dry runs included, and one saving bulk request at a time per site. Responses carry `RateLimit-*` headers; a request over the limit gets `429` with `Retry-After`. Filters let hosts change the numbers. WP-CLI commands spend no budget.
* **Fixed:** editing a citation can no longer turn it into a copy of another citation in the same bibliography. The block's field editor refuses the edit with a notice, and the REST update route and `borges/update-citation` ability return `409`. Repeats across two bibliographies on a page are still allowed.

= 1.14.0 =
* **Added:** WP-CLI commands. `wp borges list <post-id>` lists a post's bibliographies, `wp borges export <post-id>` prints one as CSL-JSON, plain text, or JSON, and `wp borges validate <post-id>` reports errors and warnings for every entry and exits 1 when there are errors. They change nothing. Without `--user` they read any post, as WordPress's own commands do; with `--user` they apply that user's permissions, the same as the REST API.
* **Fixed:** works by the same authors in the same year are told apart in APA, Chicago author-date, Harvard, and ABNT: "Jones, T. (2020a)." and "(2020b).", lettered in the order the bibliography lists them. Saved posts stay valid; a bibliography takes its letters the next time it is formatted (when a citation is added, edited, or removed, or the style changes). The REST write routes and abilities keep the letters current too.

= 1.13.0 =
* **Added:** richer structured data for search engines and AI crawlers. As a page renders, each cited work in the bibliography's JSON-LD gains an `@id`, its DOI, PMID, PMCID, arXiv, and ISBN identifiers with `sameAs` links, journal issue and volume, pages, editors and translators, and a closer schema.org type, and each entry links to its place on the page. Published posts get this without being edited. The `bibliography_builder_enrich_json_ld` filter turns it off.
* **Added:** with Yoast SEO or Rank Math, the page's Article lists the cited works under schema.org `citation`. The `bibliography_builder_link_page_citations` filter turns it off.
* **Added:** the `bibliography_builder_output_defaults` filter sets which outputs (JSON-LD, COinS, CSL-JSON, Cite / Export) a newly inserted bibliography starts with. Existing blocks keep their settings, and Borges still stores no settings.

= 1.12.0 =
* **Added:** write abilities for AI agents and automation on WordPress 6.9+ (add, update, delete, and reorder citations; change a bibliography's settings or style). They exist only when a site turns on the write routes with the `bibliography_builder_enable_write_routes` filter, and follow the same rules: `edit_post` on the post and a preview unless asked to save.
* **Fixed:** bibliographies in newsletters and feeds. Posts sent by email (Jetpack and WordPress.com newsletters, MailPoet, WooCommerce, Newspack) or read in a feed reader no longer show every reference in italics or a broken Cite / Export panel. Posts saved earlier are cleaned up as they are sent, and switch to the new markup the next time they are saved.
* **Fixed:** names with particles ("van Duijnhoven", "de la Cruz") sort where each style puts them: under the surname proper in Chicago and Vancouver, under the particle in APA, MLA, Harvard, and the others.
* **Fixed:** no period after a quoted title that ends in "?" or "!" in Chicago and MLA.
* **Changed:** reformatting after an edit is much faster in long bibliographies: only the changed entries are formatted, about 5 ms instead of 65–105 ms for 200 entries.
* **Changed:** internal restructuring and stricter static analysis, with no change to saved markup or output.

= 1.11.0 =
* **Fixed:** link cards no longer credit a cited source as the post's author. The JSON-LD listed cited works as top-level objects, and Mastodon takes the first top-level `WebPage` on a page to be the page itself, so a post citing a museum's collection page was shared "by Albertina". Cited works are now nested in one schema.org `ItemList`. Published posts are corrected as they are rendered, without being edited.
* **Fixed:** bibliographies over 50 citations. The server formatter now takes up to 200 entries per request, matching the editor, instead of falling back to plain titles with a "Formatter unavailable" notice.

= 1.10.0 =
* **Added:** library catalog numbers. Paste an OCLC number, an LCCN, or an Open Library edition ID (or their WorldCat, lccn.loc.gov, or Open Library links) and the book is looked up through Open Library. When Open Library has no record, Borges says so and suggests the ISBN.
* **Added:** Internet Archive items. Paste an archive.org item link, `ia:<identifier>`, or an Internet Archive ARK. Borges cites the edition the item names (its Open Library edition, ISBN, or LCCN) and keeps the archive.org page as the link, or tidies the scan's own record when it names none.
* **Added:** an optional Google Books API key for the ISBN fallback, set with the `BIBLIOGRAPHY_BUILDER_GOOGLE_BOOKS_API_KEY` constant or a filter, so lookups no longer depend on Google's shared anonymous quota. Borges still stores no settings.
* **Changed:** "Edit fields" now works on every citation, not only ones typed as free text. Only the fields you change are saved; untouched DOIs, URLs, authors, and dates stay exactly as imported.
* **Fixed:** a journal name that is part of its own DOI, such as eLife, is no longer italicized inside the DOI link, which split the link. Bibliographies saved with the broken link stay valid and are fixed the next time they are saved.
* **Fixed:** "Place: Publisher" in pasted citations (`London: Boyars, 1976`) is split into place and publisher.
* **Fixed:** Chinese, Japanese, and Korean author names, and names with a gloss in parentheses, are kept whole in book lookups; a leading Dr., Prof., Mr., Mrs., Ms., Mx., or Rev. is dropped.

= Earlier versions =
For 1.9.1 and earlier, see the full [changelog on GitHub](https://github.com/newlocalmedia/Borges/blob/main/CHANGELOG.md).

== Upgrade Notice ==

= 1.27.0 =
Adds AMA and Nature styles, optional "Ibid." in Chicago notes, footnote citations that stay current outside the editor, and an insert-citation ability for agents. Existing blocks stay valid. No configuration changes required.

= 1.26.0 =
Converts posts from Academic Blogger's Toolkit, gives the year once in neutral case citations, and adds help and review links. Existing blocks stay valid. No configuration changes required.

= 1.25.0 =
A hang-depth variable for themes, entry links that stay in place, no more Discussion forum errors for cited social media posts, and fewer false duplicates. Existing blocks stay valid. No configuration changes required.

= 1.24.1 =
Page numbers print in each style's form, OSCOLA journal names are roman, cited datasets pass Google's checks, and uninstalling clears Borges' cache. Existing blocks stay valid. No configuration changes required.

= 1.24.0 =
Footnote citations for Chicago and OSCOLA, OSCOLA's own short form, cleaner Jetpack Search results, and working arXiv lookups. Tested up to WordPress 7.2. Existing blocks stay valid. No configuration changes required.

= 1.23.1 =
Fixes an editor freeze when a pasted citation holds a very long run of initials. No other changes.

= 1.23.0 =
Annotations can set titles in italics and are set off from their citations; DataCite DOIs resolve; ABNT and OSCOLA citations paste as text. Existing blocks stay valid. No configuration changes required.

= 1.22.0 =
Requires PHP 8.1 or later. Sites running PHP 7.4 or 8.0 stay on 1.21.0: WordPress won’t offer this update until the server runs PHP 8.1 or newer. Software entries keep their version and access date, and book reviews print the work they review. Existing blocks stay valid. No configuration changes required.

= 1.21.0 =
Bibliographies in emails built from the saved post (WordPress.com and Jetpack newsletters) no longer show bullets. Existing blocks stay valid and pick up the change when next saved. No configuration changes required.

= 1.20.0 =
Repeated authors setting; Harvard, IEEE, and Vancouver citations paste as text; the heading is centered again, with a Heading Alignment setting; cleaner PubMed records. Existing blocks stay valid. No configuration changes required.

= 1.19.1 =
OSCOLA fixes (roman titles in tables of legislation and treaties, SI numbers) and name particles in JSON-LD author names. Existing blocks stay valid. No configuration changes required.

= 1.19.0 =
In-text and margin citations with Update citations after a style change; annotated bibliographies; microformats for each entry; full citation records in Yoast SEO's graph. Existing blocks stay valid. No configuration changes required.

= 1.18.0 =
Sentence case in APA, Vancouver, and IEEE (check personal names, and tick "Keep title capitalization as entered" where needed); journal abbreviations; OSCOLA repeated authors; citation links without nofollow; new blocks start with an h2. Existing blocks stay valid. No configuration changes required.

= 1.17.0 =
OSCOLA tables of cases, legislation, and treaties; structured data that passes Google's Rich Results Test and links cited works on every site; VoiceOver reads the bibliography as a list again in Safari. No configuration changes required.

= 1.16.0 =
RIS import, BC dates and years before 1000, fuller JSON-LD and COinS for published posts, sorting fixes for Chicago notes, OSCOLA, and ABNT, and several reference-manager import fixes. No configuration changes required.

= 1.15.0 =
Opt-in bulk reformat and bulk deduplicate across posts (REST, abilities, and WP-CLI) with a per-user rate limit, and editing a citation can no longer create a duplicate. No configuration changes required.

= 1.14.0 =
Same-author, same-year works get 2020a and 2020b in APA, Chicago author-date, Harvard, and ABNT, and new read-only WP-CLI commands list, export, and validate bibliographies. No configuration changes required.

= 1.13.0 =
Richer JSON-LD for each cited work, a schema.org `citation` link from the post with Yoast SEO or Rank Math, and a filter for site-wide output defaults. Published posts are enriched as they render. No configuration changes required.

= 1.12.0 =
Bibliographies read correctly in newsletters and feeds, names with particles sort per style, and reformatting after an edit is much faster. Adds opt-in write abilities for WordPress 6.9+. No configuration changes required.

= 1.11.0 =
Stops link previews (Mastodon's, for one) from crediting a cited source as the post's author, and lets bibliographies over 50 citations format again. No configuration changes required.

= 1.10.0 =
Adds OCLC, LCCN, Open Library, and Internet Archive lookups and "Edit fields" for every citation. These lookups contact Open Library and the Internet Archive only when you paste those identifiers. No configuration changes required.

= 1.9.1 =
Imports pasted CSL-JSON and stops italicizing quoted titles such as Chicago web pages. No configuration changes; no new external services.

= 1.9.0 =
Adds a Heading Level setting so the bibliography's heading can be a real heading (h2–h6). Existing bibliographies are unchanged. No configuration changes; no new external services.

= 1.8.2 =
The edit form now drops HTML typed or pasted into citation fields. No configuration changes; no new external services.

= 1.8.1 =
Fixes HTML tags such as `<i>` showing as literal text in a bibliography. No configuration changes; no new external services.

= 1.8.0 =
Moves Chicago, Harvard, OSCOLA, and ABNT to their current editions, adds MLA's three hyphens for repeated authors, and adds an Article number field for journal articles. No configuration changes; no new external services.

= 1.7.0 =
Rewrites all nine citation styles in full, fixes organization authors, blocks that showed as invalid in another editor language, and seven wrong strings in the bundled translations. Adds opt-in REST routes for developers; they are off unless enabled. No new external services.

= 1.6.0 =
Adds PubMed Central, arXiv, ISBN, and BibLaTeX import, plus read-only WordPress Abilities on WordPress 6.9+. Lookups contact arXiv, Open Library, or Google Books only when you paste those identifiers. No configuration changes.

= 1.5.1 =
Adds WordPress 7.1 support and fixes a case where "Copy citation" reported failure although copying was still possible. No security content; no configuration changes.

= 1.5.0 =
Security release; updating is recommended. Fixes an unauthenticated denial-of-service weakness in the public bibliography REST route, present in 1.4.2 and earlier, where oversized stored citation text cost seconds of CPU per read. Also includes hardening; requires Block Accessibility Checks 4.0.

= 1.4.2 =
Improves free-text citation imports by resolving embedded DOI and PMID identifiers before falling back to heuristic parsing.

= 1.2.0 =
Adds BibLaTeX and PubMed/PMID interoperability, numeric citation reordering, stronger sort parity, and explicit ABNT/NBR 6023:2018 docs.

= 1.1.1 =
Fixes Block Accessibility Checks integration and editor focus visibility.

= 1.0.2 =
Fixes WordPress Playground demo formatting when the browser runtime does not load PHP Intl from the extension bundle alone.

= 1.0.1 =
Fixes WordPress.org Playground preview and editor formatter fallback behavior.

= 1.0.0 =
Initial public release of Borges Bibliography Builder.
