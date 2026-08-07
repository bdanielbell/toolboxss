<?php

  $shipsEvents=<<<HTML
  <div>
    <b-card no-body class="mb-1" >
      <b-card-header header-tag="header" class="p-1" role="tab">
        <b-button block v-b-toggle.accordion-1 variant="secondary">Ships</b-button>
      </b-card-header>
      <!-- <b-collapse id="accordion-1" :visible='admCurrentShip.length==0' accordion="my-accordion" role="tabpanel"> -->
        <b-card-body>
          <b-row class='w-100 my-2'>
            <b-col 
              cols='12' lg='2'
              v-for='(ship,shipId) in ships'
              :key="'ship-list-item-id-'+shipId"
              v-if='admShipContext==ship.shipId || admShipContext<1'
            >
              <b-card
                
                :img-src="ship.shipData.icon==0?'$root/images/coming-soon-icon.jpg':'$root/images/ships/'+ship.shipData.folder+'/icons/'+ship.shipData.icon"
                img-alt="Image"
                img-top
                tag="article"
                style="max-width: 20rem;"
                class="mb-2 h-100 text-center"
                
                >
                <h4 v-if="acl.userLevel=='ADM'"><a :href="'$root/cms/ship/edit/'+ship.shipId" target='_self'>{{ship.shipName}}</a></h4>
                <h4 v-else>{{ship.shipName}}</h4>
                <b-button class='w-100 my-1 micro-button' variant="warning" v-if='ship.shipId!=admShipContext' @click='setShipContext(ship.shipId)'>Set Current Ship</b-button>
                <b-button class='w-100 my-1 micro-button' v-if="acl.userLevel=='ADM'" variant="primary" @click='openLink("$root/cms/ship/edit/"+ship.shipId+"/3")'>Manage Immersions</b-button>
                <b-button class='w-100 my-1 micro-button' v-if="acl.userLevel=='ADM'" variant="primary" :disabled='admShipContext!=ship.shipId' @click='agendaShip()'>Shipwide Agenda Items</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="aclFilter('export')" @click="exportAllShip(ship)">Export All</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="acl.userLevel=='ADM'" @click="exportEmmaShip(ship)">Export EMMA</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="acl.userLevel=='ADM' || acl.userLevel=='EXE'" @click="exportAllImmReq(ship)">Export All Imm. Req.</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="acl.userLevel=='ADM'" @click="exportPSS(ship)">Post-Sailing Statistics</b-button>
                <!-- <b-button class='w-100 my-1' variant="primary" @click='manageShip(ship.shipId)'>Manage</b-button> -->
              </b-card>
            </b-col>
            <b-col 
              cols='12' lg='2'
              v-if="((admShipContext<1 ||  ships.length==1) && acl.userLevel=='ADM')"
            >
              <b-card
                title="Add a new Ship"
                style="max-width: 20rem;"
                class="p-auto text-center h-100"
                img-src='$root/images/cms/new-ship.jpg'                
                >
                  <b-button class='w-100 micro-button' variant="success" @click='addShip'>Add Ship</b-button>
              </b-card>
            </b-col>
            
          </b-row>


        </b-card-body>
      <!-- </b-collapse> -->
    </b-card>

    <b-card no-body class="mb-1" v-if='admCurrentShip.shipId>0'>
      <b-card-header header-tag="header" class="p-1" role="tab">
        <b-button block v-b-toggle.accordion-2 variant="secondary">Sailings</b-button>
      </b-card-header>
      <!-- <b-collapse id="accordion-2" :visible='admCurrentShip.length!=0' accordion="my-accordion" role="tabpanel"> -->
        <b-card-body>
          <h3 v-if='admCurrentShip.length==0'>Select a Ship!</h3>
          <h3 v-else>Showing sailings for <i>{{admCurrentShip.shipName}}</i></h3>
          <b-row class='w-100 my-2'>
            <b-col 
              cols='12' lg='3'
              v-for='(sailing,sailingId) in sailings'
              :key="'sail-list-item-id-'+sailingId"
            >
              <b-card
                style="max-width: 20rem;"
                class="mb-2"
                >
                <h4 v-if='admCurrentShip.length==0' class='mb-0'><i>{{sailing.shipData.shipName}}</i></h4>
                <div class='adm-link-click mb-2' @click='setShipContext(sailing.shipData.shipId)' v-if='admCurrentShip.length==0'>Set as current ship</div>
                <div class='adm-card-title'>
                  <b-icon icon='calendar3' class='mr-2'></b-icon>
                  {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}
                  <!-- <a href="#" @click='currentSailing=sailing.sailingId; adminTab=1'>{{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</a> -->
                </div>
                <div class='adm-card-subtitle'>
                  Sailing from {{sailing.sailingLocation}}
                </div>
                
                <hr>
                <!-- <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' @click='currentSailing=sailing.sailingId; adminTab=1'>Set Current Sailing</b-button>                 -->
                <b-button v-if="acl.userLevel=='ADM'" class='w-100 my-1 micro-button' variant="primary" size='sm' @click='editEvent(sailing.sailingId)'>Edit Sailing</b-button>                
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' @click="openLink('$root/cms/bookings/'+sailing.sailingId)">Bookings</b-button>
                <b-button class='w-100 my-1 micro-button'  v-if="acl.userLevel=='ADM'" variant="primary" size='sm' @click="openLink('$root/cms/agenda/event/'+sailing.sailingId)">Sailingwide Agenda Items</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' @click="openLink('$root/cms/agenda-items/all/'+sailing.sailingId)">All Agendas</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="aclFilter('immersions')" @click="openLink('$root/cms/agenda-items/immersion/'+sailing.sailingId)">Immersion Attendance & Scheduling</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="aclFilter('interviews')" @click="openLink('$root/cms/agenda-items/interviews/'+sailing.sailingId)">Interview Requests</b-button>
                <!-- <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="aclFilter('interview')" @click="openLink('$root/cms/agenda-items/photography/'+sailing.sailingId)">Photography Requests</b-button> -->
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="aclFilter('dining')" @click="openLink('$root/cms/dining/'+sailing.sailingId)">Dining</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' v-if="aclFilter('export')" @click="exportAllSailing(sailing)">Export All</b-button>
                <b-button class='w-100 my-1 micro-button' variant="primary" size='sm' @click="openLink('$root/cms/agenda-items/checkins/'+sailing.sailingId)">Manage Check-Ins & Walk-Ins</b-button>
                <!-- <b-button class='w-100 my-1' variant="primary" size='sm' @click='manageEvent(sailing.sailingId)'>Manage</b-button> -->
              </b-card>
            </b-col>
            <b-col cols='12' lg='3'>
            <b-card
                v-if="acl.userLevel=='ADM'"
                title="Add a new Sailing"
                style="max-width: 20rem; padding-top: 10px;"
                class="p-auto text-center h-100"                                      
                >    
                  <hr>
                  <b-button class='w-100' size='sm' variant="success" @click='addEvent()'>Add Sailing</b-button>
              </b-card>
            </b-col>
          </b-row>
        </b-card-body>
      <!-- </b-collapse> -->
    </b-card>
  </div>


HTML;