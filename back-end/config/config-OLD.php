<?php 
  date_default_timezone_set('America/New_York');
  
  // System Definitions
  define('CORE_SITE_TITLE', 'Royal Caribbean Press Center Toolbox');
  define('CORE_DOC_ROOT', $_SERVER['DOCUMENT_ROOT'].'/../');
  define('CORE_HOST_LIVE','toolbox.royalcaribbeanpresscenter.com');
  define('CORE_HOST_STAGING','staging.royalcaribbeanpresscenter.com');
  define('CORE_HOST_LOCAL','toolbox2.local');
  define('CORE_SSL_ENFORCE_LIVE', false);

  // Login result codes
  define('CORE_LOGIN_SUCCESS', 1);
  define('CORE_LOGIN_FAIL_INVALID_USER_PW', -1);
  define('CORE_LOGIN_FAIL_LOCKED', -2);
  define('CORE_LOGIN_FAIL_ACCT_DISABLED', -3);

  // Host Types
  define('CORE_HOST_TYPE_LIVE',1);
  define('CORE_HOST_TYPE_STAGING',2);
  define('CORE_HOST_TYPE_LOCAL',0);

  // SQL Definitions
  define('CORE_SQL_LIVE_HOST','mariadb-153.wc2.phx1.stabletransit.com');
  define('CORE_SQL_LIVE_DB','442393_toolbox2');
  define('CORE_SQL_LIVE_USER','442393_toolbox2');
  define('CORE_SQL_LIVE_PASSWORD','4$k6yPMQ5Bt$hFtCaYp2TfV%CaXR*Rtv');

  define('CORE_SQL_STAGING_HOST','mariadb-051.wc1.phx1.stabletransit.com');
  define('CORE_SQL_STAGING_DB','442393_toolbox2');
  define('CORE_SQL_STAGING_USER','442393_toolbox2');
  define('CORE_SQL_STAGING_PASSWORD','4$k6yPMQ5Bt$hFtCaYp2TfV%CaXR*Rtv');

  define('CORE_SQL_LOCAL_HOST','toolbox2.local');
  define('CORE_SQL_LOCAL_DB','toolbox2');
  define('CORE_SQL_LOCAL_USER','root');
  define('CORE_SQL_LOCAL_PASSWORD','');

  define('REVEAL_MODE', true);
  define('REVEAL_TIME', 'Nov 1, 2022 12:00:00');
  define('REVEAL_PASSWORD','Qfm9C@vKs2PwKEtkVbs2');

  // Required Classes & Initializations
  require CORE_DOC_ROOT.'classes/clsDatabase.php';
  require CORE_DOC_ROOT.'classes/clsIP.php';
  require CORE_DOC_ROOT.'classes/clsCore.php';
  
  $Core=new Core();