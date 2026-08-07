<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  require CORE_DOC_ROOT."assets/mailfunctions/mail.php";  

  function HideAll($Core){
    $ids=$_POST['alertIds'];
    $shipId=intval($_POST['shipId']);
    $userId=$Core->userId;

    foreach($ids as $id){
      $Core->query("DELETE FROM alert_not WHERE userId=$userId AND shipId=$shipId AND alertId=$id");
    }
        
    $sql=<<<SQL
      INSERT INTO alert_not
        (alertId, userId, shipId, status)
      VALUES
SQL;
    foreach($ids as $id){
      $sql.=" ($id, $userId, $shipId, 1),";
    }
    $sql=substr($sql,0,-1);
    $Core->query($sql);
    return;
  }

  function ImportReassign($Core){

    $alert=json_decode(json_encode($_POST['alert']));
    $listId=intval($alert->alertData->importList);
    $shipId=intval($_POST['shipId']);
    $listName=$Core->query("SELECT listName FROM lists WHERE listId=$listId")->fetch_object()->listName;
    $email=strtolower($alert->alertData->emailAddress);
    
    $sendMail=$alert->alertData->sendInvite==1?true:false;
    $result=1;
    $msg="";
    $userId=0;
    $createUser=true;
    $createListUser=true;
    if($user=$Core->Prepared("SELECT userId FROM users WHERE emailAddress=? OR emailAlt=?",'ss',array($email,$email))->fetch_object()){
      $userId=$user->userId;
    }
    if($userId>0){
      $ct=intval($Core->query("SELECT COUNT(refId) AS ct FROM listusers WHERE userId=$userId AND shipId=$shipId")->fetch_object()->ct);
      if($ct>0){
        $result=0;
        $msg="This guest cannot be imported, because their email address is already associated with this ship. You will need to manually research this.";
        $createUser=false;
        $createListUser=false;
      }else{
        $msg="A guest with this email address was already in the guest database, but not associated with this ship. Therefore, they were not imported, but they were successfully added to $listName.";
        $createUser=false;
      }
    }else{
      $msg="Re-assigned guest has been successfully imported and assigned to $listName.";
    }
    if($result==1){
      if($createUser){
        $acl=json_encode(array(
          'userLevel'=>'USR',
          'defaultPage'=>'/',
          'permissions'=>array()
        ));
        $sql=<<<SQL
          INSERT INTO users 
            (firstName, lastName, emailAddress, acl, userActive)
          VALUES
            (?, ?, ?, ?, 1)
SQL;
        $filter='ssss';
        $params=array(
          $alert->alertData->firstName,
          $alert->alertData->lastName,
          $alert->alertData->emailAddress,
          $acl
        );
        $Core->Prepared($sql,$filter,$params);
        $userId=$Core->insertId;
      }
      if($createListUser){
        $sql=<<<SQL
        INSERT INTO rsvp
          (shipId, listId, userId, rsvpStatus, rsvpData) 
        VALUES
          ($shipId, $listId, $userId, {$alert->alertData->importStatus}, '{}')
SQL;
        $Core->query($sql);

        $sailingId=$alert->alertData->lu->sailingId;
        $temp=array();
        foreach($sailingId as $id){
          $temp[]=intval($id);
        }
        $sailingId=json_encode($temp);
        $inviteType=intval($alert->alertData->lu->inviteType);
        $sql=<<<SQL
          INSERT INTO listusers 
            (listId, userId, shipId, sailingId, inviteType)
          VALUES
            ($listId, $userId, $shipId, ?, $inviteType)
SQL;
        $filter='s';
        $params=array($sailingId);
        $Core->Prepared($sql,$filter,$params);
      }  
      if($sendMail){
        $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")->fetch_object();
        $list->sailingId=json_decode($list->sailingId);
        $list->subjectInvite=base64_decode($list->subjectInvite);
        $templateIds=json_decode($list->templateInvite);
        $list->user=$Core->Prepared("SELECT * FROM users WHERE userId=?",'i',array($userId))
        ->fetch_object();
        $list->listUser=$Core->Prepared("SELECT * FROM listusers WHERE userId=? AND listId=$listId",'i',array($userId))
        ->fetch_object();
        $cond="";
        foreach($templateIds as $t){
          $cond.="templateId=".intval($t)." OR ";
        } 
        $cond=substr($cond,0,-4);
        $sql=<<<SQL
          SELECT templateType, templateDataHtml, templateDataText FROM templates WHERE $cond
SQL;    
        $tRes=$Core->query($sql);
        while($t=$tRes->fetch_object()){
          $t->templateType=intval($t->templateType);
          $templates[]=$t;
        }
    
        $hHeader="";
        $hFooter="";
        $tHeader="";
        $tFooter="";
        foreach($templates as $t){
          $tHtml=base64_decode($t->templateDataHtml);
          $tText=base64_decode($t->templateDataText);
          switch($t->templateType){
            case 1:
              $hHeader=$tHtml;
              $tHeader=$tText;
              break;
            case 3:
              $hFooter=$tHtml;
              $tFooter=$tText;
              break;
            case 2:
            case 4:
              $html=$tHtml;
              $text=$tText;
              break;
          }
        }
        if(sizeof($templates)==3){
          $html=$hHeader.$html.$hFooter;
          $text=$tHeader.$text.$tFooter;
        }
        $list->sailing=array();
        foreach($list->sailingId as $sId){
          $list->sailing[]=$Core->query("SELECT * FROM sailings WHERE sailingId=$sId")
            ->fetch_object();
        }

        $html=$Core->MailVariables($html,$list);
        $subject=$Core->MailVariables($list->subjectInvite,$list);
        $emails=array($alert->alertData->emailAddress);
        sendEmail($subject,$text,$html,$emails);
    
        //Add to log, update RSVP status
        $sql=<<<SQL
          INSERT INTO mail_log
          (userId,listId,mailType,shipId) VALUES(
            $userId,$listId,1,$shipId
          )
SQL;
        $Core->query($sql);
    
        $sql=<<<SQL
          UPDATE rsvp
          SET rsvpStatus=1
          WHERE listId=$listId
          AND userId=$userId
          AND rsvpStatus=0
SQL;
        $Core->query($sql);
        
        $msg.=" Additionally, invitation was successfully sent to ".$alert->alertData->emailAddress;
      }
    }
    // $Core->query("DELETE FROM alerts WHERE alertId={$alert->alertId}");
    $Core->query("UPDATE alerts SET handled=1 WHERE alertId={$alert->alertId}");
    return array(
      'result'=>$result,
      'msg'=>$msg
    );
  }

  function BookImmersion($Core){
    // return;
    $approve=intval($_POST['approve'])==1?true:false;
    $alertId=intval($_POST['alertId']);
    $immId=intval($_POST['immId']);
    
    $reqData=$_POST['reqData'];
    $reqList=array();
    if($approve){
      foreach($reqData as $key=>$item){
        $reqList[]=$item;
      }
    }
    $reqData=json_encode($reqList);
    $reqStatus=$approve?2:3;

    $sql=<<<SQL
      UPDATE immersion_requests SET 
        reqStatus=$reqStatus,
        reqData=?    
      WHERE immId=$immId
SQL;
    $Core->Prepared($sql,'s',array($reqData));

    // $Core->query("DELETE FROM alerts WHERE alertId=$alertId");
    $Core->query("UPDATE alerts SET handled=1 WHERE alertId=$alertId");

    return array(
      'result'=>1      
    );
  }

  function BookAgenda($Core){
    $alertId=intval($_POST['alertId']);
    $userId=intval($_POST['userId']);
    $title=$_POST['bookingTitle'];
    $bookDate=$_POST['bookingDate'];
    $startTime=$_POST['startTime'];
    $endTime=$_POST['endTime'];
    $location=intval($_POST['bookingLocation']);
    $bookingTimeStart=$bookDate.' '.$startTime;
    $bookingTimeEnd=$bookDate.' '.$endTime;
    $cat=$_POST['cat'];
    $details=$_POST['details'];
    $shipId=intval($_POST['shipId']);
    $agendaType=1; //Custom
    $filter='';
    $params=array();
    $sql="";
    switch($cat){
      case ALERT_CONTENT: //3
        $agendaType=3;
        break;
      case ALERT_PHOTO: //4
        $agendaType=4;
        break;
      case ALERT_INTERVIEW: //5
        
        $agendaType=5;
        break;      
    }

    $sql=<<<SQL
    INSERT INTO agenda_items
      (userId, agendaTitle, agendaType, timeStart, timeEnd, locationId, agendaDetails, shipContext)
    VALUES
      ($userId, ?, $agendaType, ?, ?, $location, ?, $shipId)
SQL;
  $filter='ssss';
  $params=array($title,$bookingTimeStart, $bookingTimeEnd, $details);

    $Core->Prepared($sql, $filter, $params);

    // $sql="DELETE FROM alerts WHERE alertId=$alertId";
    $Core->query("UPDATE alerts SET handled=1 WHERE alertId=$alertId");
    $Core->query($sql);
    return array(
      'result'=>1
    );
  }

  function DeleteAlert($Core){
    $alertId=intval($_POST['alertId']);
    $shipId=intval($_POST['shipId']);
    $userId=$Core->userId;        
    $Core->query("DELETE FROM alert_not WHERE userId=$userId AND shipId=$shipId AND alertId=$alertId");
    $Core->query("INSERT INTO alert_not (alertId, userId, shipId, status) VALUES ($alertId, $userId, $shipId, 2)");
    // $Core->query("DELETE FROM alerts WHERE alertId=$alertId");
    return array(
      'result'=>1
    );
  }

  function HideAlert($Core){
    $alertId=intval($_POST['alertId']);
    // $Core->query("UPDATE alerts SET hidden=1 WHERE alertId=$alertId");
    $shipId=intval($_POST['shipId']);
    $userId=$Core->userId;   
    
    $Core->query("DELETE FROM alert_not WHERE userId=$userId AND shipId=$shipId AND alertId=$alertId");
    $Core->query("INSERT INTO alert_not (alertId, userId, shipId, status) VALUES ($alertId, $userId, $shipId, 1)");

    return array(
      'result'=>1
    );
  }

  function ShowAlert($Core){
    $alertId=intval($_POST['alertId']);
    // $Core->query("UPDATE alerts SET hidden=0 WHERE alertId=$alertId");
    $shipId=intval($_POST['shipId']);
    $userId=$Core->userId;        
    $Core->query("DELETE FROM alert_not WHERE userId=$userId AND shipId=$shipId AND alertId=$alertId");
    $Core->query("INSERT INTO alert_not (alertId, userId, shipId, status) VALUES ($alertId, $userId, $shipId, 0)");
    return array(
      'result'=>1
    );
  }

  function ProcessRSVP($Core){
    $alert=$_POST['alert'];

    // Neat little trick to turn an array into an object!
    $alert=json_decode(json_encode($alert));
    
    // Process the RSVP
    $rsvpId=intval($alert->alertData->rsvpId);
    $rsvpStatus=4;
    $userId=intval($alert->alertData->userId);
    $oldList=intval($alert->listId);
    $newList=intval($alert->alertData->listId);
    $luRef=intval($alert->alertData->lu->refId);
    $shuipId=$alert->alertData->shipId;
    if($alert->alertData->approveGuest==1){
      $rsvpStatus=5;

      $listId=$newList;
      $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")
      ->fetch_object();
      $tempIds=json_decode($list->templateAccess);
      $shipId=$list->shipId;
      $mailSent=false;
  
      // $Core->query("DELETE FROM alerts WHERE category='rsvpaccept' AND userId=$userId AND listId=$listId");
      $Core->query("UPDATE alerts SET handled=1 WHERE category='rsvpaccept' AND userId=$userId AND listId=$listId");
      
      if(sizeof($tempIds)>0 && $rsvpStatus==5){
        $html="";
        $text="";
        $subject=base64_decode($list->subjectAccess);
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
        $list->user=$Core->Prepared("SELECT * FROM users WHERE userId=?",'i',array($userId))
        ->fetch_object();
        $list->listUser=$Core->Prepared("SELECT * FROM listusers WHERE userId=?",'i',array($userId))
        ->fetch_object();
  
        $html=$Core->MailVariables($html,$list);
        $text=$Core->MailVariables($text,$list);
        $subject=$Core->MailVariables($subject,$list);
  
  
        if($rsvpStatus==5){
          sendEmail($subject, $text, $html, array($list->user->emailAddress));
        }
        
        $sql=<<<SQL
          INSERT INTO mail_log
          (userId,listId,mailType,shipId) VALUES(
            $userId,$listId,3,$shipId
          )
SQL;
  
        $Core->query($sql);

      }

    }  
    $sql=<<<SQL
      UPDATE rsvp SET rsvpStatus=$rsvpStatus, listId=$newList WHERE rsvpId=$rsvpId
SQL;
    $Core->query($sql);
    if($alert->alertData->approveGuest==1 && $newList!=$oldList){
      $sailingId=json_decode($Core->query("SELECT sailingId FROM lists WHERE listId=$newList")->fetch_object()->sailingId);
      $sailingId=json_encode($sailingId);
      $listId=intval($alert->alertData->listId);
      $sql="UPDATE listusers SET listId=$newList, sailingId=? WHERE refId=$luRef";
      $Core->Prepared($sql,'s',array($sailingId));
      
    }
    
    // Remove the alert
    $alertId=intval($alert->alertId);
//     $sql=<<<SQL
//       DELETE FROM alerts WHERE alertId=$alertId
// SQL;
    $Core->query("UPDATE alerts SET handled=1 WHERE alertId=$alertId");
    // $Core->query($sql);

    return array(
      'result'=>1
    );
  }