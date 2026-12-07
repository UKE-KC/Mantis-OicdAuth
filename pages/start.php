<?php
plugin_register('MantisOpenID');

if (!isset($_GET['go'])) {
  MantisOpenIDPlugin::render_progress_page(
    'Contacting identity provider …', 
    plugin_page('start', true) . '&go', 
    'redirect');
  exit;
}

$client = MantisOpenIDPlugin::newOidcClient('redirect');
$client->authenticate();
// .
