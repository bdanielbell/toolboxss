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
  $perms=array(
    'signedIn'=>true,
    'userLevel'=>array('MGR'),
    'permissions'=>array(
      'subscriptions'=>true
    )
  );
  $results=$Core->CheckPermissions($perms);
  if(!$results['result']){
    die(ErrorMessage());
  }
   

  if(!isset($_GET['status'])){
    die(ErrorMessage());
  }

  $status=intval($_GET['status']);

  $cond=" WHERE exported=$status";
  if($status==2){
    $cond="";
  }

  $sql="SELECT * FROM subscriptions$cond";
  
  $subRes=$Core->query($sql);
  $subs=array(
    array(
      'Last Name',
      'First Name',
      'Email Address',
      'Status'
    )
  );
  while($sub=$subRes->fetch_assoc()){
    $subs[]=array(
      $sub['nameLast'],
      $sub['nameFirst'],
      $sub['email'],
      $sub['exported']==0?'New Subscription':'Previously Exported'
    );
  }
  
  if(!file_exists(CORE_DOC_ROOT."tmp")){
    mkdir(CORE_DOC_ROOT.'tmp');
  }
  $fileTemp=date('m-d-y.h-i-s-a', time());
  $filePath=CORE_DOC_ROOT.'tmp/AIPP_Subscriptions_'.$fileTemp.".csv";

  $fp=fopen($filePath,'w');
  foreach($subs as $fields){
    fputcsv($fp,$fields);
  }
  fclose($fp);

  if($status==0||$status==2){
    $sql="UPDATE subscriptions SET exported=1 WHERE exported=0";
    $Core->query($sql);
  }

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

  //unlink($pathFile."enc");
  //unlink($pathFile);
  //rmdir($pathRoot);
  // rmdir($path);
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