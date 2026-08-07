<?php
// if(session_status()==PHP_SESSION_NONE){
  ini_set('session.gc_maxlifetime', (3600 * 8));
  session_set_cookie_params(3600 * 8);
  session_start();
  date_default_timezone_set('America/New_York');
  
  require($_SERVER['DOCUMENT_ROOT'].'/../config/config.php');

  // Set the error level reporting
  if($Core->hostType==CORE_HOST_TYPE_LIVE){
    ini_set('display_errors',0);
    error_reporting(E_ALL|E_STRICT);
  }else{
    //This will display all errors and notices
    ini_set('display_errors',1);
    error_reporting(E_ALL|E_STRICT);
  }


  //Remove any lingering www subs
  $root=$Core->root;


  if(!$Core->signedIn){
    die(ErrorMessage());    
  }
  if(!$Core->acl->userLevel=='ADM' && $Core->acl->userLevel!='MGR'){
    die(ErrorMessage());
  }

  $sql="SELECT * FROM users";
  $uRes=$Core->query($sql);

  $userData=array(
    array(
      'User Token',
      'Region',
      'Last Name',
      'First Name',
      'Email Address',
      'Affiliation',
      'Title',
      'Phone Number',
      'Reason',
      'Account Status',
      'Date Created'
    )
  );

  while($user=$uRes->fetch_object()){
    $dateCreated=date('D M j, Y g:i A', strtotime($user->dateAdded));
    $status="Active";
    $acl=json_decode($user->acl, true);
    switch($user->userActive){
      case -1:
        $status="Declined";
        if($acl->userLevel=='USR'){
          $status="Suspended";
        }
        break;
      case 0:
        $status="Pending Approval";
        break;
    }

    switch($acl->userLevel){
      case "ADM":
        $status.=" (Super Admin)";
        break;
      case "MGR":
        $status.=" (Admin)";
        break;
      case "USR":
        $status.=" (User)";
        break;
    }

    switch($user->location){
      case 'ap':
        $memberLocation='Asia Pacific';
        break;
      case 'az':
        $memberLocation='Australia and New Zealand';
        break;
      case 'br':
        $memberLocation='Brazil';
        break;
      case 'ea':
        $memberLocation='Europe, Middle East and Africa';
        break;
      case 'e2':
        $memberLocation='France, Germany, Austria, Switzerland, Italy, Spain';
        break;
      case 'lc':
        $memberLocation='Latin America and Caribbean';
        break;
      case 'mx':
        $memberLocation='Mexico';
        break;
      case 'no':
        $memberLocation='Nordics';
        break;
      case 'us':
        $memberLocation='North America';
        break;
      case 'uk':
        $memberLocation='United Kingdom and Ireland';
        break;
      case 'ot':
        $memberLocation='Other';
        break;
    }

    $userData[]=array(
      $user->userId,
      $memberLocation,
      $user->lastName,
      $user->firstName,
      $user->emailAddress,
      $user->emailAlt,
      $user->agency,
      $user->purpose,
      preg_replace('~.*(\d{3})[^\d]{0,7}(\d{3})[^\d]{0,7}(\d{4}).*~', '($1) $2-$3', $user->phone),
      $user->reason,
      $status,
      $dateCreated
    );
  }

  if(!file_exists(CORE_DOC_ROOT."tmp")){
    mkdir(CORE_DOC_ROOT.'tmp');
  }
  $fileTemp=date('m-d-y.h-i-s-a', time());
  $filePath=CORE_DOC_ROOT.'tmp/AIPP_User_Export_'.$fileTemp.".csv";

  $fp=fopen($filePath,'w');
  foreach($userData as $fields){
    fputcsv($fp,$fields);
  }
  fclose($fp);


  $mm_type="application/octet-stream"; // modify accordingly to the file type of $path, but in most cases no need to do so

  header("Pragma: public");
  header("Expires: 0");
  header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
  header("Cache-Control: public");
  header("Content-Description: File Transfer");
  header("Content-Type: " . $mm_type);
  header("Content-Length: " .(string)(filesize($filePath)) );
  header('Content-Disposition: attachment; filename="'.basename($filePath).'"');
  header("Content-Transfer-Encoding: binary\n");

  readfile($filePath); // outputs the content of the file
  unlink($filePath);
  exit();

  function ErrorMessage(){
    $body=<<<HTML
    <div class='main'>
      <p class='header'>
        <h2>Access Denied</h2>
        The file you are attempting to access is missing or has been protected from view.  You are seeing this error because you are not logged in, or do not have the appropriate permissions.
    </div>
    
    <style>
      h2{
        color: #378AEF;
      }
      body{
        background: #f4f4f4;
      }
      .important{
        color: #ff0000;
        font-weight: 600;
      }
      .button{
        padding: 10px 20px;
        color: #fff;
        font-size: 1.1em;
        background: #007bff;
        text-decoration: none;
        border-radius: 3px;
      }
      .header{
        margin-top: 10px;
        text-align: center;
      }
      .main{
        margin-top: 20px;
        margin-bottom: 20px;        
        background: #fff;
        width: 90vw;
        margin-left: auto;
        margin-right: auto;
        font-family: Arial, Helvetica, sans-serif;
        padding: 20px;
        border: 1px solid #aaa;
        border-radius: 5px;
        color: #7a7a7a;
      }
    </style>      
  HTML;
      echo $body;
  }