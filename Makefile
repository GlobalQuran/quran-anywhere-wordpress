# Build the installable zip: make zip  ->  dist/global-quran-<version>.zip
VERSION := $(shell grep -m1 "^ \* Version:" global-quran/global-quran.php | sed 's/.*: *//')

zip:
	@mkdir -p dist
	@rm -f dist/global-quran-$(VERSION).zip
	@zip -qr dist/global-quran-$(VERSION).zip global-quran -x '*.DS_Store'
	@echo "dist/global-quran-$(VERSION).zip"

PHP ?= php
lint:
	@for f in global-quran/global-quran.php global-quran/uninstall.php global-quran/includes/*.php; do $(PHP) -l $$f | grep -v '^No syntax'; done; \
	node --check global-quran/blocks/blocks.js && node --check global-quran/assets/js/admin.js && node --check global-quran/assets/js/card.js && echo lint ok

# The folder layout wordpress.org's SVN wants: make svn  ->  dist/svn/{trunk,assets,tags/<version>}
# (copy it over a checkout of https://plugins.svn.wordpress.org/global-quran/ and commit; see wordpress-org/SUBMISSION.md)
svn:
	@rm -rf dist/svn && mkdir -p dist/svn/trunk dist/svn/assets dist/svn/tags/$(VERSION)
	@rsync -a --exclude '.DS_Store' global-quran/ dist/svn/trunk/
	@rsync -a --exclude '.DS_Store' global-quran/ dist/svn/tags/$(VERSION)/
	@cp wordpress-org/*.png wordpress-org/*.jpg dist/svn/assets/ 2>/dev/null || true
	@echo "dist/svn (trunk, assets, tags/$(VERSION))"
