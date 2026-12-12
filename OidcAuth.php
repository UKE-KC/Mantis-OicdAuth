<?php
require_once __DIR__ . '/vendor/autoload.php';

use Jumbojett\OpenIDConnectClient;
use Jumbojett\OpenIDConnectClientException;

/**
 * OIDC client that records the redirect URL instead of sending a
 * Location header and exiting, so that a background (fetch) request can hand
 * the URL to the browser as a JSON 'redirect'.
 */
class AuthClient extends OpenIDConnectClient
{
  public string $nextUrl;

  /** Override the parent method to suppress the redirection
   * @noinspection PhpMissingParentCallCommonInspection
   * @noinspection PhpUnused
   */
  public function redirect(string $url): void
  {
    $this->nextUrl = $url;
  }
}

class OidcAuthPlugin extends MantisPlugin
{
  const string CONF_CLIENT_ID = 'client_id';
  const string CONF_SECRET_FILE = 'secret_file';
  const string CONF_PROVIDER_CONFIG_FILE = 'provider_config_file';
  const string CONF_AUTH_METHOD = 'auth_method';
  const string CONF_AUTO_CREATE_USERS = 'auto_create_users';
  const string CONF_AUTO_LOGIN = 'auto_login';
  const string CONF_HIDE_LOGIN_FORM = 'hide_login_form';
  const string CONF_LOGIN_BUTTON_TEXT = 'login_button_text';
  const string PAGE_AUTHED = 'authenticated';
  const string PAGE_CREATE_ACCT = 'create_acct';
  const string PAGE_AUTH_SESS = 'auth_session';
  const string PAGE_USER_SESS = 'user_session';
  const string SESSION_USERINFO = 'plugin_OidcAuth_userinfo';
  const string SESSION_STASH = 'plugin_OidcAuth_stash';
  static protected array $oidcConfig;
  static private string $secret;

  protected array $cmvPages;
  protected string $currentPage;

  function register(): void
  {
    $composer = json_decode(file_get_contents(__DIR__ . '/composer.json'));
    $this->name = 'OidcAuth';
    $this->description = $composer->description ?? '';
    $this->page = null;
    $this->version = $composer->version ?? '';
    $this->requires = [
      'MantisCore' => '2.29.0'
    ];
    $this->author = 'odeppe';
    $this->contact = 'o.deppe@uke.de';
    $this->url = 'https://github.com/UKE-KC/MantisOidcAuth';
  }

  function config(): array
  {
    return [
      self::CONF_CLIENT_ID => 'MantisBT',
      self::CONF_SECRET_FILE => '',
      self::CONF_PROVIDER_CONFIG_FILE => '',
      self::CONF_AUTH_METHOD => 'client_secret_post',
      self::CONF_AUTO_CREATE_USERS => ON,
      self::CONF_AUTO_LOGIN => OFF,
      self::CONF_HIDE_LOGIN_FORM => ON,
      self::CONF_LOGIN_BUTTON_TEXT => plugin_lang_get('login_button')
    ];
  }

  function hooks(): array
  {
    return [
      'EVENT_LAYOUT_RESOURCES' => 'resources'
    ];
  }

  function init(): void
  {
    $this->cmvPages = [
      'login_page.php',
      'login_password_page.php'
    ];
    $this->currentPage = basename($_SERVER['PHP_SELF']);

    // Client configuration
    $secret_file = plugin_config_get(self::CONF_SECRET_FILE);
    self::$secret = file_get_contents($secret_file);
    $prov_conf_file = plugin_config_get(self::CONF_PROVIDER_CONFIG_FILE);
    self::$oidcConfig = json_decode(file_get_contents($prov_conf_file), true);
    if (isset(self::$oidcConfig['end_session_endpoint'])) {
      self::$oidcConfig['end_session_endpoint'] = self::$oidcConfig['issuer'] . '/logout';
    }
  }

  function resources(): string
  {
    if (!in_array($this->currentPage, $this->cmvPages)) {
      return '';
    }
    $next_url = plugin_page(self::PAGE_AUTH_SESS);
    if ('true' == plugin_config_get(self::CONF_AUTO_LOGIN)) {
      // stash deep link so user can access the desired page after logging in
      $_SESSION[self::SESSION_STASH] = $_GET;
      print_header_redirect($next_url, false, true);
      return '';
    }
    return '
      <meta name="OidcAuth_next_url" content="' . $next_url . '" />
      <meta name="OidcAuth_hide_login_form" content="' .
      (plugin_config_get(self::CONF_HIDE_LOGIN_FORM) ? 'true' : '') . '" />
      <meta name="OidcAuth_separator_text" content="' .
      plugin_lang_get('separator') . '" />
      <meta name="OidcAuth_login_button_text" content="' .
      plugin_config_get(self::CONF_LOGIN_BUTTON_TEXT) . '" />
      <link rel="stylesheet" href="' . plugin_file('style.css') . '">
      <script type="text/javascript" src="' . plugin_file('loginPage.js') . '"></script>
    ';
  }

  /**
   * @throws OpenIDConnectClientException
   */
  public static function newClient(): AuthClient
  {
    $client_id = plugin_config_get(self::CONF_CLIENT_ID);
    $client = new AuthClient(self::$oidcConfig['issuer'], $client_id, self::$secret);
    $client->providerConfigParam(self::$oidcConfig);
    $client->setTokenEndpointAuthMethodsSupported([plugin_config_get(self::CONF_AUTH_METHOD)]);
    $client->setRedirectURL(config_get('path') . plugin_page(self::PAGE_AUTHED, true));
    $client->addScope(['profile', 'email']);
    $client->authenticate();
    return $client;
  }

  /**
   * One URL, two behaviours, selected by the X-Requested-With header:
   *  - browser navigation: paint the progress shell, which re-requests this same URL
   *  - background request: run $p_handler and answer with JSON
   * The handler returns an array with an optional 'status' and either 'next'
   * (URL of the next background step), 'redirect' (URL to navigate to) or
   * 'error'. Exceptions are reported as errors.
   */
  public static function step(string $p_message, callable $p_handler): void
  {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $message = plugin_lang_get($p_message);
    if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {

      // Ajax request: run the handler and forward its JSON response
      $reply = ['status' => $message];
      try {
        $reply += $p_handler();
      } catch (Exception $exc) {
        http_response_code($exc->getCode() ?? 500);
        $reply += [
          'error' => $exc->getMessage(),
          'file' => $exc->getFile(),
          'line' => $exc->getLine()
        ];
      }
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($reply);

    } else {

      // Render handler page
      $url = config_get('path') .
        htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8');
      header('Content-Type: text/html; charset=utf-8'); ?>
      <!DOCTYPE html>
      <html lang="<?php echo lang_get_current(); ?>">
        <head>
        <title><?php echo plugin_lang_get('title'); ?></title>
        <link rel="stylesheet" href="<?php echo plugin_file('style.css'); ?>">
        <script src="<?php echo plugin_file('runSteps.js'); ?>"></script>
      </head>
        <body class="plugin_OidcAuth_step">
          <div>
            <h2>Mantis Login</h2>
            <p id="status" data-url="<?php echo $url; ?>"><?php echo $message; ?></p>
            <p id="hint"><?php
          echo sprintf(plugin_lang_get('contact_admin'), config_get('webmaster_email'));
          ?></p>
          </div>
        </body>
      </html><?php
    }
  }
}
// .
