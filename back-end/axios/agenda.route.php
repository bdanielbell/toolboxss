<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');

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

  function ApproveAllSingleImm($Core){
    $immId=intval($_POST['immersionId']);
    $imm=intval($_POST['imm']);
    $sql=<<<SQL
      SELECT * FROM immersion_requests 
      WHERE immId=$immId 
SQL;
    $res=$Core->query($sql);
    while($ir=$res->fetch_object()){
      $reqData=json_decode($ir->reqData ?? "[]");
      $sa=json_decode($ir->singleApprove ?? "[]");
      if(in_array($imm, $reqData)){
        if(!in_array($imm, $sa)){
          $reqId=$ir->reqId;
          $sa[]=$imm;
          $sa=json_encode($sa ?? "[]");
          $sql="UPDATE immersion_requests SET singleApprove=? WHERE reqId=$reqId";
          $Core->Prepared($sql,'s',[$sa]);
          // echo $sql;
          // echo "<br>$sa";
        }
      }        
    }
    return[
      "result"=>1
    ];
  }
  
  function AgendaSingleApproveRemove($Core){
    $immId=$_POST['item'];
    $reqId=$_POST['row'];
    
    $sql=<<<SQL
      SELECT singleApprove FROM immersion_requests 
      WHERE reqId=$reqId
    SQL;
    $singleData=$Core->query($sql)->fetch_object()->singleApprove;
    $single=[];
    if($singleData!=""){
      $single=json_decode($singleData ?? "[]");
    }
    // if(!in_array($immId, $single)){
    //   $single[]=$immId;      
    // }
    $newList=[];
    foreach($single as $item){
      if($item!=$immId){
        $newList[]=$item;
      }
    }
    $single=json_encode($newList ?? "[]");
    $sql=<<<SQL
      UPDATE immersion_requests
      SET singleApprove='$single'
      WHERE reqId=$reqId 
    SQL;
    $Core->query($sql);
  }

  function AgendaSingleApprove($Core){
    $immId=$_POST['item'];
    $reqId=$_POST['row'];
    
    $sql=<<<SQL
      SELECT singleApprove FROM immersion_requests 
      WHERE reqId=$reqId
    SQL;
    $singleData=$Core->query($sql)->fetch_object()->singleApprove;
    $single=[];
    if($singleData!=""){
      $single=json_decode($singleData ?? "[]");
    }
    if(!in_array($immId, $single)){
      $single[]=$immId;
    }
    $single=json_encode($single ?? "[]");
    $sql=<<<SQL
      UPDATE immersion_requests
      SET singleApprove='$single'
      WHERE reqId=$reqId 
    SQL;
    $Core->query($sql);
  }

  // function AgendaSingleApproveRemove($Core){
  //   $immId=$_POST['item'];
  //   $reqId=$_POST['row'];
    
  //   $sql=<<<SQL
  //     SELECT singleApprove FROM immersion_requests 
  //     WHERE reqId=$reqId
  //   SQL;
  //   $singleData=$Core->query($sql)->fetch_object()->singleApprove;
  //   $single=[];
  //   if($singleData!=""){
  //     $single=json_decode($singleData);
  //   }
  //   // if(!in_array($immId, $single)){
  //   //   $single[]=$immId;      
  //   // }
  //   $newList=[];
  //   foreach($single as $item){
  //     if($item!=$immId){
  //       $newList[]=$item;
  //     }
  //   }
  //   $single=json_encode($newList);
  //   $sql=<<<SQL
  //     UPDATE immersion_requests
  //     SET singleApprove='$single'
  //     WHERE reqId=$reqId 
  //   SQL;
  //   $Core->query($sql);
  // }

  // function AgendaSingleApprove($Core){
  //   $immId=$_POST['item'];
  //   $reqId=$_POST['row'];
    
  //   $sql=<<<SQL
  //     SELECT singleApprove FROM immersion_requests 
  //     WHERE reqId=$reqId
  //   SQL;
  //   $singleData=$Core->query($sql)->fetch_object()->singleApprove;
  //   $single=[];
  //   if($singleData!=""){
  //     $single=json_decode($singleData);
  //   }
  //   if(!in_array($immId, $single)){
  //     $single[]=$immId;
  //   }
  //   $single=json_encode($single);
  //   $sql=<<<SQL
  //     UPDATE immersion_requests
  //     SET singleApprove='$single'
  //     WHERE reqId=$reqId 
  //   SQL;
  //   $Core->query($sql);
  // }

  function ExportDining($Core){

    $shipId=intval($_POST['shipId']);    
    $diningData=json_decode(json_encode($_POST['diningData']));
    $title=$_POST['sailing'];
    $title="Dining Export: $title";

    $data[]=array(
      $title
    );
    $title='dining-export';
    $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
    $title.=".csv";
    $fileName=$title;
    $path=CORE_DOC_ROOT."temp/$fileName";
    $data[]=array(
      date('D. M j, Y g:ia',time())      
    );
    $data[]=array(
      'Created by: '.substr($Core->firstName,0,1).". ".$Core->lastName
    );
    $data[]=array();
    $data[]=array(
      'First Name',
      'Last Name',
      'Preferred',
      'Email',
      'List'
    );
    foreach($diningData as $item){
      if(sizeof($item->users)==0){
        continue;
      }
      $data[]=array("");
      $data[]=array($item->title);
      
      foreach($item->users as $uKey=>$user){
        $item->users[$uKey]->firstName=utf8_decode($user->firstName);
      }
      usort($item->users,function($a,$b){
        $a->lastName <=> $b->lastName;
      });

      foreach($item->users as $user){
    
        $data[]=array(
          $user->firstName,
          $user->lastName,
          $user->prefName,
          $user->emailAddress,
          $user->listName
        );  
      }
    }
    
    $fp=fopen($path, 'w');
    foreach($data as $item){
      fputcsv($fp, $item);
    }
    fclose($fp);
    return array(
      'result'=>1,
      'fileId'=>$fileName
    );
  }

  function BookPhotography($Core){
    die('Here');
    $shipId=intval($_POST['shipContext']);
    $sailId=intval($_POST['sailId']);
    $userId=intval($_POST['userId']);
    $agendaTitle=$_POST['agendaTitle'];
    $bookDate=$_POST['bookDate'];
    $timeStart=$_POST['timeStart'];
    $timeEnd=$_POST['timeEnd'];
    $location=intval($_POST['location']);
    $details=$_POST['details'];
    $refId=intval($_POST['refId']);

    $timeStart=$bookDate." ".$timeStart;
    $timeEnd=$bookDate." ".$timeEnd;

    $sql=<<<SQL
      INSERT INTO agenda_items
        (userId, agendaTitle, agendaType, timeStart, timeEnd, locationId,
        agendaDetails,shipContext)
      VALUES
        ($userId, ?, 4, ?, ?, $location, ?, $shipId)
SQL;
    $filter='ssss';
    $params=array($agendaTitle, $timeStart, $timeEnd, $details);
    $Core->Prepared($sql,$filter,$params);

    $Core->query("UPDATE photography SET booked=1 WHERE refId=$refId");
    $newAgenda=$Core->GetUserAgenda($userId,$sailId,$shipId); 

    $listId=intval($Core->query("SELECT listId FROM listusers WHERE userId=$userId AND shipId=$shipId")->fetch_object()->listId);
    $Core->ModLog($userId,$listId,$shipId,"UPDATE_BOOKED_PHOTOG");
    return array(
      'result'=>1,
      'agenda'=>$newAgenda
    );
  }

  function BookInterview($Core){
    $shipId=intval($_POST['shipContext']);
    $sailId=intval($_POST['sailId']);
    $userId=intval($_POST['userId']);
    $agendaType=intval($_POST['agendaType']);
    $agendaTitle=$_POST['agendaTitle'];
    $bookDate=$_POST['bookDate'];
    $timeStart=$_POST['timeStart'];
    $timeEnd=$_POST['timeEnd'];
    $location=intval($_POST['location']);
    $details=$_POST['details'];
    $refId=intval($_POST['refId']);
    $request=$_POST['request'];

    $timeStart=$bookDate." ".$timeStart;
    $timeEnd=$bookDate." ".$timeEnd;

    $sql=<<<SQL
      INSERT INTO agenda_items
        (userId, agendaTitle, agendaType, timeStart, timeEnd, locationId,
        agendaDetails,shipContext)
      VALUES
        ($userId, ?, $agendaType, ?, ?, $location, ?, $shipId)
SQL;
    $filter='ssss';
    $params=array($agendaTitle, $timeStart, $timeEnd, $details);
    $Core->Prepared($sql,$filter,$params);

    $req=$Core->query("SELECT * FROM interview_requests WHERE refId=$refId")->fetch_object();
    $booked=$req->booked;
    if($booked==""){
      $booked="[]";
    }
    $booked=json_decode($booked);
    $booked[]=$request;
    $bookedJson=json_encode($booked);
    $Core->Prepared("UPDATE interview_requests SET booked=? WHERE refId=$refId",'s',array($bookedJson));
    $newAgenda=$Core->GetUserAgenda($userId,$sailId,$shipId); 
    return array(
      'result'=>1,
      'agenda'=>$newAgenda,
      'booked'=>$booked
    );
  }


  function RejectInterviewRequest($Core){
    $refId=intval($_POST['refId']);
    $request=$_POST['request'];

    $req=$Core->query("SELECT * FROM interview_requests WHERE refId=$refId")->fetch_object();
    $rejected=$req->rejected;
    if($rejected==""){
      $rejected="[]";
    }
    $rejected=json_decode($rejected);
    if(in_array($request, $rejected)){
      return array(
        'result'=>0,
        'msg'=>'Request already rejected'
      );
    }
    $rejected[]=$request;
    $rejectedJson=json_encode($rejected);
    $Core->Prepared("UPDATE interview_requests SET rejected=? WHERE refId=$refId",'s',array($rejectedJson));

    $Core->ModLog($req->userId,$req->listId,$req->shipId,"REJECT_INTERVIEW_REQ");

    return array(
      'result'=>1,
      'rejected'=>$rejected
    );
  }

  function UnrejectInterviewRequest($Core){
    $refId=intval($_POST['refId']);
    $request=$_POST['request'];

    $req=$Core->query("SELECT * FROM interview_requests WHERE refId=$refId")->fetch_object();
    $rejected=$req->rejected;
    if($rejected==""){
      $rejected="[]";
    }
    $rejected=json_decode($rejected);

    $pos=array_search($request, $rejected);
    if($pos!==false){
      array_splice($rejected,$pos,1);
    }
    $rejectedJson=json_encode($rejected);
    $Core->Prepared("UPDATE interview_requests SET rejected=? WHERE refId=$refId",'s',array($rejectedJson));

    $Core->ModLog($req->userId,$req->listId,$req->shipId,"UNREJECT_INTERVIEW_REQ");
    return array(
      'result'=>1,
      'rejected'=>$rejected
    );
  }

  function DiningInvite($Core){
    $agenda=$_POST['agenda'];
    $diningList=$_POST['diningList'];
    $sailId=intval($_POST['sailId']);
    $diningGroup=intval($agenda['diningGroup']);
    $shipId=intval($_POST['shipId']);
    $diningDefault=0;
    if(isset($agenda['diningDefault'])){
      $diningDefault=intval($agenda['diningDefault']);
    }
    if($diningDefault==0){  
      $sql=<<<SQL
        DELETE FROM agenda_items WHERE diningFlag=$sailId AND diningGroup=$diningGroup 
SQL;
    }else{
      $agendaId=$agenda['agendaId'];
      $sql=<<<SQL
        DELETE FROM agenda_items WHERE agendaId=$agendaId
SQL;

    }

    $Core->query($sql);

    $title=$agenda['agendaTitle'];
    $details=$agenda['agendaDetails'];
    $locationId=intval($agenda['locationId']);
    $timeStart=$agenda['editStartDate']." ".$agenda['editStartTime'];
    $timeEnd=$agenda['editEndDate']." ".$agenda['editEndTime'];



    if($diningDefault==0){
      foreach($diningList as $id){
        $id=intval($id);
        $sql=<<<SQL
          INSERT INTO agenda_items
            (userId, agendaTitle, agendaType, timeStart, timeEnd, locationId, agendaDetails, diningFlag, diningGroup, diningDefault, shipContext)
          VALUES
            ($id, ?, 2, ?, ?, $locationId, ?, $sailId, $diningGroup, 0, $shipId)    
  SQL;
        $filter='ssss';
        $params=array(
          $title,
          $timeStart,
          $timeEnd,
          $details
        );
        $Core->Prepared($sql,$filter,$params);
      }
    }else{
      $sql=<<<SQL
        INSERT INTO agenda_items
          (sailingId, agendaTitle, agendaType, timeStart, timeEnd, locationId, agendaDetails, diningFlag, diningGroup, diningDefault, shipContext)
        VALUES
          ($sailId, ?, 2, ?, ?, $locationId, ?, $sailId, 0, 1, $shipId)    
SQL;
      $filter='ssss';
      $params=array(
        $title,
        $timeStart,
        $timeEnd,
        $details
      );
      $Core->Prepared($sql,$filter,$params);
    }
    
    $sql=<<<SQL
      SELECT * FROM agenda_items WHERE diningFlag=$sailId AND shipContext=$shipId ORDER BY agendaTitle ASC, timeStart ASC;
SQL;
    $aRes=$Core->query($sql);
    $groups=array();
    $agendas=array();
    while($a=$aRes->fetch_object()){
      $group=intval($a->diningGroup);
      if(!in_array($group, $groups)){
        $groups[]=$group;
        $startDate=date('Y-m-d', strtotime($a->timeStart));
        $startTime=date('G:i:00', strtotime($a->timeStart));
        $endDate=date('Y-m-d', strtotime($a->timeEnd));
        $endTime=date('G:i:00', strtotime($a->timeEnd));
        $a->dateStartF=date('n/j',strtotime($a->timeStart));
        $a->timeStartF=date('g:ia',strtotime($a->timeStart));
        $a->timeEndF=date('g:ia',strtotime($a->timeEnd));
        $agendas[]=array(
          'diningGroup'=>intval($a->diningGroup),
          'locationId'=>intval($a->locationId),
          'agendaTitle'=>$a->agendaTitle,
          'diningFlag'=>$sailId,
          'agendaType'=>2,
          'editStartDate'=>$startDate,
          'editEndDate'=>$endDate,
          'editStartTime'=>$startTime,
          'editEndTime'=>$endTime,
          'agendaDetails'=>$a->agendaDetails,
          'dateStartF'=>$a->dateStartF,
          'timeStartF'=>$a->timeStartF,
          'timeEndF'=>$a->timeEndF,
          'shipContext'=>intval($a->shipContext)
        );
      
      }
    }
  
    return array(
      'result'=>1,
      'agendaData'=>$agendas
    );

  }

  function DeleteAgenda($Core){
    $agendaId=intval($_POST['agendaId']);

    
    if($item=$Core->query("SELECT * FROM agenda_items WHERE agendaId=$agendaId")->fetch_object()){
      $userId=$item->userId;
      $shipContext=$item->shipContext;
      // if($listObj=$Core->query("SELECT listId FROM listusers WHERE userId=$userId AND shipId=$shipContext")->fetch_object()){
      //   $listId=$listObj->listId;
      //   $agendaType="";
      //   switch($item->agendaType){
      //     case 1:
      //       $agendaType="CUSTOM";
      //       break;
      //     case 2:
      //       $agendaType="DINING_SPEC";
      //       break;
      //     case 3:
      //       $agendaType="MEDIA_CC";
      //       break;
      //     case 4:
      //       $agendaType="PHOTOG";
      //       break;
      //     case 5:
      //       $agendaType="INTERVIEW";
      //       break;
      //     case 6:
      //       $agendaType="IMM_SESS";
      //       break;
      //   }
      //   $Core->ModLog($userId, $listId, $shipContext, "AGENDA_ITEM_DELETE_".$agendaType);
      // }
    }

    $sql="DELETE FROM agenda_items WHERE agendaId=$agendaId";
    $Core->query($sql);
    return array(
      'result'=>1
    );
  }

  function UpdateAgenda($Core){

    $agenda=$_POST['agenda'];
    $action=$_POST['agendaAction'];
    $itemId=intval($_POST['itemId']);
    $agendaId=$agenda['agendaId'];
    $shipId=intval($_POST['shipId']);

    $shipContext=intval($_POST['shipContext']);
    $filter="";

    $userId=0;
    $listId=0;
    $sailingId=0;
    $shipId=0;
    $cond="";
    $newItem=false;
    switch($action){
      case 'ship':        
        $shipId=$itemId;
        $cond="shipId=$itemId";
        break;
      case 'event':
        $sailingId=$itemId;
        $cond="sailingId=$itemId";
        break;
      case 'list':
        $listId=$itemId;
        $cond="listId=$itemId";
        break;
      case 'guest':
        $userId=$itemId;
        
        $listIdMod=$Core->query("SELECT listId FROM listusers WHERE userId=$userId AND shipId=$shipContext")->fetch_object()->listId;
        $agendaType="";
        switch($agenda['agendaType']){
          case 1:
            $agendaType="CUSTOM";
            break;
          case 2:
            $agendaType="DINING_SPEC";
            break;
          case 3:
            $agendaType="MEDIA_CC";
            break;
          case 4:
            $agendaType="PHOTOG";
            break;
          case 5:
            $agendaType="INTERVIEW";
            break;
          case 6:
            $agendaType="IMM_SESS";
            break;
        }
        
        
        $cond="userId=$itemId";
        break;
    }
    $params=array(
      $shipId,
      $sailingId,
      $listId,
      $userId,
      $agenda['agendaTitle'],
      $agenda['agendaType'],
      $agenda['editStartDate']." ".$agenda['editStartTime'],
      $agenda['editEndDate']." ".$agenda['editEndTime'],
      $agenda['locationId'],
      $agenda['agendaDetails'],
      $agenda['diningFlag']
    );
    $filter='iiiisissisi';
    if($agendaId==-1){
      //New item
      if($action=='guest'){
        $Core->ModLog($userId, $listIdMod, $shipContext, "AGENDA_ITEM_ADD_".$agendaType);
      }
      $newItem=true;
      $sql=<<<SQL
        INSERT INTO agenda_items
        (shipId, sailingId, listId, userId, agendaTitle, agendaType, timeStart, timeEnd, locationId, agendaDetails, diningFlag, shipContext)
        VALUES
        (?,?,?,?,?,?,?,?,?,?,?,$shipContext)
SQL;
      
    }else{
      //Update
      if($action=='guest'){
        $Core->ModLog($userId, $listIdMod, $shipContext, "AGENDA_ITEM_EDIT_".$agendaType);
      }
      $params[]=$agenda['agendaId'];
      $filter.='i';
      $sql=<<<SQL
        UPDATE agenda_items
        SET shipId=?,
        sailingId=?,
        listId=?,
        userId=?,
        agendaTitle=?,
        agendaType=?,
        timeStart=?,
        timeEnd=?,
        locationId=?,
        agendaDetails=?,
        diningFlag=?,
        shipId=$shipId,
        shipContext=$shipContext
        WHERE agendaId=?
SQL;
      
    }

    $Core->Prepared($sql,$filter,$params);
    $aRes=$Core->query("SELECT * FROM agenda_items WHERE $cond AND agendaType!=2 ORDER BY timeStart ASC");
    
    $data=array();
    while($a=$aRes->fetch_object()){
      $a->agendaTitle=legacy_utf8($a->agendaTitle);
      $a->agendaDetails=legacy_utf8($a->agendaDetails);
      $a->agendaId=intval($a->agendaId);
      $a->locationId=intval($a->locationId);
      $a->listId=intval($a->listId);
      $a->sailingId=intval($a->sailingId);
      $a->userId=intval($a->userId);
      $a->shipId=intval($a->shipId);
      $a->diningFlag=intval($a->diningFlag);
      $a->dateStartF=date('n/j',strtotime($a->timeStart));
      $a->timeStartF=date('g:ia',strtotime($a->timeStart));
      $a->timeEndF=date('g:ia',strtotime($a->timeEnd));
      $a->editStartDate=date('Y-m-d',strtotime($a->timeStart));
      $a->editStartTime=date('G:i',strtotime($a->timeStart));
      $a->editEndDate=date('Y-m-d',strtotime($a->timeEnd));
      $a->editEndTime=date('G:i',strtotime($a->timeEnd));   
      $a->shipContext=intval($a->shipContext);
      $data[]=$a;
    }
    $result=1;
    if($agendaId==-1){
      $agendaId=$Core->insertId;
    }
    

    return array(
      'result'=>$result,
      'agendaId'=>$agendaId,
      'newItem'=>$newItem
    );
  }

  function DeleteLocation($Core){
    $locId=intval($_POST['locId']);
    $sql="DELETE FROM locations WHERE locationId=$locId";
    $Core->query($sql);

    return array(
      'result'=>1
    );
  }

  function EditLocation($Core){
    $locId=intval($_POST['locId']);
    $editLoc=intval($_POST['editLoc']);
    $shipId=intval($_POST['shipId']);
    $newLoc=base64_encode($_POST['newLoc']);
    $isShip=false;
    if(isset($_POST['isShip'])){
      if($_POST['isShip']==1){
        $isShip=true;
      }
    }
    $filter="";
    $filter='s';
    $params=array($newLoc);

    if($editLoc==1){
      //New location
      $sql="INSERT INTO locations (locationName, shipId) VALUES (?, $shipId)";
    }else{
      $sql="UPDATE locations SET locationName=?, shipId=$shipId WHERE locationId=$locId";
    }
    
    $Core->Prepared($sql,$filter,$params);

    $msg="Location successfully updated!";
    if($locId==0){
      $locId=$Core->insertId;
      $msg="Location successfully created!";
    }
    if($isShip){
      $msg.=" As a reminder, you will still need to click 'Update All Immersions' to save this entry!";
    }
    return array(
      'result'=>1,
      'msg'=>$msg,
      'locId'=>intval($locId)
    );

  }