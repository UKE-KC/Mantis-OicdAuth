<?php
require_once __DIR__ . '/vendor/autoload.php';
use Jumbojett\OpenIDConnectClient;
 
/**
 * OIDC client that records the redirect URL instead of sending a
 * Location header and exiting, so that a background (fetch) request can hand
 * the URL to the browser as a JSON 'redirect'.
 */
class AuthClient extends OpenIDConnectClient {
  public $nextUrl;
  public function redirect($url) {
    $this->nextUrl = $url;
  }
}

class OidcAuthPlugin extends MantisPlugin {
  const CONF_CLIENT_ID = 'client_id';
  const CONF_SECRET_FILE = 'secret_file';
  const CONF_PROVIDER_CONFIG_FILE = 'provider_config_file';
  const CONF_AUTH_METHOD = 'auth_method';
  const CONF_AUTO_CREATE_USERS = 'auto_create_users';
  const CONF_AUTO_LOGIN = 'auto_login';
  const CONF_HIDE_LOGIN_FORM = 'hide_login_form';
  const CONF_LOGIN_BUTTON_TEXT = 'login_button_text';
  const PAGE_AUTHED = 'authenticated';
  const PAGE_CREATE_ACCT = 'create_acct';
  const PAGE_AUTH_SESS = 'auth_session';
  const PAGE_USER_SESS = 'user_session';
  const SESSION_USERINFO = 'plugin_OidcAuth_userinfo';
  const SESSION_STASH = 'plugin_OidcAuth_stash';
  static protected $oidc_config;
  static private $secret;

  protected $cmv_pages;
  protected $current_page;

  function register() {
    $composer = json_decode(file_get_contents(__DIR__ . '/composer.json'), true);
    $this->name = 'OidcAuth';
    $this->description = $composer['description'] ?? '';
    $this->page = null;
    $this->version = $composer['version'] ?? '';
    $this->requires = array(
      'MantisCore' => '2.29.0'
    );
    $this->author = 'odeppe';
    $this->contact = 'o.deppe@uke.de';
    $this->url = 'https://github.com/UKE-KC/MantisOidcAuth';
  }
 
  function config() {
      return array(
        self::CONF_CLIENT_ID => 'MantisBT',
        self::CONF_SECRET_FILE => '',
        self::CONF_PROVIDER_CONFIG_FILE => '',
        self::CONF_AUTH_METHOD => 'client_secret_post',
        self::CONF_AUTO_CREATE_USERS => ON,
        self::CONF_AUTO_LOGIN => OFF,
        self::CONF_HIDE_LOGIN_FORM => ON,
        self::CONF_LOGIN_BUTTON_TEXT => plugin_lang_get('login_button')
      );
    }

  function hooks() {
    return array(
      'EVENT_LAYOUT_RESOURCES' => 'resources'
    );
  }

  function init() {
    $this->cmv_pages = array(
      'login_page.php',
      'login_password_page.php'
    );
    $this->current_page = basename($_SERVER['PHP_SELF']);

    // Client configuration
    $secretFile = plugin_config_get(self::CONF_SECRET_FILE);
    self::$secret = file_get_contents($secretFile);
    $providerConfigFile = plugin_config_get(self::CONF_PROVIDER_CONFIG_FILE);
    self::$oidc_config = json_decode(file_get_contents($providerConfigFile) , true);
    if (self::$oidc_config['end_session_endpoint'] ?? false) {
      self::$oidc_config['end_session_endpoint'] = self::$oidc_config['issuer'].'/logout';
    }
  }
 
  function resources() {
    if (!in_array($this->current_page, $this->cmv_pages)) {
      return '';
    }
    $nextUrl = plugin_page(self::PAGE_AUTH_SESS);
    if ('true' == plugin_config_get(self::CONF_AUTO_LOGIN)) {
      // stash deep link so user can access the desired page after logging in
      $_SESSION[SESSION_STASH] = $_GET;
      print_header_redirect($nextUrl, false, true);
    } else {
      return '
        <meta name="OidcAuth_next_url" content="' . $nextUrl . '" />
        <meta name="OidcAuth_hide_login_form" content="' .
          (plugin_config_get(self::CONF_HIDE_LOGIN_FORM)? 'true' : '') . '" />
        <meta name="OidcAuth_separator_text" content="' .
          plugin_lang_get('separator') . '" />
        <meta name="OidcAuth_login_button_text" content="' .
          plugin_config_get(self::CONF_LOGIN_BUTTON_TEXT) . '" />
        <link rel="stylesheet" href="' . plugin_file('style.css') . '">
        <script type="text/javascript" src="' . plugin_file('login_page.js') . '"></script>
      ';
    }
  }

  public static function newClient() {
    $clientID = plugin_config_get(self::CONF_CLIENT_ID);
    $client = new AuthClient(self::$oidc_config['issuer'], $clientID, self::$secret);
    $client->providerConfigParam(self::$oidc_config);
    $client->setTokenEndpointAuthMethodsSupported([plugin_config_get(self::CONF_AUTH_METHOD)]);
    $client->setRedirectUrl(config_get('path') . plugin_page(self::PAGE_AUTHED, true));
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
  public static function step($p_message, callable $p_handler) {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $t_is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
      strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if (!$t_is_ajax) {
      self::render_progress_page($p_message, config_get('path') . $_SERVER['REQUEST_URI']);
      exit;
    }
 
    header('Content-Type: application/json; charset=utf-8');
    try {
      echo json_encode($p_handler());
    }
    catch (Exception $e) {
      http_response_code(400);
      echo json_encode(array(
        'error' => $e->getMessage(),
        'file'  => $e->getFile(),
        'line'  => $e->getLine()
      ));
    }
    exit;
  }
 
  private static function render_progress_page($p_message, $p_url) {
    $message = plugin_lang_get($p_message);
    $url = htmlspecialchars($p_url, ENT_QUOTES, 'UTF-8');
    header('Content-Type: text/html; charset=utf-8');
?>
    <!DOCTYPE html>
    <html>
      <head>
        <title><?php echo plugin_lang_get('title');?></title>
        <link rel="stylesheet" href="<?php echo plugin_file('style.css'); ?>">
        <script src="<?php echo plugin_file('step.js'); ?>"></script>
      </head>
      <body class="plugin_OidcAuth_step">
        <div style="display:block">
          <div id="status" data-url="<?php echo $url; ?>">
            <?php echo $message; ?>
          </div>
          <div id="hint"><?php
            echo sprintf(plugin_lang_get('contact_admin'), config_get('webmaster_email'));
          ?></div>
        </div>
      </body>
    </html>
<?php
  }
}
// .
