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
  $sailId=$sailing->sailingId;
  $sql="SELECT * FROM listusers WHERE shipId=$shipId";

  $guests=array();
  $luRes=$Core->query($sql);
  $ciTotal=0;
  while($lu=$luRes->fetch_object()){
    $sailingId=$lu->sailingId;
    $sailingId=json_decode($sailingId);
    if(in_array($sailId, $sailingId)){
     $user=$Core->query("SELECT firstName, lastName, emailAddress FROM users WHERE userId={$lu->userId}")->fetch_object();
     $lu->user=$user;
     $lu->user->firstName=legacy_utf8($lu->user->firstName);     
     $lu->user->lastName=legacy_utf8($lu->user->lastName);
     $lu->listName=$Core->query("SELECT listName FROM lists WHERE listId={$lu->listId}")->fetch_object()->listName;
     $lu->listId=intval($lu->listId);
     $lu->checkedIn=intval($lu->checkedIn);
     $lu->refId=intval($lu->refId);
     $lu->stateroom=legacy_utf8($lu->stateroom);
     $lu->departureAirport=legacy_utf8($lu->departureAirport);
     $lu->arrivalAirport=legacy_utf8($lu->arrivalAirport);
     $lu->addInfo=legacy_utf8($lu->addInfo);
     $lu->arrivalTime=legacy_utf8($lu->arrivalTime);
     $lu->flightNumber=legacy_utf8($lu->flightNumber);
     $lu->departureTime=legacy_utf8($lu->departureTime);
     if($lu->checkedIn==1){
      $guests[]=$lu;
     }
     $ciTotal++;
    }
  }
  
  $sql="SELECT * FROM walkins WHERE shipId=$shipId";
  $walkRes=$Core->query($sql);
  while($walk=$walkRes->fetch_object()){
    $walk->refId=intval($walk->refId);
    unset($walk->shipId);
    $walkIns[]=$walk;
  }

  

  $pageData=<<<HTML

    <h3>Check-Ins/Walk-Ins for {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</h3>
    <h5><i>{{ship.shipName}}</i></h5>

    <b-row class='w-100 my-2'>
      <b-col cols='3'>
        <b-form-input placeholder='Filter by guest name or email' @keypress='pCurrentPage=1' v-model='pFilter'></b-form-input>
      </b-col>

    </b-row>

    <h4 class='mt-4'>Check-Ins</h4>
    Total Shown: {{checkList.length}} / $ciTotal
    <b-table
      :items='checkList'
      :fields='checkinFields'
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
      sticky-header='600px'     
      empty-filtered-html='<i>There are no guests matching this filter. Try using a less-restrictive filter</i>'
      empty-html='<i>There are no guests for this sailing</i>'
      sort-by='lastName'
      sort-asc
    >


      <template #cell(lastName)='row'>
        <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target="_blank">{{row.item.lastName}}</a>
      </template>
      <template #cell(emailAddress)='row'>
        <a :href="'mailto:'+row.item.emailAddress">{{row.item.emailAddress}}</a>
      </template>

      <template #cell(list)='row'>
        <a :href="'$root/cms/lists?listid='+row.item.listId" target='_blank'>{{row.item.listName}}</a>
      </template>


      <template #cell(status)='row'>

      </template>

    </b-table>


    <h4 class='mt-4'>Walk-Ins</h4>
    Total Shown: {{walkList.length}}
    <b-table
      :items='walkList'
      :fields='walkinFields'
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
      sticky-header='600px'     
      empty-filtered-html='<i>There are no guests matching this filter. Try using a less-restrictive filter</i>'
      empty-html='<i>There are no guests for this sailing</i>'
      sort-by='lastName'
      sort-asc
    >


      <template #cell(emailAddress)='row'>
        <a :href="'mailto:'+row.item.emailAddress">{{row.item.emailAddress}}</a>
      </template>

      <template #cell(list)='row'>
        <a :href="'$root/cms/lists?listid='+row.item.listId" target='_blank'>{{row.item.listName}}</a>
      </template>


      <template #cell(status)='row'>

      </template>

    </b-table>


HTML;