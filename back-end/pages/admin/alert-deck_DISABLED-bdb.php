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
    error_reporting(E_ALL);
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    $shipId=$adminData->shipContext;
    $lists=$adminData->lists;
    $acl=json_encode($Core->acl);
    if($Core->acl->userLevel=='LST'){
      $myLists=$Core->acl->listAssignments;
      foreach($lists as $key=>$item){
        if(!in_array($item->listId, $myLists)){
          unset($lists[$key]);
        }
      }
    }
    $sailings=$adminData->allSailings;
    $minDate=$sailings[0]->sailingDateStart;
    $maxDate=$sailings[sizeof($sailings)-1]->sailingDateEnd;

    $itemId=0;
    $action='';
    $url=$_GET['page'];
    $url=str_replace("cms/alert-deck","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);

    if(isset($url[0])){
      $action=$url[0];
    }
    if(isset($url[1])){
      $itemId=intval($url[1]);
    }

    $notRes=$Core->query("SELECT * FROM alert_not WHERE userId={$Core->userId} AND shipId={$adminData->ship->shipId}");
    $alertNot=array();
    while($aNot=$notRes->fetch_object()){
      $alertId=$aNot->alertId;
      unset($aNot->alertId);
      $alertNot[$alertId]=$aNot;
    }

    $alertCount=0;
    
    $alerts=array(
      ALERT_RSVP_ACCEPT=>array(),
      ALERT_RSVP_DECLINE=>array(),
      ALERT_RSVP_REASSIGN=>array(),
      ALERT_CONTENT=>array(),
      ALERT_PHOTO=>array(),
      ALERT_INTERVIEW=>array(),
      ALERT_IMMERSION=>array(),
      ALERT_REQUESTCHANGE=>array()
    );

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

    if($shipId>0){
      $sql=<<<SQL
        SELECT * FROM alerts WHERE shipId=$shipId
SQL;
      $alertRes=$Core->query($sql);

      while($alert=$alertRes->fetch_object()){


        $alertCount++;
        $alert->timeSubmittedF=date('D M j, Y \a\t g:ia',strtotime($alert->timeSubmitted));
        $alert->alertId=intval($alert->alertId);
        $alert->refId=intval($alert->refId);
        $alert->hidden=intval($alert->hidden);
        $alert->listId=intval($alert->listId);
        $alert->handled=intval($alert->handled);
        $alert->expand=false;
        unset($alert->shipId);

        switch($alert->category){
          case ALERT_PHOTO:
            $alertData=$Core->query("SELECT * FROM photography WHERE refId={$alert->refId}")->fetch_object();            
            $alertData->refId=intval($alertData->refId);
            $alertData->userId=intval($alertData->userId);
            $alertData->listId=intval($alertData->listId);
            $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);
            $alertData->bookDate=GetSailingDate($alertData->lu->sailingId, $sailings);
            $alertData->bookTime='08:00';
            $alertData->bookEnd='09:00';
            $alertData->bookingLocation=0;
            $alertData->agendaDetails="";
            $alertData->bookingTitle="Photography shoot";
            $alertData->details=legacy_utf8($alertData->details);
            unset($alertData->timeSubmitted);
            unset($alertData->shipId);        
            break;
          case ALERT_CONTENT:
            $alertData=$Core->query("SELECT * FROM content_creation WHERE refId={$alert->refId}")->fetch_object();
            $alertData->refId=intval($alertData->refId);
            $alertData->userId=intval($alertData->userId);
            $alertData->listId=intval($alertData->listId);
            $alertData->items=json_decode($alertData->items);
            $alertData->details=legacy_utf8($alertData->details);
            $alertData->showDetails=false;
            $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);
            $alertData->bookDate=GetSailingDate($alertData->lu->sailingId, $sailings);
            $alertData->bookTime='08:00';
            $alertData->bookEnd='09:00';
            $alertData->bookingLocation=0;
            $alertData->agendaDetails="";
            $alertData->bookingTitle="Media Creation";
            unset($alertData->timeSubmitted);
            unset($alertData->shipId);
            break;
          case ALERT_IMMERSION:
            $sql=<<<SQL
              SELECT * FROM immersion_requests AS ir
              LEFT JOIN immersions AS i
              ON ir.immId=i.immId
              WHERE ir.reqId={$alert->refId}
SQL;
            
            $alertData=$Core->query($sql)->fetch_object();
            $alertData->immId=intval($alertData->immId);
            if($immData=$Core->query("SELECT * FROM immersions WHERE immId={$alertData->immId}")->fetch_object()){
              $alertData->immersionData=json_decode($immData->immersionData);
              
              $alertData->reqId=intval($alertData->reqId);
              $alertData->listId=intval($alertData->listId);
              $alertData->reqStatus=intval($alertData->reqStatus);
              $alertData->userId=intval($alertData->userId);      
              $alertData->approvedImmersions=array();
              $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);      
              unset($alertData->header);
              unset($alertData->selectionType);
              unset($alertData->shipId);            
              $alertData->reqData=json_decode($alertData->reqData,true);

              if(is_array($alertData->immersionData)){
                
                foreach($alertData->immersionData as $idKey=>$item){
                  if(!in_array($item->id, $alertData->reqData)){
                    unset($alertData->immersionData[$idKey]);
                    
                  }else{
                    foreach($locations as $key=>$loc){
                      if($loc->locationId==$item->location){
                        $item->location=$loc->locationName;
                        break;
                      }
                    }
                    // $item->location=$locations[intval($item->location)];
                    $item->startTimeF=date('g:ia',strtotime($item->timeStart));
                    $item->endTimeF=date('g:ia',strtotime($item->timeEnd));
                    $item->startDate=date('M. j',strtotime($item->timeStart));
                    unset($item->agendaDesc);
                    unset($item->details);
                    unset($item->editEndDate);
                    unset($item->order);
                    unset($item->editStartDate);
                    unset($item->editStartTime);
                    unset($item->editEndTime);              
                    unset($item->editEndTime);              
                    unset($item->timeStart);              
                    unset($item->timeEnd);
                    $alertData->immersionData[$idKey]=$item;
                  }
                }
              }
            }
            break;
          case ALERT_INTERVIEW:
            $alertData=$Core->query("SELECT * FROM interview_requests WHERE refId={$alert->refId}")->fetch_object();
            $alertData->irSelected=json_decode($alertData->irSelected);
            $alertData->listId=intval($alertData->listId);
            $alertData->refId=intval($alertData->refId);
            $alertData->userId=intval($alertData->userId);
            $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);
            $alertData->bookDate=GetSailingDate($alertData->lu->sailingId, $sailings);
            $alertData->irAngle=legacy_utf8($alertData->irAngle);
            if($alertData->booked==""){
              $alertData->booked="[]";
            }
            $alertData->booked=json_decode($alertData->booked);
            $alertData->bookTime='08:00';
            $alertData->bookEnd='09:00';
            $alertData->bookingLocation=0;
            $alertData->agendaDetails="";
            $alertData->bookingTitle="Interview";
            unset($alertData->timeSubmitted);
            break;
          case ALERT_REQUESTCHANGE:
            $alertData=$Core->query("SELECT * FROM requests_changes WHERE refId={$alert->refId}")->fetch_object();
            $alertData->listId=intval($alertData->listId);
            $alertData->refId=intval($alertData->refId);
            $alertData->userId=intval($alertData->userId); 
            $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);
            $alertData->reqBody=legacy_utf8($alertData->reqBody);
            unset($alertData->timeSubmitted);           
            break;
          case ALERT_RSVP_ACCEPT:
            if($alertData=$Core->query("SELECT * FROM rsvp WHERE userId={$alert->refId} AND shipId=$shipId")->fetch_object()){
              // echo "Here"; die();
              $alertData->rsvpId=intval($alertData->rsvpId);
              $alertData->listId=intval($alertData->listId);

              $rData=json_decode(legacy_utf8($alertData->rsvpData),true);
              foreach($rData as $key=>$item){
                if(gettype($item)=="string"){
                  $rData[$key]=legacy_utf8(utf8_decode($item));
                }                
              }
              $alertData->rsvpData=json_decode(json_encode($rData));
              
              // $Core->pre_dump($alertData->rsvpData);die();
              $alertData->rsvpStatus=intval($alertData->rsvpStatus);
              $alertData->userId=intval($alertData->userId);
              $alertData->showDetails=false;
              $alertData->approveGuest=0;
              $alertData->assignSailing=array();       
              foreach($lists as $list){
                if($list->listId==$alertData->listId){
                  $alertData->inviteType=intval($list->inviteType);
                  break;
                }
              }
              // if($list->inviteType==0){
              //   $alertData->assignSailing=$alertData->rsvpData->sailingSelect;
              // }else{
              //   $alertData->assignSailing[]=$alertData->rsvpData->sailingPref;
              // }
              $alertData->assignSailing=$alertData->rsvpData->sailingSelect;
              $alertData->listSailings=$list->sailingId;
              
              $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);
              unset($alertData->shipId); 
            }
            break;            
          case ALERT_RSVP_DECLINE:          
            if($alertData=$Core->query("SELECT * FROM declines WHERE refId={$alert->refId}")->fetch_object()){
              $alertData->firstName=($alertData->firstName==null?"":legacy_utf8($alertData->firstName));
              $alertData->userId=intval($alertData->userId);
              $alertData->listId=intval($alertData->listId);
              $alertData->lastName=legacy_utf8($alertData->lastName);
              $alertData->media=legacy_utf8($alertData->media);
              $alertData->position=legacy_utf8($alertData->position);
              $alertData->optionalNotes=legacy_utf8($alertData->optionalNotes);
              $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);
              unset($alertData->shipId);
            }
            break;
          case ALERT_RSVP_REASSIGN:          
            if($alertData=$Core->query("SELECT * FROM reassigns WHERE refId={$alert->refId}")->fetch_object()){
              $alertData->userId=intval($alertData->userId);
              $alertData->listId=intval($alertData->listId);
              $alertData->firstName=legacy_utf8($alertData->firstName);
              $alertData->lastName=legacy_utf8($alertData->lastName);
              $alertData->media=legacy_utf8($alertData->media);
              $alertData->position=legacy_utf8($alertData->position);
              $alertData->otherSocial=legacy_utf8($alertData->otherSocial);
              $alertData->notes=legacy_utf8($alertData->notes);
              $alertData->twitter=legacy_utf8($alertData->twitter);
              $alertData->insta=legacy_utf8($alertData->insta);
              $alertData->sendInvite=0;              
              $alertData->approving=false;
              $alertData->rejecting=false;
              $alertData->processing=false;
              $alertData->rejectOnly=false;
              $alertData->lu=GetUser($lists, $alertData->listId, $alertData->userId);
              $alertData->importList=intval($alertData->listId);
              $alertData->importStatus=0;
              $alertData->processing=false;
              unset($alertData->shipId);
            }
            break;
        }
        $alert->alertData=$alertData;
        $addAlert=true;
        if(isset($alertNot[$alert->alertId])){
          switch($alertNot[$alert->alertId]->status){
            case 1: //Hidden
              $alert->hidden=1;
              break;
            case 2: //Deleted
              $addAlert=false;
              break;
          }
        }

        // I may need to come back and fix this... not sure if it'll work!
        if(!empty($alertData)){
          
          if($Core->acl->userLevel=='LST'){
            if(!in_array($alert->alertData->listId, $Core->acl->listAssignments)){
              $addAlert=false;
            }
          }

          if($addAlert){
            $alerts[$alert->category][]=$alert;
          }
        }        
      }
    }

    $remove=array();
    $newItem=array();
    $titles=array();
    foreach($alerts['interview'] as $key=>$item){
      $booked=$item->alertData->booked;
      foreach($item->alertData->irSelected as $sel){        
        $item->alertData->bookingTitle=$sel;
        // echo $item->alertData->bookingTitle."<br>";
        if(!in_array($sel,$booked)){
         
         $titles[]=$sel;
        }        
      }
      $newItem[]= unserialize(serialize($item));
    }

    unset($alerts['interview']);
    $alerts['interview']=array();
    foreach($newItem as $key=>$item){
      $item->alertData->bookingTitle=null;
      $item->alertData->bookingTitle="Interview: ".$titles[$key];
      
      // array_push($alerts['interview'], $a);      
      $alerts['interview'][]=$item;
      // echo $alerts['interview'][$key]->alertData->bookingTitle."<br>";
    }
    // die();
    

    foreach($alerts as $key=>$item){
      foreach($item as $index=>$slot){
        foreach($slot->alertData as $field=>$value){
          if(gettype($value)=="string"){
            $value=legacy_utf8($value);          
           // $alerts[$key][$index]->alertData[$field]=$value;
          }
          // echo "$field: $value<br>";
        }
      }
    }



    $alerts=json_encode($alerts);

    $lists=json_encode($lists);
    $ship=json_encode($adminData->ship);
    $allShips=json_encode($adminData->allShips);
    $sailings=json_encode($adminData->allSailings);
    $locations=json_encode($locations);
    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Alert Deck - {{ship.shipName}}</h3>
        <b-row class='w-100 my-2 mb-4'>
          <b-col cols='3'>
            <b-form-select v-model='catFilter'>
              <b-form-select-option value=''>Show All Categories</b-form-select-option>
              <b-form-select-option
                v-for='(cat,catId) in alertCats'
                :key="'cat-filter-id-'+catId"
                :value='catId'                
              >
                {{cat.title}}
              </b-form-select-option>
            </b-form-select>
          </b-col>
          <b-col cols='2'>
            <b-form-select v-model='showType'>
              <b-form-select-option :value='0'>Active alerts</b-form-select-option>
              <b-form-select-option :value='1'>Hidden alerts</b-form-select-option>
              <b-form-select-option :value='-1'>Show all</b-form-select-option>
            </b-form-select>
          </b-col>
          <b-col cols='2'>
            <b-form-select v-model='listFilter'>
              <b-form-select-option :value='0'>Show All Lists</b-form-select-option>
              <b-form-select-option
                v-for='(list,listIndex) in lists'
                :key="'list-filter-id-'+listIndex"
                :value='list.listId'
              >
                {{list.listName}}
              </b-form-select-option>
            </b-form-select>
          </b-col>
          <b-col cols='2'>
            <b-button variant='primary' class='micro-button' @click='markAllRead'>Mark all new alerts as read</b-button>
          </b-col>
        </b-row>
        <hr>
        <i v-if='Object.keys(alertCatsFiltered).length==0'>No results</i>
        <div
          v-for='(alertCat,cat) in alertCatsFiltered'
          :key="'alert-category-div-id-'+cat"
          class='alert-container'
          v-if='(catFilter.length==0||catFilter==cat) && alerts[cat].length>0'
        >
          <div class='alert-icon'>
              <b-icon :variant='alertCat.iconVariant' :icon='alertCat.icon' scale='3'></b-icon>
          </div>  
          <div class='alert-rowdata'>

            <div          
              v-for='(alert,aId) in alerts[cat]'
              :key="'alert-item-div-id-'+aId"
              :class="'alert-deck-item'+(alert.hidden==1?' hidden':'')"
              v-if='alert.hidden==showType||showType==-1'
            >            
              <div class='alert-body'>
                <b-row class='w-100 m-0 p-0'>
                  <b-col cols='4'>
                    <h4><b-badge :variant='alertCat.iconVariant'>{{alertCats[cat].title}}</b-badge></h4>
                    Guest name: 
                    <a :href="'$root/cms/guest-details/'+alert.alertData.listId+'/'+alert.alertData.userId" target='_blank'>
                      <b class='alert-guest-name'>{{alert.alertData.lu.user.firstName}} {{alert.alertData.lu.user.lastName}}</b><br>
                    </a>
                    List: <i><a :href="'$root/cms/lists?listid='+alert.alertData.listId" target='_blank'>{{alert.alertData.lu.listName}}</a></i><br>     
                    <!-- <span class='alert-expand' @click='alert.expand=!alert.expand'>{{alert.expand?'Hide Details':'Show Details'}}</span>                -->
                    <b-button variant='secondary' class='micro-button' @click='alert.expand=!alert.expand'>{{alert.expand?'Hide Details':'Show Details'}}</b-button>               
                  </b-col>
                  <b-col cols='8' class='text-right'>
                    List Sailing Dates: (<i>{{getSailingDates(alert.alertData.lu.sailingId)}}</i>)
                  </b-col>
                </b-row>

                <div v-if='alert.expand'>
                <hr>
                
                <!-- Alert Specific divs -->

                <div class='alert-specific' v-if="cat=='content'">
                  <b-row class='w-100'>
                    <b-col cols='4'>
                      <ul>
                        <li v-for='(item,itemId) in alert.alertData.items' :key="'alert-content-'+cat+'-'+aId+'-'+itemId">{{item}}</li>
                      </ul>
                      <!-- <b-button variant='primary' class='micro-button' v-if='alert.alertData.details.length>0' @click='alert.alertData.showDetails=true;'>Additional Details</b-button> -->
                      Additional Details:
                      <div class='p-2'>
                        <!-- <template v-if='alert.alertData.details && alert.alertData.details.length>0'>
                          {{alert.alertData.details}}
                        </template> -->
                        <b-form-textarea readonly rows='5' max-rows='10' v-model='alert.alertData.details'></b-form-textarea>
                        <i v-if='alert.alertData.details.length==0'>No details provided by guest</i>
                      </div>
                    </b-col>
                    <div v-if='alert.handled==0'>
                      <b-col v-if="acl.userLevel=='ADM'" cols='12'>
                        <h5>Book Agenda Item</h5>
                        <div class='my-2'>
                          <b-row class='w-100'>
                            <b-col cols='2' class='left-col'>Agenda Title</b-col>
                            <b-col cols='10'>
                              <b-form-input v-model='alert.alertData.bookingTitle'></b-form-input>
                            </b-col>
                          </b-row>
                          <b-row class='w-100 my-2'>
                            <b-col cols='2' class='left-col'>Location</b-col>
                            <b-col cols='5'>
                              <b-form-select v-model='alert.alertData.bookingLocation'>
                                <b-form-select-option
                                  v-for='(loc,locId) in locations'
                                  :key="'loc-item-'+cat+'-'+aId+'-'+locId"
                                  :value='parseInt(loc.locationId)'
                                >
                                  {{loc.locationName}}
                                </b-form-select-option>
                              </b-form-select>
                              
                            </b-col>
                          </b-row>
                          <b-row class='w-100 my-2'>
                            <b-col cols='2' class='left-col'>Optional Details</b-col>
                            <b-col cols='10'>
                              <b-form-textarea v-model='alert.alertData.agendaDetails' rows='3' max-rows='7'></b-form-textarea>                            
                            </b-col>
                          </b-row>
                        </div>
                        <div >
                          <b-row class='w-100'>
                            <b-col cols='6'>
                              <b-form-datepicker :min='minDate' :max='maxDate' :date-disabled-fn='datesDisabled' size='sm' v-model='alert.alertData.bookDate'></b-form-datepicker>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-timepicker size='sm' :minutes-step='15' v-model='alert.alertData.bookTime'></b-form-timepicker>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-timepicker size='sm' :minutes-step='15' v-model='alert.alertData.bookEnd'></b-form-timepicker>
                            </b-col>
                          </b-row>
                        </div>
                        <div class='mt-2'>
                          <b-button class='micro-button' variant='success' @click='bookAgenda(aId, cat)'>Book Agenda</b-button>
                        </div>
                      </b-col>
                    </div>
                    
                  </b-row>
                  <b-alert variant='info' show v-if='alert.handled==1' class='mt-4'>
                    This request has already been handled by another member of staff.
                  </b-alert>
                </div>


                <div class='alert-specific' v-if="cat=='immersion'">
                  <div v-if='alert.handled==0'>
                    This guest has requested the following immersion sessions (check to approve):
                    <div
                      v-for='(imm,immId) in alert.alertData.immersionData'
                      :key="'imm-req-'+cat+'-'+aId+'='+immId"
                    >
                      <b-form-checkbox :value='imm.id' class='mb-3' name='alert-appoved-imm' v-model='alert.alertData.approvedImmersions'>
                        <b>{{imm.titleNoHtml}}</b><br>
                        <b-icon icon='compass' class='mr-2'></b-icon><i>{{imm.location}}</i><br>
                        <b-icon icon='calendar2-week' class='mr-2'></b-icon> {{imm.startDate}} from {{imm.startTimeF}} to {{imm.endTimeF}}
                      </b-form-checkbox>
                    </div>
                    <b-button size='sm' class='mt-2' variant='success' v-if='alert.alertData.approvedImmersions.length>0' @click='bookImmersion(aId, true)'>Approve Selected</b-button>
                    <b-button size='sm' class='mt-2' variant='danger' v-else @click='bookImmersion(aId, false)'>Deny Request</b-button>

                  </div>
                  <b-alert variant='info' show v-if='alert.handled==1' class='mt-4'>
                    This request has already been handled by another member of staff.
                  </b-alert>
                </div>

                <div class='alert-specific' v-if="cat=='photo'">
                  <b-row class='w-100'>
                    <b-col cols='4'>
                      Request Details:
                      <div class='p-2' style='background:#fff; height: 100%;  max-height: 200px; overflow-y: scroll;'>
                        <template v-if='alert.alertData.details && alert.alertData.details.length>0'>
                          {{alert.alertData.details}}
                        </template>
                        <i v-else>No details provided by guest</i>
                      </div>
                    </b-col>
                    <template v-if='alert.handled==0'>
                      <b-col cols='8' v-if="acl.userLevel=='ADM'">
                        <h5>Book Agenda Item</h5>
                        <div class='my-2'>
                          <b-row class='w-100'>
                            <b-col cols='2' class='left-col'>Agenda Title</b-col>
                            <b-col cols='10'>
                              <b-form-input v-model='alert.alertData.bookingTitle'></b-form-input>
                            </b-col>
                          </b-row>
                          <b-row class='w-100 my-2'>
                            <b-col cols='2' class='left-col'>Location</b-col>
                            <b-col cols='5'>
                              <b-form-select v-model='alert.alertData.bookingLocation'>
                                <b-form-select-option
                                  v-for='(loc,locId) in locations'
                                  :key="'loc-item-'+cat+'-'+aId+'-'+locId"
                                  :value='parseInt(loc.locationId)'
                                >
                                  {{loc.locationName}}
                                </b-form-select-option>
                              </b-form-select>
                              
                            </b-col>
                          </b-row>
                          <b-row class='w-100 my-2'>
                            <b-col cols='2' class='left-col'>Optional Details</b-col>
                            <b-col cols='10'>
                              <b-form-textarea v-model='alert.alertData.agendaDetails' rows='3' max-rows='7'></b-form-textarea>                            
                            </b-col>
                          </b-row>
                        </div>
                        <div>
                          <b-row class='w-100'>
                            <b-col cols='6'>
                              <b-form-datepicker :min='minDate' :max='maxDate' :date-disabled-fn='datesDisabled' size='sm' v-model='alert.alertData.bookDate'></b-form-datepicker>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-timepicker size='sm' :minutes-step='15' v-model='alert.alertData.bookTime'></b-form-timepicker>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-timepicker size='sm' :minutes-step='15' v-model='alert.alertData.bookEnd'></b-form-timepicker>
                            </b-col>
                          </b-row>
                        </div>
                        <div class='mt-2'>
                          <b-button class='micro-button' variant='success' @click='bookAgenda(aId, cat)'>Book Agenda</b-button>
                        </div>
                      </b-col>
                    </template>
                    
                  </b-row>
                  <b-alert variant='info' show v-if='alert.handled==1' class='mt-4'>
                    This request has already been handled by another member of staff.
                  </b-alert>
                </div>


                <div class='alert-specific' v-if="cat=='interview'">
                  <b-row class='w-100'>
                    <b-col cols='4'>
                      Angle:
                      <div class='p-2 mb-4'>
                        <template v-if='alert.alertData.irAngle && alert.alertData.irAngle.length>0'>
                          <b-form-textarea readonly rows='5' max-rows='10' v-model='alert.alertData.irAngle'></b-form-textarea>
                        </template>                       
                        <i v-else>No details provided by guest</i>
                      </div>
                      
                    </b-col>
                    <template v-if='alert.handled==0'>
                      <b-col cols='8' v-if="acl.userLevel=='ADM'">
                        <h5>Book Agenda Item</h5>
                        <div class='my-2'>
                          <b-row class='w-100'>
                            <b-col cols='2' class='left-col'>Agenda Title</b-col>
                            <b-col cols='10'>
                              <b-form-input v-model='alert.alertData.bookingTitle'></b-form-input>
                            </b-col>
                          </b-row>
                          <b-row class='w-100 my-2'>
                            <b-col cols='2' class='left-col'>Location</b-col>
                            <b-col cols='5'>
                              <b-form-select v-model='alert.alertData.bookingLocation'>
                                <b-form-select-option
                                  v-for='(loc,locId) in locations'
                                  :key="'loc-item-'+cat+'-'+aId+'-'+locId"
                                  :value='parseInt(loc.locationId)'
                                >
                                  {{loc.locationName}}
                                </b-form-select-option>
                              </b-form-select>
                              
                            </b-col>
                          </b-row>
                          <b-row class='w-100 my-2'>
                            <b-col cols='2' class='left-col'>Optional Details</b-col>
                            <b-col cols='10'>
                              <b-form-textarea v-model='alert.alertData.agendaDetails' rows='3' max-rows='7'></b-form-textarea>                            
                            </b-col>
                          </b-row>
                        </div>
                        <div>
                          <b-row class='w-100'>
                            <b-col cols='6'>
                              <b-form-datepicker :min='minDate' :max='maxDate' :date-disabled-fn='datesDisabled' size='sm' v-model='alert.alertData.bookDate'></b-form-datepicker>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-timepicker size='sm' :minutes-step='15' v-model='alert.alertData.bookTime'></b-form-timepicker>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-timepicker size='sm' :minutes-step='15' v-model='alert.alertData.bookEnd'></b-form-timepicker>
                            </b-col>
                          </b-row>
                        </div>
                        <div class='mt-2'>
                          <b-button class='micro-button' variant='success' @click='bookAgenda(aId, cat)'>Book Agenda</b-button>
                        </div>
                      </b-col>
                    </template>
                    <span v-else>This request has already been handled by another staff member</span>
                  </b-row>
                </div>


                <div class='alert-specific' v-if="cat=='rsvpdecline'">
                  <h5><b-badge variant='warning'>This guest has declined their invitation</b-badge></h4>
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Request more information:</b-col>
                    <b-col cols='8'>
                      <template v-if='alert.alertData.firstName.length>0'>
                        Yes
                      </template>
                      <template v-else>
                        No
                      </template>
                    </b-col>
                  </b-row>
                  <template v-if='alert.alertData.firstName.length>0'>
                    <b-row class='w-100 my-2'>
                      <b-col cols='3' class='text-right'>Name:</b-col>
                      <b-col cols='8'>
                        {{alert.alertData.lastName}}, {{alert.alertData.firstName}}
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='3' class='text-right'>Media Outlet:</b-col>
                      <b-col cols='8'>
                        {{alert.alertData.media}}
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='3' class='text-right'>Position:</b-col>
                      <b-col cols='8'>
                        {{alert.alertData.position}}
                      </b-col>
                    </b-row>                    
                  </template>
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Optional Notes:</b-col>
                    <b-col cols='8'>
                      <template v-if='alert.alertData.optionalNotes.length==0'>
                        <i>The invitee did not provide additional notes.</i>
                      </template>
                      <div v-else style='background-color: #fcf9e4; height: 100%; max-height: 200px; overflow-y: scroll;' class='w-100 p-2'>{{alert.alertData.optionalNotes}}</div>
                    </b-col>
                  </b-row>
                  <div class='p-2 mt-4' style='background: #fff;'>
                    This is just an informative alert. You cannot take any further action here.
                  </div>
                  <div class='mt-2'>
                    <b-button variant='primary' @click='deleteAlert(alert.alertId,aId,cat)' class='micro-button'>Dismiss Alert</b-button>
                  </div>
                </div>

                <div class='alert-specific' v-if="cat=='rsvpreassign'">
                <h5><b-badge variant='warning'>This guest has declined their invitation, and submitted a request to reassign it.</b-badge></h4>

                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Name:</b-col>
                    <b-col cols='8'>
                      {{alert.alertData.lastName}}, {{alert.alertData.firstName}}
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Email:</b-col>
                    <b-col cols='8'>
                      <a :href="'mailto:'+alert.alertData.emailAddress">{{alert.alertData.emailAddress}}</a>
                    </b-col>
                  </b-row>   
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Office Phone:</b-col>
                    <b-col cols='8'>
                      {{alert.alertData.officePhone}}
                    </b-col>
                  </b-row>   
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Media Outlet:</b-col>
                    <b-col cols='8'>
                      {{alert.alertData.media}}
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Position:</b-col>
                    <b-col cols='8'>
                      {{alert.alertData.position}}
                    </b-col>
                  </b-row>                    
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Twitter:</b-col>
                    <b-col cols='8'>
                      <template v-if='alert.alertData.twitter.length==0'>
                        <i>Twitter not provided</i>
                      </template>
                      <template v-else>
                        <a :href="'https://twitter.com/'+alert.alertData.twitter" target='_blank'>{{alert.alertData.twitter}}</a>
                      </template>
                    </b-col>
                  </b-row>                     
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Instagram:</b-col>
                    <b-col cols='8'>
                      <template v-if='alert.alertData.insta.length==0'>
                        <i>Instagram not provided</i>
                      </template>
                      <template v-else>
                        <a :href="'https://instagram.com/'+alert.alertData.insta" target='_blank'>{{alert.alertData.insta}}</a>
                      </template>
                    </b-col>
                    </b-col>
                  </b-row>    
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Other Social Media:</b-col>
                    <b-col cols='8'>
                      <template v-if='alert.alertData.otherSocial.length==0'>
                        <i>The invitee did not provide additional social media.</i>
                      </template>
                      <div v-else style='background-color: #fcf9e4; height: 100%; max-height: 200px; overflow-y: scroll;' class='w-100 p-2'>{{alert.alertData.otherSocial}}</div>
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='3' class='text-right'>Notes/Special Requests:</b-col>
                    <b-col cols='8'>
                      <template v-if='alert.alertData.notes.length==0'>
                        <i>The invitee did not provide additional notes.</i>
                      </template>
                      <div v-else style='background-color: #fcf9e4; height: 100%; max-height: 200px; overflow-y: scroll;' class='w-100 p-2'>{{alert.alertData.notes}}</div>
                    </b-col>
                  </b-row>

                  <hr>
                  <div class='my-2' v-if='alert.handled==0'>
                    <b-row class='w-100'>
                      <b-col cols='2'>
                        <b-button variant='success' class='mt-2 micro-button' :disabled='alert.alertData.processing || alert.alertData.rejectOnly' @click='importReassign(aId, true)'>
                          <b-spinner small v-if='alert.alertData.approving' class='mr-2'></b-spinner>
                          Approve
                        </b-button>
                        <b-button variant='danger' class='mt-2 micro-button' :disabled='alert.alertData.processing' @click='importReassign(aId, false)'>
                          <b-spinner small v-if='alert.alertData.rejecting' class='mr-2'></b-spinner>
                          Reject
                        </b-button>
                      </b-col>
                    </b-row>
                  </div>
                  <b-alert variant='info' show v-if='alert.handled==1' class='mt-4'>
                    This request has already been handled by another member of staff.
                  </b-alert>
                  <hr>
                  <div class='mt-2'>
                    <b-button variant='primary' @click='deleteAlert(alert.alertId,aId,cat)' class='micro-button'>Dismiss Alert</b-button>
                  </div>
                </div>

                <div class='alert-specific' v-if="cat=='request'">
                  <h5><b>This guest has submitted the following request/change:</b></h4>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Request Subject:</b-col>
                    <b-col cols='10' class='pt-2'>
                      {{alert.alertData.reqSubject}}
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Message:</b-col>
                    <b-col cols='10' class='pt-2'>
                      {{alert.alertData.reqBody}}
                    </b-col>
                  </b-row>
                  <div class='mt-2'>
                    <b-button variant='primary' @click='deleteAlert(alert.alertId,aId,cat)' class='micro-button'>Dismiss Alert</b-button>
                  </div>
                </div>


                <div class='alert-specific' v-if="cat=='rsvpaccept'">
                  <b-row class='w-100'>
                    <b-col cols='10'>                      
                      <b-row class='w-100 my-1'>
                        <b-col cols='2'>
                          <b-button class='micro-button' variant='primary' @click='alert.alertData.showDetails=true'>RSVP Details</b-button>
                        </b-col>
                        <!-- <b-col cols='3'>
                          <b-form-select v-model='alert.alertData.approveGuest'>
                            <b-form-select-option :value='0'>Select action...</b-form-select-option>
                            <b-form-select-option :value='1'>Approve and Assign to List</b-form-select-option>
                            <b-form-select-option :value='3'>Decline</b-form-select-option>                        
                          </b-form-select>
                        </b-col>
                        <template v-if='alert.alertData.approveGuest==1'>
                          <b-col cols='2' class='left-col'>
                            Assign List
                          </b-col>
                          <b-col cols='3'>
                            <b-form-select v-model='alert.alertData.listId'>
                              <b-form-select-option 
                                v-for='(list,listId) in lists' 
                                :key="'import-list-'+listId+'-'+aId"
                                :value='list.listId'
                              >
                                {{list.listName}}
                              </b-form-select-option>
                            </b-form-select>
                          </b-col>
                        </template>
                      </b-row>
                    </b-col> -->


                  </b-row>
                  <template v-if='alert.handled==0'>
                    <b-row class='mt-3'>
                      <b-col cols='12'>
                        <b-spinner small v-if='approving.includes(aId)' class='mr-3'></b-spinner>
                        <b-button size='sm' :disabled='approving.includes(aId)' variant='success' @click='rsvpApproveDeny(aId,1)'>Approve</b-button>
                        <b-button size='sm' :disabled='approving.includes(aId)' variant='danger' @click='rsvpApproveDeny(aId,0)'>Deny</b-button>
                      </b-col>                                          
                    </b-row>
                    <b-row class='w-100 my-1' v-if='alert.alertData.approveGuest>0'>
                    <b-col cols='12' class='text-right'>
                        <b-button class='micro-button' :variant="alert.alertData.approveGuest<3?'success':'danger'" @click='processRsvp(aId)'>
                          <span v-if='alert.alertData.approveGuest<3'>Approve Guest{{alert.alertData.approveGuest==1?' and assign List':''}}</span>
                          <span v-else>Decline Guest</span>
                        </b-button>

                      </b-col>
                    </b-row>
                  </template>
                  <b-alert variant='info' show v-if='alert.handled==1' class='mt-4'>
                    This request has already been handled by another member of staff.
                  </b-alert>

                  <!-- RSVP Popup -->
                  <b-modal size='lg' v-model='alert.alertData.showDetails' ok-only :title='"RSVP data for "+alert.alertData.lu.user.firstName+" "+alert.alertData.lu.user.lastName'>
                    <b-tabs class='admin-tabs'>
                      <b-tab title='General Information'>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>
                            <template v-if='alert.alertData.inviteType==0'>
                              Selected Sailings
                            </template>
                            <template v-else>
                              Prefered Sailing
                            </template>
                          </b-col>
                          <b-col cols='9' class='pt-2'>
                            <!-- <template v-if='alert.alertData.inviteType==0'>
                              {{getSailingDates(alert.alertData.rsvpData.sailingSelect)}}
                            </template>
                            <template v-else>
                              {{getSailingDate(alert.alertData.rsvpData.sailingSelect)}}
                            </template> -->
                            {{getSailingDate(alert.alertData.rsvpData.sailingSelect)}}
                          </b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>First Name</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.firstName}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Middle Name</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.middleName}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Last Name</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.lastName}}</b-col>
                        </b-row>

                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Preferred Name</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.prefName}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Citizenship</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.citizenship}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Passport #</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.passport}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Gender</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.gender}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Date of Birth</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.dob}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Media Outlet</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.media}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Position</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.position}}</b-col>
                        </b-row>
                      </b-tab>
                      <b-tab title='Contact & Social'>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Loyalty Number</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.loyaltyNumber}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Email Address</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.email}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Mobile Number</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.mobile}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Work Number</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.work}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Instagram</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.insta}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Twitter</b-col>
                          <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.twitter}}</b-col>
                        </b-row>
                      </b-tab>
                      <b-tab title="Add'l Guest">
                        <i v-if="alert.alertData.rsvpData.guest=='No'">No additional guest requested</i>
                        <template v-else>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>First Name</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestFirstName}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Middle Name</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestMiddleName}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Last Name</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestLastName}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Citizenship</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestCitizenship}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Passport</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestPassport}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>DOB</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestDob}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Gender</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestGender}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Email</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestEmail}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Restrictions</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestRestrictions}}</b-col>
                          </b-row>
                          <b-row class='w-100' v-if="alert.alertData.rsvpData.guestRestrictions=='Yes'">
                            <b-col cols='3' class='left-col'>Restriction Details</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.guestRestrictionDetail}}</b-col>
                          </b-row>

                        </template>
                      </b-tab>
                      <b-tab title='Flight'>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Return Flight</b-col>
                          <b-col cols='9' class='pt-2'>
                            <span v-if="alert.alertData.rsvpData.inboundFlight=='Yes'">
                              Yes
                            </span>
                            <i v-else>No return flight requested</i>
                          </b-col>
                        </b-row>                        
                        <template v-if="alert.alertData.rsvpData.inboundFlight=='Yes'">
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Arrival Airport</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.inboundAirport}}</b-col>
                          </b-row>
                        </template>
                        <b-row class='w-100'>
                          <b-col cols='3' class='left-col'>Outbound Flight</b-col>
                          <b-col cols='9' class='pt-2'>
                            <span v-if="alert.alertData.rsvpData.outboundFlight=='Yes'">
                              Yes
                            </span>
                            <i v-else>No return flight requested</i>
                          </b-col>
                        </b-row>
                        <template v-if="alert.alertData.rsvpData.outboundFlight=='Yes'">
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Departure Airport</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.outboundAirport}}</b-col>
                          </b-row>
                        </template>
                        <template v-if="alert.alertData.rsvpData.outboundFlight=='Yes' || alert.alertData.rsvpData.inboundFlight=='Yes'">
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Seat Preference</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.seatPreference}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Loyalty Number</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.loyaltyNumber}}</b-col>
                          </b-row>
                          <b-row class='w-100'>
                            <b-col cols='3' class='left-col'>Other</b-col>
                            <b-col cols='9' class='pt-2'>{{alert.alertData.rsvpData.other}}</b-col>
                          </b-row>
                        </template>
                      </b-tab>
                      <b-tab title='Other'>
                        <b-row class='w-100'>
                          <b-col cols='5' class='left-col'>Notes/Special Requests</b-col>
                          <b-col cols='7' class='pt-2'>{{alert.alertData.rsvpData.specialNeeds}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='5' class='left-col'>Potential story angle/content captures</b-col>
                          <b-col cols='7' class='pt-2'>{{alert.alertData.rsvpData.storyAngle}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='5' class='left-col'>Are special transfer arrangements needed?</b-col>
                          <b-col cols='7' class='pt-2'>{{alert.alertData.rsvpData.specialTransfer}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='5' class='left-col'>Is a hotel needed?</b-col>
                          <b-col cols='7' class='pt-2'>{{alert.alertData.rsvpData.hotelNeeded}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='5' class='left-col'>Dining preferences (e.g., restaurants, dining time, etc.)</b-col>
                          <b-col cols='7' class='pt-2'>{{alert.alertData.rsvpData.diningPrefs}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='5' class='left-col'>Special accommodation requests (e.g., adjoining staterooms, Royal Suite Class experiences, etc.)</b-col>
                          <b-col cols='7' class='pt-2'>{{alert.alertData.rsvpData.specialAccommodations}}</b-col>
                        </b-row>
                        <b-row class='w-100'>
                          <b-col cols='5' class='left-col'>Special activities requests (On board and at Perfect Day at CocoCay)</b-col>
                          <b-col cols='7' class='pt-2'>{{alert.alertData.rsvpData.specialActivities}}</b-col>
                        </b-row>
                      </b-tab>
                    </b-tabs>
                  </b-modal>
                  </div>
                </div>

                <!-- End alert specific divs -->
              </div>
              <div class='w-100 p-2'>
                <b-row class='w-100 m-0 p-0'>
                  <b-col cols='6'>
                    <b-icon icon='eye-slash' v-if='alert.hidden==0' class='icon-hover mr-2' scale='1.4' v-b-popover.v-dark.hover.bottom="'Hide Alert'" @click='hideAlert(alert.alertId, aId, cat)'></b-icon>
                    <b-icon icon='eye' v-if='alert.hidden==1' variant='success' class='icon-hover mr-2' scale='1.4' v-b-popover.v-success.hover.bottom="'Unhide Alert'" @click='showAlert(alert.alertId, aId, cat)'></b-icon>
                    <b-icon icon='x-square-fill' v-if='alert.hidden==1' class='icon-hover mr-2' variant='danger' scale='1.4' v-b-popover.hover.v-danger.bottom="'Permanently Delete Alert'" @click='deleteAlert(alert.alertId, aId, cat)'></b-icon>                    
                  </b-col>
                  <b-col cols='6' class='text-right'>
                    <small><i>{{alert.timeSubmittedF}}</i></small>
                  </b-col>
                </b-row>
              </div>
            </div>
          </div>
        </div>

      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            acl:$acl,
            showType:0,
            lists:$lists,
            listFilter:0,
            catFilter:'$action',
            alerts:$alerts,
            ship: $ship,
            sailings:$sailings,
            allShips:$allShips,
            action:'$action',
            itemId:$itemId,
            updating:false,
            locations:$locations,
            msgText:'',
            msgVariant:'',
            minDate:'$minDate',
            maxDate:'$maxDate',
            approving:[],
            alertCats:{
              rsvpaccept:{
                title:'RSVP (Accepted)',
                icon:'mailbox',
                iconVariant:'success'
              },
              rsvpdecline:{
                title:'RSVP (Declined)',
                icon:'mailbox',
                iconVariant:'danger'
              },
              rsvpreassign:{
                title:'RSVP (Reassigned)',
                icon:'mailbox',
                iconVariant:'info'
              },
              content:{
                title:'Content Creation Request',
                icon:'film',
                iconVariant:'dark'
              },
              photo:{
                title:'Photography Request',
                icon:'camera',
                iconVariant:'dark'
              },
              interview:{
                title:'Interview Request',
                icon:'mic',
                iconVariant:'dark'
              },
              immersion:{
                title:'Immersion Session Request',
                icon:'calendar-week',
                iconVariant:'dark'
              },
              request:{
                title:' Request/Change',
                icon:'pencil-square',
                iconVariant:'dark'
              },
            },
            
          },
          methods:{
            markAllRead(){
              var alertIds=[];
              var alerts=this.alerts;
              Object.keys(alerts).forEach(function(key){
                var alertCat=alerts[key];
                for(var a=0;a<alertCat.length;a++){                  
                  if(alertCat[a].hidden==0){
                    alertIds.push(alertCat[a].alertId);
                    alertCat[a].hidden=1;
                  }
                }
              });
              if(alertIds.length==0){
                this.\$bvModal.msgBoxOk(
                'There are no new alerts!'
                ,                  
                {
                  title:'Alert Deck',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                });
                return;
              }
              axios.post('$router',{
                route:'alerts',
                action:'HideAll',
                alertIds:alertIds,
                shipId:this.ship.shipId
              });
              
            },
            rsvpApproveDeny(aId, approve){
              this.approving.push(aId);

              var alert=this.alerts.rsvpaccept[aId];

              axios.post('$router',{
                route:'lists',
                action:'ApproveGuest',
                listId:alert.alertData.listId,
                userId:alert.alertData.userId,
                approve:approve,
                reservationNo:'',
                stateroom:'',
                shipId:this.ship.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.alerts.rsvpaccept.splice(aId,1);
                  this.approving=[];
                  this.\$bvModal.msgBoxOk(
                    'Guest was successfully '+
                    (approve==1?'approved':'declined')+
                    (data.mailResult.length>0?' '+data.mailResult:'.')      
                  ,                  
                  {
                    title:'Alert Deck',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              })
            },
            importReassign(id, approve){
              var alert=this.alerts.rsvpreassign[id];
              alert.alertData.processing=true;
              if(approve){
                alert.alertData.approving=true;;
              }else{
                alert.alertData.rejecting=true;
              }
              axios.post('$router',{
                action:'ProcReassign',
                route:'guests',
                reassign:alert.alertData,
                listId:alert.alertData.listId,
                approve:approve?1:0,
                sailingId:alert.alertData.lu.listSailingId,
                inviteType:alert.alertData.lu.inviteType,
                shipId:this.ship.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.alerts.rsvpreassign.splice(id,1);
                }else{
                  alert.alertData.rejectOnly=true;
                }
                alert.alertData.processing=false;
                alert.approving=false;
                alert.rejecting=false;
                this.\$bvModal.msgBoxOk(
                data.msg
                ,                  
                {
                  title:'Alert Deck',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                });
              })
            },
            datesDisabled(ymd, date){
              var cDate=new Date(ymd+"T00:00");
              var dateValid=false;
              for(var a=0;a<this.sailings.length;a++){
                var sDate=new Date(this.sailings[a].sailingDateStart+"T00:00");
                var eDate=new Date(this.sailings[a].sailingDateEnd+"T00:00");
                if(cDate>=sDate && cDate<=eDate){
                  dateValid=true;
                  break;
                }
              }
              return !dateValid;
            },
            bookImmersion(id,approve){

              var alert=this.alerts['immersion'][id];
              var immData=alert.alertData.immersionData;
              var immId=alert.alertData.immId;
              var approvedImm=[];
              // for(var a=0;a<immData.length;a++){
              Object.keys(immData).forEach(function(a){
                
                if(alert.alertData.approvedImmersions.includes(immData[a].id)){                  
                  approvedImm.push(immData[a].id);
                }
              });
              // console.log(alert,immData,immId,approvedImm);

              axios.post('$router',{
                action:'BookImmersion',
                route:'alerts',
                alertId:alert.alertId,
                approve:approve?1:0,
                immId:immId,
                reqData:approvedImm
              }).then(response=>{
                var data=response.data;
                this.alerts['immersion'].splice(id,1);
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                  'Immersion session booked!!'
                  ,                  
                  {
                    title:'Alert Deck',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              })
            },
            bookAgenda(id,cat){

              var alert=this.alerts[cat][id];
              if(alert.alertData.bookingTitle.length==0){
                this.\$bvModal.msgBoxOk(
                  'Agenda title is required for booking!'
                  ,                  
                  {
                    title:'Alert Deck',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                return;
              }
              var tS=new Date(alert.alertData.bookDate+' '+alert.alertData.bookTime);
              var tE=new Date(alert.alertData.bookDate+' '+alert.alertData.bookEnd);
              
              if(tE<=tS){
                this.\$bvModal.msgBoxOk(
                  'Invalid time frame! End time must exceed start time.'
                  ,                  
                  {
                    title:'Alert Deck',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                return;       
              }
 
              axios.post('$router',{
                action:'BookAgenda',
                route:'alerts',
                alertId:alert.alertId,
                userId:alert.alertData.userId,
                bookingTitle:alert.alertData.bookingTitle,
                bookingLocation:alert.alertData.bookingLocation,
                bookingDate:alert.alertData.bookDate,
                startTime:alert.alertData.bookTime,
                endTime:alert.alertData.bookEnd,
                details:alert.alertData.agendaDetails,
                shipId:this.ship.shipId,
                cat:cat
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                  'Agenda item successfully booked! It will now appear in their agenda.'
                  ,                  
                  {
                    title:'Alert Deck',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                  this.alerts[cat].splice(id,1);
                }
              })
            },
            deleteAlert(id, aId, cat){
              axios.post('$router',{
                action:'deleteAlert',
                route:'alerts',
                alertId:id,
                shipId:this.ship.shipId                
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.alerts[cat].splice(aId,1);
                }
              })
            },
            hideAlert(id, aId, cat){
              axios.post('$router',{
                action:'HideAlert',
                route:'alerts',
                alertId:id,
                shipId:this.ship.shipId   
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.alerts[cat][aId].hidden=1;
                }
              })
            },
            showAlert(id, aId, cat){
              axios.post('$router',{
                action:'ShowAlert',
                route:'alerts',
                alertId:id,
                shipId:this.ship.shipId   
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.alerts[cat][aId].hidden=0;
                }
              })
            },
            processRsvp(id){
              var alert=this.alerts.rsvpaccept[id];            


              axios.post('$router',{
                action:'ProcessRSVP',
                route:'alerts',
                alert:alert
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.alerts.rsvpaccept.splice(id,1);
                  this.\$bvModal.msgBoxOk(
                  'RSVP successfully processed!'
                  ,                  
                  {
                    title:'Alert Deck',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              })
            },
            getSailingDates(sailingId){
              if(sailingId.length==0){
                return "Not approved for any sailings yet";
              }
              var sailingText="";
              for(var a=0;a<this.sailings.length;a++){
                if(sailingId.includes(this.sailings[a].sailingId)){
                  sailingText+=this.sailings[a].sailingDateStartF+" to "+
                    this.sailings[a].sailingDateEndF+", ";
                }
              }
              sailingText=sailingText.substring(0,sailingText.length-2);
              return sailingText;
            },
            getSailingDate(sailingId){              
              var sailingText="";
              for(var a=0;a<this.sailings.length;a++){
                if(sailingId==this.sailings[a].sailingId){
                  sailingText+=this.sailings[a].sailingDateStartF+" to "+
                    this.sailings[a].sailingDateEndF+", ";
                }
              }
              sailingText=sailingText.substring(0,sailingText.length-2);
              return sailingText;
            },
            openImmersions(){
              window.open('$root/cms/ship/edit/'+this.ship.shipId+'/3','_blank');
            }
          },
          mounted(){

          },
          watch:{
            
          },
          computed:{
            alertCatsFiltered(){
              var cats={};
              var alerts=this.alerts;
              var showType=this.showType;
              var alertCats=this.alertCats;
              var listFilter=this.listFilter;
              Object.keys(this.alertCats).forEach(function(item){
                var items=[];
                var hasItems=false;
                for(var b=0;b<alerts[item].length;b++){                  
                  var alert=alerts[item][b];  
                  var addCat=false;  
                  if(alerts[item][b].alertData.listId==listFilter || listFilter==0){
                    if(showType==1||showType==-1){
                      if(alert.hidden==1){
                        hasItems=true;
                        break;
                      }
                    }
                    if(showType==0||showType==-1){
                      if(alert.hidden==0){
                        hasItems=true;
                        break;
                      }
                    }
                  }              
                }
                if(hasItems){
                  cats[item]=Object.assign({},alertCats[item]);
                }
              });
              return cats;
            }
          }
        });
      </script>
HTML;

    return $html;
  }


  function GetUser($lists,$listId,$userId){
    foreach($lists as $list){
      if($list->listId==$listId){        
        foreach($list->listUsers as $lu){
          if($lu->userId==$userId){

            $lu->listName=$list->listName;
            $lu->listSailingId=$list->sailingId;

            return $lu;            
          }
        }        
      }
    }  
    return array();  
  }

  function GetSailingDate($sailingId, $sailings){
    $sailDate=0;
    foreach($sailings as $sailing){
      if(in_array($sailing->sailingId, $sailingId)){
        $thisDate=strtotime($sailing->sailingDateStart);
        if($sailDate==0){
          $sailDate=$thisDate;
        }else{
          if($thisDate<$sailDate){
            $sailDate=$thisDate;
          }
        }      
      }
    }
    $sailDate=date('Y-m-d', $sailDate);
    return $sailDate;
  }