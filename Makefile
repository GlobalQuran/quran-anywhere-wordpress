# Build the installable zip: make zip  ->  dist/globalquran-<version>.zip
VERSION := $(shell grep -m1 "^ \* Version:" globalquran/globalquran.php | sed 's/.*: *//')

zip:
	@mkdir -p dist
	@rm -f dist/globalquran-$(VERSION).zip
	@zip -qr dist/globalquran-$(VERSION).zip globalquran -x '*.DS_Store'
	@echo "dist/globalquran-$(VERSION).zip"

PHP ?= php
lint:
	@for f in globalquran/globalquran.php globalquran/uninstall.php globalquran/includes/*.php; do $(PHP) -l $$f | grep -v '^No syntax'; done; \
	node --check globalquran/blocks/blocks.js && node --check globalquran/assets/js/admin.js && node --check globalquran/assets/js/card.js && echo lint ok

# The folder layout wordpress.org's SVN wants: make svn  ->  dist/svn/{trunk,assets,tags/<version>}
# (copy it over a checkout of https://plugins.svn.wordpress.org/globalquran/ and commit; see wordpress-org/SUBMISSION.md)
svn:
	@rm -rf dist/svn && mkdir -p dist/svn/trunk dist/svn/assets dist/svn/tags/$(VERSION)
	@rsync -a --exclude '.DS_Store' globalquran/ dist/svn/trunk/
	@rsync -a --exclude '.DS_Store' globalquran/ dist/svn/tags/$(VERSION)/
	@cp wordpress-org/*.png wordpress-org/*.jpg dist/svn/assets/ 2>/dev/null || true
	@echo "dist/svn (trunk, assets, tags/$(VERSION))"
