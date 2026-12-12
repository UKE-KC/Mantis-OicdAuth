<?php
OidcAuthPlugin::step('authenticated', function (): array {
  $client = OidcAuthPlugin::newClient();
  $userinfo = $client->requestUserInfo();

  if (!isset($userinfo->preferred_username)) {
    throw new Exception('No username provided', 401);
  }

  // keep user information for steps that follow
  $_SESSION[OidcAuthPlugin::SESSION_USERINFO] = $userinfo;
  return [
    'next' => plugin_page(OidcAuthPlugin::PAGE_USER_SESS)
  ];
});
// .
