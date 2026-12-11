<?php
OidcAuthPlugin::step('auth_session', function (): array {
  $client = OidcAuthPlugin::newClient();
  return ['redirect' => $client->nextUrl];
});
// .
