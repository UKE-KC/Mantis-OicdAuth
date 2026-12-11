<?php

/** Pretend to the mantis core that we were in maintenance mode
 * @noinspection PhpUnused
 */
const MANTIS_MAINTENANCE_MODE = true;

require_once __DIR__ . '/../../core.php';
require_api('plugin_api.php');

$t_name = basename(__DIR__);

if (!plugin_is_installed($t_name)) {
  $t_plugin = plugin_register($t_name, true);
  if ($t_plugin === null) {
    fwrite(STDERR, "Failed to find or register $t_name\n");
    exit(1);
  }
  plugin_install($t_plugin);
}

// .
