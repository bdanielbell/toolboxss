<?php 
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');
require CORE_DOC_ROOT."assets/mailfunctions/mail.php";


  function InterviewRequest($Core){
    $list=json_decode(json_encode($_POST['list']));    
    $list->notifications=json_decode(json_encode($list->notifications));
    $userId=$Core->userId;
    $listId=intval($list->listId);

    $sailingText=$list->sailing[0]->sailingDateStartF." - ".$list->sailing[0]->sailingDateEndF;

    $shipId=intval($list->shipId);
    $userName=$Core->firstName." ".$Core->lastName;
    $irAngle=$_POST['irAngle'];
    $selected=$_POST['irSelected'];
    $selJson=json_encode($selected);
    $shipRes=$Core->query("SELECT * FROM ships WHERE shipId=$shipId");
    $s=$shipRes->fetch_object();
    $shipName=$s->shipName;
    $shipData=$s->shipData;
    $shipData=json_decode($shipData);

    $sql=<<<SQL
      INSERT INTO interview_requests
        (shipId, listId, userId, irAngle, irSelected, booked)
      VALUES
        ($shipId, $listId, $userId, ?, ?,"[]")
SQL;

    $Core->Prepared($sql,'ss',array($irAngle,$selJson));
    $Core->AddAlert(ALERT_INTERVIEW, $Core->insertId, $listId, $shipId);

    $emails=array();
    foreach($list->notifications as $item){
      $item=json_decode(json_encode($item));
      if($item->primary || $item->interview){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }

    $modTitle="interview";    
    $angleTitle="Interview Angle";
    if(isset($shipData->interviewAltMailTitle)){
      $modTitle=$shipData->interviewAltMailTitle;
      $angleTitle="Request";
    }
    $modTitleUC=ucfirst($modTitle);

    $selText="";
    $selHtml="";
    foreach($selected as $item){      
      $selText.=" -".$item."\n";
      $selHtml.="<li>$item</li>";
    }

    $sendList=array();
    foreach($emails as $item){  
      $item=json_decode(json_encode($item));  
      $sendList=array($item->email);
      $text=<<<TEXT
Hello {$item->nameShort}:

There is a new $modTitle request!

List: {$list->listName}
Ship: $shipName
Sailing: $sailingText
Guest: {$userName} 

$angleTitle:
$irAngle

Selected Items:
$selText

TEXT;
      $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        There is a new $modTitle request!<br>
        <br>
        List: {$list->listName}<br>
        Ship: $shipName<br>
        Sailing: $sailingText<br>
        Guest: {$userName} <br>
        <br>
        $angleTitle:<br>
        $irAngle<br>
        <br>
        Selected Items:<br>
        <ul>
          $selHtml
        </ul>        
        <br><br>
HTML;
      sendEmail("$modTitleUC Request",$text,$html,$sendList);
    }
    
    return array(
      'result'=>1
    );
  }

  function PhotographyRequest($Core){
    $details=$_POST['details'];
    $list=json_decode(json_encode($_POST['list']));    
    $list->notifications=json_decode(json_encode($list->notifications));
    $userId=$Core->userId;
    $listId=intval($list->listId);
    $shipId=intval($list->shipId);
    $userName=$Core->firstName." ".$Core->lastName;
    $sql=<<<SQL
      INSERT INTO photography 
        (userId, listId, shipId, details)
      VALUES
        ($userId,$listId,$shipId,?)
SQL;
    $filter='s';
    $params=array(
      $details
    );
    $Core->Prepared($sql,$filter,$params);    
    $Core->AddAlert(ALERT_PHOTO, $Core->insertId, $listId, $shipId);
    $shipName=$Core->query("SELECT shipName FROM ships WHERE shipId=$shipId")->fetch_object()->shipName;

    $emails=array();
    foreach($list->notifications as $item){
      $item=json_decode(json_encode($item));
      if($item->primary || $item->photography){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }
    $selText="";
    $selHtml="";

    $sendList=array();
    foreach($emails as $item){  
      $item=json_decode(json_encode($item));  
      $sendList=array($item->email);
      $text=<<<TEXT
Hello {$item->nameShort}:

There is a new photography request!

List: {$list->listName}
Ship: $shipName
Guest: {$userName} 

Request Details:
$details

TEXT;
      $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        There is a new photography request!<br>
        <br>
        List: {$list->listName}<br>
        Ship: $shipName<br>
        Guest: {$userName} <br>
        <br>
        Request Details:<br>
        $details
        <br><br>
HTML;
      sendEmail('Photography Request',$text,$html,$sendList);
    }
    
    return array(
      'result'=>1
    );
  }

  function ContentCreation($Core){
    $selected=$_POST['selected'];
    $details=$_POST['details'];
    $options=json_decode(json_encode($_POST['options']));
    $list=json_decode(json_encode($_POST['list']));    
    $list->notifications=json_decode(json_encode($list->notifications));
    $userId=$Core->userId;
    $listId=intval($list->listId);
    $shipId=intval($list->shipId);
    $userName=$Core->firstName." ".$Core->lastName;

    $Core->LoadGuestData();
    $guestData=$Core->guestData;

    $sailingList=$guestData->list->sailing;
    $location="";
    $s=0;

    $phoneNo="Not Provided";
    if($rsvpRes=$Core->query("SELECT * FROM rsvp WHERE shipId=$shipId AND userId=$userId")->fetch_object()){

      $rData=json_decode($rsvpRes->rsvpData);
      if(isset($rData->mobile)){
        if($rData->mobile!=""){        
          $phoneNo=$rData->mobile;
        }
        
      }      
    }    
    
    foreach($sailingList as $sailing){
      if($s==0){
        $s=strtotime($sailing->sailingDateStart);
        $e=strtotime($sailing->sailingDateEnd);
        $location=$sailing->sailingLocation;
      }
      if(strtotime($sailing->sailingDateStart)<$s){
        $s=strtotime($sailing->sailingDateStart);
      }
      if(strtotime($sailing->sailingDateEnd)>$e){
        $e=strtotime($sailing->sailingDateEnd);
      }
    }
    $startDate=$s;
    $endDate=$e;
    $startDate=date('M. j',$s);
    $endDate=date('M. j',$e);

    $rsvp=(Object) array();
    foreach($guestData->rsvp as $key=>$item){
      if($item->shipId==$shipId){
        $rsvp=$item;
        break;
      }
    }
    
    $itemsJson=json_encode($selected);
    $sql=<<<SQL
      INSERT INTO content_creation 
        (userId, listId, shipId, items_new, details)
      VALUES
        ($userId,$listId,$shipId,?,?)
SQL;
    $filter='ss';
    $params=array(
      $itemsJson,
      $details
    );
    $Core->Prepared($sql,$filter,$params);    
    $Core->AddAlert(ALERT_CONTENT, $Core->insertId, $listId, $shipId);
    $shipName=$Core->query("SELECT shipName FROM ships WHERE shipId=$shipId")->fetch_object()->shipName;

    $emails=array();
    foreach($list->notifications as $item){
      $item=json_decode(json_encode($item));
      if($item->primary || $item->content){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }
    $selText="";
    $selHtml="";
    $selList=[];
    foreach($options as $option){
      $selList[$option->id]=$option->label;
    }
    foreach($selected as $item){      
      $item=$selList[$item];
      $selText.=" -".$item."\n";
      $selHtml.="<li>$item</li>";
    }

    $sendList=array();

    foreach($emails as $item){  
      $item=json_decode(json_encode($item));  
      $sendList=array($item->email);


      $text=<<<TEXT
Hello {$item->nameShort}:

There is a new content creation request!

List: {$list->listName}
Ship: $shipName
Email: {$Core->emailAddress}
Mobile Phone: $phoneNo
Sailing: $location: $startDate to $endDate
Guest: {$userName} 

Selected Items:
$selText

Additional Details:
$details

TEXT;

// if(!isset($rsvp->rsvpData->media)){
//   $rsvp->rsvpData->media="Not Specified";
// }
// if(!isset($rsvp->rsvpData->mobile)){
//   $rsvp->rsvpData->mobile="Not Specified";
// }
// if(!isset($rsvp->rsvpData->work)){
//   $rsvp->rsvpData->work="Not Specified";
// }
     $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        There is a new content creation request!<br>
        <br>
        List: {$list->listName}<br>
        Ship: $shipName<br>
        Sailing: $location: $startDate to $endDate<br>
        Guest: {$userName} <br>
        Email: {$Core->emailAddress}<br>
        Mobile Phone: $phoneNo<br>
        <br>
        Selected Items:<br>
        <ul>
          $selHtml
        </ul>
        <br>
        Additional Details:<br>
        $details
        <br><br>
HTML;
      sendEmail('Content Creation Request',$text,$html,$sendList);
    }


    return array(
      'result'=>1
    );
  }

  function RequestChange($Core){
    $list=json_decode(json_encode($_POST['list']));        
    $userId=$Core->userId;
    $listId=intval($list->listId);
    $shipId=intval($list->shipId);
    $userName=$Core->firstName." ".$Core->lastName;
    $reqSubject=$_POST['reqSubject'];
    $reqBody=$_POST['reqBody'];

    $shipName=$Core->query("SELECT shipName FROM ships WHERE shipId=$shipId")->fetch_object()->shipName;

    $sql=<<<SQL
      INSERT INTO requests_changes
        (shipId, listId, userId, reqSubject, reqBody)
      VALUES
        ($shipId, $listId, $userId, ?, ?)
SQL;

    $Core->Prepared($sql,'ss',array($reqSubject,$reqBody));
    $Core->AddAlert(ALERT_REQUESTCHANGE, $Core->insertId, $listId, $shipId);

    $emails=array();
    foreach($list->notifications as $item){    
      $subItem=false;
      switch($reqSubject){
        case "Content Creation Assistance":
          if($item->content) $subItem=true; 
          break;
        case "Dining":
          if($item->dining) $subItem=true; 
          break;
        case "Photography Requests":
          if($item->photography) $subItem=true; 
          break;
        case "Interview Requests":
          if($item->interview) $subItem=true; 
          break;
        case "Immersion Session":
          if($item->immersion) $subItem=true; 
          break;
        case "Other":
          if($item->requests) $subItem=true;
          break;
      }
      if($item->primary || $subItem){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }
    
    $selText="";
    $selHtml="";

    $sendList=array();
    $ct=0;
    foreach($emails as $item){  
      $ct++;
      $item=json_decode(json_encode($item));  
      
      $sendList=array($item->email);
      $text=<<<TEXT
Hello {$item->nameShort}:

There is a new special requests/changes submission!

List: {$list->listName}
Ship: $shipName
Guest: {$userName} 
Subject: $reqSubject

Message:
$reqBody

TEXT;
      $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        There is a new special requests/changes submission!<br>
        <br>
        List: {$list->listName}<br>
        Ship: $shipName<br>
        Guest: {$userName} <br>
        Subject: $reqSubject<br>
        <br>
        Message:<br>
        $reqBody
        <br><br>
HTML;

      sendEmail('Special Request/Changes',$text,$html,$sendList);

      // if($Core->userId==1){
      //   $Core->pre_dump($sendList);
      // }
    }

    // if($Core->userId==1){
    //   echo "Done";die();
    // }
    return array(
      'result'=>1
    );
  }

  function ImmersionRequest($Core){
    $reqData=json_encode($_POST['reqData']);
    $rawData=$_POST['reqData'];
    $immId=intval($_POST['immId']);
    $list=json_decode(json_encode($_POST['list']));
    $shipId=intval($list->shipId);
    $shipName=$Core->query("SELECT shipName FROM ships WHERE shipId=$shipId")->fetch_object()->shipName;

    $filter="iiiiis";
    $params=array(
      $immId,
      $Core->userId,
      $list->listId,
      $shipId,
      1,
      $reqData
    );

$sql=<<<SQL
      INSERT INTO immersion_requests
      (immId, userId, listId, shipId, reqStatus, reqData, checkedIn, singleApprove)
      VALUES
      (?,?,?,?,?,?,'[]','[]')
SQL;

    $reqId=0;
    if($req=$Core->query("SELECT reqId FROM immersion_requests WHERE userId={$Core->userId} AND listId={$list->listId} AND shipId=$shipId")->fetch_object()){
      $reqId=$req->reqId;
      $sql=<<<SQL
        UPDATE immersion_requests SET
          immId=?,
          userId=?,
          listId=?,
          shipId=?,
          reqStatus=?,
          reqData=?
        WHERE reqId=$reqId
SQL;
    }
    $Core->Prepared($sql,$filter,$params);
    if($reqId==0){
      $reqId=$Core->insertId;
    }

    $Core->AddAlert(ALERT_IMMERSION, $reqId, $list->listId, $shipId);

    $emails=array();
    foreach($list->notifications as $item){
      $item=json_decode(json_encode($item));
      if($item->primary || $item->immersion){
        $item->name=explode(' ',$item->name);
        $item->name=trim($item->name[0]);
        $emails[]=array(
          'email'=>$item->email,
          'nameShort'=>$item->name
        );
      }
    }

    $selText="";
    $selHtml="";
    $userName=$Core->firstName." ".$Core->lastName;
    $immsText="";
    $immsHtml="";
    $immsData=array();
    if($immRes=$Core->query("SELECT immersionData FROM immersions WHERE shipId=$shipId")->fetch_object()){          
      $immData=json_decode($immRes->immersionData);
      foreach($rawData as $item){            
        foreach($immData as $key=>$dataLine){          
          if($dataLine->id==$item){
            $immsText.=$dataLine->title." on ".$dataLine->fTime."\r\n";
            $immsHtml.="<li>".$dataLine->title. " on ".$dataLine->fTime."</li>";
            $immsData[]=$dataLine->title." on ".$dataLine->fTime;
          }
        }
      }
    }
    $sendList=array();
    foreach($emails as $item){  
      $item=json_decode(json_encode($item));  
      $sendList=array($item->email);
      $text=<<<TEXT
Hello {$item->nameShort}:

There is a new immersion session request!

List: {$list->listName}
Ship: $shipName
Guest: {$userName} 
Immersions Requested:
$immsText

TEXT;
      $html=<<<HTML
        Hello {$item->nameShort}:<br>
        <br>
        There is a new immersion session request!<br>
        <br>
        List: {$list->listName}<br>
        Ship: $shipName<br>
        Guest: {$userName} <br>
        Immersions Requested:<br>
        <ul>$immsHtml</ul>
        <br>
        <br>
HTML;
      sendEmail('Immersion Session Request',$text,$html,$sendList);
    }

    $immsData=json_encode($immsData);
    $Core->ModLog($Core->userId, $list->listId, $shipId,"IMMERSION_REQ_SUBMITTED_BY_GUEST",$immsData);  

    return array(
      'result'=>1
    );
  }
