<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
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

  function DownloadRequests($Core){
    $list=$_POST['list'];
    $imm=$_POST['imm'];
    $shipId=intval($_POST['shipId']);
    $imm=json_decode(json_encode($imm));
    $list=json_decode(json_encode($list));
    $titlePrefix=$_POST['titlePrefix'];

    $title="Immersioin Attendance & Scheduling - ".$imm->title;
    $title=strtolower($title);
    $title=preg_replace("/[ ._]/",'-',$title);
    $title=preg_replace("/[^a-z\-]/",'',$title);
    $title=preg_replace("/--+/",'-',$title);
    $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
    $title.=".csv";
    $fileName="$titlePrefix-$title";
    $path=CORE_DOC_ROOT."temp/$fileName";

    $data[]=array(
      $imm->title
    );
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

  function ImmersionLock($Core){
    $immId=intval($_POST['immId']);
    $immData=$_POST['immersionData'];
    $immData=json_encode($immData);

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
        (shipId, header, selectionType)
      VALUES
        ($shipId, ?, $selectionType)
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

    foreach($immData as $key=>$data){
      if($data['fTime']==""){
        $sTime=$data['editStartTime'];
        $eTime=$data['editEndTime'];
        $sDate=$data['editStartDate'];
        $sxm="am";
        $exm="am";
        if($sTime>12){
          $sxm="pm";
          $sTime=$sTime-12;
        }
        if($sTime==0){
          $sTime=12;
        }
        if($eTime>12){
          $exm="pm";
          $eTime=$eTime-12;
        }
        if($eTime==0){
          $eTime=12;
        }
        $sDate=date('n\/j',strtotime($sDate));
        $fTime="$sDate from $sTime$sxm to $eTime$exm";

        $immData[$key]['fTime']=$fTime;
      }
      // unset($immData[$key]['editStartDate']);
      // unset($immData[$key]['editEndDate']);
      // unset($immData[$key]['editStartTime']);
      // unset($immData[$key]['editEndTime']);
    }
    
    $immData=json_encode($immData);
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
            if($value!=""){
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
            if($value!=""){
              $filter.="s";
              if($field=="faqHtml"){
                $value=base64_encode($value);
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