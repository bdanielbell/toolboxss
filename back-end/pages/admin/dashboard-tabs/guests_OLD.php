<?php

  $guestTable=<<<HTML
      <b-row class='w-100 my-3'>
      <b-col cols='3'>
        <b-input-group size='sm'>
          <b-form-input
            id="filter-input"
            v-model="filter"
            type="search"
            @keypress='clearCurrentPage()'
            placeholder="Type to filter by name or email..."
          ></b-form-input>
          <b-input-group-append>
            <b-button :disabled="!filter" @click="filter = ''">Clear</b-button>
          </b-input-group-append>
        </b-input-group>
      </b-col>
      <b-col cols='2'>
        <b-button size='sm' variant='warning' v-if='listFilter!=0' @click='listFilter=0'>Show All Lists</b-button>
      </b-col>
    </b-row>
    <i v-if='guestData.length==0'>There are no lists!</i>
    <div
      v-for='(guest,gId) in guestData'
      :key="'guest-list-table-id-'+gId"
      class='mb-4'
      v-if='listFilter==0 || listFilter==lists[gId].listId'
    >      
      <b-table
        striped 
        outlined 
        bordered
        show-empty
        :filter="filter"  
        no-border-collapse  
        :fields='fields' 
        :items='guest' 
        hover
        head-variant='dark'
        class='my-2'
        ref='table'
        :per-page="perPage[gId]"
        :current-page="currentPage[gId]"  
        sticky-header='800px'         
        sort-by='rsvp'
        sort-desc
        :sort-compare='sortCompare'
      >
        <template #thead-top="data">
          <b-tr>
            <b-th class='guestlist-header' colspan="11">
              <a v-if="acl.userLevel=='ADM'" :href="'$root/cms/lists?listid='+listIds[gId]" target='_self'>{{listTitles[gId]}}</a>
              <span v-else>{{listTitles[gId]}}</span>
            </b-th>
          </b-tr>
        </template>

        <template #empty>
          <i>There are no guests on this list!</i>
        </template>
        <template #emptyfiltered>
          <i>There are no guests on this list matching your filter!</i>
        </template>

        <template #cell(guestName)="row">
          <!-- <b-icon 
            :icon="(row.detailsShowing?'dash':'plus')+'-square-fill'" 
            style='cursor: pointer;' 
            :variant="row.detailsShowing?'secondary':'primary'" 
            @mousedown="row.item.emailAddress=='a@b.com'?detailsTab[row.index]=1:detailsTab[row.index]=0"
            @click='row.toggleDetails' 
            class='mr-3'
          ></b-icon> -->
          <span v-html='row.item.guestName'></span>            
        </template>

        <template #cell(invite)="row">          
          <template v-if='row.item.noTemplates && row.item.inviteEnabled && row.item.rsvpStatus==0'>
            <div class='w-100 text-center' v-if='!row.item.inviteEnabled' style='cursor: pointer;' @click='row.item.approveModal=true;'>
              <b-icon variant='danger' icon='`slash-ci`rcle' scale='1.2'></b-icon>              
              <small>
                <div class='mt-1 w-100 text-center lh-1'>
                  Invites Disabled<br>Click to<br>Approve/Deny
                </div>
              </small>
            </div>            
            <div v-else class='w-100 text-center'>
              <b-icon variant='danger' icon='exclamation-circle-fill' scale='1.2'></b-icon><br>
              <small>No template<br>assigned!</small>
            </div>
          </template>
          <template v-else-if='!row.item.inviteEnabled && row.item.rsvpStatus==0'>
            <div class='w-100 text-center' v-if='!row.item.inviteEnabled' style='cursor: pointer;' @click='row.item.approveModal=true;'>
              <b-icon variant='danger' icon='slash-circle' scale='1.2'></b-icon>              
              <small>
                <div class='mt-1 w-100 text-center lh-1'>
                  Invites Disabled<br>Click to<br>Approve/Deny
                </div>
              </small>
            </div> 
          </template>
          <!-- <template v-else-if='row.item.sailingId.length==0'>
            No!
          </template> -->
          <template v-else>
            <div class='w-100 text-center' v-if='row.item.rsvpStatus==0' @click='row.item.confirmSend=true' style='cursor: pointer;'>                
              <b-icon scale='2' icon='person-plus'></b-icon>              
            </div>
            <div class='w-100 text-center' v-if='row.item.rsvpStatus==1'  
              @click='(row.item.inviteEnabled?row.item.confirmSend=true:null)' 
              :style="(row.item.inviteEnabled==1?'cursor: pointer;':'')">
              <b-icon scale='2' class='mx-1' icon='person-check-fill' variant='success' ></b-icon>
              
              <b-badge v-if='row.item.mailCount.invite>0' variant='success'>
                <b-icon scale='1.5' class='mr-2' icon='envelope'></b-icon>
                <span class=''>{{row.item.mailCount.invite}}</span>
              </b-badge>


            </div>
            <div class='w-100 text-center' v-if='row.item.rsvpStatus>1'>
              <b-icon scale='2' class='mr-2' icon='person-check-fill' variant='success' ></b-icon>
              <b-badge  v-if='row.item.mailCount.invite>0' variant='success'>
                <b-icon scale='1.5' class='mx-1' icon='envelope'></b-icon>
                <span class=''>{{row.item.mailCount.invite}}</span>
              </b-badge>
            </div>
          </template>
          <b-badge variant='success' class='mt-1' v-if='row.item.inviteSuccess'>
            <span class='small'>Sent!</span>
            <b-icon icon='check-circle-fill' variant='light'></b-icon>
          </b-badge>
          <b-modal v-model='row.item.confirmSend' button-size='sm' title='Confirm Send Invitation'> 
            Are you sure you want to send an invitation to {{row.item.guestNamePlain}}? 
            <template v-if='row.item.mailCount.invite>0'>
           
              It appears that this guest has already been invited {{row.item.mailCount.invite}} time{{(row.item.mailCount==1?'':'s')}}.
            </template>

            <template #modal-footer='{ok,cancel}'>
              <b-button class='micro-button' variant='primary' @click='ok();singleInvite(row)'>Send Invitation</b-button>
              <b-button class='micro-button' variant='warning' @click='cancel()'>Cancel</b-button>
            </template>
          </b-modal>
        </template>

        <template #cell(rsvp)='row'>
          <div class='w-100 text-center' v-if='row.item.rsvpStatus==1'  v-if='row.item.rsvpStatus=1'>
            <b-icon scale='2' icon='stopwatch'></b-icon>              
          </div>
          <div class='w-100 text-center' v-if='row.item.rsvpStatus==2'>
            <b-icon scale='2' icon='hand-thumbs-down'></b-icon>              
          </div>
          <div 
            class='w-100 text-center' 
            style='cursor:pointer;'
            v-if='row.item.rsvpStatus>2'  
            @click='getRsvpData(row.item)' 
           
          >
            <b-spinner small v-if='row.item.rsvpWaiting'></b-spinner>
            <b-icon v-else scale='2' icon='hand-thumbs-up'></b-icon>     
          </div>
        </template>

        <template #cell(bInterview)='row'>
          <template v-if='row.item.rsvpStatus==5'>
            <div class='w-100 text-center' v-if='row.item.agendaInterview==0' @click='openAgenda(row.item.userId)' style='cursor: pointer;'>
              <b-icon scale='2' variant='dark' icon='mic'></b-icon>
            </div>
            <div class='w-100 text-center' v-else>
              <b-icon scale='2' variant='success' icon='mic'></b-icon>
            </div>
          </template>
        </template>

        <template #cell(bPhoto)='row'>
          <template v-if='row.item.rsvpStatus==5'>
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-warning="'Guest has no photo sessions booked'" v-if='row.item.agendaPhoto==0' @click='openAgenda(row.item.userId)' style='cursor: pointer;'>
              <!-- <b-icon scale='2' variant='dark' shift-h='10' rotate='90' icon='slash-lg'></b-icon> -->
              <b-icon scale='2' variant='dark' icon='camera'></b-icon>
            </div>
            <div class='w-100 text-center' v-else v-b-popover.hover.bottom.v-success="'Guest has photo sessions booked'" @click='openAgenda(row.item.userId)' style='cursor: pointer;'>
              <b-icon scale='2' variant='success' icon='camera'></b-icon>
            </div>
          </template>
        </template>


        <template #cell(approved)='row'>
          
          <div class='w-100 text-center' v-if='row.item.rsvpStatus==3' style='cursor: pointer;' v-b-popover.hover.bottom.v-warning="'Click to approve or deny'" @click='openDetails(row.item.listId, row.item.userId, 0)'>
            <b-icon scale='2' icon='stopwatch'></b-icon>              
          </div>
          <div class='w-100 text-center' v-if='row.item.rsvpStatus==4' v-b-popover.hover.bottom.v-danger="'Declined'" @click='openDetails(row.item.listId, row.item.userId, 0)'>
            <b-icon scale='2' icon='hand-thumbs-down'></b-icon>              
          </div>
          <div class='w-100 text-center' v-if='row.item.rsvpStatus==5' v-b-popover.hover.bottom.v-success="'Approved'"  @click='openDetails(row.item.listId, row.item.userId, 0)'>
            <b-icon scale='2' icon='hand-thumbs-up'></b-icon>     
          </div>
          <b-modal lazy size='lg' v-model='row.item.approveModal' :title="'Reviewing: '+row.item.guestNamePlain+' '+(row.item.rsvpStatus==4?'(Already Denied)':row.item.rsvpStatus==5?'(Already Approved)':'')">
            <b-alert 
              class='my-2' 
              show variant='success' 
              v-if='row.item.approved && lists[row.item.listIndex].templateAccess.length>0'
            >
              An "Access Granted" email will be sent to this guest.
            </b-alert>
            <b-alert class='my-2' show variant='warning' v-if='row.item.approved && lists[row.item.listIndex].templateAccess.length==0'>
              This list does not have any templates for "Access Granted" emails.  If you continue, this guest will not receive 
              an access-granted email.
            </b-alert>            
            <b-row class='w-100 my-2' v-if='!row.item.showBooking'>

              <b-col cols='2' class='left-col'>Approve Guest</b-col>
              <b-col cols='5'>
                <b-form-radio name='approve-guest-rsvp[]' v-model='row.item.approved' :value='true'> Approve</b-form-radio>
                <b-form-radio name='approve-guest-rsvp[]' v-model='row.item.approved' :value='false'> Decline</b-form-radio>
              </b-col>
            </b-row>
            
            <template #modal-footer="{ ok, cancel}">
              <b-row class='w-100'>
                <b-col cols='6' class='text-left'>
                  <b-button variant='primary' size='sm' @click='getRsvpData(row.item)' :disabled='row.item.rsvpWaiting'>
                    <b-spinner small v-if='row.item.rsvpWaiting' class='mr-2'></b-spinner>
                    RSVP Data
                  </b-button>
                </b-col>
                <b-col cols='6' class='text-right'>
                  <b-button 
                    :variant="row.item.approved?'success':'danger'"
                    size='sm' 
                    @click='approveGuest(gId,row.index);ok()'
                  >
                    <span v-if='row.item.approved'>Approve</span>
                    <span v-else>Decline</span>
                    Guest
                  </b-button>
                  <b-button variant='secondary' @click='cancel()' size='sm'>Cancel</b-button>
                </b-col>
              </b-row>
            </template>
          </b-modal>

          <b-modal lazy v-model='row.item.showRsvp' v-if='' ok-only :title='row.item.guestNamePlain' size='lg'>
            <b-tabs class='admin-tabs' v-if='currentRsvpData'>
              <b-tab title='General Information'>
                <b-row class='w-100'>
                  <b-col cols='3' class='left-col'>
                    <template v-if='row.item.inviteType==1'>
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
                      {{getSailingDate(currentRsvpData.sailingPref)}}
                    </template>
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
                    <b-col cols='3' class='left-col'>Legal Name</b-col>
                    <b-col cols='9' class='pt-2'>{{currentRsvpData.guestLegalName}}</b-col>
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

        <template #cell(booking)='row'>
          <!-- @click='openDetails(row.item.listId, row.item.userId, 3)'  -->
          <div 
            :id="'booking-'+row.item.listIndex+'-'+row.item.luIndex" 
            v-if='row.item.rsvpStatus==5' 
            @click='row.item.showBooking=true' 
            
            style='cursor: pointer;'
            class='w-100 text-center'                        
          >
            <span v-if='row.item.reservationNo && row.item.reservationNo.length>0'>
              <b-icon scale='2' icon='hand-thumbs-up'></b-icon>
            </span>
            <div v-else>
              <b-icon icon='exclamation-diamond-fill' scale='2'></b-icon>
            </div>
            <b-popover 
              variant='light' 
              :target="'booking-'+row.item.listIndex+'-'+row.item.luIndex" 
              triggers='hover'
              placement='bottom'
            >
              <template v-if="row.item._cellVariants.booking=='success'">
                Booking Number and Stateroom entered for this guest
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if="row.item._cellVariants.booking=='warning'">
                <template v-if='row.item.reservationNo.length==0'>
                  Booking number missing!
                </template>
                <template v-if='row.item.stateroom.length==0'>
                  Stateroom missing!
                </template>
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if="row.item._cellVariants.booking=='danger'">
                Booking number and stateroom missing
              </template>
            </b-popover> 
          </div>     


          <b-modal lazy size='lg' v-model='row.item.showBooking' :title='row.item.guestNamePlain'>            

            <b-row class='w-100 my-2'>
              <b-col cols='4' class='left-col'>Reservation/Booking Number</b-col>
              <b-col cols='5'>
                <b-form-input @change='row.item.reservationNo.length==0?row.item.sendWelcome=false:null' v-model='row.item.reservationNo'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='4' class='left-col'>Stateroom</b-col>
              <b-col cols='5'>
                <b-form-input @change='row.item.stateroom.length==0?row.item.sendWelcome=false:null'  v-model='row.item.stateroom'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='4' class='left-col'>{{row.item.mailCount.welcome.length>0?'Res':'S'}}end Welcome Letter</b-col>
              <b-col cols='8'>
                <b-form-checkbox v-if='row.item.allowWelcome' v-model='row.item.sendWelcome' :disabled='(row.item.reservationNo.length==0||row.item.stateroom.length==0)||lists[row.item.listIndex].templateWelcome.length==0' :value='true' :unchecked-value='false'></b-form-checkbox>
                <b-alert variant='danger' v-if='lists[row.item.listIndex].templateWelcome.length==0 && row.item.allowWelcome' show class='my-2'>
                  This list does not have a welcome letter template set!
                </b-alert>
                <b-alert variant='warning' v-if='!row.item.allowWelcome' show class='my-2'>
                  This list does not use welcome letters.
                </b-alert>
                <b-alert variant='info' v-if='row.item.mailCount.welcome.length>0' class='my-2' show>
                  <b-icon icon='envelope-open-fill' class='mr-3'></b-icon>
                  This guest has already received {{row.item.mailCount.welcome.length}} welcome letter{{row.item.mailCount.length==1?'':'s'}}: 
                  <ul class='my-2'>
                    <li 
                      v-for='(ml,welcId) in row.item.mailLog' 
                      :key="'welcome-modal-mail-log-id-'+welcId"                        
                      v-if='ml.mailType==2'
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

        <template #cell(flight)='row'>
          <div 
            :id="'flight-'+row.item.listIndex+'-'+row.item.luIndex" 
            v-if='row.item.rsvpStatus==5 && row.item.allowFlight'
            class='w-100 text-center'
            @click='openDetails(row.item.listId, row.item.userId, 0)' 
            style='cursor: pointer;'
          >
            <b-icon 
              v-if='row.item.flightStatus==0'
              scale='2' 
              icon='file-earmark-x'
            ></b-icon>              
            <b-icon 
              v-if='row.item.flightStatus==1'
              scale='2' 
              icon='file-earmark-diff'
            ></b-icon>              
            <b-icon 
              v-if='row.item.flightStatus==2'
              scale='2' 
              icon='file-earmark-check'
            ></b-icon>              
            <b-popover 
              variant='light' 
              :target="'flight-'+row.item.listIndex+'-'+row.item.luIndex" 
              triggers='hover' 
              placement='bottom'
            >
              <template v-if='row.item.flightStatus==0'>
                No flight data entered yet!
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if='row.item.flightStatus==1'>
                Partial data; fields missing
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if='row.item.flightStatus==2'>
                All flight data present!
              </template>
            </b-popover> 
          </div>
        </template>
        
        <template #cell(bMedia)='row'>
          <template v-if='row.item.rsvpStatus==5'>
            <div class='w-100 text-center' v-if='row.item.agendaMedia==0' @click='openAgenda(row.item.userId)' style='cursor: pointer;'>
              <b-icon scale='2' variant='dark' icon='camera-video'></b-icon>
            </div>
            <div class='w-100 text-center' v-else @click='openAgenda(row.item.userId)' style='cursor: pointer;'>
              <b-icon scale='2' variant='success' icon='camera-video'></b-icon>
            </div>
          </template>
        </template>

        <template #cell(bImmersion)='row'>
          <div 
            :id="'imm-'+row.item.listIndex+'-'+row.item.luIndex" 
            v-if='row.item.rsvpStatus==5' 
            class='w-100 text-center'
            @click='(row.item.irStatus>0?openDetails(row.item.listId, row.item.userId, 0):null)' 
            style="(row.item.irStatus>0?'cursor: pointer;':'')"
          >
            <b-icon 
              v-if='row.item.irStatus==0'
              scale='2' 
              icon='list-check'
            ></b-icon>              
            <!-- <b-icon 
              v-if='row.item.irStatus==0'
              scale='4' 
              shift-h='-17'
              rotate='90'
              icon='slash'
            ></b-icon>               -->
            <b-icon 
              v-if='row.item.irStatus==1'
              scale='2' 
              icon='question-circle'
            ></b-icon>              
            <b-icon 
              v-if='row.item.irStatus==2'
              scale='2' 
              icon='calendar2-check'
            ></b-icon>              
            <b-popover 
              variant='light' 
              :target="'imm-'+row.item.listIndex+'-'+row.item.luIndex" 
              triggers='hover' 
              placement='bottom'
            >
              <template v-if='row.item.irStatus==0'>
                Guest has not requested any immersion sessions
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if='row.item.irStatus==1'>
                Request submitted, awaiting approval
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if='row.item.irStatus==2'>
                Immersions booked!
              </template>
            </b-popover> 
          </div>
        </template>

        <template #cell(agenda)='row'>
          <template v-if='row.item.rsvpStatus==5'>

            <div class='w-100 text-center'>
              <!-- <b-button class='micro-button' variant='primary' @click='getAgenda(row)'>Show Agenda</b-button> -->
              <div class='w-100' style='cursor: pointer;' @click='getAgenda(row)'>
                <b-icon variant='success' scale='1.7' icon='calendar2-week'></b-icon>
              </div>
            </div>
            <b-modal v-model='row.item.showAgenda' lazy size='lg' ok-only :title="'Full agenda for '+row.item.guestNamePlain">   
              <b-tabs class='admin-tabs'>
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
                    <!-- <small> -->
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
                    <!-- </small> -->
                    <hr v-if='agendaId<d.length-1'>
                  </div>
                </b-tab>
              </b-tabs>
              <template #modal-footer='{ok}'>
                <b-button size='sm' variant='info' @click='downloadAgenda(row)'>Download PDF</b-button>
                <b-button size='sm' variant='secondary' @click='ok'>Close</b-button>
              </template>
            </b-modal>

          </template>
        </template>

        <template #modal-footer="{ok,cancel}">
          <b-button size='sm' variant='primary' @click="approveGuest(gId,row.index); ok();">
            Update{{(row.item.sendWelcome?' & Send Welcome':'')}}
          </b-button>
          <b-button size='sm' variant='secondary' @click="cancel();">Cancel</b-button>
        </template>

        <!-- <template #row-details="row">
          <b-card>
            <b-tabs v-model='row.item.detailsTab' class='admin-tabs'>
              <b-tab title='General'>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Status Override</b-col>
                  <b-col cols='3'>
                    <b-form-select v-model='row.item.rsvpStatus'>
                      <b-form-select-option :value='0'>Not Invited</b-form-select-option>
                      <b-form-select-option :value='1'>Invited, Pending RSVP</b-form-select-option>
                      <b-form-select-option :value='2'>Declined by Guest</b-form-select-option>
                      <b-form-select-option :value='3'>Accepted by Guest</b-form-select-option>
                      <b-form-select-option :value='4'>Admin Denied</b-form-select-option>
                      <b-form-select-option :value='5'>Admin Approved</b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <b-button :disabled='row.item.updating' variant='primary' class='micro-button my-2' @click='updateStatus(row, gId)'>
                  <b-spinner small class='mr-2' v-if='row.item.updating'></b-spinner>
                  Updat{{(row.item.updating?'ing':'e')}} Status
                </b-button>
              </b-tab>
              <b-tab title='Mailing History'>
                <div 
                  v-for='(ml,mlId) in row.item.mailLog'
                  :key="'mail-log-entry-id-'+mlId"
                >
                  <span v-if='ml.mailType==1'>Invitation</span>
                  <span v-if='ml.mailType==2'>Welcome Letter</span>
                  sent on {{ml.sendTime}}
                </div>
                <i v-if='row.item.mailLog.length==0'>There are no mailings for this guest.</i>
              </b-tab>
            </b-tabs>
          </b-card>
        </template> -->

      </b-table>
      <b-row class='w-100 my-2'>
        <b-col cols='1' class='pr-0'>
          <b-form-select
            v-if='totalRows[gId]>5'
            id="per-page-select"
            v-model="perPage[gId]"
            :options="pageOptions[gId]"
            size="sm"
          ></b-form-select>
        </b-col>
        <b-col cols='2' class='pt-2 pl-1'>
          <template v-if='totalRows[gId]>5'>
            Guests per page
          </template>
        </b-col>
        <b-col cols='3'>
          <b-pagination
            v-if='totalRows[gId]>5'
            v-model="currentPage[gId]"
            :total-rows="totalRows[gId]"
            :per-page="perPage[gId]"
            last-number
            size="sm"
            class="my-0"
          ></b-pagination>
        </b-col>
        <b-col cols='2' class='pt-2'>
          {{(totalRows[gId])}} Guest{{(totalRows[gId]==1?'':'s')}} on this list
        </b-col>
        <b-col cols='4' class='pt-1'>
          <b-button class='micro-button' :disabled='inviteEligible[gId]==0' variant='primary' @click='inviteAll(gId)'>
            Invite Elig.
          </b-button>
          <b-button v-if='lists[gId].allowRsvp==1' class='micro-button' :disabled='reInviteEligible[gId]==0' variant='primary' @click='inviteAll(gId,true)'>
            Re-Invite Elig.
          </b-button>
          <b-button class='micro-button' variant='success' @click="openLink('$root/cms/add-guest?listId='+lists[gId].listId)">Add Guest</b-button>
          <b-button class='micro-button' variant='success' @click="openLink('$root/cms/import-guests?listId='+lists[gId].listId)">Import Guests</b-button>
        </b-col>
      </b-row>
    </div>

HTML;