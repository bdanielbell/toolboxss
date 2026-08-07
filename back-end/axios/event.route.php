<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  function DeleteEvent($Core){
    $Core->LoadAdminData();
    $adminData=$Core->adminData;

    $listUsers=array();
    $eventId=intval($_POST['eventId']);
    
    //Delete lists    
    if(sizeof($adminData->lists)>0){

      $sqlLists="DELETE FROM lists WHERE ";
      $lCt=0;
      foreach($adminData->lists as $key=>$item){                
        if(in_array($eventId,$item->sailingId)){
          $lCt++;
          $sqlLists.="listId={$item->listId} OR ";            
          if(sizeof($item->listUsers)>0){ 
            $sqlListUsers="DELETE FROM listusers WHERE ";
            $sqlRsvp="DELETE FROM rsvp WHERE ";
            foreach($item->listUsers as $user){
              $sqlListUsers.="refId={$user->refId} OR ";
              $sqlRsvp.="(userId={$user->userId} AND listId={$item->listId}) OR ";
            }     
            $sqlListUsers=substr($sqlListUsers,0,-4);  
            $sqlRsvp=substr($sqlRsvp,0,-4);  
            $Core->query($sqlListUsers);
            // echo "$sqlListUsers<br>";
            // echo "$sqlRsvp<br>";
          }
        }       
      }      
      if($lCt>0){        
        $sqlLists=substr($sqlLists,0,-4);
        $Core->query($sqlLists);
        // echo "$sqlLists<br>";
      }      
    }
    
    //Delete Agenda Items
    $sql=<<<SQL
      DELETE FROM agenda_items WHERE sailingId=$eventId
SQL;
    // echo "$sql<br>";
    $Core->query($sql);

//     //Delete Immersions & Immersion Requests
//     if($immRes=$Core->query("SELECT immId FROM immersions WHERE sailingId=$eventId")){
//       while($imm=$immRes->fetch_object()){
//         $sql=<<<SQL
//           DELETE FROM immersion_requests WHERE immId={$imm->immId}
// SQL;
//         // echo "$sql<br>";
//         $Core->query($sql);

//         $sql=<<<SQL
//           DELETE FROM immersions WHERE immId={$imm->immId}
// SQL;
//         // echo "$sql<br>";
//         $Core->query($sql);
//       }
//     }

    //Delete Event
    $sql=<<<SQL
      DELETE FROM sailings WHERE sailingId=$eventId
SQL;
    // echo "$sql<br>";
    $Core->query($sql);
    return array(
      'result'=>1
    );
  }
  
  function UpdateEvent($Core){
    $event=$_POST['event'];
    $eventId=intval($event['sailingId']);

    $event['faqHtml']=base64_encode($event['faqHtml']);

    if($event['sailingId']==0){
      $sql=<<<SQL
        INSERT INTO sailings 
        (shipId,sailingDateStart,sailingDateEnd,sailingLocation,faqHtml,faqPdf)
        VALUES
        (?,?,?,?,?,?)
SQL;
      $filter='issssi';
      $params=array(
        $event['shipId'],
        $event['sailingDateStart'],
        $event['sailingDateEnd'],
        $event['sailingLocation'],
        $event['faqHtml'],
        $event['faqPdf']
      );
      $sql=$Core->Prepared($sql,$filter,$params);
      $eventId=$Core->insertId;
    }else{
      $sql=<<<SQL
        UPDATE sailings SET
          sailingDateStart=?,
          sailingDateEnd=?,
          sailingLocation=?,
          faqHtml=?,
          faqPdf=?
        WHERE sailingId=?
SQL;
      $filter='ssssii';
      $params=array(
        $event['sailingDateStart'],
        $event['sailingDateEnd'],
        $event['sailingLocation'],
        $event['faqHtml'],
        $event['faqPdf'],
        $eventId
      );
      $Core->Prepared($sql,$filter,$params);
    }

    return array(
      'result'=>1,
      'sailingId'=>$eventId
    );
  }