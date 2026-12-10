# Mantis OIDC Authentication Plugin 

This plugin provides authentication via OpenID Connect (OIDC).

This is a heavily modified fork of the FSD-Christian-ADM/MantisOIDC plugin,
which is itself a fork of the GoogleOauth plugin.

## Features

1. Adds OpenID Connect support for logging in to MantisBT.
2. Automatically creates a MantisBT account using OIDC information if account
   is missing in Mantis.

## How to install

1. Copy the `OidcAuth` folder into the `plugins` directory,
   dropping the `Mantis-` prefix.
2. Run `composer install` in `plugins/OpenID` to install the dependencies.
3. Install the plugin via the Mantis UI (*Manage → Manage Plugins*)
   or via the command line by running the script `installPlugin.php`.  
   Note that the database needs to be available,
   so this cannot run during a container build.

## Configuration Options

- **`$g_plugin_OidcAuth_client_id`**  
  The ID used by the client when contacting the identity provider.
  Default: *MantisBT*.
- **$g_plugin_OidcAuth_secret_file**  
  File with the secret to be used as a password by the client. *Mandatory.*
- **$g_plugin_OidcAuth_provider_config_file**
  File obtained by downloading the `.well-known/openid-configuration`
  of the identity provider. *Mandatory.*
- **$g_plugin_OidcAuth_auth_method**  
  OIDC authentication method to be used. Default: *'client_secret_post'*.
- **$g_plugin_OidcAuth_auto_create_users**  
  When the user has successfully been authenticated,
  automatically create a MantisBT user if missing. Default: *ON*.
- **$g_plugin_OidcAuth_auto_login**  
  Skip the login page and immediately initiate OIDC authenticaten when needed.
  Default: *OFF*.
- **$g_plugin_OidcAuth_hide_login_form**  
  Hide the form for manual user login. Default: *OFF*.
- **$g_plugin_OidcAuth_login_button_text**  
  Text to be shown on the button that initiates authentication.
  Default: *'Login'*.
- **$g_short_path** and **$g_path** both need to be set when running Mantis
  under a base path.

## Notes

1. Tested with MantisBT 2.29.0.
2. So far, only Authelia has been tested as an identity provider.
3. Disabling the credentials input does not necessarily prevent users
   from logging in with a username and password. Curious users may still
   be able to do so by sending an HTTP POST request directly.
4. Users can still access the lost password page (`lost_pwd_page.php`)
   directly and change their password within MantisBT.
   *This will NOT affect the password stored in the OIDC identity provider.*
5. If authentication fails, and you are locked out of the system, with no way
   to log in using your credentials, you can re-enable username/password
   authentication in the configuration.
6. English and German translations are currently available.
   Additional languages can be added under `plugins/OpenID/lang`.

## Supported versions

- MantisBT 2.29 and later
