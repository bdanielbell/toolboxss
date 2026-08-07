<?php 

  $shipId=$adminData->ship->shipId;
  $sql="SELECT * FROM photography WHERE shipId=$shipId";
  $irRes=$Core->query($sql);
  $ir=array();
  $irData=$adminData->ship->irData;
  $valid=array();

  while($req=$irRes->fetch_object()){
    $req->timeSubmitted=date('D. M y Y \a\t g:iA',strtotime($req->timeSubmitted));
    $req->userId=intval($req->userId);
    $req->refId=intval($req->refId);
    $req->listId=intval($req->listId);
    $req->booked=intval($req->booked);
    $req->rejected=intval($req->rejected);
    unset($req->shipId);
    
    foreach($guests as $key=>$item){
      if($item->userId==$req->userId){
        $item->photography[]=$req;
        $guests[$key]=$item;
        $valid[]=$key;
      }
    }
  }

  foreach($guests as $key=>$item){
    if(!in_array($key,$valid)){
      unset($guests[$key]);
    }else{
      foreach($lists as $list){
        if($item->listId==$list->listId){
          $guests[$key]->listName=$list->listName;
          break;
        }
      }    
      $agenda=$Core->GetUserAgenda($item->userId,$sailId,$shipId);      
      $guests[$key]->agenda=$agenda;
    }
  }
  
  $pageData=<<<HTML

    <h3>Photography Requests & Scheduling for {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</h3>
    <h5><i>{{ship.shipName}}</i></h5>

    <b-row class='w-100 my-2'>
      <b-col cols='3'>
        <b-form-input placeholder='Filter by guest name or email' @keypress='pCurrentPage=1' v-model='pFilter'></b-form-input>
      </b-col>
      <b-col cols='2'>
        <b-form-select v-model='pPerPage'>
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
          v-if='photoList.length>5'
          v-model="pPerPage"
          :total-rows="photoList.length"
          :per-page="pPerPage"
          last-number
          first-number
          size="sm"
          class="my-0"
        ></b-pagination>
      </b-col>
    </b-row>
    <b-table
      :items='photoList'
      :fields='photoFields'
      striped 
      outlined 
      bordered
      show-empty
      :filter="pFilter"  
      no-border-collapse  
      hover
      head-variant='dark'
      class='my-2'
      ref='table'
      :per-page="pPerPage"
      :current-page="pCurrentPage"  
      sticky-header='600px'     
      empty-filtered-html='<i>There are no photography requests matching this filter. Try using a less-restrictive filter</i>'
      empty-html='<i>There are no photography requests for this sailing</i>'
    >

      <template #cell(guestName)='row'>
        <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target='_blank'>{{row.item.guestName}}</a>
      </template>

      <template #cell(email)='row'>
        <a :href="'mailto:'+row.item.email">{{row.item.email}}</a>
      </template>

      <template #cell(list)='row'>
        <a :href="'$root/cms/lists?listid='+row.item.listId" target='_blank'>{{row.item.listName}}</a>
      </template>


      <template #cell(requestDetails)='row'>
        <div style='max-width: 500px;'>
          <div v-if='row.item.photo.details.length>250'>
            <div class='mb-2'>
              {{row.item.photo.details.substr(0,249)}} <b-badge variant='primary' @click='row.item.showReadMore=true' style='cursor: pointer;'>... Read More</b-badge>
            </div>
          </div>
          <div v-else>
            {{row.item.photo.details}}
          </div>           
        </div>
        <b-modal v-model='row.item.showReadMore' ok-only :title="'Request Details for '+row.item.guestName">
          <template v-if='showHighlight'>
            {{row.item.photo.details.substr(0,249)}}<span class='highlit'>{{row.item.photo.details.substr(249)}}</span>
          </template>
          <template v-else>
            {{row.item.photo.details}}
          </template>
          <template #modal-footer='{ok}'>
            <b-form-checkbox :value='true' :unchecked-value='false' v-model='showHighlight'> Highlight revealed text</b-form-checkbox>
            <b-button size='sm' variant='primary' @click='ok()'>Close</b-button>
          </template>          
        </b-modal>
      </template>

      <template #cell(actions)='row'>
        <b-button variant='success' class='micro-button' disabled v-if='row.item.photo.booked==1'>Booked!</b-button>  
        <b-button variant='primary' class='micro-button' v-if='row.item.photo.booked==0 && row.item.photo.rejected==0' @click='row.item.showBooking=true'>Book</b-button>
        <b-button 
          :variant="row.item.photo.rejected==1?'danger':'warning'"
          class='micro-button' 
          v-if='row.item.photo.booked==0'
          @click='row.item.showRejectToggle=true'
        >
          {{row.item.photo.rejected==1?'Rejected':'Reject'}}
        </b-button>        
        <b-button variant='info' class='micro-button' @click='row.item.showAgenda=true'>Show Agenda</b-button>

        <b-modal v-model='row.item.showBooking' lazy size='lg' ok-only :title="'Photography Booking Agenda Item for '+row.item.guestName">
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Title</b-col>
            <b-col cols='9'>
              <b-form-input v-model='row.item.bookTitle'></b-form-input>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Location</b-col>
            <b-col cols='9'>
              <b-form-select v-model='row.item.bookLocation'>
                <b-form-select-option
                  v-for='(loc,locId) in locations'
                  :key="'int-agenda-loc-'+locId+'-'+row.index"
                  :value='loc.locationId'
                >
                  {{loc.locationName}}
                </b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Interview Date</b-col>
            <b-col cols='5'>
              <b-form-datepicker 
                :min='sailing.sailingDateStart' 
                :max='sailing.sailingDateEnd' 
                v-model='row.item.bookDate'
              ></b-form-datepicker>
            </b-col>
          </b-row>
          
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Interview Time</b-col>
            <b-col cols='3' class='mr-0 pr-0'>
              <b-form-timepicker
                v-model='row.item.bookTime'
                :minutes-step='15'
                class='mr-0 pr-0'
              ></b-form-timepicker>
            </b-col>
            <b-col cols='1' class='pt-2 text-center mx-0 px-0'>to</b-col>
            <b-col cols='3' class='ml-0 pl-0'>
              <b-form-timepicker
                class='ml-0 pl-0'
                v-model='row.item.bookTimeEnd'
                :minutes-step='15'
              ></b-form-timepicker>
            </b-col>
          </b-row>

          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Additional Details</b-col>
            <b-col cols='9'>
              <b-form-textarea rows='4' max-rows='8' v-model='row.item.bookNotes'></b-form-textarea>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'></b-col>
            <b-col cols='9'>
              <b-alert v-if='row.item.bookErr.length>0' v-html='row.item.bookErr' show variant='danger'></b-alert>
            </b-col>
          </b-row>
          
          <template #modal-footer='{ok}'>
            <b-row class='w-100'>
              <b-col cols='6' class='text-left'>
                <b-button variant='info' size='sm' @click='row.item.showAgenda=true'>{{row.item.firstName}}'s Agenda</b-button>
              </b-col>
              <b-col cols='6' class='text-right'>
                <b-button size='sm' variant='success' :disabled='row.item.isBooking' @click='bookPhoto(row)'>
                  <b-spinner small v-if='row.item.isBooking' class='mr-2'></b-spinner>
                  Book Photo Session
                </b-button>
                <b-button size='sm' variant='secondary' @click='ok()'>Cancel</b-button>
              </b-col>
            </b-row>
          </template>
        </b-modal>

        <b-modal v-model='row.item.showRejectToggle' :title="'Photography Request for '+row.item.guestName">
          <template v-if='row.item.photo.rejected==1'>
            Are you sure you want to un-reject this guest's photography request? Continuing will not automatically 
            approve or book the request, it will simply remove the rejection status, and allow the request to be booked.
          </template>
          <template v-else>
            Are you sure you want to reject this request? Continuing will not remove the request, it will simply mark 
            it as rejected and prevent it from being booked (this action can be undone).
          </template>
          <template #modal-footer='{ok}'>
            <b-button 
              size='sm' 
              :variant="row.item.photo.rejected==1?'success':'warning'"
              @click="photoReject(row.index, row.item.guestIndex, row.item.photoIndex, row.item.photo.refId, (row.item.photo.rejected==1?false:true))"
            >
              {{(row.item.photo.rejected==1?'Remove Rejection':'Reject Request')}}
            </b-button>
            <b-button size='sm' variant='secondary' @click='ok'>Cancel</b-button>
          </template>
        </b-modal>

        <b-modal v-model='row.item.showAgenda' lazy size='lg' ok-only :title="'Full agenda for '+row.item.guestName">   
          <b-tabs class='admin-tabs'>
            <b-tab
              v-for='(d,dLab) in guests[row.item.guestIndex].agenda'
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
                  <br><b-icon icon='exclamation-octagon' class='mx-2'></b-icon>{{agenda.itemType}}
                <!-- </small> -->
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

    </b-table>


HTML;