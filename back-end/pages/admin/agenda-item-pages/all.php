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

  // if($Core->userId==1){
    foreach($guests as $index=>$guest){    
      $userId=intval($guest->userId);
      $sql=<<<SQL
        SELECT firstName, lastName, emailAddress FROM users WHERE userId=$userId
SQL;
      if($user=$Core->query($sql)->fetch_object()){      
        // var_dump($user); echo "<br><br>";
        $guests[$index]->user->firstName=legacy_utf8($user->firstName);
        $guests[$index]->user->lastName=legacy_utf8($user->lastName);
        $guests[$index]->user->emailAddress=$user->emailAddress;        
      }else{
        unset($guests[$index]);
      }
    }
    // $Core->pre_dump($guests);
    // die();
    // $Core->pre_dump($guests);
    // die();
  // }
  usort($guests, function($a, $b) {
    return $a->user->lastName <=> $b->user->lastName;
  });

  $pageData=<<<HTML
    <h4>All Agenda Items for Sailing {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</h4>
    <b-row class='w-100 my-2'>
      <b-col cols='3'>
        <b-form-input placeholder='Filter by guest name or email' @keypress='currentPage=1' v-model='guestFilter'></b-form-input>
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
      <b-col cols='3'>
        <b-pagination
          v-if='agendaTable.length>5'
          v-model="currentPage"
          :total-rows="agendaTable.length"
          :per-page="perPage"
          last-number
          first-number
          size="sm"
          class="my-0"
        ></b-pagination>
      </b-col>
      <b-col cols='4'>
        <!-- <b-button size='sm' variant='primary' @click='downloadAllAgendas'>Download All Agendas as PDF</b-button> -->
      </b-col>
    </b-row>
    <b-table
      :items='agendaTable'
      :fields='fields'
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
      :per-page="perPage"
      :current-page="currentPage"  
      sticky-header='600px'
      empty-filtered-html='<i>There are no agenda items for this sailing matching this filter. Try using a less-restrictive filter</i>'
      empty-html='<i>There are no agenda items for this sailing</i>'
    >

      <template #cell(guestName)='row'>
        <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target='_blank'>{{row.item.guestName}}</a>
      </template>
      
      <template #cell(email)='row'>
        <a :href="'mailto:'+row.item.email">{{row.item.email}}</a>
      </template>

      <template #cell(actions)='row'>
        <div class='w-100 text-center'>
          <b-button class='micro-button' variant='info' @click='printAgenda(row)'>Download Agenda as PDF</b-button>        
          <b-button class='micro-button' variant='primary' @click='getAgenda(row)'>Show Agenda</b-button>        
          <b-button class='micro-button' variant='primary' @click="openLink('$root/cms/agenda/guest/'+row.item.userId)">Edit Agenda</b-button>
        </div>
        <b-modal v-model='row.item.showAgenda' lazy size='lg' ok-only :title="'Full agenda for '+row.item.guestName">   
          <b-tabs class='admin-tabs'>
            <b-tab
              v-for='(d,dLab) in agendaTable[row.item.guestIndex].agenda'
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
            <b-button size='sm' variant='info' @click='printAgenda(row)'>Download as PDF</b-button>
            <b-button size='sm' variant='secondary' @click='ok'>Close</b-button>
          </template>
        </b-modal>
      </template>

    </b-table>

HTML;

function CleanAgendaItem($item){
  $item->agendaId=intval($item->agendaId);
  $item->locationId=intval($item->locationId);
  $item->agendaType=intval($item->agendaType);
  $item->userId=intval($item->userId);
  $item->sailingId=intval($item->sailingId);
  $item->shipContext=intval($item->shipContext);
  $item->diningFlag=intval($item->diningFlag);
  $item->diningGroup=intval($item->diningGroup);
  $item->shipId=intval($item->shipId);
  $item->listId=intval($item->listId);
  $item->timeStartF=date('M. j \f\r\o\m g:ia \t\o ', strtotime($item->timeStart)).date('g:ia',strtotime($item->timeEnd));
  $item->fullTimeF=date('g:ia', strtotime($item->timeEnd));
  $item->agendaDate=date('M. j', strtotime($item->timeStart));
  return $item;
}