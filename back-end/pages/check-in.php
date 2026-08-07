<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
  $root=$Core->root;
  $router=$Core->router;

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

  $currentDate=date('Y-m-d',time());
  $currentDateF=date('D. M j, Y', time());
  
  // Simulate a sailing date... Remove/comment out for live
  // $currentDate=date('Y-m-d',strtotime('December 6, 2022'));
  // $currentDateF=date('D. M j', strtotime('December 6, 2022'));
  $Core->loadAdminData();
  $adminData=$Core->adminData;

    
  $currentShip=-1;


  foreach($adminData->allShips as $key=>$ship){
      if($adminData->shipContext>0){
        if($ship->shipId==$adminData->shipContext){
          $currentShip=$key; 
        }        
      }
      
      // $sql="SELECT * FROM sailings WHERE shipId={$ship->shipId} AND ('$currentDate' BETWEEN sailingDateStart AND sailingDateEnd)";
      $sql="SELECT * FROM sailings WHERE shipId={$ship->shipId} AND ('$currentDate' BETWEEN CURDATE() AND sailingDateEnd)";
      $sailRes=$Core->query($sql);
      $adminData->allShips[$key]->sailings=array();
      while($sail=$sailRes->fetch_object()){
        $sail->sailingDateStartF=date('M. j',strtotime($sail->sailingDateStart));
        $sail->sailingDateEndF=date('M. j',strtotime($sail->sailingDateEnd));

        $sql="SELECT * FROM listusers WHERE shipId={$ship->shipId}";
        $luRes=$Core->query($sql);
        $sail->guests=array();
        $sail->sailingId=intval($sail->sailingId);
        while($lu=$luRes->fetch_object()){
          if($rsvp=$Core->query("SELECT rsvpStatus FROM rsvp WHERE shipId={$ship->shipId} AND userId={$lu->userId} AND rsvpStatus=5")->fetch_object()){
            $user=$Core->query("SELECT firstName, lastName, emailAddress FROM users WHERE userId={$lu->userId}")->fetch_object();
            $user->firstName=trim(legacy_utf8($user->firstName));
            $user->lastName=trim(legacy_utf8($user->lastName));
            $lu->userData=$user;
            $lu->userId=intval($lu->userId);
            $lu->refId=intval($lu->refId);
            $lu->listId=intval($lu->listId);
            $lu->testList=$Core->query("SELECT testList FROM lists WHERE listId={$lu->listId}")->fetch_object()->testList==1?true:false;
            $lu->checkedIn=$lu->checkedIn=="1"?true:false;
            $lu->sailingId=json_decode($lu->sailingId);
            $lu->stateroom=legacy_utf8($lu->stateroom);
            $lu->departureAirport=legacy_utf8($lu->departureAirport);
            $lu->arrivalAirport=legacy_utf8($lu->arrivalAirport);
            $lu->addInfo=legacy_utf8($lu->addInfo);
            $lu->arrivalTime=legacy_utf8($lu->arrivalTime);
            $lu->flightNumber=legacy_utf8($lu->flightNumber);
            $lu->departureTime=legacy_utf8($lu->departureTime);
            // $lu->rsvpData=$rsvp;
            if(!$lu->testList){
              $sail->guests[]=$lu; 
            }
            // $test=json_encode($lu);
            // if($test==""){
            //   echo "FAILED!<br>";
            //   var_dump($lu);
            // }
            
          }
        }
        $adminData->allShips[$key]->sailings[]=$sail;
      }

      $adminData->allShips[$key]->walkInData=array();
      $sql="SELECT * FROM walkins WHERE shipId={$ship->shipId}";
      $walkInRes=$Core->query($sql);
      while($walkIn=$walkInRes->fetch_object()){
        $walkIn->refId=intval($walkIn->refId);
        $walkIn->shipId=intval($walkIn->shipId);
        $adminData->allShips[$key]->walkInData[]=$walkIn;
      }
  
  }


  $lists=json_encode($adminData->lists);
  $ships=json_encode($adminData->allShips);

  $html=<<<HTML
    <div v-cloak id='app' class='short-container w-100 p-4'>      
      <div v-if='shipSelect>0'>
        <template v-if='shipSelect>1 && currentShip==-1'>
          <h3>Select a Ship</h3>
          <b-row class='w-100'>

               <b-col 
                  cols='12' lg='4'
                  class='mx-auto px-auto w-100 text-center sailing-card'
                  v-for='(ship,shipId) in ships'
                  :key="'ship-id-'+shipId"      
                  v-if='ship.hidden==0'
                >
                  <b-card
                  @click='currentShip=shipId'
                    overlay
                    :img-src="ship.shipData.icon==0?'$root/images/coming-soon-icon.jpg':'$root/images/ships/'+ship.shipData.folder+'/icons/'+ ship.shipData.icon"
                    :img-alt="ship.shipName"
                    text-variant="white"
                    class='sailing-img my-2'
                    style='cursor: pointer;'
                  >
                    <div style='margin-top: 80%'></div>

                  </b-card>
                </b-col>
          </b-row>



          
        </template>
        <template v-else>
          <b-button small variant='primary' v-if='shipSelect>1' @click='currentShip=-1'>Select Another Ship</b-button>
          <b-row class='w-100'>
            <b-col cols='8'>
              <h2 class='mt-2'><i>{{ships[currentShip].shipName}}</i> - Boarding Check-In</h2>
            </b-col>
            <b-col cols='4' class='text-right'>
              <b-button variant='primary' @click='signOut()'>Sign Out</b-button>
            </b-col>
          </b-row>
          
          
          <hr>
          <div class='mb-3'>
            Filter by Date: 
            <b-form-checkbox
              class='my-2 ml-3'
              v-for='(sailing,sId) in ships[currentShip].sailings'
              :key="'sailing-ship-'+sId"
              name='sailFilter'
              v-model='sailFilter'
              :value='sailing.sailingId'
              
            >
              {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}
            </b-form-checkbox>
          </div>
          <b-alert class='my-2' variant='warning' show>
           {{checkCounter}} out of {{guestData.length +(ships[currentShip].walkInData.length || 0) }} guests have been checked in.
          </b-alert>

              <b-row class='w-100 my-2'>
                <b-col cols='3'>
                  <b-form-input placeholder='Filter by guest name or email' @keypress='guestCurrentPage=1' v-model='guestFilter'></b-form-input>                
                </b-col>

                <b-col cols='5'>
                  <b-button size='sm' variant='primary' @click="guestFilter=''; guestPerPage=100; guestCurrentPage=1">Reset</b-button>
                </b-col>


              </b-row>

                <h4 class='mt-4'>Manifest Data</h4>
               <b-table
                :items='guestData'
                :fields='guestFields'
                striped 
                outlined 
                bordered
                show-empty
                :filter="guestFilter"  
                no-border-collapse  
                hover
                head-variant='dark'
                class='my-2'
                ref='table'
                sticky-header='600px'
                empty-filtered-html='<i>There are no guests matching this filter. Try using a less-restrictive filter</i>'
                empty-html='<i>There are no guests!</i>'
                sort-by='lastName'
                sort-asc
              >

                <template #cell(lastName)='row'>
                  {{row.item.lastName}}
                </template>
                <template #cell(firstName)='row'>
                  {{row.item.firstName}}
                </template>
                
                <template #cell(email)='row'>
                  <a class='change-link' :href="'mailto:'+row.item.email">{{row.item.email}}</a>
                </template>

                <template #cell(checkIn)='row'>
                  <b-button 
                    size='sm' 
                    :variant="row.item.checkedIn?'secondary':'success'"
                    :disabled='row.item.checkedIn'
                    @click='checkIn(row)'
                  >
                    {{row.item.checkedIn?'Checked In!':'Check Guest In'}}
                  </b-button>
                  <b-button size='sm' variant='primary' @click='getAgenda(row)'>Agenda</b-button>
                  
                  <!-- <b-button size='sm' variant='primary' @click='printAgenda(row)'>Agenda</b-button> -->
                  <template v-if="row.item.guestIndex">
                    <b-modal v-model='row.item.showAgenda' lazy size='lg' ok-only :title="'Full agenda for '+row.item.guestName">   
                      <b-tabs class='admin-tabs'>
                        <!-- v-for='(d,dLab) in guestData[row.item.guestIndex].agenda' -->
                        <b-tab
                        v-for='(d,dLab) in row.item.agenda'
                          :key="'dg-agenda-'+row.item.index+'-'+dLab"
                          :title='dLab'
                          style='max-height: 400px; overflow-y: scroll;'
                        >
                          <div
                            v-for='(agenda,agendaId) in d'
                            :key="'agenda-'+row.item.index+'-'+agendaId"
                            class='mb-2'
                          >
                            <h5 class='mb-0 pb-0' v-html='agenda.agendaTitle'></h5>                                    
                            
                              <template v-if='agenda.conflict'>
                                <b-icon icon='exclamation-octagon-fill' variant='danger' class='mx-2'></b-icon><b-badge variant='warning'>Conflict Detected!</b-badge><br>
                              </template>                  
                              <b-icon icon='alarm' class='mx-2'></b-icon> <i>From <b>{{agenda.timeStartF}}</b> to <b>{{agenda.timeEndF}}</b></i><br>
                              <b-icon icon='compass' class='mx-2'></b-icon> <i>{{agenda.locationName}}</i><br>                  
                              <span v-if='agenda.agendaType==1'><b-icon icon='flag' class='mx-2'></b-icon> Custom Item</span>
                              <span v-if='agenda.agendaType==2'><b-icon icon='cup-straw' class='mx-2'></b-icon> Dining</span>
                              <span v-if='agenda.agendaType==3'><b-icon icon='camera-reels' class='mx-2'></b-icon> Media Request</span>
                              <span v-if='agenda.agendaType==4'><b-icon icon='camera' class='mx-2'></b-icon> Photography Request</span>
                              <span v-if='agenda.agendaType==5'><b-icon icon='mic-fill' class='mx-2'></b-icon> Interview Request</span>
                              <span v-if='agenda.agendaType==6'><b-icon icon='binoculars' class='mx-2'></b-icon> Immersion Session</span>
                              <br><b-icon icon='bar-chart-steps' class='mx-2'></b-icon> {{agenda.itemType}}
                            
                            <hr v-if='agendaId<d.length-1'>
                          </div>
                        </b-tab>
                      </b-tabs>
                      <template #modal-footer='{ok}'>
                        <b-button size='sm' variant='info' @click='printAgenda(row)'>Download as PDF</b-button>
                        <b-button size='sm' variant='secondary' @click='ok'>Close</b-button>
                      </template>
                    </b-modal> 
                  </template>
                </template>
              </b-table> 

              <h4 class='mt-4'>Walk-Ins</h5>
              <b-table
                :items='ships[currentShip].walkInData'
                :fields='walkInFields'
                striped 
                outlined 
                bordered
                show-empty
                :filter="guestFilter"  
                no-border-collapse  
                hover
                head-variant='dark'
                class='my-2'
                ref='table'
                :per-page="guestPerPage"
                :current-page="guestCurrentPage"  
                sticky-header='600px'
                empty-filtered-html='<i>There are no guests matching this filter. Try using a less-restrictive filter</i>'
                empty-html='<i>There are no walk-in guests!</i>'
                sort-by='lastName'
                sort-asc
              >

                <template #cell(lastName)='row'>
                  {{row.item.lastName}}
                </template>
                <template #cell(firstName)='row'>
                  {{row.item.firstName}}
                </template>
                
                <template #cell(email)='row'>
                  <a class='change-link' :href="'mailto:'+row.item.email">{{row.item.email}}</a>
                </template>

                <template #cell(checkIn)='row'>
                  <b-button 
                    size='sm' 
                    :variant="row.item.checkedIn?'secondary':'success'"
                    :disabled='row.item.checkedIn'
                    @click='checkIn(row.index)'
                  >
                    {{row.item.checkedIn?'Checked In!':'Check Guest In'}}
                  </b-button>
                </template>
              </b-table>
              <h4 class='mt-4'>Add Walk-In</h4> 
              <b-alert :variant='wiVariant' v-if='wiMsg.length>0' show v-html='wiMsg' class='my-2'>
              </b-alert>
              <b-row class='w-100'>
              <b-col cols='3'>
                  Last name
                  <b-form-input v-model='wiLast'></b-form-input>
                </b-col>
              <b-col cols='3'>
                  First name 
                  <b-form-input v-model='wiFirst'></b-form-input>
                </b-col>

                <b-col cols='4'>
                  Email Address 
                  <b-form-input v-model='wiEmail'></b-form-input>
                </b-col>
                <b-col cols='2' class='pt-3'>
                  <b-button variant='primary' @click='addWalkIn' :disabled='wiProcess'>
                    <b-spinner small v-if='wiProcess' class='mr-2'></b-spinner>
                    Add Walk-In
                  </b-button>
                </b-col>
              </b-row>
            
        </template>
      </div>
      <div v-else>
        There are no sailings!
      </div>

    </div>

    <script>
      
      new Vue({
        el:'#app',
        data:{
          singleShip:-1,
          lists: $lists,
          ships: $ships,
          currentShip:$currentShip,
          sailFilter:[],
          guestPerPage: 100,
          guestCurrentPage: 1,
          guestFilter:'',
          wiFirst:'',
          wiLast:'',
          wiEmail:'',
          wiMsg:'',
          wiVariant:'',
          wiProcess:false,
          guestFields:[
            {
              key:'lastName',
              label:'Last Name',
              sortable:true
            },
            {
              key:'firstName',
              label:'First Name',
              sortable:true
            },
            {
              key:'email',
              label:'Email Address',
              sortable:true
            },
            {
              key:'checkIn',
              label:'Check-In'
            }            
          ],
          walkInFields:[
            {
              key:'lastName',
              label:'Last Name',
              sortable:true
            },
            {
              key:'firstName',
              label:'First Name',
              sortable:true
            },
            {
              key:'emailAddress',
              label:'Email Address',
              sortable:true
            }           
          ],
        },
        methods:{
          clearCurrentPage(){            

          },
          clearFilters(){

          },
          signOut(){
            axios.post('$router',{
              route:'login',
              action:'UserLogout'
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                window.location.href='$root';
              }
            })
          },
          addWalkIn(){
            var errs=[];
            this.wiMsg="";
            if(this.wiFirst.length==0){
              errs.push('First name is required');                        
            }
            if(this.wiLast.length==0){
              errs.push('Last name is required');
            }
            if(!isEmail(this.wiEmail)){
              errs.push('Valid email address is required');
            }

            if(errs.length>0){
              var msg="Walk-in could not be added due to the following reason"+
                (errs.length==1?"":"s")+":<ul class='my-2'>";
              for(var a=0;a<errs.length;a++){
                msg+="<li>"+errs[a]+"</li>";
              }
              msg+="</ul>Please correct the above error"+(errs.length==1?"":"s")+" and try again.";
              this.wiMsg=msg;
              this.wiVariant="danger";
              return;
            }
            this.wiProcess=true;
            axios.post('$router',{
              action:'AddWalkIn',
              route:'acp',
              firstName:this.wiFirst,
              lastName:this.wiLast,
              emailAddress:this.wiEmail,
              shipId:this.ships[this.currentShip].shipId 

            }).then(response=>{
              var data=response.data;
              this.wiProcess=false;

              if(data.result==1){
                this.ships[this.currentShip].walkInData.push(
                  {
                    refId:data.refId,
                    firstName:this.wiFirst,
                    lastName:this.wiLast,
                    emailAddress:this.wiEmail.toLowerCase().trim()
                  }
                );
                this.wiFirst="";
                this.wiLast="";
                this.wiEmail="";

                this.\$bvModal.msgBoxOk(
                  data.msg
                ,                  
                {
                  centered:true,
                  title:'Guest Check-In',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'lg'
                });
              }else{
                this.wiMsg=data.msg;
                this.wiVariant='danger';
                setTimeout(function(){
                  this.wiMsg="";
                  this.wiVariant="";
                }.bind(this),5000);
              }
            })
          },
          checkIn(row){

            this.\$bvModal.msgBoxConfirm(
              'Please confirm guest check-in: '+row.item.guestName,
                {
                  title:'Confirm Check-In',
                  okVariant:'success',
                  okTitle:'Confirm',
                  cancelVariant:'secondary',
                  cancelTitle:'Cancel',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  var luRef=row.item.refId;
                  var sailingIndex=row.item.sailingIndex;
                  var guestIndex=row.item.guestIndex;
                  axios.post('$router',{
                    action:'GuestCheckin',
                    route:'guests',
                    refId:luRef
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      this.ships[this.currentShip].sailings[sailingIndex].guests[guestIndex].checkedIn=1;
                      this.\$bvModal.msgBoxOk(
                      'You have successfully checked-in this guest!'
                      ,                  
                      {
                        centered:true,
                        title:'Guest Check-In',
                        headerClass: 'p-2 border-bottom-0',
                        footerClass: 'p-2 border-top-0',
                        buttonSize:'lg'
                      });
                    }
                  });
                }
              });
          },
          immCheckIn(reqId, guestIndex, id){
            axios.post('$router',{
              action:'ImmersionCheckIn',
              route:'guests',
              reqId:reqId,
              id:id,
              checkedIn:this.guests[guestIndex].ir.checkedIn
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                this.guests[guestIndex].ir.checkedIn.push(id);
              }
            });
          },
          
          getAgenda(row){
            var index=this.validLists.findIndex(x=>x.listId==row.item.listId)
            var thisList=this.validLists[index]
            var sailId=thisList.sailingId[0]
            
              row.item.agendaProc=true;
              axios.post('$router',{
                action:'GetFullAgenda',
                route:'guests',
                userId:row.item.userId,
                shipId:this.ships[this.currentShip].shipId,
                listId:thisList.listId,
                sailId:sailId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  row.item.agenda=data.agenda;
                }
                row.item.agendaProc=false;
                row.item.showAgenda=true;
              })
            },
          printAgenda(row){
            axios.post('$router',{
              action:'PrintAgendas',
              route:'pdf',
              listId:row.item.listId,
              userId:row.item.userId,
              shipId:this.ships[this.currentShip].shipId,
              shipOverride:1
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                var file=data.file;
                window.open('$root/get-temp-file.php?fileId='+file, '_self');
              }
            });
          }
        },
        mounted(){
          if(this.shipSelect==1){
            this.currentShip=this.singleShip;
            this.sailFilter=[];
            for(var a=0;a<this.ships[this.currentShip].sailings.length;a++){
              this.sailFilter.push(this.ships[this.currentShip].sailings[a].sailingId);
            }
          }
        },
        watch:{
          currentShip(){
            var shipId=-1;
            if(this.currentShip==-1){
              this.sailFilter=[];
              shipId=0;
            }else{
              this.sailFilter=[];
              for(var a=0;a<this.ships[this.currentShip].sailings.length;a++){
                this.sailFilter.push(this.ships[this.currentShip].sailings[a].sailingId);
              }
              shipId=this.ships[this.currentShip].shipId;
            }
            
            axios.post('$router',{
              action:'SetShipContext',
              route:'acp',
              ship:shipId
            }).then(response=>{
              location.reload();
            });
          }
        },
        computed:{
          selectedShip(){
            return this.ships[this.currentShip]
          },
          validLists(){
            var vLists=[]
            this.lists.forEach(item=>{
              if(item.shipId==this.selectedShip.shipId){
                vLists.push(item)
              }
            })
            return vLists 
          },
          shipSelect(){
 
            var shipCt=0;
            for(var a=0;a<this.ships.length;a++){
              if(this.ships[a].sailings.length>0 && this.ships[a].hidden==0){
                this.singleShip=a;
                shipCt++;
              }
            }
            return shipCt;
          },
          immData(){

          },     
          checkCounter(){
            var count=0;
            if(this.currentShip==-1){
              return 0;
            }
            // var ship=this.ships[this.currentShip];
            // for(var a=0;a<ship.sailings.length;a++){
            //   var sailing=ship.sailings[a];
            //   if(this.sailFilter.includes(sailing.sailingId)){
            //     for(var b=0;b<sailing.guests.length;b++){
            //       if(sailing.guests[b].checkedIn==1){
            //         console.log(sailing.guests[b].)
            //         count++;
            //       }
            //     }
            //   }
            // }
            for(var a=0;a<this.guestData.length;a++){
              if(this.guestData[a].checkedIn){
                count++;
              }
            }
            //count+=(this.currentShip.walkInData.length ||0)
            count+=(this.ships[this.currentShip].walkInData.length || 0)
            return count;
          },    
          totalCounter(){
            var count=0;
            if(this.currentShip==-1){
              return 0;
            }
            var ship=this.ships[this.currentShip];
            for(var a=0;a<ship.sailings.length;a++){
              var sailing=ship.sailings[a];
              if(this.sailFilter.includes(sailing.sailingId)){
                for(var b=0;b<sailing.guests.length;b++){
                  // if(sailing.guests[b].checkedIn==1){
                    count++;
                  // }
                }
              }
            }
            return count;
          },    
          guestData(){
            var data=[];
            
            if(this.currentShip>-1){
              var ship=this.ships[this.currentShip];                           
              for(var a=0;a<ship.sailings.length;a++){
                var sailing=ship.sailings[a];                             
                for(var b=0;b<sailing.guests.length;b++){
                  var guest=sailing.guests[b];
                  var addGuest=false;
                  var lIn=this.lists.findIndex(x=>x.listId==guest.listId)
                  var sailId=this.lists[lIn].sailingId
                  
                  for(var c=0;c<sailId.length;c++){
                    // var sailId=guest.sailingId[c];
                    if(this.sailFilter.includes(sailId[c])){
                      addGuest=true;
                      break;
                    }
                  }
                  for(var i=0;i<data.length;i++){
                    if(data[i].userId==guest.userId){
                      addGuest=false;
                      break;
                    }
                  }
                  if(guest.testList){
                    addGuest=false;
                  }
                  if(addGuest){
                    data.push(
                      {
                        sailingIndex:a,
                        guestIndex:b,
                        checkedIn:guest.checkedIn==1?true:false,
                        refId:guest.refId,
                        userId:guest.userId,
                        listId:guest.listId,                        
                        firstName: guest.userData.firstName,
                        lastName: guest.userData.lastName,
                        guestName: guest.userData.lastName+", "+guest.userData.firstName,
                        email: guest.userData.emailAddress,
                        agenda:{},
                        showAgenda:false
                      }
                    );
                  }
                }
              }
            }
            return data;
          }
        }
      });
    </script>
HTML;