<?php
OidcAuthPlugin::step('auth_session', function () {
  $client = OidcAuthPlugin::newClient();
  return array(
    'redirect' => $client->nextUrl
  );
});
// .
