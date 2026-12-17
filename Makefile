export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

.PHONY: build install sample bench bench-xml showcase types shell clean

build:
	docker compose build

install:
	docker compose run --rm benchmark composer install --no-interaction --prefer-dist

sample: install
	docker compose run --rm benchmark php artisan csv:sample storage/users.csv --rows=100000

bench: install
	docker compose run --rm benchmark sh -c "\
		php artisan csv:sample storage/users.csv --rows=100000 \
		&& php artisan benchmark:all \
		&& php artisan xml:sample storage/offers.xml --nodes=100000 \
		&& php artisan benchmark:xml"

bench-xml: install
	docker compose run --rm benchmark sh -c "php artisan xml:sample storage/offers.xml --nodes=100000 && php artisan benchmark:xml"

showcase: install
	docker compose run --rm benchmark php artisan showcase:data

types: install
	docker compose run --rm benchmark php artisan sdo:typescript app/Data --output=resources/js/types/data-objects.d.ts

shell:
	docker compose run --rm benchmark sh

clean:
	docker compose down --volumes --remove-orphans
