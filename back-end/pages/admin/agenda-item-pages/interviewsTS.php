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
  $shipId=$adminData->ship->shipId;
  $sql="SELECT * FROM interview_requests WHERE shipId=$shipId";
  $irRes=$Core->query($sql);
  $ir=array();
  $irData=$adminData->ship->irData;
  $valid=array();

  while($req=$irRes->fetch_object()){
    $req->timeSubmitted=date('D. M y Y \a\t g:iA',strtotime($req->timeSubmitted));
    $req->userId=intval($req->userId);
    $req->refId=intval($req->refId);
    $req->listId=intval($req->listId);
    $req->irAngle=legacy_utf8($req->irAngle);
    if($req->booked==""){
      $req->booked="[]";
    }
    if($req->rejected==""){
      $req->rejected="[]";
    }
    $req->booked=json_decode($req->booked);
    $req->rejected=json_decode($req->rejected);
    $req->irSelected=json_decode($req->irSelected);    
    unset($req->shipId);
    
    foreach($guests as $key=>$item){
      if($item->userId==$req->userId){
        $item->interviewRequest[]=$req;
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
      $key=intval($key);
      $guests[$key]->agenda=$agenda;
    }
  }
  
  $pageData=<<<HTML

    <h3>Interview Requests & Scheduling for {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</h3>
    <h5><i>{{ship.shipName}}</i></h5>

    <b-card
      v-for='(int,intId) in interviewList'
      :key="'int-row-id-'+intId"
      :title='ship.irData[intId].title'
      class='my-4'
    >
      <b-row class='w-100 my-2'>
        <b-col cols='3'>
          <b-form-input placeholder='Filter by guest name or email' @keypress='intCurrentPage[intId]=1' v-model='intFilter[intId]'></b-form-input>
        </b-col>
        <b-col cols='2'>
          <b-form-select v-model='intPerPage[intId]'>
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
            v-if='interviewList.length>5'
            v-model="intCurrentPage[intId]"
            :total-rows="interviewList.length"
            :per-page="intPerPage[intId]"
            last-number
            first-number
            size="sm"
            class="my-0"
          ></b-pagination>
        </b-col>
      </b-row>
      <b-row class='w-100'>
        <b-col cols='12'>
          <b-button class='micro-button' :disabled='int.length==0' variant='primary' @click='downloadInt(intId,false)'>Download Requests</b-button>
          <b-button class='micro-button' :disabled='int.length==0' variant='primary' @click='downloadInt(intId,true)'>Download Scheduled</b-button>
        </b-col>
      </b-row>
      <b-table
        :items='interviewList[intId]'
        :fields='interviewFields'
        striped 
        outlined 
        bordered
        show-empty
        :filter="intFilter[intId]"  
        no-border-collapse  
        hover
        head-variant='dark'
        class='my-2'
        ref='table'
        :per-page="intPerPage[intId]"
        :current-page="intCurrentPage[intId]"  
        sticky-header='600px'     
        empty-filtered-html='<i>There are no interview requests matching this filter. Try using a less-restrictive filter</i>'
        empty-html='<i>There are no interview requests for this sailing</i>'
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

        <template #cell(angle)='row'>
          <div style='max-width: 500px;'>
            <template v-if='row.item.angle.length>250'>
              <div class='mb-2'>
                {{row.item.angle.substring(0,249)}}<b-badge variant='primary' @click='row.item.showMore=true' style='cursor: pointer;'>... Read More</b-badge>
              </div>
              <b-modal v-model='row.item.showMore' ok-only :title="'Angle for '+row.item.guestName">
                <template v-if='showHighlight'>
                  {{row.item.angle.substr(0,249)}}<span class='highlit'>{{row.item.angle.substr(249)}}</span>
                </template>
                <template v-else>
                  {{row.item.angle}}
                </template>
                <template #modal-footer='{ok}'>
                  <b-form-checkbox :value='true' :unchecked-value='false' v-model='showHighlight'> Highlight revealed text</b-form-checkbox>
                  <b-button size='sm' variant='primary' @click='ok()'>Close</b-button>
                </template>
              </b-modal>
            </template>
            <template v-else>
              {{row.item.angle}}
            </template>
          </div>
        </template>

        <template #cell(actions)='row'>
          
          <b-button class='micro-button' variant='success' disabled v-if='row.item.booked==1'>Booked!</b-button>
          <b-button class='micro-button' variant='warning' v-else-if='row.item.rejected' @click='row.item.showUnReject=true'>Rejected</b-button>
          <template v-else>
            <b-button class='micro-button' variant='primary' @click='row.item.showBooking=true'>Book</b-button>
            <b-button class='micro-button' variant='danger' @click='row.item.showReject=true'>Reject</b-button>
          </template>
          <b-button variant='info' class='micro-button' :disabled='Object.keys(row.item.agenda).length==0' @click='row.item.showAgenda=true'>View Agenda</b-button>
          <b-modal v-model='row.item.showAgenda' lazy size='lg' ok-only :title="'Full agenda for '+row.item.guestName">   
            <b-tabs class='admin-tabs'>
              <b-tab
                v-for='(d,dLab) in row.item.agenda'
                :key="'dg-agenda-'+intId+'-'+row.item.index+'-'+dLab"
                :title='dLab'
                style='max-height: 400px; overflow-y: scroll;'
              >
                <div
                  v-for='(agenda,agendaId) in d'
                  :key="'agenda-'+intId+'-'+row.item.index+'-'+agendaId"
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

          <b-modal v-model='row.item.showBooking' lazy size='lg' ok-only :title="'Interview Booking Agenda Item for '+row.item.guestName">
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
                    :key="'int-agenda-loc-'+locId+'-'+intId+'-'+row.index"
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
                  <b-button size='sm' variant='success' :disabled='row.item.isBooking' @click='bookInterview(row)'>
                    <b-spinner small v-if='row.item.isBooking' class='mr-2'></b-spinner>
                    Book Interview
                  </b-button>
                  <b-button size='sm' variant='secondary' @click='ok()'>Cancel</b-button>
                </b-col>
              </b-row>
            </template>
          </b-modal>

          <b-modal v-model='row.item.showReject' lazy size='sm' ok-only :title='row.item.guestName'>
            Are you sure you want to reject this interview request?
            <template #modal-footer='{ok}'>
              <b-button size='sm' variant='warning' @click='rejectRequest(row.item.guestIndex,row.item.intIndex,row.item.refId,row.item.request);ok();'>Reject Request</b-button>
              <b-button size='sm' variant='primary' @click='ok()'>Cancel</b-button>
            </template>
          </b-modal>

          <b-modal v-model='row.item.showUnReject' lazy size='sm' ok-only :title='row.item.guestName'>
            Are you sure you want to un-reject this interview request?
            <template #modal-footer='{ok}'>
              <b-button size='sm' variant='warning' @click='unRejectRequest(row.item.guestIndex,row.item.intIndex,row.item.refId,row.item.request);ok();'>Un-reject Request</b-button>
              <b-button size='sm' variant='primary' @click='ok()'>Cancel</b-button>
            </template>
          </b-modal>
        
        </template>
      </b-table>
    </b-card>

HTML;