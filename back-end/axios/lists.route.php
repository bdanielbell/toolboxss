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


  function ExportPSS($Core){
    date_default_timezone_set('America/New_York');
    $shipId=intval($_POST['shipId']);
    $title="Post-Sailing export for ";
    $sailName="";
    $title.=$_POST['shipName'];

    $data=array(
      array($title),
      array("Generated ".date('D. M j, Y \a\t g:ia',time())),
      array("By: ".substr($Core->firstName,0,1).". ".$Core->lastName),
      array('')      
    );
    // $invited=$Core->query("SELECT COUNT(refId) AS totalCount FROM listusers WHERE shipId=$shipId")->fetch_object()->totalCount;
    $checkedIn=$Core->query("SELECT COUNT(refId) AS totalCount FROM listusers WHERE shipId=$shipId AND checkedIn=1")->fetch_object()->totalCount;
    $invited=$Core->query("SELECT COUNT(rsvpId) AS totalCount FROM rsvp WHERE shipId=$shipId AND rsvpStatus>0")->fetch_object()->totalCount;
    $rsvpNo=$Core->query("SELECT COUNT(rsvpId) AS totalCount FROM rsvp WHERE shipId=$shipId AND rsvpStatus=2")->fetch_object()->totalCount;
    $approved=$Core->query("SELECT COUNT(rsvpId) AS totalCount FROM rsvp WHERE shipId=$shipId AND rsvpStatus=5")->fetch_object()->totalCount;
    
    $data[]=array(
      "Guests Invited: $invited"
    );
    $data[]=array(
      "RSVP No: $rsvpNo"
    );
    $data[]=array(
      "Approved: $approved"
    );
    $data[]=array(
      "Checked In: $checkedIn"
    );


    $totalImmersionRequests=0;
    $totalImmersionCheckins=0;

    if($imm=$Core->query("SELECT * FROM immersions WHERE shipId=$shipId")->fetch_object()){
      $immData=json_decode($imm->immersionData);
      $immersions=array();
      foreach($immData as $id=>$item){
        $item->checkedIn=0;
        $item->requested=0;
        $immersions[]=$item;
      }
      $irRes=$Core->query("SELECT * FROM immersion_requests WHERE immId={$imm->immId} AND shipId=$shipId");
      while($ir=$irRes->fetch_object()){
        $reqData=json_decode($ir->reqData, true);
        $ciData=json_decode($ir->checkedIn, true);
        foreach($immersions as $iKey=>$iData){
          $id=$iData->id;
          if(in_array($id,$reqData)){
            $immersions[$iKey]->requested++;
            $totalImmersionRequests++;
          }
          if(in_array($id,$ciData)){
            $immersions[$iKey]->checkedIn++;
            $totalImmersionCheckins++;
          }
        }
      }
      $data[]=array('');
      $data[]=array('IMMERSIONS');
      
      $data[]=array(
        "Total Immersion Requests: $totalImmersionRequests"
      );
      $data[]=array(
        "Total Immersion Check-Ins: $totalImmersionCheckins"
      );
      $data[]=array('');
      $data[]=array('Immersion Title','Date and Time','Requests','Check-Ins');
      foreach($immersions as $id=>$item){
        $data[]=array(
          strtoupper($item->title),
          $item->fTime,
          $item->requested,
          $item->checkedIn
        );
      }
    }

    $irRequested=array();
    $irBooked=array();
    $irRejected=array();
    $irTotal=array();
    $totalIrRequests=0;
    $totalIrBooked=0;
    $totalIrRejected=0;

    if($irData=$Core->query("SELECT irData FROM ships WHERE shipId=$shipId")->fetch_object()->irData){
      $irData=json_decode($irData);
      $irTopics=array();
      foreach($irData as $id=>$item){
        $topic=$item->title;
        $irTopics[]=$topic;
        $irRequested[$topic]=0;
        $irBooked[$topic]=0;
        $irRejected[$topic]=0;
        $irTotal[$topic]=0;
      }

      $irRes=$Core->query("SELECT * FROM interview_requests WHERE shipId=$shipId");
      
      while($ir=$irRes->fetch_object()){
        if($ir->irSelected==""){
          $ir->irSelected="[]";
        }
        if($ir->booked==""){
          $ir->booked="[]";
        }
        if($ir->rejected==""){
          $ir->rejected="[]";
        }
        $requested=json_decode($ir->irSelected,true);
        $booked=json_decode($ir->booked,true);
        $rejected=json_decode($ir->rejected,true);
        
        foreach($requested as $id=>$item){
          $irRequested[$item]++;
          $irTotal[$item]++;
          $totalIrRequests++;
        }
        foreach($booked as $id=>$item){
          $irBooked[$item]++;
          $irTotal[$item]++;
          $totalIrBooked++;
        }
        foreach($rejected as $id=>$item){
          $irRejected[$item]++;
          $irTotal[$item]++;
          $totalIrRejected++;
        }
      }
      $data[]=array('');
      $data[]=array('INTERVIEW REQUESTS');
      $data[]=array("Total Requests: $totalIrRequests");
      $data[]=array("Total Booked: $totalIrBooked");
      $data[]=array("Total Rejected: $totalIrRejected");
      $data[]=array('');
      $data[]=array("Topic","Requested","Booked","Rejected");
      
      $resCount=1;
      foreach($irTopics as $id=>$item){
        $data[]=array(
          $item,
          $irRequested[$item],
          $irBooked[$item],
          $irRejected[$item]
        );
      }
    }  
    $result=0;
    if($resCount>0){
      //Write the CSV...
      $result=1;
      // foreach($data as $key=>$item){
      //   foreach($item as $index=>$value){
      //     $data[$key][$index]=legacy_utf8($value);
      //   }
      // }
      $title="post-sailing-statistics";
      
      $title=strtolower($title);
      $title=preg_replace("/[ ._]/",'-',$title);
      $title=preg_replace("/[^a-z\-]/",'',$title);
      $title=preg_replace("/--+/",'-',$title);
      $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
      $title.=".csv";
      $fileName=$title;
      $path=CORE_DOC_ROOT."temp/$fileName";
      $fp=fopen($path,'w');
      fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));

      foreach($data as $item){
        fputcsv($fp, $item);
      }
      fclose($fp);
    }

    return array(
      'result'=>$result,
      'fileId'=>$fileName
    );
  }

  function ExportEmmaList($Core){
    date_default_timezone_set('America/New_York');
    $listId=intval($_POST['listId']);
    $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")->fetch_object();
    $shipId=intval($list->shipId);
    $data=array(
      array("EMMA list export for {$list->listName}"),
      array("Generated ".date('D. M j, Y \a\t g:ia',time())),
      array("By: ".substr($Core->firstName,0,1).". ".$Core->lastName),
      array(''),
      array(
        "First Name",
        "Last Name",
        "Email",
      )
    );

    $luRes=$Core->query("SELECT * FROM listusers WHERE listId=$listId");
    while($lu=$luRes->fetch_object()){
      $userId=intval($lu->userId);
      $user=$Core->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt FROM users WHERE userId=$userId")->fetch_object();
      $rsvp=$Core->query("SELECT rsvpStatus, rsvpData FROM rsvp WHERE listId=$listId AND userId=$userId")->fetch_object();
      $lu->lastModified=date('M. j, Y \a\t g:ia', strtotime($lu->lastModified));
      $sailingData=$Core->query("SELECT * FROM sailings WHERE shipId=$shipId");
      $sailings=array();
      while($s=$sailingData->fetch_object()){
        $sid=intval($s->sailingId);;
        $sailings[$sid]=$s->sailingLocation.": from ".date('n/j', strtotime($s->sailingDateStart))." to ".date('n/j', strtotime($s->sailingDateEnd));
      }

      $rData=json_decode($rsvp->rsvpData);
      $sailingLine="Not specified";
      // if($list->inviteType==0){
      //   //Require one
      //   if(isset($rData->sailingPref)){
      //     $rData->sailingPref=intval($rData->sailingPref);
      //     if($rData->sailingPref>0){
      //       $sailingLine=$sailings[intval($rData->sailingPref)];
      //     }
      //   }else{
      //     $sailingLine="Not Specified";
      //   }
      // }else{
        //Pref choice
        if(isset($rData->sailingSelect) && sizeof($rData->sailingSelect)>0){
          foreach($rData->sailingSelect as $ss){
            $ss=intval($ss);
            if($ss>0){
              $sailingLine.=$sailings[$ss].", ";
            }
          }
          $sailingLine=substr($sailingLine,0,-2);          
        }else{
          $sailingLine="Not Specified";
        }        
      // } 

      $lm="(Not Set)";
      // if($lmq=$Core->query("SELECT lastModified FROM listusers WHERE userId=$userId AND listId=$listId")->fetch_object()){
      //   $lm=date('M. j, Y \a\t g:ia', strtotime($lmq->lastModified));
      // }
      if($lu->lastModified!=""){
        // $lm=date('M. j, Y \a\t g:ia', strtotime($lu->lastModified));
        $lm=$lu->lastModified;
      }

      if($rsvp->rsvpStatus==5){
        $data[]=array(
          $user->firstName,
          strlen($user->lastName)==0?"":$user->lastName,
          $user->emailAddress
        );
      }
    }
    foreach($data as $key=>$item){
      foreach($item as $index=>$value){      
        $data[$key][$index]=utf8_decode(legacy_utf8($value));
      }
    }
    //Write the CSV...
    $title=strtolower($list->listName);
    $title=preg_replace("/[ ._]/",'-',$title);
    $title=preg_replace("/[^a-z\-]/",'',$title);
    $title=preg_replace("/--+/",'-',$title);
    $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
    $title.=".csv";
    $fileName=$title;
    $path=CORE_DOC_ROOT."temp/$fileName";
    $fp=fopen($path,'w');
    fwrite($fp,pack("CCC",0xef,0xbb,0xbf));
    fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));

    foreach($data as $item){
      fputcsv($fp, $item);
    }
    fclose($fp);

    return array(
      'result'=>1,
      'fileId'=>$fileName
    );
  }

  function ExportEmmaShip($Core){
    date_default_timezone_set('America/New_York');
    $fullShip=$_POST['fullShip']==1?true:false;
    $shipId=intval($_POST['shipId']);
    $lists=array();
    $listRes=$Core->query("SELECT * FROM lists WHERE shipId=$shipId AND allowToolbox=1 ORDER BY listName ASC");
    $title="EMMA export for ";
    $sailName="";
    if($fullShip){
      $title.=$_POST['shipName'];
      while($list=$listRes->fetch_object()){
        $lists[]=$list;
      }      
    }else{
      $sailId=intval($_POST['sailId']);   
      $sailName=$_POST['sailName'];
      $title.=$sailName;  
      while($list=$listRes->fetch_object()){
        $sailingId=json_decode($list->sailingId);
        if(in_array($sailId,$sailingId)){
          $lists[]=$list;
        }
      }
    }
    
    $data=array(
      array($title),
      array("Generated ".date('D. M j, Y \a\t g:ia',time())),
      array("By: ".substr($Core->firstName,0,1).". ".$Core->lastName),
      array(''),
      array(
        "List Name",
        "First Name",
        "Last Name",
        "Email",
      )
    );
    $resCount=0;
    foreach($lists as $list){

      $listId=$list->listId;
      $luRes=$Core->query("SELECT * FROM listusers WHERE listId=$listId");
      while($lu=$luRes->fetch_object()){
        $resCount++;
        $userId=intval($lu->userId);
        $user=$Core->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt FROM users WHERE userId=$userId")->fetch_object();
        $rsvp=$Core->query("SELECT rsvpStatus, rsvpData FROM rsvp WHERE listId=$listId AND userId=$userId")->fetch_object();
        $lu->lastModified=date('M. j, Y \a\t g:ia', strtotime($lu->lastModified));
        $sailingData=$Core->query("SELECT * FROM sailings WHERE shipId=$shipId");
        $sailings=array();
        while($s=$sailingData->fetch_object()){
          $sid=intval($s->sailingId);;
          $sailings[$sid]=$s->sailingLocation.": from ".date('n/j', strtotime($s->sailingDateStart))." to ".date('n/j', strtotime($s->sailingDateEnd));
        }
        // switch($rsvp->rsvpStatus){
        //   case 0:
        //     $rsvp->rsvpStatus='Not yet invited';
        //     break;
        //   case 1:
        //     $rsvp->rsvpStatus='Invited, RSVP Pending';
        //     break;
        //   case 2:
        //     $rsvp->rsvpStatus='RSVP Decline';
        //     break;
        //   case 3:
        //     $rsvp->rsvpStatus='RSVP Accepted, Pending approval';
        //     break;
        //   case 4:
        //     $rsvp->rsvpStatus='Denied by Admin';
        //     break;
        //   case 5:
        //     $rsvp->rsvpStatus='Approved';
        //     break;
        // }
        $rData=json_decode($rsvp->rsvpData);
        $sailingLine="Not specified";
        // if($list->inviteType==0){
        //   //Require one
        //   if(isset($rData->sailingPref)){
        //     $rData->sailingPref=intval($rData->sailingPref);
        //     if($rData->sailingPref>0){
        //       $sailingLine=$sailings[intval($rData->sailingPref)];
        //     }
        //   }else{
        //     $sailingLine="Not Specified";
        //   }
        // }else{
          //Pref choice
          if(isset($rData->sailingSelect) && sizeof($rData->sailingSelect)>0){
            foreach($rData->sailingSelect as $ss){
              $ss=intval($ss);
              if($ss>0){
                $sailingLine.=$sailings[$ss].", ";
              }
            }
            $sailingLine=substr($sailingLine,0,-2);          
          }else{
            $sailingLine="Not Specified";
          }        
        // } 

        $lm="(Not Set)";
        // if($lmq=$Core->query("SELECT ts FROM modlog WHERE userId=$userId AND listId=$listId ORDER BY ts DESC LIMIT 1")->fetch_object()){
        //   $lm=date('M. j, Y \a\t g:ia', strtotime($lmq->ts));
        // }
        if($lu->lastModified!=""){
          $lm=$lu->lastModified;
        }
        if($rsvp->rsvpStatus==5){
          $data[]=array(
            $list->listName,
            $user->firstName,
            $user->lastName,
            $user->emailAddress
          );
        }
      }
    }
    
    $result=0;
    if($resCount>0){
      //Write the CSV...
      $result=1;
      foreach($data as $key=>$item){
        foreach($item as $index=>$value){
          $data[$key][$index]=legacy_utf8($value);
        }
      }
      if($fullShip){
        $title="ship-EMMA";
      }else{
        $title="sailing-EMMA";
      }
      $title=strtolower($title);
      $title=preg_replace("/[ ._]/",'-',$title);
      $title=preg_replace("/[^a-z\-]/",'',$title);
      $title=preg_replace("/--+/",'-',$title);
      $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
      $title.=".csv";
      $fileName=$title;
      $path=CORE_DOC_ROOT."temp/$fileName";
      $fp=fopen($path,'w');
      fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));

      foreach($data as $item){
        fputcsv($fp, $item);
      }
      fclose($fp);
    }

    return array(
      'result'=>$result,
      'fileId'=>$fileName
    );
  }

  function ExportByShip($Core){
    date_default_timezone_set('America/New_York');
    $fullShip=$_POST['fullShip']==1?true:false;
    $shipId=intval($_POST['shipId']);
    $lists=array();
    $listRes=$Core->query("SELECT * FROM lists WHERE shipId=$shipId ORDER BY listName ASC");
    $title="Full export for ";
    $sailName="";
    if($fullShip){
      $title.=$_POST['shipName'];
      while($list=$listRes->fetch_object()){
        $lists[]=$list;
      }      
    }else{
      $sailId=intval($_POST['sailId']);   
      $sailName=$_POST['sailName'];
      $title.=$sailName;  
      while($list=$listRes->fetch_object()){
        $sailingId=json_decode($list->sailingId);
        if(in_array($sailId,$sailingId)){
          $lists[]=$list;
        }
      }
    }
    
    $data=array(
      array($title),
      array("Generated ".date('D. M j, Y \a\t g:ia',time())),
      array("By: ".substr($Core->firstName,0,1).". ".$Core->lastName),
      array(''),
      array(
        "List Name",
        "User ID",
        "Requested Sailings",
        "First Name",
        "Middle Name",
        "Last Name",
        "Email",
        "Email Alt",
        "RSVP Status",
        "Preferred Name",
        "Citizenship",
        "Passport No.",
        "DOB",
        "Media",
        "Position",
        "Mobile Number",
        "Work Number",
        "Twitter",
        "Instagram",
        "Other Social",
        "Gender",        
        "Restrictions",
        // "Shoe Size",
        // "Jacket Size",
        "Has Guest",
        "Guest First Name",
        "Guest Middle Name",
        "Guest Last Name",
        "Guest Citizenship",
        "Guest Passport No.",
        "Guest DOB",
        "Guest Email",
        "Guest Restrictions",
        "Require Outbound Flight",
        "Outbound Airport",
        "Require Inbound Flight",
        "Inbound Airport",
        "Seat Preference",
        "Loyalty Number",
        "Other Flight Needs",
        "Special Needs/Requests",
        "Story Angle",
        "Special Transfer",
        "Hotel Needed",
        "Dining Prefs",
        "Special Accommodations",
        "Special Activities",        
        "Booking Number",
        "Booking Number (Alt)",
        "Stateroom",
        "Last Modified"
      )
    );
    $resCount=0;
    foreach($lists as $list){

      $listId=$list->listId;
      $luRes=$Core->query("SELECT * FROM listusers WHERE listId=$listId");
      while($lu=$luRes->fetch_object()){
        $resCount++;
        $userId=intval($lu->userId);
        $user=$Core->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt FROM users WHERE userId=$userId")->fetch_object();
        $rsvp=$Core->query("SELECT rsvpStatus, rsvpData FROM rsvp WHERE listId=$listId AND userId=$userId")->fetch_object();
        $lu->lastModified=date('M. j, Y \a\t g:ia', strtotime($lu->lastModified));
        $sailingData=$Core->query("SELECT * FROM sailings WHERE shipId=$shipId");
        $sailings=array();
        while($s=$sailingData->fetch_object()){
          $sid=intval($s->sailingId);;
          $sailings[$sid]=$s->sailingLocation.": from ".date('n/j', strtotime($s->sailingDateStart))." to ".date('n/j', strtotime($s->sailingDateEnd));
        }
        switch($rsvp->rsvpStatus){
          case 0:
            $rsvp->rsvpStatus='Not yet invited';
            break;
          case 1:
            $rsvp->rsvpStatus='Invited, RSVP Pending';
            break;
          case 2:
            $rsvp->rsvpStatus='RSVP Decline';
            break;
          case 3:
            $rsvp->rsvpStatus='RSVP Accepted, Pending approval';
            break;
          case 4:
            $rsvp->rsvpStatus='Denied by Admin';
            break;
          case 5:
            $rsvp->rsvpStatus='Approved';
            break;
        }
        $rData=json_decode($rsvp->rsvpData);
        $sailingLine="Not specified";
        // if($list->inviteType==0){
        //   //Require one
        //   if(isset($rData->sailingPref)){
        //     $rData->sailingPref=intval($rData->sailingPref);
        //     if($rData->sailingPref>0){
        //       $sailingLine=$sailings[intval($rData->sailingPref)];
        //     }
        //   }else{
        //     $sailingLine="Not Specified";
        //   }
        // }else{
          //Pref choice
          
          // if(isset($rData->sailingSelect)){
          //   foreach($rData->sailingSelect as $ss){
          //     $ss=intval($ss);
          //     if($ss>0){
          //       $sailingLine.=$sailings[$ss].", ";
          //     }
          //   }
          //   $sailingLine=substr($sailingLine,0,-2);          
          // }else{
            $sailingLine="Not Specified";
          // }        
        // } 

        $lm="(Not Set)";
        // if($lmq=$Core->query("SELECT ts FROM modlog WHERE userId=$userId AND listId=$listId ORDER BY ts DESC LIMIT 1")->fetch_object()){
        //   $lm=date('M. j, Y \a\t g:ia', strtotime($lmq->ts));
        // }
        if($lu->lastModified!=""){
          $lm=$lu->lastModified;
        }

        $shoes="";

        if(isset($rData->ownShoes)){
          if($rData->ownShoes){
            $shoes="Guest will provide";
          }
        }
        if($shoes==""){
          if(isset($rData->shoeSize)){
            $shoes=$rData->shoeSize;
          }
          if(isset($rData->shoeStyle)){
            $shoes.="/".$rData->shoeStyle;
          }
          if(isset($rData->sizeRegion)){
            $shoes.="/".$rData->sizeRegion;
          }
        }

        $data[]=array(
          $list->listName,
          $userId,
          $sailingLine,
          $user->firstName,
          $user->middleName,
          $user->lastName,
          $user->emailAddress,
          $user->emailAlt,
          $rsvp->rsvpStatus,
          isset($rData->prefName)?$rData->prefName:'',
          isset($rData->citizenship)?$rData->citizenship:'',
          isset($rData->passport)?$rData->passport:'',
          isset($rData->dob)?$rData->dob:'',
          isset($rData->media)?$rData->media:'',
          isset($rData->position)?$rData->position:'',
          isset($rData->mobile)?$rData->mobile:'',
          isset($rData->work)?$rData->work:'',
          isset($rData->twitter)?$rData->twitter:'',
          isset($rData->insta)?$rData->insta:'',
          isset($rData->otherSocial)?$rData->otherSocial:'',
          isset($rData->gender)?$rData->gender:'',
          isset($rData->restrictionDetail)?$rData->restrictionDetail:'',
          // $shoes,
          //isset($rData->jacketSize)?$rData->jacketSize:'',
          isset($rData->guest)?$rData->guest:'',
          isset($rData->guestFirstName)?$rData->guestFirstName:'',
          isset($rData->guestMiddleName)?$rData->guestMiddleName:'',
          isset($rData->guestLastName)?$rData->guestLastName:'',
          isset($rData->guestCitizenship)?$rData->guestCitizenship:'',
          isset($rData->guestPassport)?$rData->guestPassport:'',
          isset($rData->guestDob)?$rData->guestDob:'',
          isset($rData->guestEmail)?$rData->guestEmail:'',
          isset($rData->guestRestrictionDetail)?$rData->guestRestrictionDetail:'',
          isset($rData->outboundFlight)?$rData->outboundFlight:'',
          isset($rData->outboundAirport)?$rData->outboundAirport:'',
          isset($rData->inboundFlight)?$rData->inboundFlight:'',
          isset($rData->inboundAirport)?$rData->inboundAirport:'',
          isset($rData->seatPreference)?$rData->seatPreference:'',
          isset($rData->loyaltyNumber)?$rData->loyaltyNumber:'',
          isset($rData->other)?$rData->other:'',
          isset($rData->specialNeeds)?$rData->specialNeeds:'',

          isset($rData->storyAngle)?$rData->storyAngle:'',      
          isset($rData->specialTransfer)?$rData->specialTransfer:'',        
          isset($rData->hotelNeeded)?$rData->hotelNeeded:'',        
          isset($rData->diningPrefs)?$rData->diningPrefs:'',        
          isset($rData->specialAccommodations)?$rData->specialAccommodations:'',        
          isset($rData->specialActivities)?$rData->specialActivities:'',                  
          isset($lu->reservationNo)?$lu->reservationNo:'',    
          isset($lu->reservationNo2)?$lu->reservationNo2:'',              
          isset($lu->stateroom)?$lu->stateroom:'',
          $lm
        );
      }
    }
    
    $result=0;
    if($resCount>0){
      //Write the CSV...
      $result=1;
      foreach($data as $key=>$item){
        foreach($item as $index=>$value){
          $data[$key][$index]=legacy_utf8($value);
        }
      }
      if($fullShip){
        $title="ship-export";
      }else{
        $title="sailing-export";
      }
      $title=strtolower($title);
      $title=preg_replace("/[ ._]/",'-',$title);
      $title=preg_replace("/[^a-z\-]/",'',$title);
      $title=preg_replace("/--+/",'-',$title);
      $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
      $title.=".csv";
      $fileName=$title;
      $path=CORE_DOC_ROOT."temp/$fileName";
      
      $fp=fopen($path,'w');
      fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));

      foreach($data as $item){
        fputcsv($fp, $item);
      }
      fclose($fp);
    }

    return array(
      'result'=>$result,
      'fileId'=>$fileName
    );
  }

  function ExportFullList($Core){
    date_default_timezone_set('America/New_York');
    $listId=intval($_POST['listId']);
    $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")->fetch_object();
    $shipId=intval($list->shipId);

    // if($Core->userId==1){
    //   $Core->pre_dump($_POST);
    //   die();
    // }
    $data=array(
      array("Full list export for {$list->listName}"),
      array("Generated ".date('D. M j, Y \a\t g:ia',time())),
      array("By: ".substr($Core->firstName,0,1).". ".$Core->lastName),
      array(''),
      array(
        "User ID",
        "Requested Sailings",
        "First Name",
        "Middle Name",
        "Last Name",
        "Email",
        "Email Alt",
        "RSVP Status",
        "Preferred Name",
        "Citizenship",
        "Passport No.",
        "DOB",
        "Media",
        "Position",
        "Mobile Number",
        "Work Number",
        "Twitter",
        "Instagram",
        "Other Social",
        "Gender",        
        "Restrictions",
        
        "Shoe Size",
        "Jacket Size",
        // "Has Guest",
        // "Guest First Name",
        // "Guest Middle Name",
        // "Guest Last Name",
        // "Guest Citizenship",
        // "Guest Passport No.",
        // "Guest DOB",
        // "Guest Email",
        // "Guest Restrictions",
        "Require Outbound Flight",
        "Outbound Airport",
        "Require Inbound Flight",
        "Inbound Airport",
        "Seat Preference",
        "Loyalty Number",
        "Other Flight Needs",
        "Special Needs/Requests",
        "Story Angle",
        "Special Transfer",
        "Hotel Needed",
        "Dining Prefs",
        "Special Accommodations",
        "Special Activities",
        "Last Modified"
      )
    );

    $luRes=$Core->query("SELECT * FROM listusers WHERE listId=$listId");
    while($lu=$luRes->fetch_object()){
      $userId=intval($lu->userId);
      $user=$Core->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt FROM users WHERE userId=$userId")->fetch_object();
      $rsvp=$Core->query("SELECT rsvpStatus, rsvpData FROM rsvp WHERE listId=$listId AND userId=$userId")->fetch_object();
      $lu->lastModified=date('M. j, Y \a\t g:ia', strtotime($lu->lastModified));
      $sailingData=$Core->query("SELECT * FROM sailings WHERE shipId=$shipId");
      $sailings=array();
      while($s=$sailingData->fetch_object()){
        $sid=intval($s->sailingId);;
        $sailings[$sid]=$s->sailingLocation.": from ".date('n/j', strtotime($s->sailingDateStart))." to ".date('n/j', strtotime($s->sailingDateEnd));
      }
      switch($rsvp->rsvpStatus){
        case 0:
          $rsvp->rsvpStatus='Not yet invited';
          break;
        case 1:
          $rsvp->rsvpStatus='Invited, RSVP Pending';
          break;
        case 2:
          $rsvp->rsvpStatus='RSVP Decline';
          break;
        case 3:
          $rsvp->rsvpStatus='RSVP Accepted, Pending approval';
          break;
        case 4:
          $rsvp->rsvpStatus='Denied by Admin';
          break;
        case 5:
          $rsvp->rsvpStatus='Approved';
          break;
      }
      $rData=json_decode($rsvp->rsvpData);
      $sailingLine="Not specified";
      // if($list->inviteType==0){
      //   //Require one
      //   if(isset($rData->sailingPref)){
      //     $rData->sailingPref=intval($rData->sailingPref);
      //     if($rData->sailingPref>0){
      //       $sailingLine=$sailings[intval($rData->sailingPref)];
      //     }
      //   }else{
      //     $sailingLine="Not Specified";
      //   }
      // }else{
        //Pref choice
        if(isset($rData->sailingSelect) && sizeof($rData->sailingSelect)>0){
          foreach($rData->sailingSelect as $ss){
            $ss=intval($ss);
            if($ss>0){
              $sailingLine.=$sailings[$ss].", ";
            }
          }
          $sailingLine=substr($sailingLine,0,-2);          
        }else{
          $sailingLine="Not Specified";
        }        
      // } 

      $lm="(Not Set)";
      // if($lmq=$Core->query("SELECT lastModified FROM listusers WHERE userId=$userId AND listId=$listId")->fetch_object()){
      //   $lm=date('M. j, Y \a\t g:ia', strtotime($lmq->lastModified));
      // }
      if($lu->lastModified!=""){
        // $lm=date('M. j, Y \a\t g:ia', strtotime($lu->lastModified));
        $lm=$lu->lastModified;
      }

      $shoes="";

      if(isset($rData->ownShoes)){
        if($rData->ownShoes){
          $shoes="Guest will provide";
        }
      }
      if($shoes==""){
        if(isset($rData->shoeSize)){
          $shoes=$rData->shoeSize;
        }
        if(isset($rData->shoeStyle)){
          $shoes.="/".$rData->shoeStyle;
        }
        if(isset($rData->sizeRegion)){
          $shoes.="/".$rData->sizeRegion;
        }
      }
      // $user->firstName=utf8_decode($user->firstName);      
      $data[]=array(
        $userId,
        $sailingLine,
        $user->firstName,
        strlen($user->middleName)==0?"":$user->middleName,
        strlen($user->lastName)==0?"":$user->lastName,
        $user->emailAddress,
        $user->emailAlt,
        $rsvp->rsvpStatus,
        isset($rData->prefName)?$rData->prefName:'',
        isset($rData->citizenship)?$rData->citizenship:'',
        isset($rData->passport)?$rData->passport:'',
        isset($rData->dob)?$rData->dob:'',
        isset($rData->media)?$rData->media:'',
        isset($rData->position)?$rData->position:'',
        isset($rData->mobile)?$rData->mobile:'',
        isset($rData->work)?$rData->work:'',
        isset($rData->twitter)?$rData->twitter:'',
        isset($rData->insta)?$rData->insta:'',
        isset($rData->otherSocial)?$rData->otherSocial:'',
        isset($rData->gender)?$rData->gender:'',
        isset($rData->restrictionDetail)?$rData->restrictionDetail:'',
        $shoes,
        isset($rData->jacketSize)?$rData->jacketSize:'',
        // isset($rData->guest)?$rData->guest:'',
        // isset($rData->guestFirstName)?$rData->guestFirstName:'',
        // isset($rData->guestMiddleName)?$rData->guestMiddleName:'',
        // isset($rData->guestLastName)?$rData->guestLastName:'',
        // isset($rData->guestCitizenship)?$rData->guestCitizenship:'',
        // isset($rData->guestPassport)?$rData->guestPassport:'',
        // isset($rData->guestDob)?$rData->guestDob:'',
        // isset($rData->guestEmail)?$rData->guestEmail:'',
        // isset($rData->guestRestrictionDetail)?$rData->guestRestrictionDetail:'',
        isset($rData->outboundFlight)?$rData->outboundFlight:'',
        isset($rData->outboundAirport)?$rData->outboundAirport:'',
        isset($rData->inboundFlight)?$rData->inboundFlight:'',
        isset($rData->inboundAirport)?$rData->inboundAirport:'',
        isset($rData->seatPreference)?$rData->seatPreference:'',
        isset($rData->loyaltyNumber)?$rData->loyaltyNumber:'',
        isset($rData->other)?$rData->other:'',
        isset($rData->specialNeeds)?$rData->specialNeeds:'',

        isset($rData->storyAngle)?$rData->storyAngle:'',      
        isset($rData->specialTransfer)?$rData->specialTransfer:'',        
        isset($rData->hotelNeeded)?$rData->hotelNeeded:'',        
        isset($rData->diningPrefs)?$rData->diningPrefs:'',        
        isset($rData->specialAccommodations)?$rData->specialAccommodations:'',        
        isset($rData->specialActivities)?$rData->specialActivities:'',        
        $lm
      );
    }
    foreach($data as $key=>$item){
      // foreach($item as $index=>$value){      
      //   // $data[$key][$index]=legacy_utf8($value);
      //   // $data[$key][$index]=legacy_utf8(utf8_decode($value));
      // }
      // $data[$key]=array_map("utf8_decode",$item);
    }
    
    //Write the CSV...
    $title=strtolower($list->listName);
    $title=preg_replace("/[ ._]/",'-',$title);
    $title=preg_replace("/[^a-z\-]/",'',$title);
    $title=preg_replace("/--+/",'-',$title);
    $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
    $title.=".csv";
    $fileName=$title;
    $path=CORE_DOC_ROOT."temp/$fileName";
    $fp=fopen($path,'w');
    // fwrite($fp,pack("CCC",0xef,0xbb,0xbf));
    // fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));


    foreach($data as $item){
      fputcsv($fp, $item);
    }
    fclose($fp);
    return array(
      'result'=>1,
      'fileId'=>$fileName
    );
  }

  function LinkSearch($Core){
    $term=$_POST['term'];
    $term="%$term%";
    $thisUser=intval($_POST['thisUser']);
    $listId=intval($_POST['listId']);
    $sql=<<<SQL
      SELECT * FROM listusers AS lu 
      LEFT JOIN users as u 
      ON lu.userId=u.userId 
      WHERE lu.userId!=$thisUser
      AND lu.listId=$listId
      AND (
        u.firstName LIKE ? OR 
        u.lastName LIKE ? OR 
        u.emailAddress LIKE ?
      )
      ORDER BY u.lastName ASC
SQL;
    $uRes=$Core->Prepared($sql,'sss',array($term,$term,$term));
    $linkResults=array();
    $result=0;
    while($user=$uRes->fetch_object()){
      $result=1;
      $userId=$user->userId;
      $linked=$Core->query("SELECT COUNT(linkId) AS linkCount FROM guest_links WHERE primaryId=$userId OR secondaryId=$userId")->fetch_object()->linkCount;
      if($linked==0){
        $linkResult[]=array(
          'lastName'=>$user->lastName,
          'firstName'=>$user->firstName,
          'userId'=>$user->userId,
          'emailAddress'=>$user->emailAddress
        );
      }
    }
    return array(
      'result'=>$result,
      'linkResults'=>$linkResult
    );
  }

  function StatusOverride($Core){
    $listId=intval($_POST['listId']);
    $userId=intval($_POST['userId']);
    $rsvpStatus=intval($_POST['rsvpStatus']);
    
    $sql=<<<SQL
      UPDATE rsvp SET rsvpStatus=? WHERE listId=? AND userId=?
SQL;
    $filter='iii';    
    $params=array(
      $rsvpStatus,
      $listId,
      $userId
    );
    $Core->Prepared($sql,$filter,$params);
    
    return array(
      'result'=>1
    );
  }

  function ApproveGuest($Core){
    $listId=intval($_POST['listId']);
    $userId=intval($_POST['userId']);
    $approve=intval($_POST['approve']);
    $reservationNo=$_POST['reservationNo'];
    $reservationNo2=$_POST['reservationNo2'];
    $stateroom=$_POST['stateroom'];
    $shipId=intval($_POST['shipId']);
    $rsvpStatus=$approve==1?5:4;
    $ts=date('Y-m-d H:i:s', time());
    
    if($approve==1){
      $rsvpStatus=5;      
      $Core->ModLog($userId,$listId,$shipId,"GUEST_RSVP_REQUEST_APPROVED");  
    }else{
      $rsvpStatus=4;
      $Core->ModLog($userId,$listId,$shipId,"GUEST_RSVP_REQUEST_DENIED");
    }
    $ts=date('Y-m-d H:i:00',time());
    $sql=<<<SQL
      UPDATE rsvp SET rsvpStatus=$rsvpStatus WHERE listId=$listId AND userId=$userId;
SQL;
    $Core->query($sql);

    $sql=<<<SQL
      UPDATE listusers SET reservationNo=?, reservationNo2=?, stateroom=?, lastModified=? WHERE listId=? AND userId=?
SQL;
    $Core->Prepared($sql,'sssiis',array($reservationNo,$reservationNo2,$stateroom,$listId,$userId, $ts));
    
    $list=$Core->query("SELECT * FROM lists WHERE listId=$listId")
    ->fetch_object();
    $tempIds=json_decode($list->templateAccess);
    $mailSent=false;

    // $Core->query("DELETE FROM alerts WHERE category='rsvpaccept' AND userId=$userId AND listId=$listId");
    $Core->query("UPDATE alerts SET handled=1 WHERE category='rsvpaccept' AND userId=$userId AND listId=$listId");
    
    // if($Core->userId==1){
    //   echo sizeof($tempIds);
    //   echo "<br>";
    //   echo $rsvpStatus."<br>".$list->allowToolbox;
    //   die();
    // }

    if(sizeof($tempIds)>0 && $rsvpStatus==5 && $list->allowToolbox==1){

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

      // if($Core->userId==1){
      //   echo "Text: <br>";
      //   echo $html;die();
      // }
      // $html=legacy_utf8($html);
      // $text=legacy_utf8($text);


      if($rsvpStatus==5 && $approve==1){
        sendEmail($subject, $text, $html, array($list->user->emailAddress));
      }
      
      $sql=<<<SQL
        INSERT INTO mail_log
        (userId,listId,mailType,shipId) VALUES(
          $userId,$listId,3,$shipId
        )
SQL;

      $Core->query($sql);
      $mailSent=true;
    }

    return array(
      'result'=>1,
      'mailResult'=>$mailSent?' and was sent an access-granted notification.':''
    );
  }

  function DeleteList($Core){
    $listId=intval($_POST['listId']);
    $Core->query("DELETE FROM agenda_items WHERE listId=$listId");
    $Core->query("DELETE FROM immersion_requests WHERE listId=$listId");
    $Core->query("DELETE FROM listusers WHERE listId=$listId");
    $Core->query("DELETE FROM lists WHERE listId=$listId");

    $uRes=$Core->query("SELECT * FROM users");
    while($user=$uRes->fetch_object()){
      $acl=json_decode($user->acl);
      if($acl->userLevel=="LST"){
        $la=$acl->listAssignments;
        $i=array_search($listId,$la);
        if($i!==false){
          array_splice($la, $i, 1);
          $acl->listAssignments=$la;
          $acl=json_encode($acl);
          $Core->Prepared("UPDATE users SET acl=? WHERE userId={$user->userId}",'s',array($acl));         
        }
      }
    }

    return array(
      'result'=>1
    );
  }

  function ListUpdate($Core){
    $listId=$_POST['listId'];
    $listData=$_POST['listData'];
    $params=array();
    $filter="";
    $sql="UPDATE lists SET ";
    foreach($listData as $field=>$value){
      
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
            if($field=="subjectInvite"||$field=="subjectWelcome"||$field=="subjectAccess"){
              $value=base64_encode($value);
            }else{
              $value=legacy_utf8($value);
            }            
      
            $params[]=$value;
            $sql.="$field=?, ";
          }
        }
      }
    }
    $sql=substr($sql, 0, -2);
    $sql.=" WHERE listId=$listId";
    $Core->Prepared($sql,$filter,$params);

    return array(
      'result'=>1
    );
  }

  function ListCreate($Core){
    
    $listData=$_POST['listData'];
    $params=array();
    $filter="";
    $sql="INSERT INTO lists(";
    $values=" VALUES (";
    foreach($listData as $field=>$value){
      
      if(is_array($value)){
        $value=json_encode($value);
        $filter.="s";
        $params[]=$value;
        $sql.="$field,";
        $values.="?,";
      }else{
        if(is_numeric($value)){
          $filter.="i";
          $params[]=$value;
          $sql.="$field,";
          $values.="?,";
        }else{
          if($value!=""){
            $filter.="s";
            if($field=="subjectInvite"||$field=="subjectWelcome"||$field=="subjectAccess"){
              $value=base64_encode($value);
            }else{
              $value=legacy_utf8($value);
            }            
            $params[]=$value;
            $sql.="$field,";
            $values.="?,";
          }
          //$value=$Core->TextSafe($value,true);
        }
      }    
    }
    $sql=substr($sql, 0, -1);
    $values=substr($values, 0, -1);
    $sql.=") $values)";    
    $Core->Prepared($sql,$filter,$params);
    $listId=$Core->insertId;

    $_SESSION['acpLastTab']=1;
    return array(
      'result'=>1,
      'listId'=>$listId
    );
  }

