#!/usr/bin/env bash
# Takes (update) or checks (compare) the screenshots in every theme of roadmap 1.4.0, on a wp-env site.
#   bash tests/visual/themes.sh update
#   bash tests/visual/themes.sh compare
# It switches the wp-env site's theme, so do not point it at any other site.
set -u

mode="${1:?usage: themes.sh update|compare}"
themes="${VISUAL_THEMES:-twentytwentyfive astra kadence generatepress blocksy hello-elementor}"
failed=""

for theme in $themes; do
    echo "=== $theme"
    if ! npx wp-env run cli wp theme is-installed "$theme" >/dev/null 2>&1; then
        npx wp-env run cli wp theme install "$theme" || { failed="$failed $theme(install)"; continue; }
    fi
    npx wp-env run cli wp theme activate "$theme" || { failed="$failed $theme(activate)"; continue; }

    args=()
    [ "$mode" = "update" ] && args=(--update-snapshots)
    VISUAL_THEME="$theme" \
        npx playwright test -c playwright.visual.config.js --output "test-results/visual/$theme" "${args[@]}" \
        || failed="$failed $theme"
done

npx wp-env run cli wp theme activate twentytwentyfive >/dev/null 2>&1

if [ -n "$failed" ]; then
    echo "Themes with differences or errors:$failed"
    exit 1
fi
echo "All themes done ($mode)."
