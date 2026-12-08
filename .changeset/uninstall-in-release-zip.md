---
"borges-bibliography-builder": patch
---

Deleting the plugin now clears its cached citation data (transients and object-cache entries): the release ZIP had left out `uninstall.php`, so WordPress had no cleanup to run.
