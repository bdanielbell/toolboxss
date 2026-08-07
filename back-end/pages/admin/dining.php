<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    
    $sailId=0;
    $url=$_GET['page'];
    $url=str_replace("cms/dining","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);

    if(isset($url[0])){
      $sailId=$url[0];
    }

    // $listUsers=(Object) null;
    $listUsers=array();
    foreach($adminData->lists as $list){
      if($list->allowToolbox!=1){
        continue;
      }
      if(in_array($sailId, $list->sailingId)){  
        foreach($list->listUsers as $luKey=>$lu){
          $lu->listName=$list->listName;
          $listUsers[]=$lu;
        }    
      }
    }

    usort($listUsers, function($a,$b){
      return $a->user->lastName <=> $b->user->lastName;
    });

    foreach($listUsers as $key=>$item){      
      $listUsers[$key]->diningList=array();
      $listUsers[$key]->currentDine=false;
    }

    $sailing=(Object) array();
    foreach($adminData->allSailings as $sail){
      if($sail->sailingId==$sailId){
        $sailing=$sail;
        break;  
      }
    }

    $agenda=array(
      'agendaId'=>0,
      'locationId'=>0,
      'agendaTitle'=>'',
      'diningFlag'=>$sailId,
      'agendaType'=>2,
      'editStartDate'=>'',
      'editEndDate'=>'',
      'editStartTime'=>'08:00:00',
      'editEndTime'=>'08:00:00',
      'agendaDetails'=>'',
      'diningDefault'=>0,
      'shipContext'=>$adminData->ship->shipId
    );
    $agendas=array();
    $sql=<<<SQL
      SELECT * FROM agenda_items WHERE diningFlag=$sailId AND shipContext={$adminData->ship->shipId} ORDER BY agendaTitle ASC, timeStart ASC
SQL;
    if($Core->userId==1){
      echo $sql;die();
    }

    $aRes=$Core->query($sql);
    $groups=array();
    while($a=$aRes->fetch_object()){
      $group=intval($a->diningGroup);    
      
      if(!in_array($group, $groups) || $a->diningDefault==1){
        $groups[]=$group;
        $startDate=date('Y-m-d', strtotime($a->timeStart));
        $startTime=date('G:i:00', strtotime($a->timeStart));
        $endDate=date('Y-m-d', strtotime($a->timeEnd));
        $endTime=date('G:i:00', strtotime($a->timeEnd));
        $a->dateStartF=date('n/j',strtotime($a->timeStart));
        $a->timeStartF=date('g:ia',strtotime($a->timeStart));
        $a->timeEndF=date('g:ia',strtotime($a->timeEnd));
        $agendas[]=array(
          'agendaId'=>$a->agendaId,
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
          'shipContext'=>intval($a->shipContext),
          'diningDefault'=>intval($a->diningDefault)
        );
      }
      foreach($listUsers as $key=>$lu){
        if($lu->userId==$a->userId){
          if(!in_array($group,$lu->diningList)){
            $listUsers[$key]->diningList[]=$group;
          }          
          break;
        }      
      }
    }


    // Get locations...
    $locations=array();
    $sql=<<<SQL
      SELECT * FROM locations WHERE shipId={$adminData->ship->shipId}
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
    
    $locations=json_encode($locations);
    $list=json_encode($list);
    $listUsers=json_encode($listUsers);
    $ship=json_encode($adminData->ship);
    $sailing=json_encode($sailing);
    $agenda=json_encode($agendas);
    $html=<<<HTML
     <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3 class='mb-0'>Dining Agenda</h3>
        <div class='agenda-subtitle mt-1 mb-3'>For: {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</div>
        <b-button class='micro-button' :disabled='agenda.length==0' variant='primary' @click='exportDining'>Export Dining List</b-button>
        <template v-if='sailId==0'>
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
                :disabled='selectedAgenda>-1'
                v-if='agenda.length>0'
              >
                <div
                  v-for='(a,aId) in agenda'
                  :key="'agenda-list-item-id-'+aId"
                  :class="'p-2 droplist-item'+(selectedAgenda==aId?' droplist-item-selected':'')"     
                  @click='selectedAgenda=aId'            
                >
                  <template v-if='a.isNew'>
                    <b>New Item</b><br>
                    <small class='ml-2'><i>Unsaved</i></small>
                  </template>
                  <template v-else>
                    <b>{{a.agendaTitle}}</b> <br>
                    <b-icon class='mx-2' icon='arrow-return-right'></b-icon>
                    on {{a.dateStartF}} <i> from {{a.timeStartF}} to {{a.timeEndF}}</i>
                    <div v-if='a.locationId>0'>
                      <b-icon icon='compass' class='mx-2'></b-icon> <small>{{locationById(a.locationId)}}</small>
                    </div>
                    <div v-if='a.agendaType>0'>
                      <b-icon icon='clipboard-data' class='mx-2'></b-icon> <small>
                        <i v-if='a.agendaType==1'>Custom Item</i>
                        <i v-if='a.agendaType==2'>Dining</i> 
                        <b-badge variant='warning' v-if='a.diningDefault==1'>Default</b-badge>
                        <i v-if='a.agendaType==3'>Media</i>
                        <i v-if='a.agendaType==4'>Photography</i>
                        <i v-if='a.agendaType==5'>Interview</i>

                      </small>
                    </div>
                  </template>
                </div>
              </div>
              <div v-else>
                No agenda items yet!
              </div>
              <b-button class='mt-2' variant='primary' :disabled='selectedAgenda>-1' @click='newAgendaItem'>Create New</b-button>
            </b-col>
            <b-col cols='9'>
              <div class='border rounded p-2' v-if='selectedAgenda>-1'>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Agenda Title</b-col>
                  <b-col cols='4'>
                    <b-form-input v-model='currentAgenda.agendaTitle'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Agenda Type</b-col>
                  <b-col cols='4'>
                    <div class='pt-2'>
                      <i>Dining</i>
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
                  <!-- <b-col cols='6'>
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
                  </b-col> -->
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Start Date</b-col>
                  <b-col cols='4'>
                    <b-form-datepicker :min='sailing.sailingDateStart' :max='sailing.sailingDateEnd' v-model='currentAgenda.editStartDate'></b-form-datepicker>
                  </b-col>
                  <b-col cols='4'>
                    <b-form-timepicker minutes-step='5' v-model='currentAgenda.editStartTime'></b-form-timepicker>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>End Date</b-col>
                  <b-col cols='4'>
                    <b-form-datepicker :min='sailing.sailingDateStart' :max='sailing.sailingDateEnd' v-model='currentAgenda.editEndDate'></b-form-datepicker>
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
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Default</b-col>
                  <b-col cols='10'>
                    <b-form-checkbox :value='1' :unchecked-value='0' v-model='currentAgenda.diningDefault'></b-form-checkbox>
                  </b-col>
                </b-row>
                <b-row class='w-100 pt-3 my-2' v-if='currentAgenda.diningDefault!=1'>
                  <b-col cols='2' class='left-col'>Invitees</b-col>
                  <b-col cols='10'>
                    <div class='mb-2'>
                      <b-form-input  v-model='inviteeFilter' placeholder='Filter invitees'></b-form-input>
                    </div>
                    <b-button variant='primary' @click='selectAll' class='micro-button'>Select All</b-button>
                    <b-button variant='primary' @click='selectNone' class='micro-button'>Select None</b-button>
                    <b-button variant='primary' @click='selectInvert' class='micro-button'>Invert Selection</b-button>
                    <div class='border rounded p-1 mt-3' style='max-height: 400px !important; overflow-y:scroll !important;'>
                      <div
                        v-for='(lu,luId) in listUsers'
                        :key="'dining-only-lu-id-'+luId"
                        class='w-100 p-1'                        
                        v-if="lu.rsvp.rsvpStatus==5 && inviteFilter(lu)"
                      >
                        <b-form-checkbox 
                          v-model='lu.currentDine' 
                          :value='true' 
                          :unchecked-value='false'
                          
                        >
                          {{lu.user.lastName}}, {{lu.user.firstName}} <span v-if='lu.rsvp.prefName.length>0'>"{{lu.rsvp.prefName}}"</span> ({{lu.listName}})
                        </b-form-checkbox>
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
                    <b-button variant='danger'v-if='!currentAgenda.isNew' size='sm' class='ml-5' @click='confirmDelete=true'>Delete Item</b-button>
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
            inviteeFilter:'',
            newLocation:'',
            editLoc:0,
            agenda:$agenda,
            locations:$locations,
            ship: $ship,
            sailing:$sailing,
            sailId:$sailId,
            // list:$list,
            updating:false,
            msgText:'',
            msgVariant:'',
            selectedAgenda:-1,
            listUsers:$listUsers,
            confirmDelete:false,
          },
          methods:{
            inviteFilter(lu){

              var part=this.inviteeFilter;
              if(part.length<2){
                return true;
              }
              
              var found=false;
              if(lu.user.firstName.toLowerCase().includes(part.toLowerCase())){
                found=true;
              }
              if(lu.user.lastName.toLowerCase().includes(part.toLowerCase())){
                found=true;
              }
              if(lu.rsvp.prefName.toLowerCase().includes(part.toLowerCase())){
                found=true;
              }

              return found;

            },
            selectAll(){
              for(var a=0;a<this.listUsers.length;a++){
                if(this.listUsers[a].rsvp.rsvpStatus==5){
                  this.listUsers[a].currentDine=true;
                }
              }
            },
            selectNone(){
              for(var a=0;a<this.listUsers.length;a++){
                if(this.listUsers[a].rsvp.rsvpStatus==5){
                  this.listUsers[a].currentDine=false;
                }
              }
            },
            selectInvert(){
              for(var a=0;a<this.listUsers.length;a++){  
                if(this.listUsers[a].rsvp.rsvpStatus==5){            
                  this.listUsers[a].currentDine=!this.listUsers[a].currentDine;
                }
              }
            },
            deleteItem(){
              axios.post('$router',{
                route:'agenda',
                action:'DeleteAgenda',
                agendaId:this.agenda[this.selectedAgenda].agendaId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){    

                  for(var a=0;a<this.agenda.length;a++){
                    if(this.selectedAgenda==a){
                      this.selectedAgenda=-1;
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
              if(agenda.editStartDate.length==0 || agenda.editStartTime.length==0){
                errs.push('Start date and time is required')
              }
              if(agenda.editEndDate.length==0 || agenda.editEndTime.length==0){
                errs.push('End date and time is required')
              }

              var startDate=new Date(agenda.editStartDate+' '+agenda.editStartTime);
              var endDate=new Date(agenda.editEndDate+' '+agenda.editEndTime);
              
              if(startDate>=endDate){
                errs.push('Start date/time must be earlier than end date/time');
              }

              if(this.diningList.length==0 && agenda.diningDefault==0){
                errs.push('You need to select at least one invitee')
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
                action:'DiningInvite',
                route:'agenda',
                agenda:this.currentAgenda,
                sailId:this.sailId,
                diningList:this.diningList,
                shipId:this.ship.shipId
              }).then(response=>{
                var data=response.data;
                this.cancelEdit();
                if(data.result==1){

                  this.\$bvModal.msgBoxOk(
                  'Agenda item '+(data.newItem?'created':'updated')+'!'
                  ,                  
                  {
                    title:'Agenda Editor',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(value=>{
                    if(value){
                      location.reload();
                    }
                  });
                }
                this.updating=false;
              })
            },
            cancelEdit(){
              if(this.currentAgenda.isNew){
                this.agenda.splice(this.agenda.length-1,1);
              }
              this.selectedAgenda=-1;

            },
            newAgendaItem(){
              var diningGroup=0;
              for(var a=0;a<this.agenda.length;a++){
                if(this.agenda[a].diningGroup>diningGroup){
                  diningGroup=this.agenda[a].diningGroup;
                }
              }
              diningGroup++;
              this.agenda.push({
                agendaId:0,
                locationId:0,
                agendaTitle:'',
                diningFlag:0,
                agendaType:2,
                diningDefault:0,
                diningGroup:diningGroup,
                editStartDate:this.earliestDate,
                editEndDate:this.earliestDate,
                editStartTime:this.earliestTime,
                editEndTime:this.nextHour,
                agendaDetails:'',
                isNew:true
              });
              this.inviteeFilter="";
              this.selectedAgenda=this.agenda.length-1;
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
                newLoc:newLoc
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
            },
            exportDining(){
              var agenda=[];

              for(var a=0;a<this.agenda.length;a++){
                if(this.agenda[a].diningDefault==1){
                  continue;
                }
                var group=this.agenda[a].diningGroup
                var guests=[];
                var title=this.agenda[a].agendaTitle +
                  ' (on '+this.agenda[a].dateStartF+' from '+
                  this.agenda[a].timeStartF+' to '+
                  this.agenda[a].timeEndF+')';            

                for(var b=0;b<this.listUsers.length;b++){
                  var lu=this.listUsers[b];

                  if(lu.diningList.includes(group)){
                    guests.push({
                      firstName:lu.user.firstName,
                      lastName:lu.user.lastName,
                      emailAddress:lu.user.emailAddress,
                      prefName:lu.rsvp.prefName,
                      listName:lu.listName
                    });
                  }
                }
                agenda.push(
                  {
                    title:title,
                    users:guests,
                  }
                );
              }

              axios.post('$router',{
                action:'ExportDining',
                route:'agenda',
                diningData:agenda,
                shipId:this.ship.shipId,
                sailing:this.sailing.sailingDateStartS+' to '+this.sailing.sailingDateEndS
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open('$root/get-temp-file.php?fileId='+data.fileId, '_self');
                }
              });

            }
          },
          mounted(){

          },
          watch:{
            selectedAgenda(){
              if(this.selectedAgenda==-1){
                return;
              }
              this.editLoc=0;
              for(var a=0;a<this.listUsers.length;a++){
                this.listUsers[a].currentDine=false;
                if(this.listUsers[a].diningList.includes(this.agenda[this.selectedAgenda].diningGroup)){
                  this.listUsers[a].currentDine=true;
                }
              }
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
            diningList(){
              invitees=[];
              for(var a=0;a<this.listUsers.length;a++){
                if(this.listUsers[a].currentDine){
                  invitees.push(this.listUsers[a].userId);
                }
              }
              return invitees;
            },
            earliestDate(){
              if(this.agenda.length>0){
                return this.agenda[this.agenda.length-1].editEndDate;
              }
              return this.sailing.sailingDateStart;              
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
              if(this.selectedAgenda>-1){
                return this.agenda[this.selectedAgenda]
              }
              return {};
            }
          }
        });
      </script>
HTML;

    return $html;
  }