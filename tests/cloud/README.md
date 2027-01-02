# Running the tests in a Claude Code cloud session

Tried in a cloud session that runs as root with MariaDB preinstalled: `setup.sh` replaces MariaDB
with MySQL 8 (the private test database needs it), and `env.sh` lets WP-CLI run as root.

## Set up the environment once (claude.ai/code, environment settings)
- Network access: **Limited**, with **Allow package managers** ticked.
- Allowed domains:

      downloads.wordpress.org
      github.com
      codeload.github.com
      api.github.com
      release-assets.githubusercontent.com

## Start a session
Attach `elemacy`, `elemacy-pro` (Pro tests), `elemacy-root` (specs) and `AshKit`, then say what you
want, for example:

    Run AshKit/install.sh and elemacy/tests/cloud/setup.sh, then run elemacy/tests/run-all.sh.

## What the cloud cannot cover by itself
ACF Pro and Elementor Pro are paid and are not downloaded. Tests that need them are skipped unless
`ELEMACY_ACF_PRO` or `ELEMACY_ELEMENTOR_PRO` points at a copy of the plugin, for example from a
private repo you attach.
