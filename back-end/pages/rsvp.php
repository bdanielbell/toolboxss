<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (!function_exists('legacy_utf8')) {
  function legacy_utf8($value) {
    if ($value === null) {
      return '';
    }

    if (!is_string($value)) {
      return $value;
    }

    if (mb_check_encoding($value, 'UTF-8')) {
      return $value;
    }

    return mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
  }
}

  function PageContent($Core, $urlParts=array()){
    // header('Content-type: text/plain; charset=utf-8');
    
    $root=$Core->root;
    $router=$Core->router;
    $Core->LoadGuestData();

    
    $guestData=$Core->guestData;


    if($Core->userId==1){
      // $Core->pre_dump($guestData);die();
    }
    
    if($guestData->shipContext<1){
      header("Location: $root",true);
      return;
    }
    
    
    foreach($guestData->rsvp as $key=>$r){
    
      if($r->shipId==$guestData->shipContext){
        // if($Core->emailAddress=="pris016+3@gmail.com"){
        // $Core->pre_dump($r);die();
        // }
        $guestData->rsvp=$r;
        break;
      }
    }

    

    if(isset($guestData->rsvp->rsvpStatus) && $guestData->rsvp->rsvpStatus!=1){
      header("Location: $root",true);
      return;
    }
    // echo "Here";die();
    $guest=$Core->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt, emailUpdatedByGuest FROM users WHERE userId={$Core->userId}")->fetch_object();

    $emailSet=$guest->emailAddress;
    if($guest->emailAlt!='' && intval($guest->emailUpdatedByGuest)==0){
      $emailSet="";
    }
 
    $guest->firstName=addslashes(legacy_utf8($guest->firstName));
    $guest->middleName=addslashes(legacy_utf8($guest->middleName));
    $guest->lastName=addslashes(legacy_utf8($guest->lastName));
    $first=$guest->firstName;
    $middle=$guest->middleName;
    $last=$guest->lastName;   
    
    $guest=json_encode($guest,JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $multiSail=json_encode($guestData->multiSail);
    $ship=json_encode($guestData->ship);
    $sailings=json_encode($guestData->sailings);
    $list=json_encode($guestData->list);
    $listUser=json_encode($guestData->listUser);    
    $rsvp=json_encode($guestData->rsvp);

    $response=$_SESSION['response'];



    if($Core->emailAddress=='pris016+1@gmail.com'){
      // echo "Guest: ". $guest;die();
    }
    
    if(isset($guestData->ship->shipData->rsvpForm)){
      $form=$guestData->ship->shipData->rsvpForm;
      require("rsvp-forms/$form.php");
      
    }else{
      require("rsvp-forms/default.php");
    }

    // $Core->pre_dump($guestData->list);
    $html=<<<HTML
      $rsvpHtml
      
HTML;
    return $html;
  }
