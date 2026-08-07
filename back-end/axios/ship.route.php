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

  function DeleteLocation($Core){
    $locationId=intval($_POST['locationId']);
    $shipId=intval($_POST['shipId']);
    $sql="DELETE FROM locations WHERE locationId=$locationId";
    $Core->query($sql);
    $locations=array(); 

    $sql="SELECT * FROM locations WHERE shipId=$shipId";
    $locRes=$Core->query($sql);  
    while($loc=$locRes->fetch_object()){
      $loc->locationId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName);
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });
    return array(
      'result'=>1,
      'locations'=>$locations
    );
  }

  function UpdateLocation($Core){
    $locationId=intval($_POST['locationId']);
    $locationName=base64_encode($_POST['locationName']);
    $shipId=intval($_POST['shipId']);
    if($locationId==0){
      $sql="INSERT INTO locations (locationName, shipId) VALUES (?, $shipId)";    
    }else{
      $sql="UPDATE locations SET locationName=?, shipId=$shipId WHERE locationId=$locationId";
    }
    $Core->Prepared($sql,'s',array($locationName));
    $locations=array();
    $sql=<<<SQL
      SELECT * FROM locations WHERE shipId=$shipId
SQL;
    $locRes=$Core->query($sql);    
    while($loc=$locRes->fetch_object()){
      $loc->locationId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName);
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });
    return array(
      'result'=>1,
      'locations'=>$locations
    );
  }

  function GetLocations($Core){
    $shipId=intval($_POST['shipId']);
    $sql="SELECT * FROM locations WHERE shipId=$shipId";
    $locRes=$Core->query($sql);   
    $locations=array(); 
    while($loc=$locRes->fetch_object()){
      $loc->locationId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName);
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });
    return array(
      'result'=>1,
      'locations'=>$locations
    );
  }

  function DownloadIntRequests($Core){
    $list=$_POST['list'];
    $shipId=intval($_POST['shipId']);
    $list=json_decode(json_encode($list));
    $titlePrefix=$_POST['titlePrefix'];
    $title=$_POST['title'];
    $title="Interview Requests: $title ($titlePrefix)";
    $data[]=array(
      $title
    );
    $title=strtolower($title);
    $title=preg_replace("/[ ._]/",'-',$title);
    $title=preg_replace("/[^a-z\-]/",'',$title);
    $title=preg_replace("/--+/",'-',$title);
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
      'Outlet'
    );
    foreach($list as $item){
      $userId=intval($item->userId);
      $rsvp=json_decode($Core->query("SELECT rsvpData FROM rsvp WHERE userId=$userId AND shipId=$shipId")->fetch_object()->rsvpData); 
      $data[]=array(
        $item->user->firstName,
        $item->user->lastName,
        isset($rsvp->prefName)?$rsvp->prefName:'',
        $item->user->emailAddress,
        isset($rsvp->media)?$rsvp->media:''
      );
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

  function DownloadRequests($Core){
    $list=$_POST['list'];
    $imm=$_POST['imm'];
    $shipId=intval($_POST['shipId']);
    $imm=json_decode(json_encode($imm));
    $list=json_decode(json_encode($list));
    $titlePrefix=$_POST['titlePrefix'];

    $title="Immersion Attendance & Scheduling - ".$imm->title;    
    $data[]=array(
      $imm->title
    );
    $title=strtolower($title);
    $title=preg_replace("/[ ._]/",'-',$title);
    $title=preg_replace("/[^a-z\-]/",'',$title);
    $title=preg_replace("/--+/",'-',$title);
    $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
    $title.=".csv";
    $fileName="$titlePrefix-$title";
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
      'Outlet',
      'List',
      'Checked-In'
    );
    $dataTemp=array();
    foreach($list as $item){
      $userId=intval($item->userId);
      $rsvp=json_decode($Core->query("SELECT rsvpData,listId FROM rsvp WHERE userId=$userId AND shipId=$shipId")->fetch_object()->rsvpData);      
      $listName="";
      if($listRes=$Core->query("SELECT listName FROM lists WHERE listId={$item->listId}")->fetch_object()){
        $listName=$listRes->listName;
      }
      $dataTemp[]=array(
        trim(utf8_decode($item->user->firstName)),
        trim(utf8_decode($item->user->lastName)),
        isset($rsvp->prefName)?trim(legacy_utf8($rsvp->prefName)):'',
        $item->user->emailAddress,
        isset($rsvp->media)?$rsvp->media:'',
        $listName,
        $item->checkedIn==1?'Checked In':'Approved, Not Checked In'
      );
    }

    usort($dataTemp,function($a, $b){
      return $a[1] <=> $b[1];
    });

    foreach($dataTemp as $item){
      $data[]=$item;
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

  function DownloadAllRequests($Core){

//     ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
    $shipId=intval($_POST['shipId']);        

    $title=strtolower("full-ship-immersion-export-");
    $title=preg_replace("/[ ._]/",'-',$title);
    $title=preg_replace("/[^a-z\-]/",'',$title);
    $title=preg_replace("/--+/",'-',$title);
    $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
    $title.=".csv";
    $fileName="$title";
    $path=CORE_DOC_ROOT."temp/$fileName";
    $fp=fopen($path,'w');
    fwrite($fp,pack("CCC",0xef,0xbb,0xbf));
    fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));      
    $data=[];
    $data[]=array(
      date('D. M j, Y g:ia',time())      
    );
    $data[]=array(
      'Created by: '.substr($Core->firstName,0,1).". ".$Core->lastName
    );  
    $data[]=[
      "======================="
    ];
    $data[]=[];
    $sql=<<<SQL
      SELECT * FROM immersions WHERE shipId=$shipId
SQL;
    $immRes=$Core->query($sql);
    
    $thisImm=$immRes->fetch_object();
    $allIms=$thisImm->immersionData;
    $immId=intval($thisImm->immId);
    $allIms=json_decode($allIms);    
    
    $irData=(Object)[];
    foreach($allIms as $imm){      
      $irData->{$imm->id}=[
        "title"=>$imm->titleNoHtml,
        "immTime"=>$imm->fTime,
        "id"=>$imm->id,
        "irData"=>[]
      ];
    }

    $sql=<<<SQL
    SELECT * FROM immersion_requests
      WHERE immId=$immId 
SQL;
    $irRes=$Core->query($sql);       
    while($item=$irRes->fetch_object()){
      $reqData=json_decode($item->reqData);      
      $status="";
      switch($item->reqStatus){
        case 1:
          $status="Pending";
          break;
        case 2:
          $status="Approved";
          break;
        case 3:
          $status="Denied";
          break;
      }
      $checkedIn=json_decode($item->checkedIn);      
      
      foreach($reqData as $r){       
        $sql=<<<SQL
          SELECT l.listName, r.rsvpData, u.firstName, u.lastName, u.emailAddress ,u.userId
          FROM rsvp AS r 
          LEFT JOIN users AS u 
          ON r.userId=u.userId 
          LEFT JOIN lists AS l 
          ON r.listId=l.listId 
          WHERE r.userId={$item->userId} AND r.listId={$item->listId}
SQL; 
        
        if($userData=$Core->query($sql)->fetch_object()){
              
          $rsvp=json_decode($userData->rsvpData ?? "{}");
          if($userData->firstName==""){
            echo "$sql<br><br>";
          }
          
          $irData->$r["irData"][]=[
            "userId"=>$item->userId,
            "listId"=>$item->listId,
            "reqStatus"=>$status,
            "firstName"=>legacy_utf8($userData->firstName),
            "lastName"=>legacy_utf8($userData->lastName),
            "emailAddress"=>$userData->emailAddress,
            "list"=>$userData->listName,
            "prefName"=>legacy_utf8($rsvp->prefName) ?? "",
            "media"=>legacy_utf8($rsvp->media) ?? "",
            "checkedIn"=>in_array($r,$checkedIn)?"Yes":"No"
          ];        
        }
      }
    }
    $irData=json_decode(json_encode($irData));

    foreach($irData as $reqId=>$imm){      
      $title=$imm->title;    
      $data[]=[$title]; 
      $data[]=[$imm->immTime];   
      $data[]=["----"];   
      $data[]=array(
        'First Name',
        'Last Name',
        'Preferred',
        'Email',
        'Outlet',
        'List',
        'Request Status',
        "Checked In"
      );
      $dataTemp=array();
      foreach($imm->irData as $item){
        $dataTemp[]=array(
          trim($item->firstName),
          trim($item->lastName),
          $item->prefName,
          $item->emailAddress,
          $item->media,
          $item->list,      
          $item->reqStatus,
          $item->checkedIn
        );  
      }
      usort($dataTemp,function($a, $b){
        return $a[1] <=> $b[1];
      });
  
      foreach($dataTemp as $item){
        $data[]=$item;
      }           
      $data[]=[];   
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

  function ImmersionLock($Core){
    $immId=intval($_POST['immId']);
    $itemId=intval($_POST['itemId']);
    $locked=$_POST['locked'];
    $locked=$locked?1:0;

    $immRes=$Core->query("SELECT * FROM immersions WHERE immId=$immId")->fetch_object();
    $imms=$immRes->immersionData;
    $imms=json_decode($imms);

    $imms[$itemId]->locked=$locked;
    
    
    $immData=json_encode($imms);

    $Core->Prepared("UPDATE immersions SET immersionData=? WHERE immId=$immId",'s',array($immData));
    return array(
      'result'=>1
    );
  }

  function UpdateHeaderAllowance($Core){
    $shipId=intval($_POST['shipId']);
    $header=htmlentities($_POST['immHeader']);
    $selectionType=intval($_POST['selectionType']);

    $sql=<<<SQL
      INSERT INTO immersions 
        (shipId, header, selectionType, immersionData)
      VALUES
        ($shipId, ?, $selectionType, "[]")
SQL;

    if($imm=$Core->query("SELECT * FROM immersions WHERE shipId=$shipId")->fetch_object()){
      $sql=<<<SQL
        UPDATE immersions
        SET header=?,
        selectionType=$selectionType
        WHERE shipId=$shipId
SQL;
    }

    $Core->Prepared($sql,'s',array($header));
    return array(
      'result'=>1
    );
  }

  function UpdateImmersion($Core){
    $immData=$_POST['immersion'];
    $immId=intval($_POST['immId']);
    $shipId=intval($_POST['shipId']);



    $lockedItem="IMMERSION-".$shipId;
    $allowEdit=false;

    $lockedBy="";
    $lockExpires="";
    if($immLock=$Core->query("SELECT * FROM sessionlocks WHERE lockedItem='$lockedItem'")->fetch_object()){
      $lockId=$immLock->lockId;
      if($immLock->lockedById==$Core->userId){
        $allowEdit=true;
      }else{
        $userRes=$Core->query("SELECT firstName, lastName FROM users WHERE userId={$immLock->lockedById}")->fetch_object();
        $lockedBy=$userRes->firstName." ".$userRes->lastName;
        $lockExpires=date('D M. j, Y \a\t g:ia',$immLock->lockExpires);
      }
    }

    if(!$allowEdit){
      return array(
        'result'=>0,
        'lockedBy'=>$lockedBy,
        'lockExpires'=>$lockExpires,
        'msg'=>'Immersions editor not locked to your account. This could be because your time expired, or someone forced the lock to be removed.'
      );
    }
    foreach($immData as $key=>$data){

      // Start 5/31 edit
      $sTime=$data['editStartTime'];
      $eTime=$data['editEndTime'];
      $sTime12=date('g:i A',strtotime($data['timeStart'] ?? ""));
      $eTime12=date('g:i A',strtotime($data['timeEnd'] ?? ""));
      $sDate=$data['editStartDate'];
      $sDate=date('n\/j',strtotime($sDate ?? ""));
      $fTime="$sDate from $sTime12 to $eTime12";
      $immData[$key]['fTime']=$fTime;

      
      // if($data['fTime']==""){
      //   $sTime=$data['editStartTime'];
      //   $eTime=$data['editEndTime'];
      //   $sTime=intval($sTime);
      //   $eTime=intval($eTime);
      //   $sDate=$data['editStartDate'];
      //   $sxm="am";
      //   $exm="am";
      //   if($sTime>12){
      //     $sxm="pm";
      //     $sTime=$sTime-12;
      //   }
      //   if($sTime==0){
      //     $sTime=12;
      //   }
      //   if($eTime>12){
      //     $exm="pm";
      //     $eTime=$eTime-12;
      //   }
      //   if($eTime==0){
      //     $eTime=12;
      //   }
      //   $sDate=date('n\/j',strtotime($sDate));
      //   $fTime="$sDate from $sTime$sxm to $eTime$exm";

      //   $immData[$key]['fTime']=$fTime;
      // }
      // End 5/31 edit


      // unset($immData[$key]['editStartDate']);
      // unset($immData[$key]['editEndDate']);
      // unset($immData[$key]['editStartTime']);
      // unset($immData[$key]['editEndTime']);
    }
    
    $immData=json_encode($immData);
    // if($Core->userId==1){
    //   echo $immData;
    //   die();
    // }

    $sql=<<<SQL
      INSERT INTO immersions
        (shipId, immersionData)
      VALUES
        ($shipId, ?)
SQL;
    $filter="s";
    $params=array(
      $immData
    );

    if($imm=$Core->query("SELECT * FROM immersions WHERE shipId=$shipId")->fetch_object()){
      $sql=<<<SQL
        UPDATE immersions 
          SET immersionData=?          
        WHERE immId=$immId
SQL;
    }
    $Core->Prepared($sql,$filter,$params);

    return array(
      'result'=>1
    );
  }

  function DeleteShip($Core){
    $shipId=intval($_POST['shipId']);
    $folder=$_POST['folder'];

    //Delete Immersions & Immersion Requests
    if($immRes=$Core->query("SELECT immId FROM immersions WHERE shipId=$shipId")){
      while($imm=$immRes->fetch_object()){
        $sql=<<<SQL
          DELETE FROM immersion_requests WHERE immId={$imm->immId}
SQL;
        // echo "$sql<br>";
        $Core->query($sql);

        $sql=<<<SQL
          DELETE FROM immersions WHERE immId={$imm->immId}
SQL;
        // echo "$sql<br>";
        $Core->query($sql);
      }
    }

    $sql="DELETE FROM agenda_items WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);

    $sql="DELETE FROM files WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);

    $paths=array(
      'dashboard',
      'email',
      'headers',
      'icons',
      'logos'
    );
    foreach($paths as $path){
      $path=CORE_DOC_ROOT."site-root/images/ships/$folder/$path";
      if(file_exists($path)){
        $files=scandir($path);
        foreach($files as $file){
          if($file!='.' && $file!='..'){
            unlink("$path/$file");
          }
        }
       rmdir($path);
      }
    }
    rmdir(CORE_DOC_ROOT."site-root/images/ships/$folder");

    $sql="DELETE FROM lists WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);

    $sql="DELETE FROM listusers WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);

    $sql="DELETE FROM rsvp WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);

    $sql="DELETE FROM sailings WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);

    $sql="DELETE FROM templates WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);

    $sql="DELETE FROM ships WHERE shipId=$shipId";
    // echo "$sql<br>";
    $Core->query($sql);
    $_SESSION['admShipContext']=0;

    return array(
      'result'=>1
    );
  }

  function SaveShip($Core){
    $ship=$_POST['ship'];
    $shipId=intval($ship['shipId']);
    $shipName=$ship['shipName'];
    $shipData=$ship['shipData'];
    $folder=$shipData['folder'];
    // $shipData=json_encode($shipData);

    $pdfFolder=CORE_DOC_ROOT."site-root/images/ships/$folder/pdf";
    if(!file_exists($pdfFolder)){
      if($Core->userId==1){
      }
      mkdir($pdfFolder);
    }
    if($shipId==0){
      //NEW SHIP
      $params=array();
      $filter="";
      $sql="INSERT INTO ships (";
      $sqlAfter=" VALUES (";
      foreach($ship as $field=>$value){
        
        if(is_array($value)){
          $value=json_encode($value);
          $filter.="s";
          $params[]=$value;
          $sql.="$field,";
          $sqlAfter.="?,";
        }else{
          if(is_numeric($value)){
            $filter.="i";
            $params[]=$value;
            $sql.="$field,";
            $sqlAfter.="?,";
          }else{
            if($field=="fdSubject"){
              $value=trim($value);
              if($value=="null"){                
                $sql.="$field=null, ";
              }else{
                $filter.="s";
                $value=htmlentities($value);
                $value=htmlspecialchars($value);
                $params[]=$value; 
                $sql.="$field,";
                $sqlAfter.="?,";
              }                 
            }
            else if($value!=""){
              $filter.="s";
              if($field=="faqHtml"){
                $value=base64_encode($value);
              }else{
                $value=htmlentities($value);
                $value=htmlspecialchars($value);
              }
              $params[]=$value;
              $sql.="$field,";
              $sqlAfter.="?,";
            }
          }
        }
      }
      $sql=substr($sql, 0, -1).")".substr($sqlAfter,0,-1).")";
      $Core->Prepared($sql,$filter,$params);
      $shipId=$Core->insertId;
      //Create ship folders
      $paths=array(
        'dashboard',
        'email',
        'headers',
        'icons',
        'logos'
      );
      mkdir(CORE_DOC_ROOT."site-root/images/ships/$folder");
      foreach($paths as $path){
        mkdir(CORE_DOC_ROOT."site-root/images/ships/$folder/$path");
      }

    }else{
      //UPDATE SHIP
      $params=array();
      $filter="";
      $sql="UPDATE ships SET ";
      foreach($ship as $field=>$value){        
        if(is_array($value)){
          $value=json_encode($value);
          $filter.="s";
          $params[]=$value;
          $sql.="$field=?, ";
        }else{
          if(is_numeric($value)){
            $filter.="i";
            $params[]=$value;
            $sql.="$field=?, ";
          }else{            
            if($field=="fdSubject"){
              $value=trim($value);
              if($value=="null"){                
                $sql.="$field=null, ";
              }else{
                $filter.="s";
                $value=htmlentities($value);
                $value=htmlspecialchars($value);
                $params[]=$value; 
                $sql.="$field=?, ";
              }                           
            }else if($value!=""){
              $filter.="s";
              if($field=="faqHtml"){
                $value=base64_encode($value);
              }elseif($field=="contentCreationItems"){
                //do nothing
              }elseif($field=="moduleRedirect"){
                //do nothing
              }else{
                $value=htmlentities($value);
                $value=htmlspecialchars($value);
              }
              $params[]=$value;
              $sql.="$field=?, ";
            }
          }
        }
      }
      $sql=substr($sql,0,-2)." WHERE shipId=$shipId";
      $Core->Prepared($sql,$filter,$params);
    }

    return array(
      'result'=>1,
      'shipId'=>$shipId
    );
  }

  function CheckFolder($Core){

    $folder=$_POST['folder'];
    $result=1;
    $match=0;
    $sql=<<<SQL
      SELECT * FROM ships
SQL;
    $shipRes=$Core->query($sql);
    while($ship=$shipRes->fetch_object()){
      $ship->shipData=json_decode($ship->shipData);
      if($ship->shipData->folder==$folder){
        $result=0;
        $match=$ship->shipId;
        break;
      }
    }

    // if(file_exists(CORE_DOC_ROOT."site-root/images/ships/$folder/")){
    //   $result=0;
    // }

    return array(
      'result'=>$result,
      'match'=>$match
    );
  }