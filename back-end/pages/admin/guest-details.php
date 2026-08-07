<?php 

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

  function AdminSection($Core){

    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    $shipId=$adminData->ship->shipId;
    $listId=0;
    $userId=0;
    $url=$_GET['page'];
    $url=str_replace("cms/guest-details","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);
    date_default_timezone_set('America/New_York');
    $acl=$Core->acl;
    

    if(isset($url[0])){
      $listId=intval($url[0]);
    }
    if(isset($url[1])){
      $userId=intval($url[1]);
    }
    
    $tabSelected=0;
    if(isset($url[2])){
      $tabSelected=$url[2];
    }  
    
    require 'dashboard-tabs/_rsvp-form.php';
    $list=array();
    $listUser=array();

    $list=(Object) null;
    $listUser=(Object) null;
    foreach($adminData->lists as $l){      
      if($l->listId==$listId){
        $list=$l;
        foreach($l->listUsers as $lu){
          if($lu->userId==$userId){
            if(!isset($lu->reservationNo)){
              $lu->reservationNo="";
            }
            if(!isset($lu->reservationNo2)){
              $lu->reservationNo2="";
            }
            if(!isset($lu->stateroom)){
              $lu->stateroom="";
            }
            $lu->rsvp=(Object) $lu->rsvp;
            $listUser=$lu;
            break;
          }
        }
        break;
      }
    }

    $_SESSION['lastList']=$listId;

    // Sailings
    $sailings=array();
    $assignSailings=array();
    $listStart="";
    $listEnd="";
    foreach($adminData->allSailings as $s){
      $assignSailings[]=$s;
      if(in_array($s->sailingId, $list->sailingId)){
        $sailings[]=$s;
        if($listStart==""){
          $listStart=$s->sailingDateStart;
        }else{
          if($s->sailingDateStart<$listStart){
            $listStart=$s->sailingDateStart;
          }  
        }
        if($listEnd==""){
          $listEnd=$s->sailingDateEnd;
        }else{
          if($s->sailingDateEnd>$listEnd){
            $listEnd=$s->sailingDateEnd;
          }
        }
      }
    }
    
    // Immersion Requests 


    
    $locations=array();
    $locRes=$Core->query("SELECT * FROM locations WHERE shipId=$shipId");
    while($loc=$locRes->fetch_object()){
      $loc->locationId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName);
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });
    
    if(!isset($listUser->rsvp->rsvpData)){
      $listUser->rsvp=(Object) array();
      $listUser->rsvp->rsvpData=(Object) array();

      if($r=$Core->query("SELECT rsvpData, rsvpStatus FROM rsvp WHERE userId={$listUser->userId} AND listId=$listId")->fetch_object()){
        $r->rsvpStatus=intval($r->rsvpStatus);
        $r->rsvpData=legacy_utf8($r->rsvpData);
        $r->rsvpData=json_decode($r->rsvpData);
        $listUser->rsvp=$r;
      }
      if(empty($listUser->rsvp->rsvpData)){
        $listUser->rsvp->rsvpData=(Object) array();
      }
    }


//     $sql=<<<SQL
//       SELECT * FROM immersion_requests AS ir
//       LEFT JOIN immersions AS i 
//       ON ir.immId=i.immId
//       WHERE ir.userId=$userId AND i.shipId={$adminData->shipContext}      
// SQL;

//     $immRes=$Core->query($sql);

  
//     $imm=$Core->query($sql)->fetch_object();
//     if(isset($imm->reqData)){
//       $imm->reqData=json_decode($imm->reqData);
//       $imm->reqStatus=intval($imm->reqStatus);      
//       $imm->immersionData=json_decode($imm->immersionData);  
//     }
//     if(is_null($imm)){
//       $imm=array();
//     }

    //New Immersions
    $sql=<<<SQL
      SELECT * FROM immersions WHERE shipId={$adminData->shipContext}
SQL;
    $imm=array();
    $sailStartU=strtotime($sailings[0]->sailingDateStart);
    $sailEndU=strtotime($sailings[0]->sailingDateEnd)+86399;

    if($immRes=$Core->query($sql)->fetch_object()){
      $immId=$immRes->immId;
      $immId=intval($immId);
      $immRes->immId=$immId;
      $immRes->reqData=array();
      $immRes->immersionData=json_decode($immRes->immersionData);
      $validImms=array();
      foreach($immRes->immersionData as $immKey=>$immItem){
        $immDate=strtotime($immItem->timeStart);        
        if($immDate>=$sailStartU && $immDate<=$sailEndU){
          $validImms[]=$immRes->immersionData[$immKey];
        }
      }
      $immRes->immersionData=$validImms;
      $validImms=array();
      $immRes->reqStatus=-1;
      $immRes->reqData=array();
      $immRes->reqId=0;
      if($ir=$Core->query("SELECT * FROM immersion_requests WHERE immId=$immId AND userId=$userId")->fetch_object()){
        $immRes->reqId=intval($ir->reqId);
        $immRes->reqStatus=intval($ir->reqStatus);        
        $immRes->reqData=json_decode($ir->reqData);
        
      }
      $imm=$immRes;
    }

    $agenda=$Core->GetUserAgenda($listUser->userId, $list->sailingId, $adminData->ship->shipId);

    $imm=json_encode($imm);
    $locations=json_encode($locations);
    $sailings=json_encode($sailings);
    $assignSailings=json_encode($assignSailings);
    $lists=$adminData->lists;
    if($Core->acl->userLevel=='LST'){
      $myLists=$Core->acl->listAssignments;
      foreach($lists as $key=>$item){
        if(!in_array($item->listId, $myLists)){
          unset($lists[$key]);
        }
      }
    }
    $ccVals=array();
    $ccDetails="";
    $ccRefId=0;
    if($ccRes=$Core->query("SELECT * FROM content_creation WHERE userId=$userId AND listId=$listId")->fetch_object()){
      $ccVals=json_decode($ccRes->items);
      if($ccRes->items_new!=""){
        $ccVals=json_decode($ccRes->items_new);
      }
      $ccDetails=$ccRes->details;
      // $ccDetails=legacy_utf8($ccDetails);
      // $ccDetails=addslashes($ccDetails);
      // $ccDetails=json_encode($ccDetails);
      // $ccDetails=trim($ccDetails,'"');
      $details=legacy_utf8($ccDetails);
      $details = str_replace(PHP_EOL,"\\n",json_encode($details));
      $details=substr($details,1);
      $details=substr($details,0,-1);
      $details=str_replace("'","\'", $details);
      $details=str_replace('"','\"',$details);   
      $ccDetails=$details;    
      $ccRefId=intval($ccRes->refId);
    }

    $ints=array(
      'irAngle'=>'',
      'refId'=>0,
      'irVals'=>array()
    );
    $irVals=$adminData->ship->irData;
    foreach($irVals as $key=>$val){
      $val->selected=false;
      $ints['irVals'][]=$val;
    }
    
    if($ir=$Core->query("SELECT * FROM interview_requests WHERE listId=$listId AND userId=$userId")->fetch_object()){
      $ir->refId=intval($ir->refId);
      
      $ir->irSelected=json_decode($ir->irSelected);
      $ir->irVals=$irVals;      
      foreach($ir->irVals as $key=>$val){
        if(in_array($val->title, $ir->irSelected)){
          $ir->irVals[$key]->selected=true;
        }else{
          $ir->irVals[$key]->selected=false;
        }
      }
      unset($ir->irSelected);
      $ir->irAngle=legacy_utf8($ir->irAngle);

      $ints=$ir;
    }

    $phr=[
      "refId"=>0,
      "details"=>""
    ];
    
    if($phrRes=$Core->query("SELECT * FROM photography WHERE listId=$listId AND userId=$userId")->fetch_object()){
      $phrRes->refId=intval($phrRes->refId);
      
      $phrRes->details=str_replace("&rsquo;","'",htmlentities($phrRes->details, ENT_SUBSTITUTE));          
      $phrRes->details=str_replace("&lsquo;","'",htmlentities($phrRes->details, ENT_SUBSTITUTE));          
      $phrRes->details=str_replace("&rdquo;","'",htmlentities($phrRes->details, ENT_SUBSTITUTE));          
      $phrRes->details=str_replace("&ldquo;","'",htmlentities($phrRes->details, ENT_SUBSTITUTE));          
      $phrRes->details=str_replace('“','"',$phrRes->details);          
      $phrRes->details=str_replace('“','"',$phrRes->details);          
      // $phrRes->details=legacy_utf8($phrRes->details);          
        
      // $phrRes->details=legacy_utf8($phrRes->details);          
      $phr=$phrRes;
    }
    $phr=json_encode($phr);

    $activity=array();
    $actRes=$Core->query("SELECT * FROM modlog WHERE userId={$listUser->userId} AND listId={$listId} AND shipId={$adminData->ship->shipId} ORDER BY ts DESC");
    while($act=$actRes->fetch_object()){
      if($modBy=$Core->query("SELECT * FROM users WHERE userId={$act->modBy}")->fetch_object()){
        $act->modBy=$modBy->lastName.", ".$modBy->firstName;
        $act->modBy=legacy_utf8($act->modBy);
        if($Core->userId==1){
          // echo "TS: ".$act->ts;
          // die();
        }
        $act->ts=date('D. M j, Y \a\t\ g:i:sa', strtotime($act->ts));
        unset($act->listId);
        unset($act->shipId);
        unset($act->refId);
        unset($act->userId);
        $extData="";
        if ($act->extData!=""){        
          // $act->extData=addslashes($act->extData);
          // $act->extData=str_replace('\u2019',"\'",$act->extData);
          $extData=json_decode($act->extData);
        }
        $act->extData=$extData;
        // $act=legacy_utf8($act);
        $activity[]=$act;      
      }
    }

    // foreach($activity as $actId=>$actItem){
    //   $activity[$actId]->category=legacy_utf8($actItem);
    // }

    
    // if($Core->userId==1){
    //   $Core->pre_dump($activity);
    //   die();
    // }
    foreach($listUser->rsvp->rsvpData as $field=>$item){      
      if($item && strlen($item)>0){
        $listUser->rsvp->rsvpData->$field=html_entity_decode($item);
      }
    }

    $ccVals=json_encode($ccVals);
    $lists=json_encode($lists);
    $list=json_encode($list);
    $listUser=json_encode($listUser);
    $agenda=json_encode($agenda);
    $ship=json_encode($adminData->ship);
    $acl=json_encode($acl);
    $ints=json_encode($ints);
    $activity=json_encode($activity);

    $ccData=$adminData->ship->contentCreationItems;
    $ccData=json_encode(json_decode($ccData));

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Guest Details - {{listUser.user.lastName}}<span v-if='listUser.user.lastName.length>0'>, </span>{{listUser.user.firstName}}</h3>
        <b-row class='w-100'>
          <b-col cols='auto' class='pt-2'>
            <h5><i>Belongs to list:</i> {{list.listName}}</h5>
          </b-col>
          <b-col cols='auto'>
            <b-button variant='danger' class='micro-button' @click='deleteGuest'>Delete Guest</b-button>
            <b-button variant='success' class='micro-button' @click='approveTest' v-if='listUser.rsvp.rsvpStatus==3'>Approve RSVP</b-button>
            <b-button variant='warning' class='micro-button' @click='denyTest' v-if='listUser.rsvp.rsvpStatus==3'>Deny RSVP</b-button>
          </b-col>
        </b-row>
        
        <hr>
        <b-tabs v-model='tabSelected' class='admin-tabs'>
          <b-tab title='RSVP Information'>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'></b-col>
              <b-col cols='10'>
                <!-- <b-alert variant='info' show>
                  These fields are for the guest's account.  The fields below may be different from those given by the 
                  guest (found in the RSVP tab), and should be altered to the guest's preference.  The name fields below 
                  are what the system will use to replace name variables in mailings, and for list display.  The email 
                  field below is what the guest will use to log in to the toolbox, and it is also the email that the 
                  system will use to send the guest emails.
                </b-alert> -->
              </b-col>
            </b-row>          
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>First Name</b-col>
              <b-col cols='4'>
                <b-form-input v-model='listUser.user.firstName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Middle Name</b-col>
              <b-col cols='4'>
                <b-form-input @change='rsvpChanged=true' v-model='listUser.user.middleName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Last Name</b-col>
              <b-col cols='4'>
                <b-form-input @change='rsvpChanged=true' v-model='listUser.user.lastName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Email Address</b-col>
              <b-col cols='4'>
                <b-form-input  @change='rsvpChanged=true' v-model='listUser.user.emailAddress'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Alternate Email</b-col>
              <b-col cols='4'>
                <b-form-input @change='rsvpChanged=true' v-model='listUser.user.emailAlt'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Mobile Phone</b-col>
              <b-col cols='4'>
                <b-form-input v-model='listUser.rsvp.rsvpData.mobile'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Work Phone</b-col>
              <b-col cols='4'>
                <b-form-input v-model='listUser.rsvp.rsvpData.work'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col pt-3'>Sailing Choice</b-col>
              <b-col cols='10' class='pt-2'>
                <div 
                  v-for='(ss,ssId) in sailings' 
                  :key="'ss-guest-detail-id-'+ssId" 
                  class='my-2'
                  v-if='list.sailingId.includes(ss.sailingId)'
                >
                  <template v-if='list.sailingId.length==1'>
                    {{ss.sailingDateStartF}} to {{ss.sailingDateEndF}}
                  </template>
                  <template v-else>
                    <template v-if='list.inviteType==1'>
                      <b-form-checkbox v-model='listUser.rsvp.rsvpData.sailingSelect' :value='ss.sailingId'>
                      {{ss.sailingDateStartF}} to {{ss.sailingDateEndF}}
                    </template>
                    <template v-else>
                      <b-form-radio name='sailingId' v-model='listUser.rsvp.rsvpData.sailingSelect' :value='ss.sailingId'>
                        {{ss.sailingDateStartF}} to {{ss.sailingDateEndF}}
                      </b-form-radio>
                    </template>
                    <!-- <b-form-checkbox v-model='listUser.rsvp.rsvpData.sailingSelect' :value='ss.sailingId'> -->
                    
                    </b-form-checkbox>
                  </template>
               </div>
            </b-col>
          </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Preferred Name</b-col>
              <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.prefName'></b-form-input></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Citizenship</b-col>
              <b-col cols='2'><b-form-input v-model='listUser.rsvp.rsvpData.citizenship'></b-form-input></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Passport Number</b-col>
              <b-col cols='3'><b-form-input v-model='listUser.rsvp.rsvpData.passport'></b-form-input></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Gender</b-col>
              <b-col cols='2'>
                <b-form-select v-model='listUser.rsvp.rsvpData.gender'>
                  <b-form-select-option value='M'>Male</b-form-select-option>
                  <b-form-select-option value='F'>Female</b-form-select-option>
                  <b-form-select-option value='unspecified'>Unspecified</b-form-select-option>
                  <b-form-select-option value='undisclosed'>Undisclosed</b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Date of Birth</b-col>
              <b-col cols='3'><b-form-input v-model='listUser.rsvp.rsvpData.dob'></b-form-input></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>{{ (ship.shipData.rsvpForm && ship.shipData.rsvpForm=='rsvp-dcarb' ? 'Company':'Media Outlet') }}</b-col>
              <b-col cols='3'><b-form-input v-model='listUser.rsvp.rsvpData.media'></b-form-input></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Position</b-col>
              <b-col cols='3'><b-form-input v-model='listUser.rsvp.rsvpData.position'></b-form-input></b-col>
            </b-row>
            <b-row class='w-100 my-2' v-if="!(ship.shipData.rsvpForm && ship.shipData.rsvpForm=='rsvp-dcarb')">
              <b-col cols='2' class='left-col'>Twitter Handle</b-col>
              <b-col cols='3'><b-form-input v-model='listUser.rsvp.rsvpData.twitter'></b-form-input></b-col>
            </b-row>
            <b-row class='w-100 my-2' v-if="!(ship.shipData.rsvpForm && ship.shipData.rsvpForm=='rsvp-dcarb')">
              <b-col cols='2' class='left-col'>Instagram Handle</b-col>
              <b-col cols='3'><b-form-input v-model='listUser.rsvp.rsvpData.insta'></b-form-input></b-col>
            </b-row>

            <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Restrictions</b-col>
            <b-col cols='9'>
              <b-form-radio inline name="restrictions[]" value='Yes' v-model='listUser.rsvp.rsvpData.restrictions'> Yes</b-form-radio>
              <b-form-radio inline name="restrictions[]" value='No' v-model='listUser.rsvp.rsvpData.restrictions'> No</b-form-radio>                            
            </b-col>
          </b-row>
          <b-row class='w-100 my-2' v-if="listUser.rsvp.rsvpData.restrictions=='Yes'">
            <b-col cols='2' class='left-col'>Restriction Details</b-col>
            <b-col cols='9'><b-form-textarea rows='3' v-model='listUser.rsvp.rsvpData.restrictionDetail'></b-form-textarea></b-col>
          </b-row>
        <b-row class='w-100 my-2 mb-4'>
          <b-col cols='2' class='left-col'>Guest Information</b-col>
          <b-col cols='10' class='pt-2'>


          Did this guest specify bringing an additional guest?
        <b-form-radio inline name="hasGuest[]" value='Yes' v-model='listUser.rsvp.rsvpData.guest'> Yes</b-form-radio>
        <b-form-radio inline name="hasGuest[]" value='No' v-model='listUser.rsvp.rsvpData.guest'> No</b-form-radio>
        <hr v-if="listUser.rsvp.rsvpData.guest && listUser.rsvp.rsvpData.guest=='Yes'">
        <template v-if="listUser.rsvp.rsvpData.guest && listUser.rsvp.rsvpData.guest.toLowerCase()=='yes'">
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>First Name</b-col>
            <b-col cols='5'><b-form-input v-model='listUser.rsvp.rsvpData.guestFirstName'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Middle Name</b-col>
            <b-col cols='5'><b-form-input v-model='listUser.rsvp.rsvpData.guestMiddleName'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Last Name</b-col>
            <b-col cols='5'><b-form-input v-model='listUser.rsvp.rsvpData.guestLastName'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Citizenship</b-col>
            <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.guestCitizenship'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Passport</b-col>
            <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.guestPassport'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>DOB</b-col>
            <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.guestDob'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Gender</b-col>
            <b-col cols='3'>
              <b-form-select v-model='listUser.rsvp.rsvpData.guestGender'>
                <b-form-select-option value='M'>Male</b-form-select-option>
                <b-form-select-option value='F'>Female</b-form-select-option>
                <b-form-select-option value='unspecified'>Unspecified</b-form-select-option>
                <b-form-select-option value='undisclosed'>Undisclosed</b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Email</b-col>
            <b-col cols='5'><b-form-input v-model='listUser.rsvp.rsvpData.guestEmail'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Restrictions</b-col>
            <b-col cols='9'>
              <b-form-radio inline name="guestRestrictions[]" value='Yes' v-model='listUser.rsvp.rsvpData.guestRestrictions'> Yes</b-form-radio>
              <b-form-radio inline name="guestRestrictions[]" value='No' v-model='listUser.rsvp.rsvpData.guestRestrictions'> No</b-form-radio>                            
            </b-col>
          </b-row>
          <b-row class='w-100 my-2' v-if="listUser.rsvp.rsvpData.guestRestrictions=='Yes'">
            <b-col cols='2' class='left-col'>Restriction Details</b-col>
            <b-col cols='9'><b-form-textarea rows='3' v-model='listUser.rsvp.rsvpData.guestRestrictionDetail'></b-form-textarea></b-col>
          </b-row>
          
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Email Address</b-col>
            <b-col cols='5'><b-form-input v-model='listUser.rsvp.rsvpData.guestEmail'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Alternate Email</b-col>
            <b-col cols='5'><b-form-input v-model='listUser.rsvp.rsvpData.guestEmailAlt'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Mobile Number</b-col>
            <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.guestMobile'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Work Number</b-col>
            <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.guestWork'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Instagram</b-col>
            <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.guestInsta'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Twitter</b-col>
            <b-col cols='4'><b-form-input v-model='listUser.rsvp.rsvpData.guestTwitter'></b-form-input></b-col>
          </b-row>
        </template>


          </b-col>
        </b-row>
        <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Notes/Special Requests</b-col>
              <b-col cols='5'><b-form-textarea rows='6' v-model='listUser.rsvp.rsvpData.specialNeeds'></b-form-textarea></b-col>
            </b-row>


        <!-- <b-row class='w-100 my-2'>
          <b-col cols='2' class='left-col'>Shoe Size</b-col>
          <b-col cols='10'>
            <b-form-checkbox switch v-model='listUser.rsvp.rsvpData.ownShoes'>
              Will bring own boots
            </b-form-checkbox>
            <b-row v-if='!listUser.rsvp.rsvpData.ownShoes' class='w-100'>
              <b-col cols='2'>
                Size
                <b-form-input v-model='listUser.rsvp.rsvpData.shoeSize'></b-form-input>
              </b-col>
              <b-col cols='3'>
                Style
                <b-form-select v-model='listUser.rsvp.rsvpData.shoeStyle' >                  
                  <b-form-select-option value=''>None</b-form-select-option>
                  <b-form-select-option value='M'>Men's Sizes</b-form-select-option>
                  <b-form-select-option value='W'>Women's Sizes</b-form-select-option>
                </b-form-select>
              </b-col>
              <b-col cols='3'>
                Region
                <b-form-select v-model='listUser.rsvp.rsvpData.sizeRegion'>
                  <b-form-select-option value=''>None</b-form-select-option>
                  <b-form-select-option value='US'>US</b-form-select-option>
                  <b-form-select-option value='UK'>UK</b-form-select-option>
                  <b-form-select-option value='EU'>EU</b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            
          </b-col>
        </b-row> -->

        <!-- <b-row class='w-100 my-2'>
          <b-col cols='2' class='left-col'>
            Jacket Size
          </b-col>
          <b-col cols='3'>
            <b-form-input v-model='listUser.rsvp.rsvpData.jacketSize'></b-form-input>
          </b-col>
        </b-row> -->

            <b-row class='w-100 my-2 mb-3' v-if='listUser.rsvp.rsvpStatus==3'>
              <b-col cols='2' class='left-col'>Approve/Deny</b-col>
              <b-col cols='10'>
              <b-button variant='success' size='sm' @click='approveTest' >Approve RSVP</b-button>
            <b-button variant='warning' size='sm' @click='denyTest' >Deny RSVP</b-button>
              </b-col>
            </b-row>


            <b-row class='w-100 my-2' v-if="acl.userLevel=='ADM' || acl.userLevel=='LST'">
              <b-col cols='2' class='left-col'>Status Override</b-col>
              <b-col cols='3'>
                <b-form-select v-model='listUser.rsvp.rsvpStatus'>
                  <b-form-select-option :value='0'>Not Invited</b-form-select-option>
                  <b-form-select-option :value='1'>Invited, Pending RSVP</b-form-select-option>
                  <b-form-select-option :value='2'>Declined by Guest</b-form-select-option>
                  <b-form-select-option :value='3'>Accepted by Guest</b-form-select-option>
                  <b-form-select-option :value='4'>Admin Denied</b-form-select-option>
                  <b-form-select-option :value='5'>Admin Approved</b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            <hr class='mt-5'>
            <b-row class='w-100 my-2 mb-3'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <b-alert :variant='generalVariant' v-html='generalText' v-if='generalText.length>0' show class='my-2'></b-alert>                
                <b-button variant='primary' @click='updateGeneral'>Update RSVP Information</b-button>
              </b-col>
            </b-row>
          </b-tab>

          <b-tab title='Assignments' :disabled="!acl.userLevel=='ADM'">
           <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>List Asssignment</b-col>
              <b-col cols='3'>
                <b-form-select v-model='newList'>
                  <b-form-select-option
                    v-for='(l,lId) in lists'
                    :key="'list-assign-id-'+lId"    
                    :value='l.listId'       
                    :disabled='l.listId==listId'  
                  >
                    {{l.listName}}<span v-if='l.listId==listId'> (Current List)</span>
                  </b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>

            <b-row class='w-100 my-2'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <b-alert :variant='assignVariant' class='my-2' show v-if='assignMsg.length>0' v-html='assignMsg'></b-alert>
                <b-alert variant='danger' show v-if='listUser.linkedGuest.userId && listUser.linkedGuest.userId>0' class='my-2'>
                  Guests with linked guests cannot be moved to another list.  Please break the link first.
                </b-alert>
                <b-button :disabled='assignUpdating||newList==listId||(listUser.linkedGuest.userId && listUser.linkedGuest.userId>0)' variant='primary' size='sm' @click='setAssigns'>
                  <b-spinner small v-if='assignUpdating' class='mr-2'></b-spinner>
                  Update Assignments
                </b-button>
              </b-col>
            </b-row>
          </b-tab>

          <b-tab title='Admin Notes'>

            <b-row class='w-100 my-2'>
              <b-col cols='3' class='left-col'>Vertical <b>AND</b> angle for story/content capture</b-col>
              <b-col cols='5'><b-form-textarea rows='6' v-model='listUser.rsvp.rsvpData.storyAngle'></b-form-textarea></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='3' class='left-col'>Are special transfer arrangements needed? </b-col>
              <b-col cols='5'><b-form-textarea rows='6' v-model='listUser.rsvp.rsvpData.specialTransfer'></b-form-textarea></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='3' class='left-col'>Is a hotel needed?</b-col>
              <b-col cols='5'><b-form-textarea rows='6' v-model='listUser.rsvp.rsvpData.hotelNeeded'></b-form-textarea></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='3' class='left-col'>Dining preferences (as listed below)
                <ul class='text-left' style='margin-left: 100px;'>
                  <li>Restaurants</li>
                  <li>Dining time</li>
                  <li>Dietary needs and requests</li>
                </ul>
              </b-col>
              <b-col cols='5'><b-form-textarea rows='6' v-model='listUser.rsvp.rsvpData.diningPrefs'></b-form-textarea></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='3' class='left-col'>Special accommodation requests (e.g., adjoining staterooms, Royal Suite Class experiences, etc.)</b-col>
              <b-col cols='5'><b-form-textarea rows='6' v-model='listUser.rsvp.rsvpData.specialAccommodations'></b-form-textarea></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='3' class='left-col'>Activity requests (list based on priority)
                <ul class='text-left' style='margin-left: 100px;'>
                  <li>On board</li>
                  <li>On Perfect Day at CocoCay</li>
                </ul>

              </b-col>
              <b-col cols='5'><b-form-textarea rows='6' v-model='listUser.rsvp.rsvpData.specialActivities'></b-form-textarea></b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='3' class='left-col'></b-col>
              <b-col cols='9'>
                <b-alert :variant='rsvpVariant' v-html='rsvpText' v-if='rsvpText.length>0' show class='my-2'></b-alert>
                <b-button class='mt-2' size='sm' variant='primary' @click='updateRsvp'>Update Admin Notes</b-button>
              </b-col>
            </b-row>
            
          </b-tab>     
          <b-tab title='Booking & Flight'>
            <b-row class='w-100 my-2'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <h5>Booking Information</h5>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Booking #</b-col>
              <b-col cols='5'>
                <b-form-input @change="listUser.reservationNo.length==0?sendWelcome=false:null" v-model='listUser.reservationNo'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Secondary Booking #</b-col>
              <b-col cols='5'>
                <b-form-input @change='' :disabled='listUser.reservationNo.length==0' v-model='listUser.reservationNo2'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Stateroom</b-col>
              <b-col cols='3'>
                <b-form-input @change='(listUser.stateroom.length==0?sendWelcome=false:null)' v-model='listUser.stateroom'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Send Welcome Letter</b-col>
              <b-col cols='4'>
                <b-form-checkbox :value='true' :disabled='(!listUser.stateroom || listUser.stateroom.length==0||listUser.reservationNo.length==0 || list.templateWelcome.length==0 )' :unchecked-value='false' v-model='sendWelcome' v-if='list.welcomeLetters==1'> Send Welcome Letter</b-form-checkbox>
                <b-alert variant='warning' show v-else class='my-2'>
                  This list does not use welcome letters.
                </b-alert>
              </b-col>
            </b-row>
          
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Linked Guest<br><small><i>(Optional)</i></small></b-col>
              <b-col cols='4'>
                <b-form-input placeholder='Search list guests by name or email...' v-model='linkText' @keyup='findLink'></b-form-input>
              </b-col>
              <b-col cols='6'>
                <div v-if='listUser.linkedGuest.userId && listUser.linkedGuest.userId>0'>
                  Linked to: <a :href="'$root/cms/guest-details/'+listId+'/'+listUser.linkedGuest.userId" target='_blank'><b>{{listUser.linkedGuest.lastName}}, {{listUser.linkedGuest.firstName}}</b></a>
                  <b-button variant='danger' class='micro-button ml-3' @click='removeLink'>Remove Link</b-button>
                </div>
                <div v-if='listUser.linkedGuest.length==0 && linkText.length==0' class='pt-2'>
                  <i>This guest is not linked to any other guest.</i>
                </div>
                <div v-if='linkResults.length>0' class='border rounded p-2 w-100' style='max-height: 300px; overflow-y: scroll;'>
                  <b-form-radio 
                    v-for='(lr,lrId) in linkResults'
                    :key="'link-result-'+lrId"
                    v-model='linkSelected' 
                    name='link-radio'
                    :value='lr.userId'
                  >
                    {{lr.lastName}}, {{lr.firstName}} ({{lr.emailAddress}})
                  </b-form-radio>
                  <div class='pl-3 mt-3'>
                    <b-button class='micro-button' variant='primary' :disabled='linkSelected==0 || linking' @click='createLink'>
                      <b-spinner small v-if='linking' class='mr-2'></b-spinner>
                      Link Guest
                    </b-button>
                  </div>
                </div>

                <div class='pt-2' v-if='linkText.length>2 && linkResults.length==0'>
                  <i>No other guests in this list match that search criteria!</i>
                </div>
                
                <div class='pt-2' v-if='linkText.length<3 && linkText.length>0 && linkResults.length==0'>
                  <i>Min. 3 characters required</i>
                </div>
                
              </b-col>

            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'></b-col>
              <b-col cols='10'>
                <b-alert :variant='bookVariant' v-html='bookText' v-if='bookText.length>0' show class='my-2'></b-alert>
                <b-button size='sm' variant='primary' @click='updateBooking'>Update Booking Info</b-button>
              </b-col>
            </b-row>
            <hr>
            <b-row class='w-100 my-2'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <h5>Flight Confirmation Details</h5>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Flight Confirmation Number</b-col>
              <b-col cols='2'>
                <b-form-input v-model='listUser.flightNumber'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Departure Airport</b-col>
              <b-col cols='3'>
                <b-form-input v-model='listUser.departureAirport'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Departure Time</b-col>
              <b-col cols='3'>
                <b-form-input v-model='listUser.departureTime'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Final Destination Airport</b-col>
              <b-col cols='3'>
                <b-form-input v-model='listUser.arrivalAirport'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Final Destination Time</b-col>
              <b-col cols='2'>
                <b-form-input v-model='listUser.arrivalTime'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Additional Information</b-col>
              <b-col cols='6'>
                <b-form-textarea rows='5' max-rows='10' v-model='listUser.addInfo'></b-form-textarea>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'></b-col>
              <b-col cols='10'>
                <b-alert :variant='flightVariant' v-html='flightText' v-if='flightText.length>0' show class='my-2'></b-alert>
                <b-button size='sm' variant='primary' @click='updateFlightCon'>Update Flight Info</b-button>
              </b-col>
            </b-row>

            <hr>
            <b-row class='w-100 my-2'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <h5>Flight Preferences</h5>
                <b-alert variant='info' class='my-2' show>
                  This is data provided by the guest's RSVP form.
                </b-alert>
              </b-col>
            </b-row>

          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Flights Requested?</b-col>
            <b-col cols='10'>
              <b-form-checkbox v-model='listUser.rsvp.rsvpData.outboundFlight' :value="'Yes'" :unchecked-value="'No'">Outbound Flight Requested</b-form-checkbox>
              <b-form-checkbox v-model='listUser.rsvp.rsvpData.inboundFlight' :value="'Yes'" :unchecked-value="'No'">Inbound Flight Requested</b-form-checkbox>
            </b-col>
          </b-row>

          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Departure Airport</b-col>
            <b-col cols='4'><b-form-input :disabled='listUser.rsvp.rsvpData.outboundFlight=="No"' v-model='listUser.rsvp.rsvpData.outboundAirport'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Arrival Airport</b-col>
            <b-col cols='4'><b-form-input :disabled='listUser.rsvp.rsvpData.inboundFlight=="No"' v-model='listUser.rsvp.rsvpData.inboundAirport'></b-form-input></b-col>
          </b-row>

          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Seat Preference</b-col>
            <b-col cols='4'>
              <b-form-select :disabled='listUser.rsvp.rsvpData.inboundFlight=="No" && listUser.rsvp.rsvpData.outboundFlight=="No"' v-model='listUser.rsvp.rsvpData.seatPreference'>
                <b-form-select-option value=''>No preference</b-form-select-option>
                <b-form-select-option value='Aisle'>Aisle Seat</b-form-select-option>
                <b-form-select-option value='Window'>Window Seat</b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Loyalty Number</b-col>
            <b-col cols='3'><b-form-input :disabled='listUser.rsvp.rsvpData.inboundFlight=="No" && listUser.rsvp.rsvpData.outboundFlight=="No"' v-model='listUser.rsvp.rsvpData.loyaltyNumber'></b-form-input></b-col>
          </b-row>   
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Other</b-col>
            <b-col cols='6'><b-form-textarea rows='3' v-model='listUser.rsvp.rsvpData.other'></b-form-textarea></b-col>
          </b-row>                     
          <b-row class='w-100 my-2'>
            
            <b-col cols='2'></b-col>
            <b-col cols='10'>
            <b-alert :variant='prefVariant' v-html='prefText' v-if='prefText.length>0' show class='my-2'></b-alert>
              <b-button size='sm' variant='primary' @click='updateFlightPrefs'>Update Flight Preferences</b-button>
            </b-col>
          </b-row>
            
          </b-tab>
          
          
          <b-tab title='Immersions' :disabled='!ship.shipData.modules.immersion.enabled'>
            
              <div
                v-for='(imm,immId) in immersion.immersionData'
                v-if='imm.editStartDate>=sailings[0].sailingDateStart && imm.editEndDate<=sailings[0].sailingDateEnd'
                :key="'immersion-data-id-'+immId"
              >
                <b-form-checkbox 
                  v-if='immersion.reqData'
                  v-model='immersion.reqData' 
                  :value='imm.id'
                  :disabled="acl.userLevel=='LST' && immersion.reqStatus>1"
                >
                  <b v-html='imm.title'></b><br>                      
                  <b-icon icon='compass' class='mr-2'></b-icon><span v-html='locationById(imm.location)'></span><br>
                  <b-icon icon='calendar2-week' class='mr-2'></b-icon>{{imm.fTime}}
                </b-form-checkbox>
              </div>
              <template v-if="(acl.userLevel=='LST' && immersion.reqStatus<2) || acl.userLevel!='LST'">
              <b-row class='my-2 w-100'>
                <b-col cols='2' class='left-col'>Request Status</b-col>
                <b-col cols='4'>
                  <b-form-select v-model='immersion.reqStatus'>
                    <b-form-select-option :value='-1' disabled>Select a status...</b-form-select-option>                    
                    <b-form-select-option v-if="immersion.reqStatus!=-1 && acl.userLevel!='LST'" :value='0'>Reset (Delete) submission request</b-form-select-option>
                    <b-form-select-option :value='1'>Pending Approval</b-form-select-option>
                    <b-form-select-option v-if="acl.userLevel!='LST'" :value='2'>Approved</b-form-select-option>
                    <b-form-select-option v-if="acl.userLevel!='LST'" :value='3'>Denied</b-form-select-option>
                  </b-form-select>
                </b-col>
              </b-row>
              <b-alert :variant='immVariant' v-html='immText' v-if='immText.length>0' show class='my-2'></b-alert>
              <b-button 
                variant='primary' 
                size='sm' 
                lass='my-2' 
                :disabled="(immersion.reqStatus!=0 && (!immersion.reqData || immersion.reqData.length==0)) || updatingImm" 
                @click='updateImmersions'
              >
                <b-spinner v-if="updatingImm" small class='mr-2'></b-spinner>
                Update Immersions
              </b-button>
            </template>

          </b-tab>


          <b-tab title='Content Creation' :disabled='!showCC'>

              <div 
                class='my-2'
                v-for='(cc,ccId) in ccData'
                :key="'cc-opt-'+ccId"
                v-if='!ccDeleted'
              >
                <b-form-checkbox v-model='ccVals' :value='cc.id' unchecked-value='' :disabled="acl.userLevel=='LST'" name='ccVals'><span v-html='cc.label'></span></b-form-checkbox>
              </div>
              <div class='mt-4 mb-2' v-if='!ccDeleted'>
                Request Details:
                <b-form-textarea :disabled="acl.userLevel=='LST'" v-model='ccDetails' rows='3' max-rows='10'></b-form-textarea>
              </div>   
              <b-alert :variant='ccVariant' v-if='ccMsg' show class='my-2' v-html='ccMsg' dismissible></b-alert>
              <b-button v-if="!ccDeleted && acl.userLevel=='ADM'" :disabled='ccProc || ccDel' size='sm' variant='primary' @click='updateCc'>
                <b-spinner small v-if='ccProc' class='mr-2'></b-spinner>
                <span v-if='ccRefId==0'>Create</span><span v-else>Update</span> Request
              </b-button>         
              <b-button :disabled='ccProc || ccDel' v-if="!ccDeleted && acl.userLevel=='ADM' && ccRefId>0" size='sm' variant='primary' @click='deleteCc'>
                <b-spinner small v-if='ccDel' class='mr-2'></b-spinner>
                Delete Request
              </b-button>         

          </b-tab>

          <b-tab title='Interviews' :disabled='!showInts'>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Angle</b-col>
              <b-col cols='10'>
                <b-form-textarea rows='4' max-rows='10' v-model='ints.irAngle'></b-form-textarea>
              </b-col>              
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Topics Selected</b-col>
              <b-col cols='10'>
                <b-form-checkbox
                  v-for='(i,iid) in ints.irVals'
                  :key="'interview-req-item-'+iid"
                  :value='true'
                  :unchecked-value='false'
                  v-model='i.selected'
                >
                  {{i.title}}
                </b-form-checkbox>
              </b-col>
            </b-row>

            <b-row class='w-100 mt-4'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
                <b-alert :variant='irVariant' v-if='irMsg.length>0' show class='mt-0 mb-4' v-html='irMsg'>
                </b-alert>
                <b-button size='sm' :disabled='irProc||irDel' variant='primary' @click='irUpdate'>
                  <b-spinner small v-if='irProc' class='mr-2'></b-spinner>
                  <span v-if='ints.refId==0'>Create</span><span v-else>Update</span> Request
                </b-button>
                <b-button size='sm' :disabled='irProc||irDel' variant='danger' v-if='ints.refId>0' @click='irDelete'>
                  <b-spinner small v-if='irDel' class='mr-2'></b-spinner>
                  Delete Request
                </b-button>
              </b-col>
            </b-row>
          </b-tab>

          <b-tab title='Photography' :disabled='!showPhotog'>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Request</b-col>
              <b-col cols='10'>
                <b-form-textarea rows='4' max-rows='10' v-model='phr.details'></b-form-textarea>
              </b-col>              
            </b-row>

            <b-row class='w-100 mt-4'>
              <b-col cols='2'></b-col>
              <b-col cols='10'>
              <b-alert :variant='phrVariant' v-if='phrMsg.length>0' show class='mt-0 mb-4' v-html='phrMsg'>
              </b-alert>
                <b-button size='sm' :disabled='phrProc||phrDel' variant='primary' @click='phrUpdate'>
                  <b-spinner small v-if='phrProc' class='mr-2'></b-spinner>
                  <span v-if='phr.refId==0'>Create</span><span v-else>Update</span> Request
                </b-button>
                <b-button size='sm' :disabled='phrProc||phrDel' variant='danger' v-if='phr.refId>0' @click='phrDelete'>
                  <b-spinner small v-if='phrDel' class='mr-2'></b-spinner>
                  Delete Request
                </b-button>
              </b-col>
            </b-row>
          </b-tab>

          <b-tab title='Agenda'>
            <b-button variant='success' size='sm' @click="openAgenda">Edit {{listUser.user.firstName}}'s Agenda</b-button>
            <b-button variant='info' size='sm' @click='printAgenda'>Download as PDF</b-button>
            <template v-if='agenda.length!=0'>
              <hr>
              <h4>Full Agenda for {{listUser.user.firstName}} {{listUser.user.lastName}}</h4>
              <b-tabs class='admin-tabs'>
                <b-tab
                  v-for='(dateGroup, dgId) in agenda'
                  :key="'date-group-tab-id-'+dgId"
                  :title='dgId'
                >
                <div 
                    v-for='(item,itemId) in dateGroup'
                    :key="'agenda-list-item-id-'+itemId"       
                    class='my-2 pl-3'       
                  >
                    
                    <b style='font-size: 1.2em;'>{{item.agendaTitle}}</b><br>
                    <template v-if='item.conflict'>
                      <b-icon variant='danger' class='mx-2' icon='exclamation-octagon'></b-icon> <b-badge variant='warning'>Conflict Detected!</b-badge><br>
                    </template>
                    <b-icon icon='alarm' class='mx-2'></b-icon> From {{item.timeStartF}} to {{item.timeEndF}}<br>
                    <template v-if='item.locationId>0'>
                      <b-icon icon='compass' class='mx-2'></b-icon> {{locationById(item.locationId)}}<br>
                    </template>
                    <b-icon icon='clipboard-data' class='mx-2'></b-icon> 
                      <i v-if='item.agendaType==1'>Custom Item</i>
                      <i v-if='item.agendaType==2'>Dining</i>
                      <i v-if='item.agendaType==3'>Media</i>
                      <i v-if='item.agendaType==4'>Photography</i>
                      <i v-if='item.agendaType==5'>Interview</i>
                      <i v-if='item.agendaType==6'>Immersion Session</i>
                    <br>
                    <b-icon icon='bar-chart-steps' class='mx-2'></b-icon> {{item.itemType}}
                    <hr v-if='itemId!=agenda.length-1'>
                  </div>

                </b-tab>
              </b-tabs>
            </template>
            <div class='mt-5' v-else>
              <i>No agenda items found!</i>
            </div>
          </b-tab>

          <b-tab title='Activity'>
            <b-form-select :select-size='30' v-model='actSelected' v-if='activity.length>0'>
              <b-form-select-option
                v-for='(act,actId) in activity'
                :key="'act-log-row-item-'+actId"
                :value='actId'
              >
                {{act.ts}}: [{{act.category}}] performed by {{act.modBy}}
              </b-form-select-option>
            </b-form-select>
            <b-alert v-else variant='warning' show>
              There is no activity for this guest yet.  Check back soon!
            </b-alert>
            <b-modal title='Extended Data' ok-only v-model='showExtData'>
              <ul>
                <li
                  v-for='(e,eId) in extData'
                  :key="'activity-ext-data-list-id-'+eId"
                >
                  {{e}}
                </li>
              </ul>
            </b-modal>
          </b-tab>

        </b-tabs>

      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            ccData:$ccData,
            updatingImm:false,
            actSelected:-1,
            activity:$activity,
            extData:[],
            showExtData:false,
            acl:$acl,            
            ship:$ship,
            tabSelected:$tabSelected,
            immersion:$imm,
            locations:$locations,
            agenda:$agenda,
            sailings:$sailings,
            lists:$lists,            
            updating:false,
            msgText:'',
            msgVariant:'',
            generalText:'',
            generalVariant:'',
            listId:$listId,
            userId:$userId,
            list:$list,
            listUser:$listUser,
            newList:$listId,
            newSailings:[],
            assignMsg:'',
            assignVariant:'',
            rsvpText:'',
            rsvpVariant:'',
            flightText:'',
            flightVariant:'',
            bookText:'',
            bookVariant:'',
            prefText:'',
            prefVariant:'',
            immText:'',
            immVariant:'',
            assignUpdating:false,
            assignSailings:$assignSailings,
            linkText:'',
            linkResults:[],
            linkSelected:0,
            rsvpChanged:false,
            linking:false,
            sendWelcome:false,
            ccMsg:'',
            ccVariant:'',
            ints:$ints,
            irVariant:'',
            irProc:false,
            irDel:false,          
            irMsg:'',
            phrProc:false,
            phrDel:false,
            phrVariant:'',
            phrMsg:'',
            phr:$phr,
            ccRefId:$ccRefId,
            ccVals:$ccVals,
            ccDeleted:false,
            ccProc:false,
            ccDel:false,
            ccDetails:'$ccDetails',
            ccOptions:[
              'Reserve a camera crew to capture footage for broadcast TV and online videos (includes a camera operator, audio operator and additional equipment as needed) <br><i>Please note:  If you are interested in video editing services, you must select that service separately.<\/i>',
              'Reserve time with a professional editor to edit video for your assignment',
              'Assistance with live shots',
              'Assistance in locating existing content',
              'Reserve audio and video accessories for smartphones',
              'Other',
            ]
          },
          methods:{
            irUpdate(){
              this.irMsg="";
              var hasItems=false;
              var errs=[];
              for(var a=0;a<this.ints.irVals.length;a++){
                if(this.ints.irVals[a].selected){
                  hasItems=true;
                  break;
                }
              }

              if(this.ints.irAngle.length==0){
                errs.push('Angle is required');
              }
              if(!hasItems){
                errs.push('At least one topic is required.');
              }

              if(errs.length>0){
                this.irVariant='danger';
                this.irMsg="Request could not be updated due to the following reason"+(errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var b=0;b<errs.length;b++){
                  this.irMsg+="<li>"+errs[b]+"</li>";
                }
                this.irMsg+="</ul>Please correct the error"+(errs.length==1?'':'s')+" listed above and try again.";
                return;
              }
              this.irProc=true;
              axios.post('$router',{
                action:'UpdateIR',
                route:'guests',
                data:this.ints,
                userId:this.listUser.userId,
                listId:this.list.listId,
                shipId:this.ship.shipId
              }).then(response=>{
                this.irProc=false;
                var data=response.data;
                if(data.result==1){
                  this.irVariant='success';
                  this.ints.refId=data.refId;
                  this.irMsg="Request successfully updated!";
                  setTimeout(function(){
                    this.irMsg="";
                    this.irVariant="";
                  }.bind(this),3000);
                }
              });
            },
            phrUpdate(){
              this.phrMsg="";
              var hasItems=false;
              var errs=[];
              if(this.phr.details.length==0){
                errs.push('Request is required');
              }

              if(errs.length>0){
                this.phrVariant='danger';
                this.phrMsg="Request could not be updated due to the following reason"+(errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var b=0;b<errs.length;b++){
                  this.phrMsg+="<li>"+errs[b]+"</li>";
                }
                this.phrMsg+="</ul>Please correct the error"+(errs.length==1?'':'s')+" listed above and try again.";
                return;
              }
              this.phrProc=true;
              axios.post('$router',{
                action:'UpdatePHR',
                route:'guests',
                data:this.phr,
                userId:this.listUser.userId,
                listId:this.list.listId,
                shipId:this.ship.shipId
              }).then(response=>{
                this.phrProc=false;
                var data=response.data;
                if(data.result==1){
                  this.phrVariant='success';
                  this.phr.refId=data.refId;
                  this.phrMsg="Request successfully updated!";
                  setTimeout(function(){
                    this.phrMsg="";
                    this.phrVariant="";
                  }.bind(this),3000);
                }
              });
            },
            irDelete(){
              this.\$bvModal.msgBoxConfirm(
                'Are you absolutely sure you want to delete this request?  This will allow the guest to re-submit their request form. This cannot be undone!',
                {
                  title:'Interview Requests',
                  okVariant:'warning',
                  okTitle:'Yes',
                  cancelVariant:'secondary',
                  cancelTitle:'No',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  axios.post('$router',{
                    action:'DeleteIR',
                    route:'guests',
                    refId:this.ints.refId,
                    userId:this.listUser.userId,
                    listId:this.list.listId,
                    shipId:this.ship.shipId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      this.\$bvModal.msgBoxOk(
                      'Interview request has been successfully removed.'
                      ,                  
                      {
                        title:'Interview Request',
                        headerClass: 'p-2 border-bottom-0',
                        footerClass: 'p-2 border-top-0',
                        buttonSize:'sm'
                      }).then(val=>{
                        this.ints.refId=0;
                        this.ints.irAngle='';
                        for(var a=0;a<this.ints.irVals.length;a++){
                          this.ints.irVals[a].selected=false;
                        }
          
                      })
                    }
                  })
                }
              });
            },
            phrDelete(){
              this.\$bvModal.msgBoxConfirm(
                'Are you absolutely sure you want to delete this request?  This will allow the guest to re-submit their request form. This cannot be undone!',
                {
                  title:'Photography Requests',
                  okVariant:'warning',
                  okTitle:'Yes',
                  cancelVariant:'secondary',
                  cancelTitle:'No',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  axios.post('$router',{
                    action:'DeletePHR',
                    route:'guests',
                    refId:this.phr.refId,
                    userId:this.listUser.userId,
                    listId:this.list.listId,
                    shipId:this.ship.shipId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      this.\$bvModal.msgBoxOk(
                      'Photography request has been successfully removed.'
                      ,                  
                      {
                        title:'Photography Request',
                        headerClass: 'p-2 border-bottom-0',
                        footerClass: 'p-2 border-top-0',
                        buttonSize:'sm'
                      }).then(val=>{
                        this.phr.refId=0;
                        this.phr.details='';          
                      })
                    }
                  })
                }
              });
            },
            approveTest(){
              if(this.rsvpChanged){
                this.\$bvModal.msgBoxConfirm(
                  'You have made changes to this profile without saving. If you continue, these changes will be lost. Do you still want to approve this guest and lose these changes?',
                  {
                    title:'Guest Details',
                    okVariant:'warning',
                    okTitle:'Yes',
                    cancelVariant:'secondary',
                    cancelTitle:'No',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }
                ).then(value=>{
                  if(value){
                    this.approveGuest();
                  }
                });
              }else{
                this.approveGuest();
              }
            },
            denyTest(){
              if(this.rsvpChanged){
                this.\$bvModal.msgBoxConfirm(
                  'You have made changes to this profile without saving. If you continue, these changes will be lost. Do you still want to deny this guest and lose these changes?',
                  {
                    title:'Guest Details',
                    okVariant:'warning',
                    okTitle:'Yes',
                    cancelVariant:'secondary',
                    cancelTitle:'No',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }
                ).then(value=>{
                  if(value){
                    this.denyGuest();
                  }
                });
              }else{
                this.denyGuest();
              }
            },
            approveGuest(){

              axios.post('$router',{
                action:'ApproveGuest',
                route:'lists',
                listId:this.list.listId,
                userId:this.listUser.userId,
                approve:1,
                reservationNo:this.listUser.reservationNo,
                reservationNo2:this.listUser.reservationNo2,
                stateroom:this.listUser.stateroom,
                shipId:this.ship.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.listUser.rsvp.rsvpStatus=5;
                  this.\$bvModal.msgBoxOk(
                    'Guest has been successfully approved!'
                  ,                  
                  {
                    title:'Guest Status',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(res=>{
                    window.open('$root/cms','_self');
                  });
                }
              });
            },
            denyGuest(){
              axios.post('$router',{
                action:'ApproveGuest',
                route:'lists',
                listId:this.list.listId,
                userId:this.listUser.userId,
                approve:0,
                shipId:this.ship.shipId,
                reservationNo:this.listUser.reservationNo,
                reservationNo2:this.listUser.reservationNo2,
                stateroom:this.listUser.stateroom
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.listUser.rsvp.rsvpStatus=4;
                  this.\$bvModal.msgBoxOk(
                    'Guest has been successfully denied!'
                  ,                  
                  {
                    title:'Guest Status',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(res=>{
                    window.open('$root/cms','_self');
                  });
                }
              });

            },
            deleteCc(){
              this.ccMsg="";
              this.ccDel=true;
              axios.post('$router',{
                action:'DeleteCC',
                route:'guests',
                refId:this.ccRefId,
                luRef:this.listUser.refId,
                shipId:this.ship.shipId,
                userId:this.listUser.userId,
                listId:this.list.listId
              }).then(response=>{
                var data=response.data;
                this.ccDel=false;
                if(data.result==1){
                  this.ccMsg="Content creation request successfully deleted.";
                  this.ccVals=[];
                  this.ccDetails="";
                  this.ccRefId=0;
                  setTimeout(function(){
                    this.ccMsg="";
                    this.ccRefId=0;                    
                  }.bind(this),3000);
                }
              });
            },
            updateCc(){
              this.ccMsg="";
              var errs=[];
              if(this.ccVals.length==0){
                errs.push('At least one option is required');
              }
              if(this.ccDetails.length==0){
                errs.push('Request details required');
              }
              if(errs.length>0){
                this.ccMsg="Request could not be "+
                  (this.ccRefId==0?'created':'updated')+
                  " due to the following error"+
                  (errs.length==1?'':'s')+"s:<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  this.ccMsg+="<li>"+errs[a]+"</li>";
                }
                this.ccMsg+="</ul>";
                this.ccVariant="danger";
                return;
              }
              this.ccProc=true;
              axios.post('$router',{
                action:'UpdateCC',
                route:'guests',
                refId:this.ccRefId,
                ccVals:this.ccVals,
                ccDetails:this.ccDetails,
                luRef:this.listUser.refId,
                userId:this.listUser.userId,
                listId:this.list.listId,
                shipId:this.ship.shipId
              }).then(response=>{
                var data=response.data;
                this.ccProc=false;                
                if(data.result==1){
                  this.ccRefId=data.refId;
                  this.ccVariant='success';
                  this.ccMsg="Content creation request successfully updated.";
                  setTimeout(function(){
                    this.ccMsg="";
                  }.bind(this),3000);
                }
              });
            },
            deleteGuest(){
              this.\$bvModal.msgBoxConfirm(
                'Are you absolute sure you want to delete this guest? This cannot be undone!',
                {
                  title:'Guest Details',
                  okVariant:'danger',
                  okTitle:'Yes',
                  cancelVariant:'secondary',
                  cancelTitle:'No',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  axios.post('$router',{
                    route:'guests',
                    action:'DeleteGuest',
                    userId:this.listUser.userId,
                    listId:this.listId,
                    shipId:this.ship.shipId,
                    luRef:this.listUser.refId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      
                      var msg='This guest also appears on other lists for other ships, so their user account was not removed.';
                      if(data.userCount==0){
                        msg='This guest did not appear on any lists for other ships, so their user account was also removed.';
                      }
                      this.\$bvModal.msgBoxOk(
                        'Guest has successfully been deleted. '+msg+' You will now be returned to the CMS.'
                      ,                  
                      {
                        title:'Guest Details',
                        headerClass: 'p-2 border-bottom-0',
                        footerClass: 'p-2 border-top-0',
                        buttonSize:'sm'
                      }).then(val=>{
                        window.open('$root/cms','_self');
                      });
                    }
                  })
                }
              });
            },
            printAgenda(){
              axios.post('$router',{
                action:'PrintAgendas',
                route:'pdf',
                listId:this.listId,
                userId:this.listUser.userId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  var file=data.file;
                  window.open('$root/get-temp-file.php?fileId='+file, '_self');
                }
              });
            },
            removeLink(){
              axios.post('$router',{
                action:'RemoveLink',
                route:'guests',
                linkFrom:this.listUser.userId,
                linkTo:this.listUser.linkedGuest.userId,
                shipId:this.listUser.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.listUser.linkedGuest={};
                }
              })
            },
            createLink(){
              this.linking=true;
              axios.post('$router',{
                action:'CreateLink',
                route:'guests',
                linkFrom:this.listUser.userId,
                linkTo:this.linkSelected,
                shipId:this.listUser.shipId,
                listId:this.list.listId,
                reservationNo:this.listUser.reservationNo,
                reservationNo2:this.listUser.reservationNo2,
                stateroom:this.listUser.stateroom
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.linking=false;
                  this.linkText="";
                  this.linkResults=[];
                  this.listUser.linkedGuest=data.linkedGuest;
                }
              })
            },
            findLink(){
              if(this.linkText.length>2){
                axios.post('$router',{
                  action:'LinkSearch',
                  route:'lists',
                  term:this.linkText,
                  thisUser:this.listUser.userId,
                  listId:this.listUser.listId

                }).then(response=>{
                  var data=response.data;
                  if(data.result==1){
                    this.linkResults=data.linkResults;
                  }
                })
              }else{
                this.linkResults=[];
              }
            },
            updateImmersions(){
              this.updatingImm=true;
              axios.post('$router',{
                action:'UpdateImmersionRequest',
                route:'guests',
                listUser:this.listUser,
                listId:this.listId,
                reqData:this.immersion.reqData,
                reqStatus:this.immersion.reqStatus,
                reqId:this.immersion.reqId,
                shipId:this.ship.shipId,
                immId:this.immersion.immId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.immVariant='success';
                  this.immText='Immersion request data successfully updated!';
                  this.immersion.reqId=data.reqId;
                  this.updatingImm=false;
                  if(this.immersion.reqStatus==0){
                    this.immersion.reqData=[];
                    this.immersion.reqStatus=-1;
                  }
                  setTimeout(function(){
                    this.immText="";
                  }.bind(this),3000);
                }
              });
            },
            updateFlightCon(){
              axios.post('$router',{
                action:'UpdateFlightCon',
                route:'guests',
                listUser:this.listUser,
                listId:this.listId,
                sendWelcome:this.sendWelcome?1:0
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.flightVariant='success';
                  this.flightText='Flight confirmation data successfully updated!';
                  setTimeout(function(){
                    this.flightText="";
                  }.bind(this),3000);
                }
              });
            },
            updateBooking(){
              axios.post('$router',{
                action:'UpdateBookingOnly',
                route:'guests',
                listUser:this.listUser,
                listId:this.listId,
                sendWelcome:this.sendWelcome?1:0
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.bookVariant='success';
                  this.bookText='Booking data successfully updated!';
                  setTimeout(function(){
                    this.bookText="";
                  }.bind(this),3000);
                }
              });
            },
            updateFlightPrefs(){
              axios.post('$router',{
                action:'UpdateFlightPrefs',
                route:'guests',
                listUser:this.listUser,
                listId:this.listId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.prefVariant='success';
                  this.prefText='Flight preferences successfully updated!';
                  setTimeout(function(){
                    this.prefText="";
                  }.bind(this),3000);
                }
              });
            },
            updateRsvp(){
              axios.post('$router',{
                action:'UpdateRSVP',
                route:'guests',
                listUser:this.listUser,
                listId:this.listId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.rsvpVariant='success';
                  this.rsvpText='Admin notes successfully updated!';
                  setTimeout(function(){
                    this.rsvpText="";
                  }.bind(this),3000);
                }
              });
            },
            updateGeneral(){
              
              this.generalText="";
              var errs=[];
              var lu=this.listUser;
              if(lu.user.firstName.length==0){
                errs.push('First name required');
              }
              if(lu.user.lastName.length==0){
                errs.push('Last name required');
              }
              if(!isEmail(lu.user.emailAddress)){
                errs.push('Valid email required');
              }
              if(lu.user.emailAlt && lu.user.emailAlt.length>0){            
                if(!isEmail(lu.user.emailAlt)){
                  errs.push('Alternate email must be either blank or valid');
                }
              }
              if(errs.length>0){
                this.generalText="General information could not be updated:<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  this.generalText+="<li>"+errs[a]+"</li>";
                }
                this.generalText+="</ul>";
                this.generalVariant='warning';
                return;
              }
              axios.post('$router',{
                action:'UpdateGeneral',
                route:'guests',
                listUser:this.listUser,
                listId:this.listId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.rsvpChanged=false;
                  this.generalVariant='success';
                  this.generalText='General information successfully updated!';
                  setTimeout(function(){
                    this.generalText="";
                  }.bind(this),3000);
                }else{
                  this.\$bvModal.msgBoxOk(
                    data.msg
                  ,                  
                  {
                    title:'Guest Update',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
              }); 
                }
              });
            },
            locationById(id){
              for(var a=0;a<this.locations.length;a++){
                if(this.locations[a].locationId==id){                  
                  return this.locations[a].locationName;
                }
              }
              return "<i>No location set</i>";
            },
            openAgenda(){
              window.open('$root/cms/agenda/guest/'+this.listUser.userId,'_self');
            },
            setAssigns(){
              this.assignMsg="";

              this.assignUpdating=true;
              axios.post('$router',{
                route:'guests',
                action:'SetAssigns',
                newList:this.newList,
                oldList:this.listId,
                luRef:this.listUser.refId,
                userId:this.listUser.userId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  // this.assignUpdating=false;
                  this.assignVariant='success';
                  this.assignMsg="Assignments successfully updated!";
                  var newList=this.newList;
                  var userId=this.listUser.userId;
                  window.open('$root/cms/guest-details/'+newList+'/'+userId,'_self');
                }
              })
            }
          },
          mounted(){
            this.newSailings=this.listUser.sailingId;
          },
          watch:{
            actSelected(){
              var sel=this.actSelected;
              if(sel==-1){
                return;
              }
              var act=this.activity[sel];
              if(act.extData && act.extData.length>0){
                this.showExtData=true;
                this.extData=this.activity[sel].extData;
              }

            },
            'listUser.rsvp.rsvpData':{
              deep:true,
              handler(){
                this.rsvpChanged=true;
                var rData=this.listUser.rsvp.rsvpData;
                if(rData.outboundFlight=="No"){
                  rData.outboundAirport="";
                }
                if(rData.inboundFlight=="No"){
                  rData.inboundAirport="";
                }
              }
            },

            newList(){
              this.newSailings=[];
              for(var a=0;a<this.lists.length;a++){
                if(this.lists[a].listId==this.listId){
                  this.newSailings=this.lists[a].sailingId;
                }
              }
              if(this.listById.sailingId.length==1){
                this.newSailings=this.listById.sailingId;
              }
            }
          },
          computed:{
            listById(){
              for(var a=0;a<this.lists.length;a++){
                if(this.lists[a].listId==this.newList){
                  return this.lists[a];
                }
              }
            },
            showCC(){
              for(var a=0;a<this.list.modules.length;a++){
                var mod=this.list.modules[a];
                if(mod.name=='content'){
                  return mod.active;
                }
              }
            },
            showInts(){
              for(var a=0;a<this.list.modules.length;a++){
                var mod=this.list.modules[a];
                if(mod.name=='interview'){
                  return mod.active;
                }
              }

            },
            showPhotog(){
              for(var a=0;a<this.list.modules.length;a++){
                var mod=this.list.modules[a];
                if(mod.name=='photography'){
                  return mod.active;
                }
              }

            }
          } 
        });
      </script>
HTML;

    return $html;
  }