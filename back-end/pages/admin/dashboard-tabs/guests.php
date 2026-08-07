<?php

  $guestTable=<<<HTML
      <b-row class='w-100 my-3'>

        <b-col cols='4'>
          <b-form-select
            v-model='listSelected'  
          >
            <b-form-select-option :value='-1' disabled>Select a list...</b-form-select-option>
            <b-form-select-option
              v-for='(list, lId) in visibleLists'
              :key="'list-selector-id-'+lId"
              v-if='list.guestCount>0'
              :value='lId'
            >
              {{list.listName}}
            </b-form-select-option>
          </b-form-select>
        </b-col>
        
        <b-col cols='4' v-if='listSelected>-1'>
          <!-- <b-input-group size='sm'>
            <b-form-input
              id="filter-input"
              v-model="filter"
              type="search"
              @keypress='clearCurrentPage()'
              placeholder="Type to filter current list by name or email..."
            ></b-form-input>
            <b-input-group-append>
              <b-button :disabled="!filter" @click="filter = ''">Clear</b-button>
            </b-input-group-append>
          </b-input-group> -->
          <b-row class='m-0 p-0'>
            <b-col cols='9' class='p-0 m-0'>
              <b-form-input inline v-model='filter' placeholder='Type to filter current list by name or email...'></b-form-input>
            </b-col>
            <b-col cols='3' class='p-0 m-0 pl-2 pt-2'>
              <a href='#' @click="filter=''">Clear Filter</a>
            </b-col>
          </b-row>
          
          
        </b-col>
        <b-col cols='3'>
          <b-form-input placeholder='Search all guests...' v-model='searchTerm' @keyup='guestSearch'></b-form-input>
          <div class='guest-search' v-if='searchRes.length>0'>
            <div 
              v-for='(s,sId) in searchRes'
              :key="'search-term-listing-'+sId"
              class='p-2'
            >
              <b><span v-html='s.lastName'></span>, <span v-html='s.firstName'></span></b> <i>(<span style='font-size: .9em;' v-html='s.emailAddress'></span>)</i><br>
              <b-icon icon='card-list' variant='primary'></b-icon> <a :href="'$root/cms/guest-details/'+s.listId+'/'+s.userId">Open Guest Details</a><br>
              <b-icon icon='arrow-return-right' variant='primary'></b-icon>
              <template v-if='visibleLists[listSelected] && s.listId==visibleLists[listSelected].listId'><i>Found in current list</i></template>
              <template v-else>
                Found in list: 
                <b-badge variant='primary' style='cursor: pointer;' @click='openList(s.listId)'><b-icon icon='arrow-right-circle'></b-icon> {{s.listName}}</b-badge>
              </template>
            </div>

            <hr class='m-0 p-0 mt-3'>
            <div class='p-1 pl-2'>
              <a href='#' @click="searchRes=[];searchTerm='';">Clear Search</a>
            </div>
          </div>
        </b-col>
        <b-col cols='1'>
          <b-spinner class='mt-2' small v-if='searching'></b-spinner>
        </b-col>
      <!-- <b-col cols='2'>
        <b-button size='sm' variant='warning' v-if='listFilter!=0' @click='clearListFilter()'>Show All Lists</b-button>
      </b-col> -->

    </b-row>
    <i v-if='guestData.length==0'>Please select a list from the dropdown above...</i>
    <div v-if='loadingList' class='p-5 text-center'>
      <h4>Loading list data, please be patient...</h4>
      <b-spinner></b-spinner>
    </div>
    <div
      v-for='(guest,gId) in guestData'
      :key="'guest-list-table-id-'+gId"
      class='mb-4'     
      v-else
    >      
      <b-table
        striped 
        outlined 
        bordered
        show-empty
        :filter="filter"  
        no-border-collapse  
        :fields='fields[gId]' 
        :items='guest' 
        hover
        head-variant='dark'
        class='my-2'
        ref='table' 
        sticky-header='1800px'         
        sort-by='rsvp'
        sort-desc
        :sort-compare='sortCompare'   
        @filtered='getFilterData'    
        @context-changed='contextChanged'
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
           | <a :href="'$root/cms/agenda/guest/'+row.item.userId">Agenda</a>)
          
          <div class='ml-3 mt-1 text-small' v-if='row.item.linkedGuest.userId'>
            <b-icon variant='primary' icon='arrow90deg-right' flip-v></b-icon>
            <b-icon scale='1.5' class='mx-2' icon='link' variant='primary'></b-icon> Linked to 
            <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.linkedGuest.userId" target='_blank'>
              <span v-if='row.item.linkedGuest.lastName.length>0'>{{row.item.linkedGuest.lastName}}, </span>{{row.item.linkedGuest.firstName}}
            </a>
          </div>          
        </template>

        <template #cell(invite)="row">          
          <template v-if='row.item.noTemplates && row.item.inviteEnabled'>
            <div class='w-100 text-center' v-if='!row.item.inviteEnabled' style='cursor: pointer;' @click='row.item.approveModal=true;'>
              <b-icon variant='danger' icon='`slash-ci`rcle' scale='1.2'></b-icon>              
              <small>
                <div class='mt-1 w-100 text-center lh-1'>
                  Invites Disabled
                </div>
              </small>
            </div>            
            <div v-else class='w-100 text-center'>
              <b-icon variant='danger' icon='exclamation-circle-fill' scale='1.2'></b-icon><br>
              <small>No template<br>assigned!</small>
            </div>
          </template>
          <template v-else-if='!row.item.inviteEnabled'>
            <div class='w-100 text-center' v-if='!row.item.inviteEnabled' style='cursor: pointer;' @click='row.item.approveModal=true;'>
              <b-icon variant='danger' icon='slash-circle' scale='1.2'></b-icon>              
              <small>
                <div class='mt-1 w-100 text-center lh-1'>
                  Invites Disabled
                </div>
              </small>
            </div> 
          </template>

          <template v-else>
            <div class='w-100 text-center' v-if='row.item.rsvpStatus==0' @click='row.item.confirmSend=true' style='cursor: pointer;'>                
              <b-icon scale='2' icon='person-plus'></b-icon>              
            </div>
            <div class='w-100 text-center' v-if='row.item.rsvpStatus==1'  
              @click='(row.item.inviteEnabled?row.item.confirmSend=true:null)' 
              :style="(row.item.inviteEnabled==1?'cursor: pointer;':'')">
              <b-icon scale='2' class='mr-2' icon='person-check-fill' variant='success' ></b-icon>
              
              <b-badge v-if='row.item.mailCount.invite>0' variant='success'>
                <b-icon scale='1.5' class='mx-1' icon='envelope'></b-icon>
                <span class=''>{{row.item.mailCount.invite}}</span>
              </b-badge>


            </div>
            <div class='w-100 text-center' v-if='row.item.rsvpStatus>1'>
            <!-- <div class='w-100 text-center' v-if='row.item.rsvpStatus>1'> -->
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
            v-if='row.item.rsvpStatus>2'             
          >
            <b-icon scale='2' icon='hand-thumbs-up'></b-icon>     
          </div>
        </template>

        <template #cell(bInterview)='row'>
          <div v-if='row.item.rsvpStatus==5' @click='openDetails(row.item.listId, row.item.userId, 6)' style='cursor: pointer;'>
          <!-- <div v-if='row.item.rsvpStatus==5' @click='openAgenda(row.item.userId)' style='cursor: pointer;'> -->
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-secondary="'No requests'" v-if='(!row.item.agendaInterview || row.item.agendaInterview==0) && !row.item.reqInt'>
              <b-icon scale='2' variant='dark' icon='mic'></b-icon>
            </div>
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-warning="'Request submitted, nothing booked'" v-else-if='(!row.item.agendaInterview || row.item.agendaInterview==0) && row.item.reqInt'>
              <b-icon scale='2' variant='warning' icon='mic'></b-icon>
            </div>
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-success="'At least 1 request booked.'" v-else>
              <b-icon scale='2' variant='success' icon='mic'></b-icon>
            </div>
          </div>
        </template>

                
        <template #cell(bMedia)='row'>
          <template v-if='row.item.rsvpStatus==5'>
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-secondary="'No requests'" v-if='(!row.item.agendaMedia || row.item.agendaMedia==0) && !row.item.reqCC' @click='openDetails(row.item.listId, row.item.userId, 5)' style='cursor: pointer;'>
            <!-- <div class='w-100 text-center' v-if='!row.item.agendaMedia || row.item.agendaMedia==0' @click='openAgenda(row.item.userId)' style='cursor: pointer;'> -->
              <b-icon scale='2' variant='dark' icon='camera-video'></b-icon>
            </div>
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-warning="'Media session requested, nothing booked'" v-else-if='(!row.item.agendaMedia || row.item.agendaMedia==0) && row.item.reqCC' @click='openDetails(row.item.listId, row.item.userId, 5)' style='cursor: pointer;'>
            <!-- <div class='w-100 text-center' v-if='!row.item.agendaMedia || row.item.agendaMedia==0' @click='openAgenda(row.item.userId)' style='cursor: pointer;'> -->
              <b-icon scale='2' variant='warning' icon='camera-video'></b-icon>
            </div>
            <div class='w-100 text-center' v-else v-b-popover.hover.bottom.v-success="'Media session booked.'" @click='openDetails(row.item.listId, row.item.userId, 5)' style='cursor: pointer;'>
            <!-- <div class='w-100 text-center' v-else @click='openAgenda(row.item.userId)' style='cursor: pointer;'> -->
              <b-icon scale='2' variant='success' icon='camera-video'></b-icon>
            </div>
          </template>
        
        </template>


        <template #cell(bPhoto)='row'>
          <template v-if='row.item.rsvpStatus==5'>
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-secondary="'Guest has no photo sessions booked'" v-if='row.item.agendaPhoto==0 && !row.item.hasPhotog' @click='openDetails(row.item.listId, row.item.userId,7)' style='cursor: pointer;'>
              <!-- <b-icon scale='2' variant='dark' shift-h='10' rotate='90' icon='slash-lg'></b-icon> -->
              <b-icon scale='2' variant='dark' icon='camera'></b-icon>
            </div>
            <div class='w-100 text-center' v-b-popover.hover.bottom.v-warning="'Guest has requested photo session'" v-else-if='row.item.hasPhotog ' @click='openDetails(row.item.listId, row.item.userId, 7)' style='cursor: pointer;'>
              <!-- <b-icon scale='2' variant='dark' shift-h='10' rotate='90' icon='slash-lg'></b-icon> -->
              <b-icon scale='2' variant='dark' icon='camera'></b-icon>
            </div>
            <div class='w-100 text-center' v-else v-b-popover.hover.bottom.v-success="'Guest has photo sessions booked'" @click='openDetails(row.item.listId, row.item.userId, 7)' style='cursor: pointer;'>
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
              <b-badge class='ml-2 px-2' variant='success' v-if='row.item.mailCount.welcome>0'>
                <b-icon scale='1.5' class='mx-1 mr-2' icon='envelope'></b-icon>
                {{row.item.mailCount.welcome}}
              </b-badge>
            </span>
            <div v-else>
              <b-icon icon='exclamation-diamond-fill' scale='2'></b-icon>
            </div>
            <!-- <b-popover 
              variant='light' 
              :target="'booking-'+row.item.listIndex+'-'+row.item.luIndex" 
              triggers='hover'
              placement='topright'
              fallback-placement='flip'
              offset='10'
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
              <template v-if="row.item._cellVariants.booking=='secondary'">
                Booking number and stateroom missing
              </template>
            </b-popover>  -->
          </div>     

          <b-modal lazy size='lg' v-model='row.item.showBooking' :title='row.item.guestNamePlain'>            

            <b-row class='w-100 my-2'>
              <b-col cols='4' class='left-col'>Reservation/Booking Number</b-col>
              <b-col cols='5'>
                <b-form-input @change='row.item.reservationNo.length==0?row.item.sendWelcome=false:null' v-model='row.item.reservationNo'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='4' class='left-col'>Secondary Reservation/Booking Number</b-col>
              <b-col cols='5'>
                <b-form-input @change='row.item.reservationNo2.length==0?row.item.sendWelcome=false:null' v-model='row.item.reservationNo2'></b-form-input>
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
                <b-form-checkbox v-if='row.item.allowWelcome' v-model='row.item.sendWelcome' :disabled='(row.item.reservationNo.length==0||row.item.stateroom.length==0)||visibleLists[row.item.listIndex].templateWelcome.length==0' :value='true' :unchecked-value='false'></b-form-checkbox>
                <b-alert variant='danger' v-if='visibleLists[row.item.listIndex].templateWelcome.length==0 && row.item.allowWelcome' show class='my-2'>
                  This list does not have a welcome letter template set!
                </b-alert>
                <b-alert variant='warning' v-if='!row.item.allowWelcome' show class='my-2'>
                  This list does not use welcome letters.
                </b-alert>
                
                <b-alert variant='warning' v-if='(row.item.reservationNo.length==0||row.item.stateroom.length==0)||visibleLists[row.item.listIndex].templateWelcome.length==0' show class='my-2'>
                  In order to send welcome letters, at least one reservation/Booking number is required, as is the stateroom.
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
                No flight requested by guest
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if='row.item.flightStatus==1'>
                Flight confirmation number needed
                <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_self">Open Details</a>
              </template>
              <template v-if='row.item.flightStatus==2'>
                Flight confirmed!
              </template>
            </b-popover> 
          </div>
        </template>

        <template #cell(bImmersion)='row'>
          <div 
            :id="'imm-'+row.item.listIndex+'-'+row.item.luIndex" 
            v-if='row.item.rsvpStatus==5' 
            class='w-100 text-center'
            @click='(row.item.irStatus>0?openDetails(row.item.listId, row.item.userId, 4):null)' 
            :style="(row.item.irStatus>0?'cursor: pointer;':'')"
          >
            <b-icon 
              v-if='row.item.irStatus==0'
              scale='2' 
              icon='list-check'
            ></b-icon>              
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

        <template #modal-footer="{ok,cancel}">
          <b-button size='sm' variant='primary' @click="approveGuest(gId,row.index); ok();">
            Update{{(row.item.sendWelcome?' & Send Welcome':'')}}
          </b-button>
          <b-button size='sm' variant='secondary' @click="cancel();">Cancel</b-button>
        </template>

      </b-table>
      <b-row class='w-100 my-2'>
        <b-col cols='4' class='pt-1'>
          <b-button class='micro-button' v-if="acl.userLevel=='ADM'" :disabled='inviteEligible[gId]==0' variant='primary' @click='inviteAll(gId)'>
            Invite Elig.
          </b-button>
          <b-button v-if="visibleLists[gId].allowRsvp==1 && acl.userLevel=='ADM'" class='micro-button'  :disabled='reInviteEligible[gId]==0' variant='primary' @click='inviteAll(gId,true)'>
            Re-Invite Elig.
          </b-button>
          <b-button class='micro-button' variant='success' @click="openLink('$root/cms/add-guest?listId='+visibleLists[listSelected].listId)">Add Guest</b-button>
          <b-button  v-if="acl.userLevel=='ADM'" class='micro-button' variant='success' @click="openLink('$root/cms/import-guests?listId='+visibleLists[listSelected].listId)">Import Guests</b-button>
        </b-col>
        <b-col cols='6' class='pt-2'>
          {{(guestData[gId].length)}} Guest{{(guestData[gId].length==1?'':'s')}} on this list
          <template v-if='filter && filter.length>0'>
            (of which {{filteredCt}} filtered results are showing)
          </template>
        </b-col>
      </b-row>
    </div>

HTML;