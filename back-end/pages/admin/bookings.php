<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    
    $sailId=0;
    $url=$_GET['page'];
    $url=str_replace("cms/bookings","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);

    if(isset($url[0])){
      $sailId=$url[0];
    }

    $allSailings=$adminData->allSailings;
    $sailing=(Object) array();
    foreach($allSailings as $s){
      if($s->sailingId==$sailId){
        $sailing=$s;
        break;
      }
    }

    $guests=array();
    $lists=array();
    foreach($adminData->lists as $key=>$list){
      if(in_array($sailId, $list->sailingId)){
        foreach($list->listUsers as $id=>$guest){
          unset($guest->addInfo);
          unset($guest->arrivalAirport);
          unset($guest->arrivalTime);
          unset($guest->departureAirport);
          unset($guest->departureTime);
          unset($guest->flightNumber);
          unset($guest->flightStatus);
          unset($guest->inviteCount);  
          // unset($guest->rsvp->rsvpData);  
          $guests[]=$guest;
        }
      }
      $lists[$list->listId]=array(
        'listName'=>$list->listName,
        'welcomeLetters'=>intval($list->welcomeLetters),
        'templateWelcome'=>$list->templateWelcome
      );
    }

    $lists=json_encode($lists);
    $guests=json_encode($guests);
    $sailing=json_encode($sailing);
    $shipId=$adminData->ship->shipId;
    // $ship=json_encode($adminData->ship);
    $allShips=json_encode($adminData->allShips);
    $sailings=json_encode($allSailings);

    $html=<<<HTML
      <div id='app'  v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Bookings for {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</h3>

        <b-row class='w-100 my-2'>
          <b-col cols='3'>
            <b-form-input placeholder='Filter by guest name or email' @keypress='currentPage=1' v-model='filter'></b-form-input>
          </b-col>
          <b-col cols='2'>
            <b-form-select v-model='perPage'>
              <b-form-select-option :value='5'>5 guests per page</b-form-select-option>
              <b-form-select-option :value='10'>10 guests per page</b-form-select-option>
              <b-form-select-option :value='15'>15 guests per page</b-form-select-option>
              <b-form-select-option :value='25'>25 guests per page</b-form-select-option>
              <b-form-select-option :value='50'>50 guests per page</b-form-select-option>
              <b-form-select-option :value='75'>75 guests per page</b-form-select-option>
              <b-form-select-option :value='100'>100 guests per page</b-form-select-option>
            </b-form-select>
          </b-col>
          <b-col cols='7'>
            <b-pagination
              v-if='guestList.length>5'
              v-model="currentPage"
              :total-rows="guestList.length"
              :per-page="perPage"
              last-number
              first-number
              size="sm"
              class="my-0"
            ></b-pagination>
          </b-col>
        </b-row>
        <b-table
          :items='guestList'
          :fields='fields'
          striped 
          outlined 
          bordered
          show-empty
          :filter="filter"  
          no-border-collapse  
          hover
          head-variant='dark'
          class='my-2'
          ref='table'
          :per-page="perPage"
          :current-page="currentPage"  
          sticky-header='600px' 
          fixed        
          empty-filtered-html='<i>There are no guests for this immersion matching this filter. Try using a less-restrictive filter</i>'
          empty-html='<i>There are no guests scheduled for this immersion</i>'
        >
          <template #cell(guestName)='row'>
            <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target='_blank'>
              {{row.item.guestName}}
            </a>
          </template>

          <template #cell(email)='row'>
            <a :href="'mailto:'+row.item.email">{{row.item.email}}</a>
          </template>

          <template #cell(status)='row'>
            <span v-if='row.item.rsvp.rsvpStatus==0'>Guest has not been invited yet</span>
            <span v-if='row.item.rsvp.rsvpStatus==1'>Guest has not RSVP'd</span>
            <span v-if='row.item.rsvp.rsvpStatus==3'>Guest has RSVP'd, pending approval</span>
            <span v-if='row.item.rsvp.rsvpStatus==2'>Guest declined RSVP</span>
            <span v-if='row.item.rsvp.rsvpStatus==4'>Guest denied by Admin</span>
            <span v-if='row.item.rsvp.rsvpStatus==5'>Guest Approved</span>
          </template>

          <template #cell(list)='row'>
            <a :href="'$root/cms/lists?listId='+row.item.listId" target='_blank'>{{row.item.listName}}</a>
          </template>

          <template #cell(rsvpInfo)='row'>
            <div class='w-100 text-center'>
              <b-button class='micro-button' variant='primary' @click='getRsvpData(row.item)'>RSVP Data</b-button>
            </div>
            <b-modal lazy v-model='row.item.showRsvp' ok-only :title='row.item.guestName' size='lg'>
              <b-tabs class='admin-tabs' v-if='currentRsvpData'>
                <b-tab title='General Information'>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>
                      <template v-if='row.item.rsvp.inviteType==1'>
                        Selected Sailings
                      </template>
                      <template v-else>
                        Prefered Sailing
                      </template>
                    </b-col>
                    <b-col cols='9' class='pt-2'>
                      <template v-if='row.item.rsvp.inviteType==1'>
                        {{getSailingDates(currentRsvpData.sailingSelect)}}
                      </template>
                      <template v-else>
                        {{getSailingDate(currentRsvpData.sailingSelect)}}
                      </template>
                      <!-- {{getSailingDate(currentRsvpData.sailingSelect)}} -->
                    </b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>First Name</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.firstName}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Middle Name</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.middleName}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Last Name</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.lastName}}</b-col>
                  </b-row>

                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Preferred Name</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.prefName}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Citizenship</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.citizenship}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Passport #</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.passport}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Gender</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.gender}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Date of Birth</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.dob}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Media Outlet</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.media}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Position</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.position}}</b-col>
                  </b-row>
                </b-tab>
                <b-tab title='Contact & Social'>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Loyalty Number</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.loyaltyNumber}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Email Address</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.email}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Mobile Number</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.mobile}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Work Number</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.work}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Instagram</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.insta}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Twitter</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.twitter}}</b-col>
                  </b-row>
                </b-tab>
                <b-tab title="Add'l Guest">
                  <i v-if="currentRsvpData.guest=='No'">No additional guest requested</i>
                  <template v-else>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>First Name</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestFirstName}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Middle Name</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestMiddleName}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Last Name</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestLastName}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Citizenship</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestCitizenship}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Passport</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestPassport}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>DOB</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestDob}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Gender</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestGender}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Email</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestEmail}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Restrictions</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestRestrictions}}</b-col>
                    </b-row>
                    <b-row class='w-100' v-if="currentRsvpData.guestRestrictions=='Yes'">
                      <b-col cols='3' class='left-col'>Restriction Details</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.guestRestrictionDetail}}</b-col>
                    </b-row>

                  </template>
                </b-tab>
                <b-tab title='Flight'>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Return Flight</b-col>
                    <b-col cols='9' class='pt-2'>
                      <span v-if="currentRsvpData.inboundFlight=='Yes'">
                        Yes
                      </span>
                      <i v-else>No return flight requested</i>
                    </b-col>
                  </b-row>                        
                  <template v-if="currentRsvpData.inboundFlight=='Yes'">
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Arrival Airport</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.inboundAirport}}</b-col>
                    </b-row>
                  </template>
                  <b-row class='w-100'>
                    <b-col cols='3' class='left-col'>Outbound Flight</b-col>
                    <b-col cols='9' class='pt-2'>
                      <span v-if="currentRsvpData.outboundFlight=='Yes'">
                        Yes
                      </span>
                      <i v-else>No return flight requested</i>
                    </b-col>
                  </b-row>
                  <template v-if="currentRsvpData.outboundFlight=='Yes'">
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Departure Airport</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.outboundAirport}}</b-col>
                    </b-row>
                  </template>
                  <template v-if="currentRsvpData.outboundFlight=='Yes' || currentRsvpData.inboundFlight=='Yes'">
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Seat Preference</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.seatPreference}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Loyalty Number</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.loyaltyNumber}}</b-col>
                    </b-row>
                    <b-row class='w-100'>
                      <b-col cols='3' class='left-col'>Other</b-col>
                      <b-col cols='9' class='pt-2'>{{currentRsvpData.other}}</b-col>
                    </b-row>
                  </template>
                </b-tab>
                <b-tab title='Other'>
                  <b-row class='w-100'>
                    <b-col cols='5' class='left-col'>Notes/Special Requests</b-col>
                    <b-col cols='7' class='pt-2'>{{currentRsvpData.specialNeeds}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='5' class='left-col'>Potential story angle/content captures</b-col>
                    <b-col cols='7' class='pt-2'>{{currentRsvpData.storyAngle}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='5' class='left-col'>Are special transfer arrangements needed?</b-col>
                    <b-col cols='7' class='pt-2'>{{currentRsvpData.specialTransfer}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='5' class='left-col'>Is a hotel needed?</b-col>
                    <b-col cols='7' class='pt-2'>{{currentRsvpData.hotelNeeded}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='5' class='left-col'>Dining preferences (e.g., restaurants, dining time, etc.)</b-col>
                    <b-col cols='7' class='pt-2'>{{currentRsvpData.diningPrefs}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='5' class='left-col'>Special accommodation requests (e.g., adjoining staterooms, Royal Suite Class experiences, etc.)</b-col>
                    <b-col cols='7' class='pt-2'>{{currentRsvpData.specialAccommodations}}</b-col>
                  </b-row>
                  <b-row class='w-100'>
                    <b-col cols='5' class='left-col'>Special activities requests (On board and at Perfect Day at CocoCay)</b-col>
                    <b-col cols='7' class='pt-2'>{{currentRsvpData.specialActivities}}</b-col>
                  </b-row>
                </b-tab>
              </b-tabs>
            </b-modal>
          </template>

          <template #cell(bookingInfo)='row'>
            <div class='w-100 text-center'>
              <b-button class='micro-button' :variant='row.item.bookingVariant' @click='row.item.showBooking=true'>{{row.item.bookingText}}</b-button>
            </div>
            <b-modal lazy size='lg' v-model='row.item.showBooking' :title='row.item.guestName'>            

              <b-row class='w-100 my-2'>
                <b-col cols='4' class='left-col'>Reservation/Booking Number</b-col>
                <b-col cols='5'>
                  <b-form-input @change='row.item.reservationNo.length==0?row.item.sendWelcome=false:null' v-model='row.item.reservationNo'></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='4' class='left-col'>Stateroom</b-col>
                <b-col cols='5'>
                  <b-form-input @change='row.item.stateroom.length==0?row.item.sendWelcome=false:null' v-model='row.item.stateroom'></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='4' class='left-col'>{{row.item.mailings.length>0?'Res':'S'}}end Welcome Letter</b-col>
                <b-col cols='8'>
                  <b-form-checkbox v-if='row.item.allowWelcome' v-model='row.item.sendWelcome' :disabled='(row.item.reservationNo.length==0||row.item.stateroom.length==0)||lists[row.item.listId].templateWelcome.length==0' :value='true' :unchecked-value='false'></b-form-checkbox>
                  <b-alert variant='danger' v-if='lists[row.item.listId].templateWelcome.length==0 && row.item.allowWelcome' show class='my-2'>
                    This list does not have a welcome letter template set!
                  </b-alert>
                  <b-alert variant='warning' v-if='!row.item.allowWelcome' show class='my-2'>
                    This list does not use welcome letters.
                  </b-alert>
                  <b-alert variant='info' v-if='row.item.mailings.length>0' class='my-2' show>
                    <b-icon icon='envelope-open-fill' class='mr-3'></b-icon>
                    This guest has already received {{row.item.mailings.length}} welcome letter{{row.item.mailings.length==1?'':'s'}}: 
                    <ul class='my-2'>
                      <li 
                        v-for='(ml,welcId) in row.item.mailings' 
                        :key="'welcome-modal-mail-log-id-'+welcId"                        
                      >
                        {{ml.sendTime}}
                      </li>
                    </ul>
                  </b-alert>
                </b-col>              
              </b-row>

              <template #modal-footer="{ ok, cancel}">
                <b-button 
                  variant="success"
                  size='sm' 
                  @click='updateBooking(row.item);ok();'
                >
                  Update Booking <span v-if='row.item.sendWelcome'> and Send Welcome Letter</span>
                </b-button>
                <b-button variant='secondary' @click='cancel()' size='sm'>Cancel</b-button>
              </template>
            </b-modal>
          </template>

        </b-table>      
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            shipId:$shipId,
            sailings:$sailings,
            sailId:$sailId,
            sailing:$sailing,
            updating:false,
            msgText:'',
            msgVariant:'',
            filter:'',
            perPage:25,
            currentPage:1,
            guests:$guests,
            lists:$lists,
            fields:[
              'guestName',
              'email',
              'list',
              'status',
              {
                key:'rsvpInfo',
                label:'RSVP Info'
              },
              'bookingInfo'
            ],
            currentRsvpData:{}
          },
          methods:{
            updateBooking(item){
              axios.post('$router',{
                action:'UpdateBooking',
                route:'guests',
                listUser:{
                  listId:item.listId,
                  userId:item.userId,
                  reservationNo:item.reservationNo,
                  stateroom:item.stateroom
                },
                shipId:this.shipId,
                sendWelcome:item.sendWelcome?1:0
              }).then(response=>{
                var data=response.data;
                if(data.result==1){       
                  this.guests[item.guestIndex].reservationNo=item.reservationNo;         
                  this.guests[item.guestIndex].stateroom=item.stateroom;         
                  this.\$bvModal.msgBoxOk(
                  'Booking information updated!'
                  ,                  
                  {
                    title:'Guest Booking',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }
              });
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
            getRsvpData(item){
              this.currentRsvpData={};
              axios.post('$router',{
                action:'GetRSVPData',
                route:'guests',
                listId:item.listId,
                userId:item.userId,
                shipId:this.shipId
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.currentRsvpData=data.data;
                  item.showRsvp=true;
                  
                }
              });
            }
          },
          mounted(){

          },
          watch:{
            
          },
          computed:{
            guestList(){
              var guests=this.guests;
              var data=[];
              for(var a=0;a<guests.length;a++){
                var guest=guests[a];
                var mailings=[];
                for(var b=0;b<guest.mailings.length;b++){
                  if(guest.mailings[b].mailType==2){
                    mailings.push(guest.mailings[b]);
                  }
                }
                var bookingVariant='danger';
                var bookingText='Enter Booking Info';
                if(!guest.reservationNo){
                  guest.reservationNo="";
                }
                
                if(!guest.stateroom){
                  guest.stateroom="";
                }

                if(guest.reservationNo.length==0 ^ guest.stateroom.length==0){
                  bookingVariant='warning';
                  bookingText='Update Missing Booking Info';
                }else if(guest.reservationNo.length>0 && guest.stateroom.length>0){
                  bookingVariant='success';
                  bookingText='Change Booking Info';
                }
                data.push({
                  listId:guest.listId,
                  listName:this.lists[guest.listId].listName,
                  allowWelcome:this.lists[guest.listId].welcomeLetters==1?true:false,
                  userId:guest.userId,
                  guestName:guest.user.lastName+', '+guest.user.firstName,
                  email:guest.user.emailAddress,
                  showRsvp:false,
                  showBooking:false,
                  rsvp:guest.rsvp,
                  reservationNo:guest.reservationNo,
                  stateroom:guest.stateroom,
                  mailings:mailings,  
                  sendWelcome:false,
                  guestIndex:a,
                  bookingVariant:bookingVariant,
                  bookingText:bookingText     
                })
              }
              return data;
            }
          }
        });
      </script>
HTML;

    return $html;
  }