.DEFAULT_GOAL := help
.PHONY: help build test test-php84 test-php85 test-php86 stan stan-php84 stan-php85 stan-php86 cs cs-php84 cs-php85 check-php86 mago mago-fix mago-php84 mago-php85 mago-php86 deptrac deptrac-php85 assets assets-check check push mercure mercure-stop clean

COMPOSE := docker compose
# Dependencies are resolved inside the container before every command.
RUN = $(COMPOSE) run --rm $(1) sh -c 'composer update --no-interaction --no-progress --quiet && $(2)'
PARATEST := vendor/bin/paratest
PHPSTAN := vendor/bin/phpstan analyse --level 6 --no-progress --memory-limit=512M
CSFIXER := vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes
DEPTRAC := composer deptrac
# Any finding, down to notes, fails the run.
MAGO := vendor/bin/mago lint --minimum-fail-level=note && vendor/bin/mago analyze --minimum-fail-level=note

help: ## List the available targets
	@grep -E '^[a-z0-9-]+:.*## ' $(MAKEFILE_LIST) | awk -F':.*## ' '{printf "  %-14s %s\n", $$1, $$2}'

build: ## Build the PHP 8.4, 8.5 and 8.6 images
	@command -v dot_clean >/dev/null && dot_clean -m docker || true
	$(COMPOSE) build php84 php85 php86

test: build ## Run the tests in parallel on all PHP versions at once
	$(MAKE) -j3 test-php84 test-php85 test-php86

test-php84: ## Run the tests on PHP 8.4 / Symfony 7.4
	$(call RUN,php84,$(PARATEST))

test-php85: ## Run the tests on PHP 8.5 / Symfony 8
	$(call RUN,php85,$(PARATEST))

test-php86: ## Run the tests on PHP 8.6 / Symfony 8
	$(call RUN,php86,$(PARATEST))

stan: build ## Run PHPStan on all versions
	$(MAKE) -j3 stan-php84 stan-php85 stan-php86

stan-php84:
	$(call RUN,php84,$(PHPSTAN))

stan-php85:
	$(call RUN,php85,$(PHPSTAN))

stan-php86:
	$(call RUN,php86,$(PHPSTAN))

# PHP CS Fixer does not support PHP 8.6 yet.
cs: build ## Check the code style on PHP 8.4 and 8.5 (read-only)
	$(MAKE) -j2 cs-php84 cs-php85

cs-php84:
	$(call RUN,php84,$(CSFIXER))

cs-php85:
	$(call RUN,php85,$(CSFIXER))

mago: build ## Run the Mago linter and analyzer on all versions
	$(MAKE) -j3 mago-php84 mago-php85 mago-php86

# The container edits its own copy, so return only the changes Mago made.
mago-fix: ## Apply safe Mago fixes to the working tree
	@patch=$$(mktemp) && trap 'rm -f "$$patch"' EXIT && \
	$(call RUN,php84,snapshot=$$(mktemp -d) && trap "rm -rf $$snapshot" EXIT && \
		git init -q "$$snapshot" && export GIT_DIR="$$snapshot/.git" GIT_WORK_TREE="$$PWD" && \
		git -c core.autocrlf=false add -f src tests && \
		vendor/bin/mago lint --fix >&2 && vendor/bin/mago analyze --fix >&2 && \
		git -c core.autocrlf=false diff --binary -- src tests) > "$$patch" && \
	if test -s "$$patch"; then git apply "$$patch"; fi

mago-php84:
	$(call RUN,php84,$(MAGO))

mago-php85:
	$(call RUN,php85,$(MAGO))

mago-php86:
	$(call RUN,php86,$(MAGO))

# The result does not depend on the PHP version, so one is enough.
deptrac: build ## Check layer and context dependencies
	$(MAKE) deptrac-php85

deptrac-php85:
	$(call RUN,php85,$(DEPTRAC))

# The repository is read-only in the container, so the result comes back as a tar.
assets: build ## Build controllers and theme stylesheets in assets/dist
	$(call RUN,php85,sh tools/build-assets.sh >&2 && tar -c -C assets dist) > .assets.tar
	rm -rf assets/dist && tar -x -f .assets.tar -C assets && rm .assets.tar

assets-check: build ## Fail if assets/dist does not match the controller and theme sources
	$(MAKE) assets-check-php85

assets-check-php85:
	$(call RUN,php85,sh tools/build-assets.sh && diff -r -x "._*" /src/assets/dist assets/dist)

check: build ## Run tests, PHPStan, Mago and code style on all versions
	$(MAKE) -j3 check-php84 check-php85 check-php86
	$(MAKE) deptrac-php85
	$(MAKE) assets-check-php85

check-php%:
	$(call RUN,php$*,$(PARATEST) && $(PHPSTAN) && $(MAGO) && $(CSFIXER))

check-php86:
	$(call RUN,php86,$(PARATEST) && $(PHPSTAN) && $(MAGO))

# The checks read the working tree, so it must match the commit being pushed.
push: ## Push the current branch, only if the tree is clean and "check" passes
	@test -z "$$(git status --porcelain)" || { echo "Push refused: commit or stash your changes first."; exit 1; }
	@head=$$(git rev-parse HEAD) \
		&& $(MAKE) check \
		&& test "$$head" = "$$(git rev-parse HEAD)" \
		&& test -z "$$(git status --porcelain)" \
		&& git push -u origin HEAD \
		|| { echo "Push refused or failed: see the output above."; exit 1; }

mercure: ## Start the Mercure hub on 127.0.0.1:3000
	$(COMPOSE) up -d mercure

mercure-stop: ## Stop the Mercure hub
	$(COMPOSE) stop mercure

clean: ## Remove containers and dependency volumes
	$(COMPOSE) down --volumes
