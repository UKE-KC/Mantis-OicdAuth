<?php
OidcAuthPlugin::step('auth_session', function (): array {
  $client = OidcAuthPlugin::newClient();
  if (str_starts_with($client->nextUrl, config_get_global('path'))) {
    return ['nextl' => $client->nextUrl];
  }
  return ['redirect' => $client->nextUrl];
});
// .
