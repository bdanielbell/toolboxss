<?php

  $listTab=<<<HTML

    <b-row class='w-100 m-2'>
      <b-col 
        v-for='(list,listId) in visibleLists'
        :key="'acp-card-list-id-'+listId"              
        cols='12' lg='3'
        v-if="(currentSailing==0||list.sailingId.includes(currentSailing)) && (acl.userLevel!='LST' || (acl.userLevel=='LST' && acl.listAssignments.includes(list.listId)))"
      >
        <b-card class='mb-3'>
          <b-row class='w-100'>
            <b-col cols='2' class='text-right pt-1'>
              <b-icon icon='list-check' scale='2' variant='dark'></b-icon>
            </b-col>
            <b-col cols='10'>
              <div v-if='list.rsvpTotal>0' class='list-link' @click="focusNewList(list.listId)">{{list.listName}}</div>
              <div v-else class='list-link-null'>{{list.listName}}</div>


            </b-col>
          </b-row>
              <b-badge variant='primary'
                v-for='(sailing,sId) in sailings'
                :key="'sailing-id-struct-id-'+sId"
                v-if='list.sailingId.includes(sailing.sailingId)'
                class='w-100 pt-1'
              >
                <span style='font-size: 12px;'>{{sailing.sailingLocation}}: {{sailing.sailingDateStartS}} to {{sailing.sailingDateEndS}}</span>
              </b-badge>
              <div class='mt-1 small-text'>
                <b-row class='w-100'>
                  <b-col cols='8' class='text-right'><b>Total Invitees</b></b-col>
                  <b-col cols='4'><b>{{list.rsvpTotal}}</b></b-col>
                </b-row>
                <b-row class='w-100'>
                  <b-col cols='8' class='text-right'>RSVP Yes</b-col>
                  <b-col cols='4'>{{list.rsvpYes}}</b-col>
                </b-row>
                <b-row class='w-100'>
                  <b-col cols='8' class='text-right'>RSVP No</b-col>
                  <b-col cols='4'>{{list.rsvpNo}}</b-col>
                </b-row>
                <b-row class='w-100'>
                  <b-col cols='8' class='text-right'>RSVP No Response</b-col>
                  <b-col cols='4'>{{list.rsvpNR}}</b-col>
                </b-row>
              </div>
          
          <hr>
          <b-button class='micro-button w-100' v-if="acl.userLevel=='ADM'" variant='primary' @click="openLink('$root/cms/lists?listid='+list.listId)">Edit List Settings</b-button>
          <b-button class='micro-button w-100' variant='primary'  :disabled="!admCurrentShip.shipData.modules.agenda.enabled" @click="openLink('$root/cms/agenda/list/'+list.listId)">List wide Agenda Items</b-button>
          <b-button class='micro-button w-100' variant='primary' :disabled="acl.userLevel!='ADM'" @click="openLink('$root/cms/import-guests?listId='+list.listId)">Import Guests</b-button>
          <b-button class='micro-button w-100' variant='primary' @click="openLink('$root/cms/add-guest?listId='+list.listId)">Add Guests</b-button>
          <!-- <b-button class='micro-button w-100' variant='primary' @click="openLink('$root/cms/add-guest?listId='+list.listId)">Add Guests</b-button> -->
          <b-button class='micro-button w-100' variant='primary' :disabled='list.rsvpTotal==0' @click='focusNewList(list.listId)'>Manage Guests</b-button>          
          <b-button class='micro-button w-100' variant='primary' :disabled='list.rsvpTotal==0 || !admCurrentShip.shipData.modules.agenda.enabled' @click="printAgendas(list.listId)">Print Agendas</b-button>
          <b-button class='micro-button w-100' variant='primary' :disabled='list.rsvpTotal==0' @click='exportList(list.listId)'>Export List</b-button>
          <b-button class='micro-button w-100' v-if="acl.userLevel=='ADM'" variant='primary' :disabled='list.rsvpTotal==0 || list.allowToolbox==0' @click='exportEmma(list.listId)'>
            Export EMMA 
            {{list.allowToolbox==0?'(Toolbox Disabled)':''}}
            <span v-if='list.allowToolbox==1'>
              {{list.rsvpTotal==0?'(No valid guests)':''}}
            </span>
          </b-button>
          <b-button class='micro-button w-100' variant='primary' :disabled='list.allowReassign==0' @click="openLink('$root/cms/reassigns/'+list.listId)">Reassignments</b-button>
        </b-card>
      </b-col>
      <b-col 
        cols='12' lg='3'
        v-if="acl.userLevel=='ADM'"
      >
        <b-card class='mb-3' v-if='sailings.length>0'>
          <div class='text-center'>
            <h4>Add A New List</h4>
            <hr>
            <b-button variant='success' @click="openLink('$root/cms/lists')">Create New List</b-button>
          </div>
        </b-card>
        <i v-else>There are no sailings for this ship!</i>
      </b-col>
    </b-row>

HTML; 