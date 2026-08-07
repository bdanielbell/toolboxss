<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');

  require CORE_DOC_ROOT."assets/mailfunctions/mail.php";  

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



  function UpdateIR($Core){
    $data=json_decode(json_encode($_POST['data']));
    $userId=intval($_POST['userId']);
    $listId=intval($_POST['listId']);
    $shipId=intval($_POST['shipId']);
    $ts=date('Y-m-d H:i:s', time());    
    $irSelected=array();
    foreach($data->irVals as $val){
      if($val->selected){
        $irSelected[]=$val->title;
      }
    }
    $irSelected=json_encode($irSelected);
    $refId=intval($data->refId);
    if($refId==0){
      $Core->ModLog($userId,$listId,$shipId,"CREATE_INTERVIEW_REQUEST");
      $sql=<<<SQL
        INSERT INTO interview_requests
          (shipId, listId, userId, irAngle, irSelected, timeSubmitted)
        VALUES
          ($shipId, $listId, $userId, ?, ?, '$ts')
SQL;
      $Core->Prepared($sql,'ss',array($data->irAngle, $irSelected));
      $refId=$Core->insertId;
    }else{
      $Core->ModLog($userId,$listId,$shipId,"UPDATE_INTERVIEW_REQUEST");
      $sql="UPDATE interview_requests SET irAngle=?, irSelected=? WHERE refId=$refId";
      $Core->Prepared($sql,'ss',array($data->irAngle, $irSelected));
    }        

    $sql="UPDATE listusers SET lastModified='$ts' WHERE userId=$userId AND listId=$listId";
    $Core->query($sql);

    $alertId=0;
    if($alert=$Core->query("SELECT alertId FROM alerts WHERE category='interview' AND shipId=$shipId AND userId=$userId")->fetch_object()){
      $alertId=$alert->alertId;
      // $Core->query("DELETE FROM alerts WHERE alertId=$alertId");
      // $Core->query("DELETE FROM alert_not WHERE alertId=$alertId");  
      $Core->query("UPDATE alerts SET handled=1 WHERE alertId=$alertId");
    }

    return array(
      'result'=>1,
      'refId'=>$refId
    );
  }

  function UpdatePHR($Core){
    $data=json_decode(json_encode($_POST['data']));
    $userId=intval($_POST['userId']);
    $listId=intval($_POST['listId']);
    $shipId=intval($_POST['shipId']);
    $ts=date('Y-m-d H:i:s', time());        
    $refId=intval($data->refId);
    if($refId==0){
      $Core->ModLog($userId,$listId,$shipId,"CREATE_PHOTOG_REQUEST");
      $sql=<<<SQL
        INSERT INTO photography
          (shipId, listId, userId, details, timeSubmitted)
        VALUES
          ($shipId, $listId, $userId, ?, '$ts')
SQL;
      $Core->Prepared($sql,'s',array($data->details));
      $refId=$Core->insertId;
    }else{
      $Core->ModLog($userId,$listId,$shipId,"UPDATE_PHOTOG_REQUEST");
      $sql="UPDATE photography SET details=? WHERE refId=$refId";
      $Core->Prepared($sql,'s',array($data->details));
    }        

    $sql="UPDATE listusers SET lastModified='$ts' WHERE userId=$userId AND listId=$listId";
    $Core->query($sql);

    return array(
      'result'=>1,
      'refId'=>$refId
    );
  }

  function DeleteIR($Core){
    $refId=intval($_POST['refId']);
    // $sql="DELETE FROM alerts WHERE category='interview' AND refId=$refId";
    $Core->query("UPDATE alerts SET handled=1 WHERE category='interview' AND refId=$refId");
    // $Core->query($sql);

    $sql="DELETE FROM interview_requests WHERE refId=$refId";
    $Core->query($sql);

    $listId=intval($_POST['listId']);
    $userId=intval($_POST['userId']);
    $shipId=intval($_POST['shipId']);
    $ts=date('Y-m-d H:i:s', time());
    $Core->ModLog($userId,$listId,$shipId,"DELETE_INTERVIEW_REQUEST");
    $sql="UPDATE listusers SET lastModified='$ts' WHERE userId=$userId AND listId=$listId";
    $Core->query($sql);

    
    $alertId=0;
    if($alert=$Core->query("SELECT alertId FROM alerts WHERE category='interview' AND shipId=$shipId AND userId=$userId")->fetch_object()){
      $alertId=$alert->alertId;
      // $Core->query("DELETE FROM alerts WHERE alertId=$alertId");
      // $Core->query("DELETE FROM alert_not WHERE alertId=$alertId");  
      $Core->query("UPDATE alerts SET handled=1 WHERE alertId=$alertId");
    }


    return array(
      'result'=>1
    );
  }

  function DeletePHR($Core){
    $refId=intval($_POST['refId']);


    $sql="DELETE FROM photography WHERE refId=$refId";
    $Core->query($sql);

    $listId=intval($_POST['listId']);
    $userId=intval($_POST['userId']);
    $shipId=intval($_POST['shipId']);
    $ts=date('Y-m-d H:i:s', time());
    $Core->ModLog($userId,$listId,$shipId,"DELETE_PHOTOG_REQUEST");
    $sql="UPDATE listusers SET lastModified='$ts' WHERE userId=$userId AND listId=$listId";
    $Core->query($sql);

    return array(
      'result'=>1
    );
  }

  function ProcReassign($Core){

    // if($Core->userId==1){
    //   $Core->pre_dump($_POST);
    //   die();
    // }

    $r=json_decode(json_encode($_POST['reassign']));
    $listId=intval($_POST['listId']);
    $approve=$_POST['approve']==1?true:false;
    $inviteType=intval($_POST['inviteType']);
    $shipId=intval($_POST['shipId']);
    $sailingId=json_encode($_POST['sailingId']);
    
    if($approve){
      $sql="SELECT * FROM users WHERE emailAddress=?";
      if($user=$Core->Prepared($sql,'s',array($r->emailAddress))->fetch_object()){
        $userId=$user->userId;
      }else{
        $acl='{"userLevel":"USR","defaultPage":"\/","permissions":[]}';
        $sql="INSERT INTO users (firstName, lastName, emailAddress, acl, userActive) VALUES (?, ?, ?, ?, 1)";
        $Core->Prepared($sql, 'ssss', array($r->firstName, $r->lastName, $r->emailAddress, $acl));
        $userId=$Core->insertId;
      }

      if($lu=$Core->query("SELECT * FROM listusers WHERE userId=$userId AND listId=$listId")->fetch_object()){
        return array(
          'result'=>0,
          'msg'=>'This guest is already in this list.'
        );
      }
      $ts=date('Y-m-d H:i:s', time());
      $sql=<<<SQL
        INSERT INTO listusers 
          (listId, userId, shipId, sailingId, inviteType, lastModified)
        VALUES
          ($listId, $userId, $shipId, ?, $inviteType, ?)
SQL;
      $Core->Prepared($sql,'ss',array($sailingId, $ts));
      
      $sql=<<<SQL
        INSERT INTO rsvp 
          (shipId, listId, userId, rsvpStatus, rsvpData)
        VALUES
          ($shipId, $listId, $userId, 0, "{}")
SQL;
      $Core->query($sql);
    }
    
    $refId=intval($r->refId);
    $Core->query("DELETE FROM reassigns WHERE refId=$refId");

    // $Core->query("DELETE FROM alerts WHERE category='rsvpreassign' AND refId=$refId");
    $Core->query("UPDATE alerts SET handled=1 WHERE category='rsvpreassign' AND refId=$refId");

    $Core->ModLog($userId, $listId, $shipId, "REASSIGNMENT");

    return array(
      'result'=>1,
      'msg'=>"Reassignment successful"
    );
  }

  function UpdateCC($Core){
    $postVals=json_decode(json_encode($_POST));
    $refId=intval($postVals->refId);
    $luRef=intval($postVals->luRef);

    $useNew=true;
    foreach($postVals->ccVals as $val){
      if(!is_numeric($val)){
        $useNew=false;
        break;
      }
    }
    $ccVals=json_encode($postVals->ccVals);
    $ccDetails=$postVals->ccDetails;
    $userId=intval($_POST['userId']);
    $listId=intval($_POST['listId']);
    $shipId=intval($_POST['shipId']);
    $ts=date('Y-m-d H:i:s', time());

    $itemField=$useNew?"items_new":"items";
    if($refId>0){
      $Core->ModLog($userId,$listId,$shipId,"UPDATE_CONTENT_CREATION_REQUEST");
      $Core->Prepared("UPDATE content_creation SET $itemField=?, details=? WHERE refId=$refId",'ss',array($ccVals,$ccDetails));
    }else{

      $Core->ModLog($userId,$listId,$shipId,"CREATE_CONTENT_CREATION_REQUEST");
      $sql=<<<SQL
        INSERT INTO content_creation
          (userId, shipId, listId, $itemField, details, timeSubmitted)
        VALUES
          ($userId, $shipId, $listId, ?, ?, ?)
SQL;

      $Core->Prepared($sql,'sss',array($ccVals, $ccDetails, $ts));
      $refId=$Core->insertId;
      
    }

    
    $alertId=0;
    if($alert=$Core->query("SELECT alertId FROM alerts WHERE category='content' AND shipId=$shipId AND userId=$userId")->fetch_object()){
      $alertId=$alert->alertId;
      // $Core->query("DELETE FROM alerts WHERE alertId=$alertId");
      // $Core->query("DELETE FROM alert_not WHERE alertId=$alertId");  
      $Core->query("UPDATE alerts SET handled=1 WHERE alertId=$alertId");
    }

    
    $Core->Prepared("UPDATE listusers SET lastModified=? WHERE refId=$luRef",'s',array($ts));
    return array(
      'result'=>1,
      'refId'=>$refId
    );
  }

  function DeleteCC($Core){
    $postVals=json_decode(json_encode($_POST));
    $refId=intval($postVals->refId);
    $luRef=intval($postVals->luRef);
    $shipId=intval($postVals->shipId);
    $userId=intval($postVals->userId);
    $listId=intval($postVals->listId);
    $Core->ModLog($userId,$listId,$shipId,"DELETE_CONTENT_CREATION_REQUEST");
    $Core->query("DELETE FROM content_creation WHERE refId=$refId");
    $ts=date('Y-m-d H:i:s', time());
    $Core->Prepared("UPDATE listusers SET lastModified=? WHERE refId=$luRef",'s',array($ts));

    $alertId=0;
    if($alert=$Core->query("SELECT alertId FROM alerts WHERE category='content' AND shipId=$shipId AND userId=$userId")->fetch_object()){
      $alertId=$alert->alertId;
      // $Core->query("DELETE FROM alerts WHERE alertId=$alertId");
      // $Core->query("DELETE FROM alert_not WHERE alertId=$alertId");  
      $Core->query("UPDATE alerts SET handled=1 WHERE alertId=$alertId");
    }


    return array(
      'result'=>1
    );
  }

  function DeleteGuest($Core){
    //This will be done at the list level
    $post=json_decode(json_encode($_POST));
    $userId=intval($post->userId);
    $shipId=intval($post->shipId);
    $listId=intval($post->listId);
    $luRef=intval($post->luRef);

    //Remove alerts
    $Core->query("DELETE FROM alerts WHERE shipId=$shipId AND userId=$userId");

    //Remove agenda items
    $Core->query("DELETE FROM agenda_items WHERE shipId=$shipId AND userId=$userId");

    //Remove content creation
    $Core->query("DELETE FROM content_creation WHERE shipId=$shipId AND userId=$userId");

    //Remove declines
    $Core->query("DELETE FROM declines WHERE shipId=$shipId AND userId=$userId");

    //Remove immersion reqs
    $Core->query("DELETE FROM immersion_requests WHERE shipId=$shipId AND userId=$userId");

    //Remove linked guests
    $Core->query("DELETE FROM guest_links WHERE shipContext=$shipId AND (primaryId=$userId OR secondaryId=$userId)");

    //Remove interview requests
    $Core->query("DELETE FROM interview_requests WHERE shipId=$shipId AND userId=$userId");

    //Remove List users
    $Core->query("DELETE FROM listusers WHERE refId=$luRef");

    //Remove Mail Logs
    $Core->query("DELETE FROM mail_log WHERE shipId=$shipId AND userId=$userId");

    //Remove photography
    $Core->query("DELETE FROM photography WHERE shipId=$shipId AND userId=$userId");

    //Remove reassigns
    $Core->query("DELETE FROM reassigns WHERE shipId=$shipId AND userId=$userId");

    //Remove requests/changes
    $Core->query("DELETE FROM requests_changes WHERE shipId=$shipId AND userId=$userId");

    //Remove RSVP
    $Core->query("DELETE FROM rsvp WHERE shipId=$shipId AND userId=$userId");
    
    $userCount=0;
    if($userCount=intval($Core->query("SELECT COUNT(refId) AS userCount FROM listusers WHERE userId=$userId")->fetch_object()->userCount)){
      if($userCount==0 && $userId!=$Core->userId){
        //Remove User Account       
        $Core->query("DELETE FROM users WHERE userId=$userId");
      }
    }

    return array(
      'result'=>1,
      'userCount'=>$userCount
    );

  }

  function RemoveLink($Core){
    $linkFrom=intval($_POST['linkFrom']);
    $linkTo=intval($_POST['linkTo']);
    $shipId=intval($_POST['shipId']);
    $Core->query("DELETE FROM guest_links WHERE primaryId=$linkFrom OR secondaryId=$linkFrom AND shipContext=$shipId");

    $ts=date('Y-m-d H:i:s', time());
    $Core->Prepared("UPDATE listusers SET lastModified=? WHERE shipId=$shipId AND (userId=$linkFrom OR userId=$linkTo)",'s',array($ts));
    return array(
      'result'=>1
    );    
  }

  function CreateLink($Core){
    $linkFrom=intval($_POST['linkFrom']);
    $linkTo=intval($_POST['linkTo']);
    $shipId=intval($_POST['shipId']);
    $listId=intval($_POST['listId']);

    $Core->ModLog($linkFrom,$listId,$shipId,"LINKED_GUEST_ESTABLISHED_INITIATED");  
    $Core->ModLog($linkTo,$listId,$shipId,"LINKED_GUEST_ESTABLISHED_RECIPIENT");  

    $reservationNo=isset($_POST['reservationNo'])?$_POST['reservationNo']:"";
    $reservationNo2=isset($_POST['reservationNo2'])?$_POST['reservationNo2']:"";
    $stateroom=isset($_POST['stateroom'])?$_POST['stateroom']:"";
    $Core->query("DELETE FROM guest_links WHERE primaryId=$linkFrom OR secondaryId=$linkFrom AND shipContext=$shipId");
    $ts=date('Y-m-d H:i:s', time());
    $Core->Prepared("UPDATE listusers SET lastModified=? WHERE shipId=$shipId AND (userId=$linkFrom OR userId=$linkTo)",'s',array($ts));

    $sql=<<<SQL
      INSERT INTO guest_links
        (primaryId, secondaryId, shipContext)
      VALUES
        ($linkFrom, $linkTo, $shipId);
SQL;
    $Core->query($sql);
    $user=$Core->query("SELECT firstName, lastName, emailAddress FROM users WHERE userId=$linkTo")->fetch_object();
    $linkedGuest=array(
      'firstName'=>legacy_utf8($user->firstName),
      'lastName'=>legacy_utf8($user->lastName),
      'emailAddress'=>$user->emailAddress,
      'userId'=>$linkTo
    );

    $sql="UPDATE listusers SET reservationNo=?, reservationNo2=?, stateroom=? WHERE userId=$linkTo AND shipId=$shipId";
    $Core->Prepared($sql,'sss',array($reservationNo,$reservationNo2,$stateroom));

    return array(
      'result'=>1,
      'linkedGuest'=>$linkedGuest
    );
  }

  function GetFullAgenda($Core){
    $userId=intval($_POST['userId']);
    $sailId=intval($_POST['sailId']);
    $shipId=intval($_POST['shipId']);

    $agenda=$Core->GetUserAgenda($userId, $sailId, $shipId);

    return array(
      'result'=>1,
      'agenda'=>$agenda
    );
  }

  function CreateImmRequest($Core){
    $reqData=$_POST['reqData'];
    $reqStatus=intval($_POST['reqStatus']);
    $userId=intval($_POST['userId']);
    $immId=intval($_POST['immId']);
    $listId=intval($_POST['listId']);
    $shipId=intval($_POST['shipId']);

    $Core->ModLog($userId,$listId,$shipId,"IMM_REQ_CREATED");  

    $sql=<<<SQL
      INSERT INTO immersion_requests 
        (immId, userId, listId, shipId, reqStatus, reqData, checkedIn, singleApprove)
      VALUES
        ($immId, $userId, $listId, $shipId, $reqStatus, ?, "[]","[]")
SQL;

    $reqDataJson=json_encode($reqData);
    $Core->Prepared($sql,'s',array($reqDataJson));
    $reqId=$Core->insertId;

    $ir=array(
      'checkedIn'=>array(),
      'immId'=>$immId,
      'listId'=>$listId,
      'reqData'=>$reqData,
      'reqId'=>$reqId,
      'reqStatus'=>$reqStatus,
      'shipId'=>$shipId,
      'userId'=>$userId,
      "singleApprove"=>[]
    );

    $ts=date('Y-m-d H:i:s', time());
    $Core->Prepared("UPDATE listusers SET lastModified=? WHERE shipId=$shipId AND userId=$userId",'s',array($ts));

    //Return new .ir object...
    return array(
      'result'=>1,
      'ir'=>$ir
    );
  }

  function ImmersionCheckIn($Core){
    $reqId=intval($_POST['reqId']);
    $id=intval($_POST['id']);
    // $checkedIn=$_POST['checkedIn'];
    // $checkedIn[]=$id;
    // $checkedIn=json_encode($checkedIn);

    $checkedIn=array();
    if($ir=$Core->query("SELECT checkedIn FROM immersion_requests WHERE reqId=$reqId")->fetch_object()){
      $ci=$ir->checkedIn;
      $checkedIn=json_decode($ci,true);      
    }
    $checkedIn[]=$id;
    $checkedIn=json_encode($checkedIn);
    $Core->Prepared("UPDATE immersion_requests SET checkedIn=? WHERE reqId=$reqId",'s',array($checkedIn));
    
    return array(
      'result'=>1
    );
  }

  function GuestCheckin($Core){

    $refId=intval($_POST['refId']);    
    $Core->query("UPDATE listusers SET checkedIn=1 WHERE refId=$refId");

    $lu=$Core->query("SELECT * FROM listusers WHERE refId=$refId")->fetch_object();
    $Core->ModLog($lu->userId,$lu->listId,$lu->shipId,"GUEST_CHECKED_IN");  

    return array(
      'result'=>1
    );
  }

  function GetRSVPData($Core){
    $userId=intval($_POST['userId']);
    $shipId=intval($_POST['shipId']);
    $listId=intval($_POST['listId']);

    $data=$Core->query("SELECT rsvpData FROM rsvp WHERE shipId=$shipId AND userId=$userId AND listId=$listId")->fetch_object()->rsvpData;
    $data=json_decode($data);
    return array(
      'result'=>1,
      'data'=>$data
    );
  }

  function UpdateImmReq($Core){
    $reqId=intval($_POST['reqId']);
    $reqData=json_encode($_POST['reqData']);
    $reqStatus=intval($_POST['reqStatus']);

    $sql="UPDATE immersion_requests SET reqData=?, reqStatus=$reqStatus WHERE reqId=$reqId";
    $Core->Prepared($sql,'s',array($reqData));

    $data=$Core->query("SELECT * FROM immersion_requests WHERE reqId=$reqId")->fetch_object();
    $Core->ModLog($data->userId,$data->listId,$data->shipId,"IMMERSION_REQUEST_UPDATED");  
    return array(
      'result'=>1
    );
  }

  function UpdateImmersionRequest($Core){
    $listId=intval($_POST['listId']);
    $shipId=intval($_POST['shipId']);
    $listUser=(Object) $_POST['listUser'];
    $userId=intval($listUser->userId);
    $reqData=$_POST['reqData'];
    $reqData=json_encode($reqData);
    $reqStatus=intval($_POST['reqStatus']);
    $reqId=intval($_POST['reqId']);
    $immId=intval($_POST['immId']);


    if($reqId>0){
      if($reqStatus==0){
        $Core->query("DELETE FROM immersion_requests WHERE reqId=$reqId AND userId=$userId");
        $Core->ModLog($userId,$listId,$shipId,"IMMERSION_REQUEST_DELETED"); 
        return array(
          'result'=>1,
          'reqId'=>0
        );
      }
      $sql=<<<SQL
        UPDATE immersion_requests SET 
          reqStatus=$reqStatus,
          reqData=?    
        WHERE userId=$userId AND reqId=$reqId
SQL;
      $Core->Prepared($sql,'s',array($reqData));
      $Core->ModLog($userId,$listId,$shipId,"IMMERSION_REQUEST_UPDATED");  

      return array(
        'result'=>1,
        'reqId'=>$reqId
      );
    }else{
      if($reqStatus==0){
        return array(
          'result'=>1
        );
      }
      $sql=<<<SQL
        INSERT INTO immersion_requests 
        (immId, userId, listId, shipId, reqStatus, reqData, checkedIn, singleApprove)
        VALUES 
        ($immId, $userId, $listId, $shipId, $reqStatus, ?, '[]','[]')
SQL;
      $Core->Prepared($sql,'s',array($reqData));
      $reqId=$Core->insertId;
      $Core->ModLog($userId,$listId,$shipId,"IMMERSION_REQUEST_CREATED");  
      
      return array(
        'result'=>1,
        'reqId'=>$reqId
      );
    }
  }

  function UpdateBooking($Core){
    $listUser=json_decode(json_encode($_POST['listUser']));    
    $listId=intval($listUser->listId);
    $allowWelcome=($Core->query("SELECT welcomeLetters FROM lists WHERE listId=$listId")->fetch_object()->welcomeLetters==1?true:false);
    $userId=intval($listUser->userId);
    $sendWelcome=intval($_POST['sendWelcome']);
    $shipId=intval($_POST['shipId']);
    $Core->ModLog($userId,$listId,$shipId,"BOOKING_UPDATED");  
    $ts=date('Y-m-d H:i:s', time());

    $sql=<<<SQL
      UPDATE listusers 
        SET reservationNo=?,
        reservationNo2=?,
        stateroom=?,
        lastModified='$ts'
        WHERE userId=$userId AND listId=$listId
SQL;    
    $filter='sss';
    $params=array(
      $listUser->reservationNo,
      $listUser->reservationNo2,
      $listUser->stateroom,  
    );
    $Core->Prepared($sql,$filter,$params);
    if(isset($listUser->linkedGuest->userId)){
      $guestId=intval($listUser->linkedGuest->userId);
      if($guestId>0){
        $Core->Prepared("UPDATE listusers SET reservationNo=?, reservationNo2=?, stateroom=? WHERE userId=$guestId AND shipId=$shipId",'sss',array($listUser->reservationNo, $listUser->reservationNo2, $listUser->stateroom));
      }
    }
    
    //Welcome Letters
    if($sendWelcome==1 && $allowWelcome){
      $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")
        ->fetch_object();
      $html="";
      $text="";
      $list->subjectWelcome=base64_decode($list->subjectWelcome);
      $subject=$list->subjectWelcome;
      $tempIds=json_decode($list->templateWelcome);
      $templates=array();
      foreach($tempIds as $tempId){
        $tempRes=$Core->query("SELECT templateDataHtml, templateDataText FROM templates WHERE templateId=$tempId");
        while($t=$tempRes->fetch_object()){
          array_push($templates,array(
            'html'=>base64_decode($t->templateDataHtml),
            'text'=>base64_decode($t->templateDataText)
          ));
        }
      }
      foreach($templates as $temp){
        $html.=$temp['html'];
        $text.=$temp['text'];
      }

      $list->sailingId=json_decode($list->sailingId);
      $list->sailing=array();

      foreach($list->sailingId as $sId){
        $list->sailing[]=$Core->query("SELECT * FROM sailings WHERE sailingId=$sId")
          ->fetch_object();
      }

      $mailingList=array($userId);
      if($guestId>0){
        $mailingList[]=$guestId;
      }
      foreach($mailingList as $uId){
        $list->user=$Core->Prepared("SELECT * FROM users WHERE userId=?",'i',array($uId))
        ->fetch_object();
        $list->listUser=$Core->Prepared("SELECT * FROM listusers WHERE userId=? AND shipId={$list->shipId}",'i',array($uId))
        ->fetch_object();
        $htmlRes=$Core->MailVariables($html,$list);
        $textRes=$Core->MailVariables($text,$list);
        $subjectRes=$Core->MailVariables($subject,$list);

        $Core->ModLog($userId,$listId,$shipId,"WELCOME_LETTER_SENT_TO::".$list->user->emailAddress); 

        sendEmail($subjectRes, $textRes, $htmlRes, array($list->user->emailAddress));
        $time=time();
        $sql=<<<SQL
          INSERT INTO mail_log
          (userId,listId,mailType,shipId,sendTime, toName, toAddress, messageText) VALUES(
            $userId,$listId,2,$shipId,$time,"",{$list->user->emailAddress},$html
          )
SQL;
        $Core->query($sql);
      } 
    }
    return array(
      'result'=>1
    );
  }

  
  function UpdateFlightCon($Core){
    $listUser=json_decode(json_encode($_POST['listUser']));

    $listId=intval($_POST['listId']);
    $userId=intval($listUser->userId);
    $shipId=intval($listUser->shipId);

    $ts=date('Y-m-d H:i:s', time());
    $Core->Prepared("UPDATE listusers SET lastModified=? WHERE shipId=$shipId AND userId=$userId",'s',array($ts));

    $Core->ModLog($userId,$listId,$shipId,"FLIGHT_CONFIRMATION_UPDATED"); 
    
    $sql=<<<SQL
      UPDATE listusers 
        SET 
        flightNumber=?,
        departureAirport=?,
        departureTime=?,
        arrivalAirport=?,
        arrivalTime=?,
        addInfo=?
        WHERE userId=$userId AND listId=$listId
SQL;
    $filter='ssssss';
    $params=array(
      $listUser->flightNumber,   
      $listUser->departureAirport,
      $listUser->departureTime,
      $listUser->arrivalAirport,
      $listUser->arrivalTime,
      $listUser->addInfo      
    );
    $Core->Prepared($sql,$filter,$params);
    $guestId=0;

    if(isset($listUser->linkedGuest->userId)){
      $guestId=intval($listUser->linkedGuest->userId);
      if($guestId>0){
        $Core->Prepared("UPDATE listusers SET reservationNo=?, reservationNo2=?, stateroom=? WHERE userId=$guestId AND shipId=$shipId",'sss',array($listUser->reservationNo, $listUser->reservationNo2, $listUser->stateroom));
      }
    }

    return array(
      'result'=>1
    );
  }


  function UpdateBookingOnly($Core){
    $listUser=json_decode(json_encode($_POST['listUser']));

    $listId=intval($_POST['listId']);
    $userId=intval($listUser->userId);
    $shipId=intval($listUser->shipId);
    $Core->ModLog($userId,$listId,$shipId,"BOOKING_UPDATED"); 
    $ts=date('Y-m-d H:i:s', time());
    $Core->Prepared("UPDATE listusers SET lastModified=? WHERE shipId=$shipId AND userId=$userId",'s',array($ts));
    
    $sql=<<<SQL
      UPDATE listusers 
        SET reservationNo=?,
        reservationNo2=?,
        stateroom=?
        WHERE userId=$userId AND listId=$listId
SQL;
    $filter='sss';
    $params=array(
      $listUser->reservationNo,
      $listUser->reservationNo2,
      $listUser->stateroom     
    );
    $Core->Prepared($sql,$filter,$params);
    $guestId=0;

    if(isset($listUser->linkedGuest->userId)){
      $guestId=intval($listUser->linkedGuest->userId);
      if($guestId>0){
        $Core->Prepared("UPDATE listusers SET reservationNo=?, reservationNo2=?, stateroom=? WHERE userId=$guestId AND shipId=$shipId",'sss',array($listUser->reservationNo, $listUser->reservationNo2, $listUser->stateroom));
      }
    }
    
    $sendWelcome=(intval($_POST['sendWelcome'])==1?true:false);
    if($sendWelcome){      
      $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")
      ->fetch_object();
      $html="";
      $text="";
      $list->subjectWelcome=base64_decode($list->subjectWelcome);
      $subject=$list->subjectWelcome;
      $tempIds=json_decode($list->templateWelcome);
      $templates=array();
      foreach($tempIds as $tempId){
        $tempRes=$Core->query("SELECT templateDataHtml, templateDataText FROM templates WHERE templateId=$tempId");
        while($t=$tempRes->fetch_object()){
          array_push($templates,array(
            'html'=>base64_decode($t->templateDataHtml),
            'text'=>base64_decode($t->templateDataText)
          ));
        }
      }
      foreach($templates as $temp){
        $html.=$temp['html'];
        $text.=$temp['text'];
      }

      $list->sailingId=json_decode($list->sailingId);
      $list->sailing=array();
      foreach($list->sailingId as $sId){
        $list->sailing[]=$Core->query("SELECT * FROM sailings WHERE sailingId=$sId")
          ->fetch_object();
      }
      $mailList=array($userId);

      if($guestId>0){
        $mailList[]=$guestId;
      }
      
      foreach($mailList as $uId){
        $list->user=$Core->Prepared("SELECT * FROM users WHERE userId=?",'i',array($uId))
        ->fetch_object();
        $list->listUser=$Core->Prepared("SELECT * FROM listusers WHERE userId=? AND shipId=$shipId",'i',array($uId))
        ->fetch_object();     

        $htmlRes=$Core->MailVariables($html,$list);
        $textRes=$Core->MailVariables($text,$list);
        $subjectRes=$Core->MailVariables($subject,$list);
        $Core->ModLog($userId,$listId,$shipId,"WELCOME_LETTER_SENT_TO::".$list->user->emailAddress); 
        sendEmail($subjectRes, $textRes, $htmlRes, array($list->user->emailAddress));
        $sql=<<<SQL
          INSERT INTO mail_log
          (userId,listId,mailType,shipId) VALUES(
            $userId,$listId,2,$shipId
          )
SQL;
        $Core->query($sql);
      }
    }
    $sql="UPDATE listusers SET lastModified=? WHERE userId=$userId AND listId=$listId AND shipId=$shipId";
    $Core->Prepared($sql,'s',array(date('Y-m-d H:i:s',time())));
    return array(
      'result'=>1
    );
  }

  function UpdateFlightPrefs($Core){
    $listUser=$_POST['listUser'];
    // $listUser=json_decode(json_encode($_POST['listUser']));
    $listId=intval($_POST['listId']);
    
    
    $filter=array(      
      "inboundAirport",
      "outboundAirport",
      "inboundFlight",
      "outboundFlight",
      "loyaltyNumber",
      "seatPreference",
      "other"
    );
    $rBase=RsvpBase();

    foreach($listUser['rsvp']['rsvpData'] as $key=>$item){
      if(!in_array($key,$filter)){
        unset($listUser['rsvp']['rsvpData'][$key]);
      }
    }
    
    $userId=intval($listUser['userId']);    
    // $rsvp=json_encode($listUser->rsvp->rsvpData);

    $rData=$Core->query("SELECT rsvpData FROM rsvp WHERE userId=$userId AND listId=$listId")->fetch_object()->rsvpData;
    // $rData=legacy_utf8($rData);
    $rData=json_decode($rData,true);

    foreach($rData as $field=>$val){
      if(in_array($field,$filter)){
        $rData[$field]=$listUser['rsvp']['rsvpData'][$field];
      }
    }

    foreach($rBase as $field=>$def){
      if(!isset($rData[$field])){
        $rData[$field]=$def;
      }
    }
    
    $rsvp=json_encode($rData);

    $sql="UPDATE rsvp SET rsvpData=? WHERE userId=$userId AND listId=$listId";
    $Core->Prepared($sql,'s',array($rsvp));
    $sql="UPDATE listusers SET lastModified=? WHERE userId=$userId AND listId=$listId";
    $Core->Prepared($sql,'s',array(date('Y-m-d H:i:s',time())));

    $shipId=$Core->query("SELECT shipId FROM listusers WHERE userId=$userId AND listId=$listId")->fetch_object()->shipId;
    $Core->ModLog($userId,$listId,$shipId,"FLIGHT_PREFS_UPDATED"); 
    

    return array(
      'result'=>1
    );
  }

  function UpdateRSVP($Core){
    $listUser=json_decode(json_encode($_POST['listUser']));
    $listId=intval($_POST['listId']);
    $userId=intval($listUser->userId);
    

    $filter=array(
      "inboundAirport",
      "outboundAirport",
      "inboundFlight",
      "outboundFlight",
      "loyaltyNumber",
      "seatPreference",
      "other"
    );

    $rBase=RsvpBase();

    $listUser=$_POST['listUser'];
    foreach($listUser['rsvp']['rsvpData'] as $key=>$item){
      if(in_array($key,$filter)){
        unset($listUser['rsvp']['rsvpData'][$key]);
      }
    }
    if($Core->userId==1){
      // echo "Result::";
      // $Core->pre_dump($listUser['rsvp']['rsvpData']);
      // die();
    }    
    $userId=intval($listUser['userId']);    
    // $rsvp=json_encode($listUser->rsvp->rsvpData);

    $rData=$Core->query("SELECT rsvpData FROM rsvp WHERE userId=$userId AND listId=$listId")->fetch_object()->rsvpData;
    // $rData=legacy_utf8($rData);

    $rData=json_decode($rData,true);
    if(!is_array($rData)){
      $rData=array();
    }

    foreach($rData as $field=>$val){
      if(!in_array($field,$filter)){
        $rData[$field]=$listUser['rsvp']['rsvpData'][$field];
      }
    }
    foreach($rBase as $field=>$def){
      if(!isset($rData[$field])){
        $rData[$field]=$def;
      }
    }
    $rsvp=json_encode($rData);
    // echo $rsvp;die();

    $sql="UPDATE rsvp SET rsvpData=? WHERE userId=$userId AND listId=$listId";
    $Core->Prepared($sql,'s',array($rsvp));
    $sql="UPDATE listusers SET lastModified=? WHERE userId=$userId AND listId=$listId";
    $Core->Prepared($sql,'s',array(date('Y-m-d H:i:s',time())));

    $shipId=$Core->query("SELECT shipId FROM lists WHERE listId=$listId")->fetch_object()->shipId;
    $Core->ModLog($userId,$listId,$shipId,"ADMIN_NOTES_UPDATED"); 
    return array(
      'result'=>1
    );
  }

  function SetAssigns($Core){
    // $newSailings=json_encode($_POST['newSailings']);
    $listId=intval($_POST['newList']);
    $luRef=intval($_POST['luRef']);
    $oldList=intval($_POST['oldList']);
    $userId=intval($_POST['userId']);
    $sailingId=json_decode($Core->query("SELECT sailingId FROM lists WHERE listId=$listId")->fetch_object()->sailingId);
    $sailingId=json_encode($sailingId);    
    $ts=date('Y-m-d H:i:s', time());
  
    $sql="UPDATE listusers SET listId=$listId, sailingId=?, lastModified=? WHERE refId=$luRef";
    $Core->Prepared($sql,'ss',array($sailingId,$ts));
    $sql="UPDATE rsvp SET listId=$listId WHERE userId=$userId AND listId=$oldList";
    $Core->query($sql);

    $shipId=intval($Core->query("SELECT shipId FROM lists WHERE listId=$listId")->fetch_object()->shipId);
    $Core->query("DELETE FROM guest_links WHERE (primaryId=$userId OR secondaryId=$userId) AND shipContext=$shipId");


    $Core->ModLog($userId,$listId,$shipId,"ASSIGNED_FROM_LISTID_[$oldList]_TO_[$listId]"); 
    return array(
      'result'=>1
    );
  }

  function UpdateGeneral($Core){
    $listUser=json_decode(json_encode($_POST['listUser']));
    $listId=intval($_POST['listId']);
    $userId=intval($listUser->userId);

    $email=strtolower($listUser->user->emailAddress);
    $alt=strtolower($listUser->user->emailAlt);
    $sql=<<<SQL
      SELECT COUNT(userId) AS resCount 
      FROM users 
      WHERE (emailAddress=? OR emailAlt=?) AND userId!=$userId
SQL;
    $resCount=intval($Core->Prepared($sql,'ss',array($email,$email))->fetch_object()->resCount);
    if($resCount!=0){
      return array(
        'result'=>0,
        'msg'=>'The primary email address you selected is already in use by another account.'
      );
    }    
    $sql=<<<SQL
      SELECT COUNT(userId) AS resCount 
      FROM users 
      WHERE (emailAddress=? OR emailAlt=? AND emailAlt !='') AND userId!=$userId
SQL;
    $resCount=intval($Core->Prepared($sql,'ss',array($alt,$alt))->fetch_object()->resCount);
    if($resCount!=0){
      return array(
        'result'=>0,
        'msg'=>'The alternate email address you selected is already in use by another account.'
      );
    }

    // $Core->query("DELETE FROM alerts WHERE listId=$listId AND userId=$userId AND category='rsvpaccept'");
    $Core->query("UPDATE alerts SET handled=1 WHERE listId=$listId AND userId=$userId AND category='rsvpaccept'");
    $rsvpStatus=intval($listUser->rsvp->rsvpStatus);

    $params=array(
      $listUser->user->firstName,
      $listUser->user->middleName,
      $listUser->user->lastName,
      $listUser->user->emailAddress,
      $listUser->user->emailAlt  
    );
    $filter="sssss";
    $Core->Prepared("UPDATE users SET firstName=?, middleName=?, lastName=?, emailAddress=?, emailAlt=? WHERE userId=$userId", $filter, $params);
    // echo "UPDATE rsvp SET rsvpStatus=$rsvpStatus WHERE userId=$userId AND listId=$listId";die();
    $Core->query("UPDATE rsvp SET rsvpStatus=$rsvpStatus WHERE userId=$userId AND listId=$listId");
    $sql="UPDATE listusers SET lastModified=? WHERE userId=$userId AND listId=$listId";
    $Core->Prepared($sql,'s',array(date('Y-m-d H:i:s',time())));

    $listUser=$_POST['listUser'];
    // $listUser=json_decode(json_encode($_POST['listUser']));
    $listId=intval($_POST['listId']);    

    $filter=array(
      "inboundAirport",
      "outboundAirport",
      "inboundFlight",
      "outboundFlight",
      "loyaltyNumber",
      "seatPreference",
      "other"
    );

    $rBase=RsvpBase();

    foreach($listUser['rsvp']['rsvpData'] as $key=>$item){
      if(in_array($key,$filter)){
        unset($listUser['rsvp']['rsvpData'][$key]);
      }
    }
    
    $userId=intval($listUser['userId']);    
    // $rsvp=json_encode($listUser->rsvp->rsvpData);

    $rData=$Core->query("SELECT rsvpData FROM rsvp WHERE userId=$userId AND listId=$listId")->fetch_object()->rsvpData;
    // $rData=legacy_utf8($rData);

    $rData=json_decode($rData,true);
    if(!is_array($rData)){
      $rData=array();
    }

    foreach($rData as $field=>$val){
      if(!in_array($field,$filter)){
        $rData[$field]=$listUser['rsvp']['rsvpData'][$field];
      }
    }
    foreach($rBase as $field=>$def){
      if(!isset($rData[$field])){
        $rData[$field]=$def;
      }
    }
    $rsvp=json_encode($rData);
    // echo $rsvp;die();

    $sql="UPDATE rsvp SET rsvpData=? WHERE userId=$userId AND listId=$listId";
    $Core->Prepared($sql,'s',array($rsvp));
    $sql="UPDATE listusers SET lastModified=? WHERE userId=$userId AND listId=$listId";
    $Core->Prepared($sql,'s',array(date('Y-m-d H:i:s',time())));

    $shipId=$Core->query("SELECT shipId FROM lists WHERE listId=$listId")->fetch_object()->shipId;
    $Core->ModLog($userId,$listId,$shipId,"GENERAL_INFO_UPDATED"); 
    return array(
      'result'=>1
    );
  }

  function RsvpBase(){
    return array(
      "firstName"=>'',
      "middleName"=>'',
      "lastName"=>'',
      "prefName"=>'',
      "citizenship"=>'',
      "passport"=>'',
      "dob"=>'',
      "sailingSelect"=>'[]',
      "gender"=>'',
      "guest"=>'No',
      "restrictions"=>'No',
      "restrictionDetail"=>'',
      "guestFirstName"=>'',
      "guestMiddleName"=>'',
      "guestLastName"=>'',
      "guestCitizenship"=>'',
      "guestPassport"=>'',
      "guestDob"=>'',
      "guestGender"=>'',
      "guestEmail"=>'',
      "guestGender"=>'',
      "guestRestrictions"=>'No',
      "guestRestrictionDetail"=>'',
      "guestEmailAlt"=>'',
      "guestMobile"=>'',
      "guestWork"=>'',
      "guestInsta"=>'',
      "guestTwitter"=>'',
      "outboundFlight"=>'No',
      "inboundFlight"=>'No',
      "outboundAirport"=>'',
      "inboundAirport"=>'',
      "seatPreference"=>'',
      "loyaltyNumber"=>'',
      "other"=>'',
      "specialNeeds"=>'',
      "media"=>'',
      "position"=>'',
      "email"=>'',
      "emailAlt"=>'',
      "mobile"=>'',
      "work"=>'',
      "twitter"=>'',
      "insta"=>'',
      "otherSocial"=>'',
      "storyAngle"=>'',
      "specialTransfer"=>'',
      "hotelNeeded"=>'',
      "diningPrefs"=>'',
      "specialAccommodations"=>'',
      "specialActivities"=>'',
    );

  }

  function UpdateGuest($Core){

    //Keep an eye on sailing choice!
  }

  function SingleAddGuest($Core){

    $listId=$_POST['listId'];
    $shipId=$_POST['shipId'];
    $guestData=$_POST['guestData'];
    $sailingId=json_encode($_POST['sailingId']);



    $sailingId=$Core
      ->Prepared("SELECT * FROM lists WHERE listId=?",'s',array($listId))
      ->fetch_object()
      ->sailingId;

    $userId=0;
    if($user=$Core->Prepared("SELECT * FROM users WHERE emailAddress=? OR emailAlt=?",'ss',array($guestData['emailAddress'], $guestData['emailAddress']))->fetch_object()){      
      $userId=$user->userId;      
      if($Core->Prepared("SELECT * FROM listusers WHERE userId=? AND shipId=?", 'ii', array($userId, $shipId))->num_rows>0){
        return array(
          'result'=>0,
          'msg'=>"Guest already exists and is on a different list for this ship: Guest not added."
        );
      }
    }

    if($userId==0){
      $sql=<<<SQL
        INSERT INTO users 
          (firstName, middleName, lastName, emailAddress, emailAlt, acl, userActive)
        VALUES
          (?,?,?,?,?,?,1)
SQL;
      
      $Core->Prepared($sql,'ssssss',array(
        $guestData['firstName'],
        $guestData['middleName'],
        $guestData['lastName'],        
        $guestData['emailAddress'],
        $guestData['emailAlt'],
        json_encode(array(
          'userLevel'=>'USR',
          'defaultPage'=>"/",
          'permissions'=>array()
        ))        
      ));
      $userId=$Core->insertId;
    }else{
      $sql=<<<SQL
        UPDATE users SET firstName=?, lastName=? WHERE userId=$userId
SQL;
      $Core->Prepared($sql,'ss',array($guestData['firstName'],$guestData['lastName']));
    }

    if($userId<0){
      return array(
        'result'=>0,
        'msg'=>'Internal error! Please report to development.'
      );
    }
    $sql=<<<SQL
      INSERT INTO listusers
        (shipId, listId, userId, sailingId, inviteType)
      VALUES
        (?,?,?,?,1)
SQL;
    $Core->Prepared($sql,'iiis',array($shipId,$listId,$userId,$sailingId));

    $shipId=intval($shipId);
    $listId=intval($listId);
    $shipId=intval($shipId);
    $stat=intval($guestData['listStatus']);
    $sql=<<<SQL
      INSERT INTO rsvp
        (shipId, listId, userId, rsvpStatus, rsvpData)
      VALUES
        ($shipId, $listId, $userId, $stat,"[]")
SQL;
    $Core->query($sql);

    $Core->ModLog($userId, $listId, $shipId, "ADDED_BY_SINGLE_ADD");
    // $Core->Prepared($sql,'iiii', array($shipId,$listId,$userId,intval($guestData['listStatus'])));

    return array(
      'result'=>1
    );
  }

function file_get_contents_utf8($fn) {
     $content = file_get_contents($fn);
      return mb_convert_encoding($content, 'UTF-8',
          mb_detect_encoding($content, 'UTF-8, ISO-8859-1', true));

}


  function BatchAddGuests($Core){
    // mb_internal_encoding('UTF-8');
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

    $guestData=array();
    $dataSet=array();
    $fileHandle=fopen($filePath,"r");
    // $fileData=fread($fileHandle, filesize($filePath));
    $fileData=file_get_contents_utf8($filePath);
   
    fclose($fileHandle);
    unlink($filePath);

    $fileData=explode("\r\n",$fileData);
    $guestData=array();
    foreach($fileData as $index=>$row){
      // $row=preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $row);
      $row=trim($row, "\xEF\xBB\xBF");
      $row=explode(",",$row);
      $tempArr=array(
        "firstName"=>"",
        "lastName"=>"",
        "emailAddress"=>"",
        "outlet"=>""
      );
      
      foreach($row as $key=>$value){

        // $value = preg_replace('/[ï»¿]/', '', $value);
        switch($key){
          case 0:
            // if(mb_check_encoding($value)){
              // mb_convert_encoding($value, 'UTF-8', mb_list_encodings());
            // }
            // $value=legacy_utf8($value);
            $tempArr['firstName']=trim($value);            
            break;
          case 1:
            // if(mb_check_encoding($value)){
              // mb_convert_encoding($value, 'UTF-8', mb_list_encodings());
            // }
            // $value=legacy_utf8($value);
            $tempArr['lastName']=trim($value);
            break;
          case 2:
            $tempArr['emailAddress']=strtolower(trim($value));
            break;
          case 3:
            $tempArr["outlet"]=trim($value);
          default:
            break;
        }
      }
      $guestData[]=$tempArr;
    }

    $c=0;
    if (is_array($guestData)) {      
      foreach($guestData as $index=>$r){
        if(!is_array($r)){
          return array(
            'result'=>0,
            'msg'=>"Invalid data; no fields detected.  File is likely corrupt"
          );
        }
        $selected=1;
        $hasWarning=false;
        $hasError=false;
        $hasDupe=false;
        
        if (!filter_var($r['emailAddress'], FILTER_VALIDATE_EMAIL)){
          $hasError=true;
        }else{
          foreach($dataSet as $index=>$item){

            $item['emailAddress']=trim(strtolower($item['emailAddress']));
            $dataSet[$index]['emailAddress']=$item['emailAddress'];
            if($item['emailAddress']==$r['emailAddress']){
              $hasDupe=true;
              $dataSet[$index]['hasDupe']=true;                          
            }
          }
          
        }
        
        foreach($r as $field=>$value){
          if($value==""){
            $hasWarning=true;
          }
        }

        if($hasWarning||$hasError||$hasDupe){
          $selected=0;
        }
        $emptyTest=implode('',$r);
        if($emptyTest!=""){
          $data=array(
            'import'=>$selected,
            'firstName'=>$r['firstName'],
            'lastName'=>$r['lastName'],
            'emailAddress'=>$r['emailAddress'],
            'outlet'=>$r['outlet'],
            'hasWarning'=>$hasWarning,
            'hasError'=>$hasError,
            'hasDupe'=>$hasDupe,
            'importResults'=>array(),
            'editMode'=>array(
              "firstName"=>false,
              "lastName"=>false,
              "emailAddress"=>false,
              "outlet"=>false 
            )
          );
          $dataSet[]=$data;
          $c++;
        }
      }
    }else{
      return array(
        'result'=>0,
        'msg'=>"Could not read/parse CSV"
      );
    }

    return array(
      'result'=>1,
      'guestData'=>$dataSet
    );
  }

  function ImportBatchData($Core){
    $data=$_POST['guestData'];
    foreach($data as $key=>$item){
        // $item['firstName']=preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $item['firstName']);
        // $item['lastName']=preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $item['lastName']);
        // $item['firstName']=preg_replace('ï»¿', '', $item['firstName']);
        // $item['lastName']=preg_replace('ï»¿', '', $item['lastName']);
        $item['firstName']=trim($item['firstName'], "\xEF\xBB\xBF");
        $item['lastName']=trim($item['lastName'], "\xEF\xBB\xBF");
        $item['outlet']=trim($item['outlet'], "\xEF\xBB\xBF");
        $data[$key]=$item;
    }
    // $Core->pre_dump($data);die();
    $listId=$_POST['listId'];
    $shipId=$_POST['shipId'];
    $sailingId=json_encode($_POST['sailingId']);
    $inviteType=$_POST['inviteType'];
    
    $results=array();
    $foundInUsers=array();
    $foundInShip=array();
    $sql=<<<SQL
      SELECT u.*, lu.shipId, lu.listId, lu.userId AS listUserId FROM users AS u 
      LEFT JOIN listusers AS lu 
      ON u.userId=lu.userId WHERE
      lu.shipId=? AND (
SQL;
    $filter="i";
    $param=array($shipId);
    foreach($data as $key=>$item){
      $item['emailAddress']=trim(strtolower($item['emailAddress']));      
      $sql.="emailAddress=? OR ";
      $filter.='s';
      $param[]=$item['emailAddress'];
    }
    $sql=substr($sql,0,-4);
    $sql.=")";

    $check=$Core->Prepared($sql,$filter,$param);
    while($user=$check->fetch_object()){
      $foundInShip[]=$user->emailAddress;
    }

    foreach($data as $key=>$item){
      $item['emailAddress']=trim(strtolower($item['emailAddress']));
      if(!in_array($item['emailAddress'], $foundInShip)){
        $sql="SELECT * FROM users WHERE emailAddress=?";
        $check=$Core->Prepared($sql,'s',array($item['emailAddress']));
        if($check->num_rows>0){
          $foundInUsers[]=$item['emailAddress'];
          $user=$check->fetch_object();
        }
      }      
    }

    foreach($data as $key=>$item){
      $email=trim(strtolower($item['emailAddress']));

      $addToUsers=true;
      $addToList=true;
      $userId=0;
      if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $results[]=array(
          'emailAddress'=>$email,
          'imported'=>false,
          'assignedToList'=>false,
          'msg'=>'Invalid email address'
        );
        $addToList=false;
        $addToUsers=false;
      }

      if(in_array($email,$foundInUsers)){
        $results[]=array(
          'emailAddress'=>$email,
          'imported'=>false,
          'assignedToList'=>true,
          'msg'=>'Guest exists in system already, added to current list successfully'
        );
        $addToUsers=false;
      }
      if(in_array($email,$foundInShip)){
        $results[]=array(
          'emailAddress'=>$email,
          'imported'=>false,
          'assignedToList'=>false,
          'msg'=>'Guest exists in system and is already assigned to a different list for this ship'
        );
        $addToUsers=false;
        $addToList=false;
      }

      if($addToUsers && $addToList){
        $results[]=array(
          'emailAddress'=>$email,
          'imported'=>true,
          'assignedToList'=>true,
          'msg'=>'Guest successfully imported and added to list'
        );
      }

      if($addToUsers){
        $sql=<<<SQL
          INSERT INTO users 
            (firstName,lastName,emailAddress,acl,userActive)
            VALUES
            (?,?,?,'{"userLevel":"USR","defaultPage":"\/","permissions":[]}',1)
SQL;  
        
        // $item['firstName']=preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $item['firstName']);
        // $item['lastName']=preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $item['lastName']);
        // $item['firstName']=trim($item['firstName'], "\xEF\xBB\xBF");
        // $item['lastName']=trim($item['lastName'], "\xEF\xBB\xBF");

        $Core->Prepared($sql,'sss',array($item['firstName'],$item['lastName'],$email));
        $userId=$Core->insertId;
      }else{
        // $item['firstName']=preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $item['firstName']);
        // $item['lastName']=preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $item['lastName']);
        // $item['firstName']=trim($item['firstName'], "\xEF\xBB\xBF");
        // $item['lastName']=trim($item['lastName'], "\xEF\xBB\xBF");
        
        $sql="SELECT * FROM users WHERE emailAddress=?";
        $user=$Core->Prepared($sql,'s',array($email))->fetch_object();
        $userId=$user->userId;
        $sql="UPDATE users SET firstName=?, lastName=? WHERE userId=$userId";
        $Core->Prepared($sql,'ss',array($item['firstName'],$item['lastName']));
      }

      if($addToList){
        $sql=<<<SQL
          INSERT INTO listusers
          (listId,userId,shipId,sailingId,inviteType)
          VALUES
          (?,?,?,?,?)
SQL;
        $Core->Prepared($sql,'iiisi',array($listId,$userId,$shipId,$sailingId,$inviteType));
        $media=(Object)array(
          "media"=>$item["outlet"]
        );
        $media=json_encode($media);
        
        $sql=<<<SQL
        INSERT INTO rsvp
          (shipId, listId, userId, rsvpStatus, rsvpData)
        VALUES
          (?,?,?,0,?)
  SQL;
        $Core->Prepared($sql,'iiis', array($shipId,$listId,$userId,$media));
        $Core->ModLog($userId, $listId, $shipId, "IMPORTED_BY_BATCH");
      }    
    }

    return array(
      'result'=>1,
      'importResults'=>$results
    );
  }