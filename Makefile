.PHONY: test
test: test.log

# test assumes this directory is within dokuwiki like `dokuwiki/lib/plugins/datelog`
# Change with `make test DOKUWIKI_ROOT=/path/to/dokuwiki`.
DOKUWIKI_ROOT ?= $(abspath ../../..)
PHPUNIT := $(DOKUWIKI_ROOT)/_test/vendor/bin/phpunit
PHPUNIT_CONFIG := $(DOKUWIKI_ROOT)/_test/phpunit.xml
TEST_FILES := $(wildcard $(CURDIR)/_test/*php)

# status= + 'cat' for '|tee $@'-alike cmd but maintains exist status
test.log: syntax.php $(TEST_FILES)
	$(PHPUNIT) --configuration $(PHPUNIT_CONFIG) $(TEST_FILES) > $@ 2>&1; status=$$?; cat $@; exit $$status
