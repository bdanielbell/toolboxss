<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');

  require CORE_DOC_ROOT."assets/mailfunctions/mail.php";  
  require CORE_DOC_ROOT."assets/excel/SimpleXLSX.php";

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

  use Shuchkin\SimpleXLSX;

  error_reporting(E_ERROR | E_PARSE);

  function RecoveryLink($Core){
    $userId=$Core->userId;
    $email=strtolower($_POST['email']);
    $token=$Core->GenerateToken('users','forgottenPasswordToken');
    $exp=strtotime("+1 hour", time());
    $root=$Core->root;
    $userId=0;

    $userValid=false;
    
    $sql="SELECT * FROM users WHERE emailAddress=?";
    if($user=$Core->Prepared($sql,'s',array($email))->fetch_object()){
      if($user->emailAddress==$email){
        $userValid=true;
        $userId=$user->userId;
        // $email=$user->emailAddress;
      }
    }

    if(!$userValid){
      return array(
        'result'=>0,
        'msg'=>"User/email address not found."
      );
    }

    $sql=<<<SQL
      UPDATE users 
      SET forgottenPasswordToken=?, 
      forgottenPasswordTokenExp=?
      WHERE userId=$userId
SQL;

    $Core->Prepared($sql,'ss',array($token,$exp));

    $text=<<<TEXT
      You are receiving this email because someone used the "Forgot Password" link on the Royal Caribbean 
      toolbox.  If you did not initiate this request, you can safely ignore this email, and report it to 
      your supervisor.  If you did initiate this request, please copy the link below and paste it into the 
      URL field of your browser.  This link is valid for one hour.

      $root/forgot-password/$token


      Thank you!

TEXT;
    $html=<<<HTML
      You are receiving this email because someone used the "Forgot Password" link on the Royal Caribbean 
      toolbox.  If you did not initiate this request, you can safely ignore this email, and report it to 
      your supervisor.  If you did initiate this request, please click or copy the link below and paste it into the 
      URL field of your browser.  This link is valid for one hour.<br>
      <br>
      <a href="$root/forgot-password/$token">$root/forgot-password/$token</a><br>
      <br><br>
HTML;

    $emails=array($email);

    sendEmail("Toolbox Password Recovery",$text,$html,$emails);
    return array(
      'result'=>1
    );
  }

  function SetPrimaryEmail($Core){
    $userId=$Core->userId;
    $primary=$_POST['email'];

    $user=$Core->query("SELECT emailAddress, emailAlt FROM users WHERE userId=$userId")->fetch_object();
    if($user->emailAddress!=$primary){
      $alt=$user->emailAddress;
      $Core->Prepared("UPDATE users SET emailAddress=?, emailAlt=?, emailUpdatedByGuest=1 WHERE userId=$userId",'ss',array($primary, $alt));
    }
    return array(
      'result'=>1
    );
  }

  function ChangeUserHighlight($Core){
    $highLight=intval($_POST['highlight']);
    $Core->query("UPDATE users SET highlight=$highLight WHERE userId={$Core->userId}");
    
  }

  function VerifyPassword($Core){
    $pw=$_POST['password'];
    $pw=base64_decode($pw);
    $result=0;
    if(password_verify($pw,$Core->passwordHash)){
      $result=1;
    }

    return array(
      'result'=>$result
    );
  }

  function ChangePassword($Core){
    $password=base64_decode($_POST['password']);
    $email=$Core->emailAddress;

    $oldHash=$Core->Prepared("SELECT hashedPw FROM users WHERE emailAddress=?",'s',array($email))->fetch_object()->hashedPw;
    if(password_verify($password,$oldHash)){
      return array(
        'result'=>0,
        'html'=>"New password cannot be the same as your old password"
      );
    }


    $password=password_hash($password,PASSWORD_DEFAULT);
    $sql=<<<SQL
      UPDATE users SET hashedPw=?, forgottenPasswordToken="", forgottenPasswordTokenExp="" WHERE userId={$Core->userId}
SQL;
    $msg="";
    if($Core->passwordMode){
      $Core->passwordMode=false;
      $msg=" ";
    }
    $Core->Prepared($sql,'s',array($password));
    unset($_SESSION['passwordMode']);
    return array(
      'result'=>1,
      'html'=>"Your password has been successfully changed! You may start using it the next time you log in. $msg"
    );
  }

  function BatchImportUsers($Core){
    $temp=$_FILES['file']['tmp_name'][0];  
    $fileType=$_FILES['file']['name'][0];
    $fileType=explode(".",$fileType);
    $fileType=$fileType[sizeof($fileType)-1];
    $mtName=microtime();
    $mtName=str_replace(" ", "", $mtName);
    $mtName=str_replace(".", "", $mtName);
    $mtName="user-import-".$mtName;
    $filePath="../temp/$mtName.".$fileType;

    copy($temp,$filePath);

    echo "<pre>";
    if ($xlsx = SimpleXLSX::parse($filePath)) {
      foreach($xlsx->readRows() as $c=>$r){
        echo "C: $c R:<br>";
        var_dump($r);
        echo "<br><br>";
      }
    }
    echo"</pre>";
    //unlink($filePath);
  }
  
  function ChangeShip($Core){
    $_SESSION['shipContext']=0;
    $Core->shipContext=0;
    
    $_SESSION['sailingContext']=0;
    $Core->sailingContext=0;

    return array(
      'result'=>1
    );
  }

  function SetShipContext($Core){
    $ship=$_POST['ship'];
    $ship=intval($ship);

    if($ship==-1){
      $ship=0;
    }
    $_SESSION['shipContext']=$ship;

//     $sql=<<<SQL
//       SELECT * FROM listusers WHERE shipId=$ship AND userId={$Core->userId}
// SQL;
    //$sailingContext=$Core->query($sql)->fetch_object()->sailingId;

    // $_SESSION['sailingContext']=intval($sailingContext);
    // $Core->shipContext=$ship;
    
    return array(
      'result'=>1
    );
  }

  function SubmitRsvp($Core){
    $data=$_POST['data'];
    
    // $data=html_entity_decode($data);
    foreach($data as $field=>$val){
      // if(gettype($val)=='string'){
      //   $val=htmlentities($val);
      //   $data[$field]=$val;
      // }
      $data[$field]=htmlentities($val);
    }
    $data=json_encode($data);
    // echo "Data: ".$data;die();
    $listUsers=json_decode(json_encode($_POST['listUsers']));
    $Core->loadGuestData();
    $guestData=$Core->guestData;
    $list=$guestData->list;
    
    $sailLine="";
    foreach($list->sailingId as $sId){
      $sailing=$Core->query("SELECT * FROM sailings WHERE sailingId=$sId")->fetch_object();
      $sailDateStart=date('D. M j, Y',strtotime($sailing->sailingDateStart));
      $sailDateEnd=date('D. M j, Y',strtotime($sailing->sailingDateEnd));
      $sailLine.=$sailing->sailingLocation.": ".$sailDateStart." to ".$sailDateEnd.", ";
    }
    $sailLine=substr($sailLine,0,-2);
    $refId=$listUsers->refId;

    $sql=<<<SQL
      UPDATE rsvp SET rsvpData=?, rsvpStatus=3 WHERE userId=? AND listId=?
SQL;
    $Core->Prepared($sql,'sii', array($data, $listUsers->userId, $listUsers->listId));
    // die();
    $shipId=intval($_POST['shipId']);
    $shipName=$Core->query("SELECT shipName FROM ships WHERE shipId=$shipId")->fetch_object()->shipName;

    $data=json_decode($data);

    $first=ucfirst($data->firstName);
    $middle=ucfirst($data->middleName);
    $last=ucfirst($data->lastName);
    $Core->Prepared("UPDATE users SET firstName=?, middleName=?, lastName=? WHERE userId=?",'sssi',array($first, $middle, $last, $listUsers->userId));
   
    $emails=array();
    foreach($list->notifications as $item){

      $item=(Object) $item;
      if($item->primary || $item->rsvp){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }

    $text="";
    $html="";
    $userName=$Core->firstName." ".$Core->lastName;
    $root=$Core->root;
    foreach($emails as $item){  
      $sendList=array();
      $item=(Object) $item;  
      $sendList[]=$item->email;
      $text=<<<TEXT
Hello {$item->nameShort}:

A guest has submitted an RSVP!

List: {$list->listName}
Ship: $shipName
Sailing: $sailLine
Guest: $userName 

To approve or deny this guest, log into the Toolbox CMS by visiting $root/cms
TEXT;
      $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        A guest has submitted an RSVP!<br>
        <br>
        List: {$list->listName}<br>
        Ship: $shipName<br>
        Sailing: $sailLine<br>
        Guest: $userName <br>
        <br>
        To approve or deny this guest, log into the Toolbox CMS by visiting <a href='$root/cms'>$root/cms</a>
        <br>
        <br>
HTML;

      try{
        sendEmail('RSVP (Yes)',$text,$html,$sendList);
      }catch(Exception $ex){
        $ts=time();
        $Core->Prepared("INSERT INTO activity (entryDate, plainText) VALUES (?,?)",'ss',array($ts,$ex->getMessage()));   
      }
    }

    try{
      $Core->AddAlert(ALERT_RSVP_ACCEPT, $listUsers->userId, $list->listId, $listUsers->shipId);
    }catch(Exception $ex){
      $ts=time();
      $Core->Prepared("INSERT INTO activity (entryDate, plainText) VALUES (?,?)",'ss',array($ts,$ex->getMessage()));      
    }

    
    return array(
      'result'=>1
    );
  }

  function ReassignRsvp($Core){
    $listUsers=json_decode(json_encode($_POST['listUsers']));
    $Core->loadGuestData();
    $guestData=$Core->guestData;
    $list=$guestData->list;
    // $refId=$listUsers->refId;
    $data=$_POST['data'];

    // $data=html_entity_decode($data);
    foreach($data as $field=>$val){
      if(gettype($val)=='string'){
        $val=utf8_decode(legacy_utf8($val));
        $data[$field]=$val;
      }
    }

    // foreach($data as $key=>$item){
    //   $data[$key]=$Core->RemoveDiacritics($item);
    // }
    $data=json_decode(json_encode($data));
    

    $sql=<<<SQL
      UPDATE rsvp SET rsvpStatus=2 WHERE userId=? AND listId=?
SQL;
    $Core->Prepared($sql,'ii', array($listUsers->userId, $listUsers->listId));
    
    $sql=<<<SQL
      INSERT INTO reassigns 
        (userId,listId,shipId,firstName,lastName,media,position,emailAddress,officePhone,twitter,insta,otherSocial,notes)
      VALUES
        (?,?,?,?,?,?,?,?,?,?,?,?,?)
SQL;
    $params=array(
      $listUsers->userId,
      $listUsers->listId,
      $listUsers->shipId,
      ucfirst($data->firstName),
      ucfirst($data->lastName),
      $data->media,
      $data->position,
      $data->email,
      $data->phone,
      $data->twitter,
      $data->insta,
      $data->otherSocial,
      $data->notesSpecial
    );

    $Core->Prepared($sql,'iiissssssssss',$params);
    // public function AddAlert($category, $refId, $listId, $shipId){
    $Core->AddAlert(ALERT_RSVP_REASSIGN, $Core->insertId, $listUsers->listId, $listUsers->shipId);
    $emails=array();
    foreach($list->notifications as $item){
      $item=(Object) $item;
      if($item->primary || $item->rsvp){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }

    $text="";
    $html="";
    $userName=$Core->firstName." ".$Core->lastName;

    foreach($emails as $item){  
      $sendList=array();
      $item=(Object) $item;  
      $sendList[]=$item->email;
      $text=<<<TEXT
Hello {$item->nameShort}:

A guest has re-assigned their invitation

List: {$list->listName}
Guest: {$userName} 
Reassigned to: {$data->firstName} {$data->lastName}
Media: {$data->media}
Position: {$data->position}
Email: {$data->email}
Office Phone: {$data->phone}
Twitter: {$data->twitter}
Instagram: {$data->insta}

Other Social: {$data->otherSocial}

Notes/Special: {$data->notesSpecial}

TEXT;
      $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        A guest has reassigned their invitation<br>
        <br>
        List: {$list->listName}<br>
        Guest: {$userName} <br>
        Reassigned to: {$data->firstName} {$data->lastName}<br>
        Media: {$data->media}<br>
        Position: {$data->position}<br>
        Email: {$data->email}<br>
        Office Phone: {$data->phone}<br>
        Twitter: {$data->twitter}<br>
        Instagram: {$data->insta}<br>
        <br>
        Other Social: {$data->otherSocial}<br>
        <br>
        Notes/Special: {$data->notesSpecial}<br>      
        <br>
        <br>
HTML;
      sendEmail('RSVP (Reassigned)',$text,$html,$sendList);
    }


    return array(
      'result'=>1
    );
  }

  function DeclineRsvp($Core){
    $listUsers=json_decode(json_encode($_POST['listUsers']));
    $Core->loadGuestData();
    $guestData=$Core->guestData;
    $list=$guestData->list;
    // $refId=$listUsers->refId;
    $declineOption=intval($_POST['declineOption']);
    $data=$_POST['data'];

    // var_dump($data);die();

    foreach($data as $field=>$val){
      if(gettype($val)=='string'){
        $val=utf8_decode(legacy_utf8($val));
        $data[$field]=$val;
      }
    }
    

    $shipId=intval($_POST['shipId']);
    $listId=intval($_POST['listId']);
    
    $data=json_decode(json_encode($data));

    $rData=$data;
    $rData->specialNeeds=$data->notes;
    // unset($rData->notes);
    $rData=json_encode($rData);
    // var_dump($data);die();
    $sql=<<<SQL
      UPDATE rsvp SET rsvpStatus=2, rsvpData=? WHERE userId=? AND listId=?
SQL;
    $Core->Prepared($sql,'sii', array($rData, $listUsers->userId, $listUsers->listId));

    if($declineOption==1){
      $sql=<<<SQL
        INSERT INTO declines 
          (userId,listId,shipId,firstName,lastName,media,position,optionalNotes)
        VALUES
          (?,?,?,?,?,?,?,?)
SQL;
      $params=array(
        $listUsers->userId,
        $listId,
        $shipId,
        $data->firstName,
        $data->lastName,
        $data->media,
        $data->position,
        $data->notes
      );
      $Core->Prepared($sql,'iiisssss',$params);
    }else{
      $sql=<<<SQL
        INSERT INTO declines 
          (userId,listId,shipId,optionalNotes)
        VALUES
          (?,?,?,?)
SQL;
      $params=array(
        $listUsers->userId,       
        $listId,
        $shipId, 
        $data->notes
      );
      $Core->Prepared($sql,'iiis',$params);
    }
    $declineId=$Core->insertId;
    // public function AddAlert($category, $refId, $listId, $shipId){
    $Core->AddAlert(ALERT_RSVP_DECLINE, $declineId, $listUsers->listId, $listUsers->shipId);
    $emails=array();
    foreach($list->notifications as $item){
      $item=(Object) $item;
      if($item->primary || $item->rsvp){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }

    $text="";
    $html="";
    $userName=$Core->firstName." ".$Core->lastName;

    $optionText="";
    $optionHtml="";

    if($declineOption==1){
      $optionText=<<<TEXT
Media Outlet: {$data->media} 
Position: {$data->position}

Notes:
{$data->notes}
TEXT;
      $optionHtml=<<<HTML
        Media Outlet: {$data->media}<br>
        Position: {$data->position}<br>
        <br>
        Notes:<br>
        {$data->notes}
HTML;
    }

    foreach($emails as $item){  
      $sendList=array();
      $item=(Object) $item;  
      $sendList[]=$item->email;

      $text=<<<TEXT
Hello {$item->nameShort}:

A guest has declined their invitation

List: {$list->listName}
Guest: $userName
$optionText
TEXT;
      $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        A guest has declined their invitation<br>
        <br>
        List: {$list->listName}<br>
        Guest: {$userName} <br>
        $optionHtml
        <br>
        <br>
HTML;
      sendEmail('RSVP (No)',$text,$html,$sendList);
    }

    return array(
      'result'=>1
    );
  }

