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

    
    
    $itemId=0;
    $action='';
    $url=$_GET['page'];
    $url=str_replace("cms/agenda","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);
    $shipId=$adminData->ship->shipId;

    $acl=json_encode($Core->acl);

    if(isset($url[0])){
      $action=strtolower(trim($url[0]));
    }
    if(isset($url[1])){
      $itemId=intval($url[1]);
    }

    $sailings=$adminData->allSailings;

    // Get locations...
    $locations=array();
    $sql=<<<SQL
      SELECT * FROM locations WHERE shipId=$shipId
SQL;
    $locRes=$Core->query($sql);    
    while($loc=$locRes->fetch_object()){
      $locId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName);
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });

    $sql="SELECT * FROM agenda_items WHERE ";
    $subTitle="";
    $guest=array();   
    $listUsers=array(); 
    switch($action){
      case 'ship':
        $sql.="shipId={$adminData->ship->shipId}";
        $subTitle="Ship wide Agenda for";
        $itemId=$adminData->ship->shipId;
        break;
      case 'event':
        $sql.="sailingId=$itemId";
        foreach($adminData->allSailings as $sailing){
          if($sailing->sailingId==$itemId){
            break;
          }
        }
        foreach($sailings as $key=>$item){
          if($item->sailingId!=$itemId){
            unset($sailings[$key]);            
          }          
        }
        $sailings=array_values($sailings);
        $subTitle="Sailing wide Agenda for <b>".$sailing->sailingDateStartF." to ".$sailing->sailingDateEndF."</b>";        
        break;
      case 'list':
        $sql.="listId=$itemId";
        foreach($adminData->lists as $list){
          if($list->listId==$itemId){
            break;
          }
        }
        $subTitle.="List wide Agenda for <b>".$list->listName."</b>";
        break;
      case 'guest':
        $guest=$Core->query("SELECT * FROM users WHERE userId=$itemId")->fetch_object();
        $guest->firstName=legacy_utf8($guest->firstName);
        $guest->middleName=legacy_utf8($guest->middleName);
        $guest->lastName=legacy_utf8($guest->lastName);
        $listId=$Core->query("SELECT * FROM listusers WHERE userId=$itemId AND shipId={$adminData->ship->shipId}")->fetch_object()->listId;
        $subTitle="Guest Agenda for <b><a style='text-decoration: underline;' href='".$root."/cms/guest-details/".$listId."/".$itemId."' target='_self'>".$guest->firstName." ".$guest->lastName."</a></b>";
        $sql.="userId=$itemId";
        break;

    }

    //Gotta use this trick because the array index is actually the sailing ID...
    $minDate="";  
    foreach($sailings as $s){
      $minDate=$s->sailingDateStart;
      break;
    }
    $minDate=current($sailings)->sailingDateStart;
    $maxDate=end($sailings)->sailingDateEnd;

    $subTitle.=" (excluding dining items)<br><b>".$adminData->ship->shipName."</b>";
    $sql.=" AND shipContext={$adminData->ship->shipId} ORDER BY timeStart ASC";

    $aRes=$Core->query($sql);
    $agenda=array();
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
      $a->agendaType=intval($a->agendaType);
      $a->dateStartF=date('n/j',strtotime($a->timeStart));
      $a->timeStartF=date('g:ia',strtotime($a->timeStart));
      $a->timeEndF=date('g:ia',strtotime($a->timeEnd));
      $a->editStartDate=date('Y-m-d',strtotime($a->timeStart));
      $a->editStartTime=date('G:i',strtotime($a->timeStart));
      $a->editEndDate=date('Y-m-d',strtotime($a->timeEnd));
      $a->editEndTime=date('G:i',strtotime($a->timeEnd));      
      $agenda[]=$a;
    }

    $ship=json_encode($adminData->ship);
    $sailings=json_encode($sailings);
    $allShips=json_encode($adminData->allShips);
    $agenda=json_encode($agenda);
    $locations=json_encode($locations);
    $listUsers=json_encode($listUsers);

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3 class='mb-0'>Agenda Manager</h3>
        <div class='agenda-subtitle mt-1 mb-3'>$subTitle</div>
        <template v-if='itemId==0'>
          <b-alert variant='warning' show>
            <b>Missing Parameter</b>: An item ID is not specified as part of the URL.  This is required to manage context-specific agenda items.  
            Chances are, you received a partial link, or you edited the URL.  Please use the "Agenda" links found in the CMS to manage agenda items.
            If you feel you are seeing this message in error, please contact our development team for support.
          </b-alert>
        </template>
        <template v-else>
          <b-row class='w-100'>
            <b-col cols='3'>
              <div 
                class='border rounded p-2 w-100 droplist-container'
              >
                <div
                  v-for='(a,aId) in agenda'
                  :key="'agenda-list-item-id-'+aId"
                  :class="'p-2 droplist-item'+(selectedAgenda==a.agendaId?' droplist-item-selected':'')"
                  @click='selectedAgenda=a.agendaId'
                >
                  <template v-if='a.agendaId==-1'>
                    <b>New Item</b><br>
                    <small class='ml-2'><i>Unsaved</i></small>
                  </template>
                  <template v-else>
                    <b>{{a.agendaTitle}}</b> <br>
                    <b-icon class='mx-2' icon='arrow-return-right'></b-icon>
                    {{a.dateStartF}}: <i>{{a.timeStartF}}-{{a.timeEndF}}</i>
                    <div v-if='a.locationId>0'>
                      <b-icon icon='compass' class='mx-2'></b-icon> <small>{{locationById(a.locationId)}}</small>
                    </div>
                    <div v-if='a.agendaType>0'>
                      <b-icon icon='clipboard-data' class='mx-2'></b-icon> <small>
                        <i v-if='a.agendaType==1'>Custom Item</i>
                        <i v-if='a.agendaType==3'>Media</i>
                        <i v-if='a.agendaType==2'>Dining</i>
                        <i v-if='a.agendaType==4'>Photography</i>
                        <i v-if='a.agendaType==5'>Interview</i>
                      </small>
                    </div>
                  </template>
                </div>
              </div>
              <b-button class='mt-2' variant='primary' :disabled='currentAgenda.agendaId==undefined?false:true' @click='newAgendaItem'>Create New</b-button>
            </b-col>
            <b-col cols='9'>
              <div class='border rounded p-2' v-if='selectedAgenda'>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Agenda Title</b-col>
                  <b-col cols='4'>
                    <b-form-input v-model='currentAgenda.agendaTitle'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2' v-if="action=='guest'">
                  <b-col cols='2' class='left-col'>Agenda Type</b-col>
                  <b-col cols='4'>
                    <b-form-select v-if="currentAgenda.agendaId==-1" v-model='currentAgenda.agendaType'>
                      <b-form-select-option disabled value='0'>Select type...</b-form-select-option>
                      <b-form-select-option value='1'>Custom</b-form-select-option>
                      <b-form-select-option value='3' v-if="action=='guest' && (acl.userLevel=='ADM' || acl.userLevel=='EXE')">Media</b-form-select-option>
                      <b-form-select-option value='2' v-if='(acl.userLevel=="ADM" || (acl.userLevel=="EXE" && acl.permissions.dining))'>Dining</b-form-select-option>
                      <b-form-select-option value='4' v-if='(acl.userLevel=="ADM" || acl.userLevel=="EXE")'>Photography</b-form-select-option>
                      <b-form-select-option value='5' v-if='(acl.userLevel=="ADM" || (acl.userLevel=="EXE" && acl.permissions.interviews))'>Interview</b-form-select-option>                      
                    </b-form-select>
                    <div v-else class='pt-2'>
                      <span v-if='currentAgenda.agendaType==1'>Custom</span>
                      <span v-if='currentAgenda.agendaType==2'>Dining</span>
                      <span v-if='currentAgenda.agendaType==3'>Media</span>
                      <span v-if='currentAgenda.agendaType==4'>Photography</span>
                      <span v-if='currentAgenda.agendaType==5'>Interview</span>
                      <span v-if='currentAgenda.agendaType==6'>Immersion</span>
                    </div>

                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Location</b-col>
                  <b-col cols='4'>
                    <b-form-select :disabled='editLoc!=0' v-model='currentAgenda.locationId'>
                      <b-form-select-option :value='0'>No location assigned</b-form-select-option>
                      <b-form-select-option
                        v-for='(loc,locId) in locations'
                        :key="'location-item-id-'+locId"
                        :value='loc.locationId'
                      >
                        {{loc.locationName}}
                      </b-form-select-option>
                    </b-form-select>
                  </b-col>
                  <b-col cols='6'>
                    <div class='pt-1' v-if='editLoc==0'>
                      <b-button variant='primary' class='micro-button' @click='editLoc=1'>Create New Location</b-button>
                      <b-button variant='primary' class='micro-button' v-if='currentAgenda.locationId>0' @click='editLoc=2; newLocation=locationById(currentAgenda.locationId)'>Edit Location</b-button>
                      <b-button variant='danger' class='micro-button' v-if='currentAgenda.locationId>0' @click='deleteLocation'>Delete Location</b-button>
                    </div>
                    <template v-else>
                      <b-row class='p-0 m-0 w-100'>
                        <b-col cols='8'>
                          <b-form-input v-if='currentAgenda.locationId>0 && editLoc==2' v-model='newLocation'></b-form-input>
                          <b-form-input v-model='newLocation' v-else></b-form-input>
                        </b-col>
                        <b-col cols='4' class='pt-1'>
                          <b-button class='micro-button' variant='primary' @click='editLocation(currentAgenda.locationId, editLoc)'>{{editLoc==1?'Create':'Update'}}</b-button>
                          <b-button class='micro-button' variant='secondary' @click='editLoc=0'>Cancel</b-button>
                        </b-col>
                      </b-row>
                    </template>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Start Date</b-col>
                  <b-col cols='4'>
                    <b-form-datepicker :min='minDate' :max='maxDate' :date-disabled-fn='datesDisabled' v-model='currentAgenda.editStartDate'></b-form-datepicker>
                  </b-col>
                  <b-col cols='4'>
                    <b-form-timepicker minutes-step='5' v-model='currentAgenda.editStartTime'></b-form-timepicker>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>End Date</b-col>
                  <b-col cols='4'>
                    <b-form-datepicker :min='minDate' :max='maxDate' :date-disabled-fn='datesDisabled' v-model='currentAgenda.editEndDate'></b-form-datepicker>
                  </b-col>
                  <b-col cols='4'>
                    <b-form-timepicker minutes-step='5' v-model='currentAgenda.editEndTime'></b-form-timepicker>
                  </b-col>                
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Agenda Details</b-col>
                  <b-col cols='10'>
                    <b-alert variant='info' show class='my-2'>
                      These details are optional. If included, they will be displayed to the guest as part of the agenda item.
                    </b-alert>
                    <b-form-textarea v-model='currentAgenda.agendaDetails' rows='5' max-rows='10'></b-form-textarea>
                  </b-col>
                </b-row>
                <b-row class='w-100 pt-3 my-2' v-if="action=='dining'">
                  <b-col cols='2' class='left-col'>Invitees</b-col>
                  <b-col cols='10'>
                    <b-button variant='primary' @click='selectAll' class='micro-button'>Select All</b-button>
                    <b-button variant='primary' @click='selectNone' class='micro-button'>Select None</b-button>
                    <b-button variant='primary' @click='selectInvert' class='micro-button'>Invert Selection</b-button>
                    <div class='border rounded p-1 mt-3' style='max-height: 400px !important; overflow-y:scroll !important;'>
                      <div
                        v-for='(lu,luId) in listUsers'
                        :key="'dining-only-lu-id-'+luId"
                        class='w-100 p-1'                        
                      >
                        <b-form-checkbox v-model='lu.diningInvite' :value='true' :unchecked-value='false'>{{lu.user.firstName}} {{lu.user.lastName}}</b-form-checkbox>
                      </div>
                    </div>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2'></b-col>
                  <b-col cols='10'>
                    <b-alert :variant='msgVariant' v-html='msgText' show v-if='msgText.length>0' class='my-2'></b-alert>
                    <b-button variant='primary' size='sm' @click='updateAgenda'>                      
                      {{(currentAgenda.agendaId==-1?'Create':'Update')}} Agenda Item
                    </b-button>
                    <b-button variant='secondary' @click='cancelEdit' size='sm'>Cancel</b-button>
                    <b-button variant='danger'v-if='currentAgenda.agendaId>0' size='sm' class='ml-5' @click='confirmDelete=true'>Delete Item</b-button>
                  </b-col>
                </b-row>

              </div>
            </b-col>
          </b-row>
        </template>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            acl:$acl,
            newLocation:'',
            editLoc:0,
            agenda:$agenda,
            locations:$locations,
            ship: $ship,
            sailings:$sailings,
            allShips:$allShips,
            action:'$action',
            itemId:$itemId,
            updating:false,
            msgText:'',
            msgVariant:'',
            selectedAgenda:0,
            listUsers:$listUsers,
            confirmDelete:false,
            minDate:'$minDate',
            maxDate:'$maxDate'
          },
          methods:{
            datesDisabled(ymd, date){
              var cDate=new Date(ymd+"T00:00");
              var dateValid=false;
              var sailings=this.sailings;
              Object.keys(sailings).forEach(function(key){
                var sDate=new Date(sailings[key].sailingDateStart+" 00:00");
                var eDate=new Date(sailings[key].sailingDateEnd+" 00:00");
                if(cDate>=sDate && cDate<=eDate){
                  dateValid=true;
                  return;
                }
              });
              return !dateValid;
            },
            selectAll(){
              for(var a=0;a<this.listUsers.length;a++){
                this.listUsers[a].diningInvite=true;
              }
            },
            selectNone(){
              for(var a=0;a<this.listUsers.length;a++){
                this.listUsers[a].diningInvite=false;
              }
            },
            selectInvert(){
              for(var a=0;a<this.listUsers.length;a++){              
                this.listUsers[a].diningInvite=!this.listUsers[a].diningInvite;
              }
            },
            deleteItem(){
              axios.post('$router',{
                route:'agenda',
                action:'DeleteAgenda',
                agendaId:this.selectedAgenda
              }).then(response=>{
                var data=response.data;
                if(data.result==1){                  
                  for(var a=0;a<this.agenda.length;a++){
                    if(this.agenda[a].agendaId==this.selectedAgenda){
                      this.agenda.splice(a,1);
                      break;
                    }
                  }
                  this.cancelEdit();
                  this.\$bvModal.msgBoxOk(
                  'Agenda item deleted!'
                  ,                  
                  {
                    title:'Agenda Editor',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              })
            },
            updateAgenda(){
              this.msgText="";
              var errs=[];
              var agenda=this.currentAgenda;
              if(agenda.agendaTitle.length==0){
                errs.push('Agenda title cannot be blank');
              }
              if(agenda.agendaType<1){
                errs.push('Agenda type required');
              }
              if(agenda.editStartDate.length==0 || agenda.editStartTime.length==0){
                errs.push('Start date and time is required')
              }
              if(agenda.editEndDate.length==0 || agenda.editEndTime.length==0){
                errs.push('End date and time is required')
              }

              var startDate=new Date(agenda.editStartDate+' '+agenda.editStartTime);
              var endDate=new Date(agenda.editEndDate+' '+agenda.editEndTime);
              
              if(startDate>endDate){
                errs.push('Start date/time must be earlier than end date/time');
              }

              if(errs.length>0){
                this.msgVariant='warning';
                this.msgText="Agenda could not be "+(agenda.agendaId==-1?'created':'updated')+
                  ' due to the following error'+(errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  this.msgText+="<li>"+errs[a]+"</li>";
                }
                this.msgText+="</ul>Please correct the error"+(errs.length==1?'':'s')+" above and try again";
                return;
              }
              this.updating=true;
              axios.post('$router',{
                action:'UpdateAgenda',
                route:'agenda',
                agenda:this.currentAgenda,
                agendaAction:this.action,
                itemId:this.itemId,
                shipId:0,
                shipContext:this.ship.shipId
                
              }).then(response=>{
                var data=response.data;
                this.cancelEdit();
                if(data.result==1){
                  //this.agenda=data.agendaData;
                  this.\$bvModal.msgBoxOk(
                  'Agenda item '+(data.newItem?'created':'updated')+'!'
                  ,                  
                  {
                    title:'Agenda Editor',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(val=>{
                    window.location.reload();
                  })
                }
                this.updating=false;
              })
            },
            cancelEdit(){
              if(this.currentAgenda.agendaId==-1){
                this.agenda.splice(this.agenda.length-1,1);
              }
              this.selectedAgenda=0;

            },
            newAgendaItem(){
              var agendaType=0;
              if(this.action=='dining'){
                agendaType=2;
              }else{
                agendaType=1;
              }
              this.agenda.push({
                agendaId:-1,
                locationId:0,
                agendaTitle:'',
                diningFlag:this.action=="dining"?1:0,
                agendaType:agendaType,
                editStartDate:this.earliestDate,
                editEndDate:this.earliestDate,
                editStartTime:this.earliestTime,
                editEndTime:this.nextHour,
                agendaDetails:''
              });

              this.selectedAgenda=-1;
            },
            locationById(id){
              for(var a=0;a<this.locations.length;a++){
                if(this.locations[a].locationId==id){
                  return this.locations[a].locationName;
                }
              }
            },
            deleteLocation(){
              this.\$bvModal.msgBoxConfirm(
              'Are you sure you want to delete this location? '+
              'WARNING: If this location is in use, it will result in errors!',
                {
                  title:'Confirm Location Delete',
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
                    action:'DeleteLocation',
                    route:'agenda',
                    locId:this.currentAgenda.locationId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      var oldId=this.currentAgenda.locationId;
                      this.currentAgenda.locationId=0;
                      for(var a=0;a<this.locations.length;a++){
                        if(this.locations[a].locationId==oldId){
                          this.locations.splice(a,1);
                          break;
                        }
                      }                      
                    }
                  });                  
                }
              });
            },
            editLocation(locId, editLoc){
              // var newLoc=locId==0?this.newLocation:this.locations[locId];
              var newLoc=this.newLocation;
              if(newLoc.length==0){
                this.\$bvModal.msgBoxOk(
                  'Location cannot be blank!'
                ,                  
                {
                  title:'Location Editor',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                });
                return;
              }
              axios.post('$router',{
                action:'EditLocation',
                route:'agenda',
                locId:locId,
                editLoc:editLoc,
                newLoc:newLoc,
                shipId:this.ship.shipId
                
              }).then(response=>{
                var data=response.data;
                var msg=data.msg;
                if(data.result==1){
                  //Update location array
                  var locationId=parseInt(data.locId);
                  if(editLoc==1){
                    //Create
                    this.locations.push({
                      locationId:parseInt(data.locId),
                      locationName:newLoc
                    });
                    this.locations.sort((a,b)=>{
                      var a=a.locationName.toLowerCase();
                      var b=b.locationName.toLowerCase();
                      if(a>b){
                        return 1;
                      }
                      if(b>a){
                        return -1;
                      }
                      return 0;
                    });
                  }
                  for(var a=0;a<this.locations.length;a++){
                    if(this.locations[a].locationId==locationId){
                      this.locations[a].locationName=newLoc;
                      this.currentAgenda.locationId=locationId;
                      break;
                    }
                  }
                  this.editLoc=0;
                  this.newLocation="";
                }
                this.\$bvModal.msgBoxOk(
                data.msg,
                {
                  title:'Location Editor',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                });
              })
            }
          },
          mounted(){

          },
          watch:{
            selectedAgenda(){
              this.editLoc=0;
            },
            confirmDelete(){
              if(this.confirmDelete){
                this.confirmDelete=false;
                this.\$bvModal.msgBoxConfirm(
                'Are you sure you want to delete this agenda item?',
                  {
                    title:'Confirm Agenda Item Delete',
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
                    this.deleteItem();
                  }
                });
              }
            }
          },
          computed:{
            earliestDate(){
              if(this.sailings.length==0){
                return "";
              }

              if(this.agenda.length>0){
                return this.agenda[this.agenda.length-1].editEndDate;
              }
              return this.sailings[0].sailingDateStart;              
            },
            earliestTime(){
              if(this.agenda.length==0){
                return "08:00:00";
              }

              var endTime=this.agenda[this.agenda.length-1].editEndTime;            
              return endTime;
            },
            nextHour(){
              if(this.agenda.length==0){
                return "09:00:00";
              }
              var endTime=this.agenda[this.agenda.length-1].editEndTime;   
              var timeParts=endTime.split(':');
              var newHour=timeParts[0];
              newHour++;
              if(newHour==24){
                newHour=0;
              }
              return newHour+':'+timeParts[1]+':00';
            },
            locationName(){
              for(var a=0;a<this.locations.length;a++){
                if(this.locations[a].locationId==parseInt(this.currentAgenda.locationId)){
                  return this.locations[a].locationName;
                }
              }
            },
            currentAgenda(){
              for(var a=0;a<this.agenda.length;a++){
                if(this.agenda[a].agendaId==this.selectedAgenda){
                  return this.agenda[a];
                }
              }
              return {};
            }
          }
        });
      </script>
HTML;

    return $html;
  }
