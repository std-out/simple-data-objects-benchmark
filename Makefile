SDO_SRC ?=
PREVIOUS_SRC ?=
export PREVIOUS ?= 3.7.1
ROUNDS ?= 5
RUNS ?= 5
RUN := docker compose run --rm \
	$(if $(SDO_SRC),-e SDO_CURRENT=local -v $(abspath $(SDO_SRC)):/app/vendor/std-out/simple-data-objects/src:ro) \
	$(if $(PREVIOUS_SRC),-e SDO_PREVIOUS=baseline -v $(abspath $(PREVIOUS_SRC)):/opt/sdo-previous/src:ro) \
	benchmark

.PHONY: build bench bench-quick bench-xml bench-libraries showcase types shell clean

build:
	docker compose build

bench: build
	$(RUN) sh -c "php artisan benchmark:all && php artisan benchmark:xml"

bench-quick: build
	$(RUN) php artisan benchmark:average --runs=$(RUNS) --rounds=$(ROUNDS)

bench-xml: build
	$(RUN) php artisan benchmark:xml

bench-libraries: build
	$(RUN) php artisan benchmark:libraries

showcase: build
	$(RUN) php artisan showcase:data

types: build
	docker compose run --rm --user $(shell id -u):$(shell id -g) -v $(CURDIR)/resources:/app/resources benchmark php artisan sdo:typescript app/Data --output=resources/js/types/data-objects.d.ts

shell: build
	$(RUN) sh

clean:
	docker compose down --volumes --remove-orphans --rmi local
