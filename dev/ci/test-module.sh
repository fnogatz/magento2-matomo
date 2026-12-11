#!/usr/bin/env bash
set -euo pipefail

magento_version=${1:?Magento version required}
phpunit_constraint=${2:?PHPUnit constraint required}
MATOMO_MODULE_DIR=$(cd "$(dirname "$0")/../.." && pwd)
export MATOMO_MODULE_DIR
build_dir=$(mktemp -d)
trap 'rm -rf "$build_dir"' EXIT
cp "$MATOMO_MODULE_DIR/dev/ci/composer.json" "$build_dir/"
cd "$build_dir"

if [[ "$magento_version" == '2.4.7-p10' ]]; then
    composer --no-plugins config --json --merge policy.advisories.ignore-id '{
        "PKSA-w9tt-7782-78jx": {
            "on-block": true,
            "on-audit": false,
            "reason": "Magento 2.4.7-p10 requires Flysystem 2.x. These unit tests do not use its storage adapters."
        }
    }'
fi

# Pin the Magento components used by the module to the selected Magento release.
composer --no-plugins show --all --format=json magento/product-community-edition "$magento_version" > magento.json
php -r '
    $release = json_decode(file_get_contents("magento.json"), true, 512, JSON_THROW_ON_ERROR);
    if (!isset($release["requires"]["magento/framework"])) {
        throw new RuntimeException("Magento release metadata is missing its framework requirement");
    }
    foreach ($release["requires"] as $name => $constraint) {
        if (strpos($name, "magento/") === 0) {
            echo "$name:$constraint\n";
        }
    }
' > magento-constraints.txt

constraints=(--with "phpunit/phpunit:$phpunit_constraint")
while IFS= read -r requirement; do
    constraints+=(--with "$requirement")
done < magento-constraints.txt

composer --no-plugins --no-scripts update --prefer-dist --no-interaction --no-progress "${constraints[@]}"
composer --no-plugins check-platform-reqs
vendor/bin/phpunit --no-configuration --bootstrap "$MATOMO_MODULE_DIR/dev/ci/unit-bootstrap.php" \
    --do-not-cache-result --fail-on-empty-test-suite --fail-on-warning --fail-on-risky "$MATOMO_MODULE_DIR/Test/Unit"
