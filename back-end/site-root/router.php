<?php 
  date_default_timezone_set('America/New_York');
  $pos=false;
  if(isset($_SERVER['HTTP_REFERER'])){
    $pos = strpos($_SERVER['HTTP_REFERER'],getenv('HTTP_HOST'));  
  }

  if($pos==0){
    die('Restricted access:  Your IP Address has been logged.');
  }
  
  //$data = json_decode(file_get_contents("php://input"), TRUE);
  if($_SERVER['REQUEST_METHOD']==='POST' && empty($_POST)) {
    $_POST = json_decode(file_get_contents('php://input'),true); 
  }
  if(isset($_POST['action'])){
    $action=$_POST['action'];    
  }
  if($action==""){
    $action="InitSite";
  }
  
  //if(session_status()==PHP_SESSION_NONE){
    session_start();
  //}

  
  
  $lastr=strtotime("now");
  if(isset($_SESSION['lastrequest'])){
    $lastr=$_SESSION['lastrequest'];
  }
  $timenow=strtotime("now");  
  if($timenow-$lastr<10){
    if(!isset($_SESSION['abusect'])){
      $_SESSION['abusect']=1;
    }
    $_SESSION['abusect']++;
  }else{    
    $_SESSION['abusect']=0;
  }
  $_SESSION['lastrequest']=$timenow;
  $abuse=$_SESSION['abusect'];

  if($abuse>50){
    echo json_encode(array(
      "result"=>0,
      "msg"=>"Abuse detected. Request limit reached. Please wait a few minutes before trying again."
    ));
    return;
  }

  require_once $_SERVER['DOCUMENT_ROOT']."/../config/config.php";    
  $Core=new Core();

  $route=$_POST['route'];
  include(CORE_DOC_ROOT."axios/$route.route.php");
  $result=call_user_func($action, $Core);
  echo json_encode($result, JSON_ERROR_UTF8 + JSON_PRETTY_PRINT);