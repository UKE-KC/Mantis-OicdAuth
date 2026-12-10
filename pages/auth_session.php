<?php
OidcAuthPlugin::step('auth_session', function () {
  $client = OidcAuthPlugin::newClient();
  return array(
    'status' => 'Will redirect to: '. $client->getRedirectUrl(),
    'redirect' => $client->nextUrl
  );
});
// .
