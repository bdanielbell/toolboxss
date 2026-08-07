<?php 
  date_default_timezone_set('America/New_York');
  
  // System Definitions
  define('CORE_SITE_TITLE', 'Cormorant Toolbox');
  define('CORE_DOC_ROOT', $_SERVER['DOCUMENT_ROOT'].'/../');
  define('CORE_HOST_LIVE','toolbox.royalcaribbeangrouppresscenter.com');
  define('CORE_HOST_STAGING','staging.royalcaribbeanpresscenter.com');
  define('CORE_HOST_LOCAL','public.toolboxss.test');
  define('CORE_SSL_ENFORCE_LIVE', true);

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
  define('CORE_SQL_LIVE_HOST','localhost');
  define('CORE_SQL_LIVE_DB','oagdev01_toolboxss');
  define('CORE_SQL_LIVE_USER','oagdev01_toolboxss');
  define('CORE_SQL_LIVE_PASSWORD','%ZbV2S^YyM!QaNN%UsHgs8wP7CMkxyHjMXZp@BPBv!3UW@mEQaM4k0j*5E6*zB2D');

  define('CORE_SQL_STAGING_HOST','mariadb-051.wc1.phx1.stabletransit.com');
  define('CORE_SQL_STAGING_DB','442393_toolbox2');
  define('CORE_SQL_STAGING_USER','442393_toolbox2');
  define('CORE_SQL_STAGING_PASSWORD','#HoZfoaPaoa3vVF@mmZdDz3Mvb5vJ7D5');

  define('CORE_SQL_LOCAL_HOST','10.180.150.17');
  define('CORE_SQL_LOCAL_DB','toolboxss');
  define('CORE_SQL_LOCAL_USER','sqluser');
  define('CORE_SQL_LOCAL_PASSWORD','3qi57g4PQv%2Am974PERefz^y9*yfs3!');
  define('REVEAL_MODE', true);
  define('REVEAL_TIME', 'Nov 1, 2022 12:00:00');
  define('REVEAL_PASSWORD','Qfm9C@vKs2PwKEtkVbs2');

  define('ALERT_CONTENT', 'content');
  define('ALERT_RSVP_ACCEPT', 'rsvpaccept');
  define('ALERT_RSVP_DECLINE', 'rsvpdecline');
  define('ALERT_RSVP_REASSIGN', 'rsvpreassign');
  define('ALERT_PHOTO', 'photo');
  define('ALERT_INTERVIEW', 'interview');
  define('ALERT_IMMERSION', 'immersion');
  define('ALERT_REQUESTCHANGE', 'request');

  // Required Classes & Initializations
  require CORE_DOC_ROOT.'classes/clsDatabase.php';
  require CORE_DOC_ROOT.'classes/clsIP.php';
  require CORE_DOC_ROOT.'classes/clsCore.php';
  
  $Core=new Core();