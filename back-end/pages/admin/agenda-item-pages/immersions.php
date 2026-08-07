<?php 

  $shipId=$adminData->ship->shipId;

  $imm=$Core->query("SELECT * FROM immersions WHERE shipId=$shipId")->fetch_object();  
    $imm->immId=intval($imm->immId);
    $imm->selectionType=intval($imm->selectionType);
    $imm->immersionData=json_decode($imm->immersionData);  
    $sailingStartDate=strtotime($sailing->sailingDateStart);
    $sailingEndDate=strtotime($sailing->sailingDateEnd);  
    
    foreach($imm->immersionData as $key=>$item){

      $immStartDate=strtotime($item->editStartDate);
      $immEndDate=strtotime($item->editEndDate);

      $imm->immersionData[$key]->approved=0;
      $imm->immersionData[$key]->checkedIn=0;
      $imm->immersionData[$key]->pending=0;
      $imm->immersionData[$key]->denied=0;      
      $imm->immersionData[$key]->titleHeader=$imm->immersionData[$key]->title;
      $imm->immersionData[$key]->uStart=$immStartDate;
      $imm->immersionData[$key]->uEnd=$immEndDate;      
      $item->exceptedFrom=array();
      foreach($lists as $list){
        if(in_array($key, $list->immExceptions)){
          $item->exceptedFrom[]=array(
            'listName'=>$list->listName,
            'listId'=>$list->listId
          );
        }
      }  
      if($immStartDate<$sailingStartDate || $immStartDate>=$sailingEndDate+86399){
        unset($imm->immersionData[$key]);
      }
    }

    usort($imm->immersionData,function($a,$b){
      return $a->uStart<=>$b->uStart;
    });


  $otherCountData=array();

  foreach($irCountOther as $key=>$item){
    //For this immersion, but NOT on this sailing
    if($ir=$Core->query("SELECT * FROM immersion_requests WHERE shipId=$shipId AND userId=$item")->fetch_object()){
      $ir->reqId=intval($ir->reqId);
      $ir->immId=intval($ir->immId);
      $ir->reqStatus=intval($ir->reqStatus);
      $ir->reqData=json_decode($ir->reqData);
      $ir->checkedIn=json_decode($ir->checkedIn);     
      
      if($ir->singleApprove!=""){
        $ir->singleApprove=json_decode($ir->singleApprove);
      } else{
        $ir->singleApprove=[];
      }
      
      foreach($imm->immersionData as $immKey=>$immItem){
        if(!isset($otherCountData[$immItem->id]['pending'])){
          $otherCountData[$immItem->id]=array(
            'pending'=>0,
            'approved'=>0,
            'checkedIn'=>0,
            'denied'=>0
          );
        }
  
        if(in_array($immItem->id, $ir->reqData)){
          switch($ir->reqStatus){
            case 1://Pending              
              $otherCountData[$immItem->id]['pending']++;
              break;
            case 2://Approved
              $otherCountData[$immItem->id]['approved']++;
              break;
            case 3://Denied
              $otherCountData[$immItem->id]['denied']++;
              break;
          }          
        }
        
        if(!is_array($ir->checkedIn)){
          $ir->checkedIn=[];
        }
        if(in_array($immItem->id, $ir->checkedIn)){
          $otherCountData[$immItem->id]['checkedIn']++;
        }
      }    
    }
  }

  foreach($guests as $key=>$item){
    //For this immersion, but ON this sailing
    $userId=intval($item->userId);
    $guests[$key]->ir=(Object) array();
    if($ir=$Core->query("SELECT * FROM immersion_requests WHERE shipId=$shipId AND userId=$userId")->fetch_object()){
      $ir->reqId=intval($ir->reqId);
      $ir->immId=intval($ir->immId);
      $ir->reqStatus=intval($ir->reqStatus);
      $ir->reqData=json_decode($ir->reqData);
      $ir->stored=$ir->reqData;
      if($ir->singleApprove!=""){
        $ir->singleApprove=json_decode($ir->singleApprove);
      } else{
        $ir->singleApprove=[];
      }
      $ir->checkedIn=json_decode($ir->checkedIn);
      $guests[$key]->ir=$ir;   
      
      foreach($imm->immersionData as $immKey=>$immItem){
        if(in_array($immItem->id, $ir->reqData)){
          switch($ir->reqStatus){
            case 1://Pending
              $imm->immersionData[$immKey]->pending++;
              break;
            case 2://Approved
              $imm->immersionData[$immKey]->approved++;
              break;
            case 3://Denied
              $imm->immersionData[$immKey]->denied++;
              break;
          }          
        }
        if(in_array($immItem->id, $ir->singleApprove)){
          $imm->immersionData[$immKey]->approved++;
          $imm->immersionData[$immKey]->pending--;
        }

        if(in_array($immItem->id, $ir->checkedIn)){
          $imm->immersionData[$immKey]->checkedIn++;
        }
      }  
      
      $imm->immersionData[$immKey]->titleHeader=$imm->immersionData[$immKey]->title.
      " <b style='font-size: .8em; color: #fff01a;'>(Pending: ". 
      $imm->immersionData[$immKey]->pending." / Approved: ". 
      $imm->immersionData[$immKey]->approved.")</b>";  
    }
  }
  foreach($imm->immersionData as $key=>$item){
      
    if($firstKey==-1 && (intval($item->approved)>0 || intval($item->pending)>0)){
      $firstKey=$key;
    }
  }

  $immersions=$imm;
  $pageData=<<<HTML
    <h4 v-if="acl.userLevel!='LST'">Immersion Attendance & Scheduling for {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</h4>


    <div class="accordion" role="tablist">
    <b-card no-body class="mb-1"
      v-for='(imm, immId) in immersions.immersionData'
      :key="'attendance-table-imm-id-'+immId"
      v-if="acl.userLevel!='LST'"
    >
      <b-card-header header-tag="header" class="p-1" role="tab">
        <b-button block v-b-toggle="'immersion-'+immId" variant="secondary" v-html='imm.titleHeader' class='text-left'></b-button> 
      </b-card-header>
      <b-collapse :id="'immersion-'+immId" :visible='immId==firstKey' accordion="my-accordion" role="tabpanel">
        <b-card-body>

                      <div

                        class='border rounded p-2'
                      >
                      <b-card-header class='pt-3'>

                          <b-icon icon='compass' class='mr-2'></b-icon><i>{{locationById(imm.location)}}</i><br>
                          <b-icon icon='calendar2-week' class='mr-2'></b-icon><i>{{imm.fTime}}</i>
                        </b-card-header>
                        <div class='p-2'>
                          <b-card-text v-if="otherCountData[imm.id]!=undefined">
                            <div class='mt-1'>
                              <b-row class='w-100 my-0 py-0'>
                                <b-col cols='2' class='text-right'>Pending:</b-col>
                                <b-col cols='10'><b>{{imm.pending}}</b>
                                  <template v-if='otherCountData[imm.id] && otherCountData[imm.id].pending>0'>
                                    &nbsp;&nbsp;&nbsp;(of which <b>{{otherCountData[imm.id].pending}}</b> 
                                    {{(otherCountData[imm.id].pending==1?'is':'are')}} from another sailing)
                                  </template>
                                </b-col>
                              </b-row>
                              <b-row class='w-100 my-0 py-0'>
                                <b-col cols='2' class='text-right'>Approved:</b-col>
                                <b-col cols='10'><b>{{imm.approved}}</b>
                                  <template v-if='otherCountData[imm.id] && otherCountData[imm.id].approved>0'>
                                    &nbsp;&nbsp;&nbsp;(of which <b>{{otherCountData[imm.id].approved}}</b> 
                                    {{(otherCountData[imm.id].approved==1?'is':'are')}} from another sailing)
                                  </template>
                                </b-col>
                              </b-row>
                              <!-- <b-row class='w-100 my-0 py-0'>
                                <b-col cols='2' class='text-right'>Denied:</b-col>
                                <b-col cols='10'><b>{{imm.denied}}</b></b-col>
                              </b-row> -->
                              <b-row class='w-100 my-0 py-0'>
                                <b-col cols='2' class='text-right'>Listed Capacity:</b-col>
                                <b-col cols='10'><b>{{imm.capacity==0?'Not specified':imm.capacity}}</b></b-col>
                              </b-row>
                              <b-row class='w-100 my-0 py-0'>
                                <b-col cols='2' class='text-right'>Checked In:</b-col>
                                <b-col cols='10'><b>{{imm.checkedIn}}</b>
                                  <template v-if='otherCountData[imm.id].checkedIn>0'>
                                    &nbsp;&nbsp;&nbsp;(of which <b>{{otherCountData[imm.id].checkedIn}}</b> 
                                    {{(otherCountData[imm.id].checkedIn==1?'is':'are')}} from another sailing)
                                  </template>                                
                                </b-col>
                              </b-row>

                              <b-row v-if='imm.exceptedFrom.length>0' class='w-100 my-0 py-0'>
                                <b-col cols='2' class='text-right'>List Exceptions:</b-col>
                                <b-col cols='10'><b>
                                  <span v-for='(e,eId) in imm.exceptedFrom' :key="'list-exception-id-'+immId+'-'+eId">
                                    <a :href="'$root/cms/lists?listid='+e.listId" target='_blank'>{{e.listName}}</a><span v-if='eId<imm.exceptedFrom.length-1'>, </span>
                                  </span>
                                </b></b-col>
                              </b-row>
                            </div>
                          </b-card-text>
                        </div>
                        <b-card-footer>
                          
                          <b-button class='micro-button' variant='primary' :disabled='imm.pending==0' @click='downloadRequests(immId)'>Download Requests</b-button>
                          <b-button class='micro-button' variant='primary' v-if="immersionTable[immId] && immersionTable[immId].length>0"  @click='downloadScheduled(immId)'>Download Scheduled</b-button>
                          <b-button class='micro-button' variant='success' v-if='imm.locked && imm.locked==1' @click='immersionLock(immId,false)'>Unlock Immersion</b-button>
                          <b-button class='micro-button' variant='danger' v-else @click='immersionLock(immId ,true)'>Lock Immersion</b-button>
                          <b-button class='micro-button' variant='primary' v-if="immersionTable[immId] && immersionTable[immId].length>0" @click='approveAllSingleImm(imm.id, immId)'>Approve All Requests for this Immersion</b-button>
                          
                        </b-card-footer>
                      </b-card>
                        <b-row class='w-100 my-2'>
                          <b-col cols='3'>
                            <b-form-input placeholder='Filter by guest name or email' @keypress='immCurrentPage[immId]=1' v-model='immFilter[immId]'></b-form-input>
                          </b-col>
                          <!-- <b-col cols='2'>
                            <b-form-select v-model='immPerPage[immId]'>
                              <b-form-select-option :value='5'>5 guests per page</b-form-select-option>
                              <b-form-select-option :value='10'>10 guests per page</b-form-select-option>
                              <b-form-select-option :value='15'>15 guests per page</b-form-select-option>
                              <b-form-select-option :value='25'>25 guests per page</b-form-select-option>
                              <b-form-select-option :value='50'>50 guests per page</b-form-select-option>
                              <b-form-select-option :value='75'>75 guests per page</b-form-select-option>
                              <b-form-select-option :value='100'>100 guests per page</b-form-select-option>
                            </b-form-select>
                          </b-col> -->
                          <!-- <b-col cols='7'>
                            <b-pagination
                              v-if='immersionTable.length>5'
                              v-model="immCurrentPage[immId]"
                              :total-rows="immersionTable.length"
                              :per-page="immPerPage[immId]"
                              last-number
                              first-number
                              size="sm"
                              class="my-0"
                            ></b-pagination>
                          </b-col> -->
                        </b-row>
                        <b-table
                          :items='immersionTable[immId]'
                          :fields='immFields'
                          outlined 
                          bordered
                          show-empty
                          :filter="immFilter[immId]"  
                          no-border-collapse  
                          hover
                          head-variant='dark'
                          class='my-2'
                          ref='table'
                          sticky-header='600px' 
                          fixed        
                          empty-filtered-html='<i>There are no guests for this immersion matching this filter. Try using a less-restrictive filter</i>'
                          empty-html='<i>There are no guests scheduled for this immersion</i>'
                        >

                          <template #cell(guestName)='row'>
                            <a :href="'$root/cms/guest-details/'+row.item.listId+'/'+row.item.userId" target='_blank'>{{row.item.guestName}}</a>
                          </template>
                          <template #cell(requestStatus)='row'>
                            <template v-if='row.item.checkedIn'>
                              <b-icon icon='check-all' variant='success'></b-icon> Checked In!
                            </template>
                            <template v-else>
                              <template v-if='row.item.singleApprove.includes(imm.id) && row.item.reqStatus==1'>                                
                                <b-icon icon='clipboard-check' variant='info'></b-icon> Single Approved
                              </template>
                              <template v-else>
                                <template v-if='row.item.reqStatus==1'>
                                  <b-icon icon='question-octagon' variant='warning'></b-icon> Pending Approval
                                </template>
                                <template v-if='row.item.reqStatus==2'>
                                  <b-icon icon='clipboard-check' variant='info'></b-icon> All Approved
                                </template>
                                <template v-if='row.item.reqStatus==3'>
                                  <b-icon icon='x-octagon' variant='danger'></b-icon> Denied
                                </template>
                              </template>
                            </template>
                          </template>

                          <template #cell(email)='row'>
                            <a :href="'mailto:'+row.item.email">{{row.item.email}}</a>
                          </template>
                          <template #cell(actions)='row'>
                            <b-button class='micro-button' variant='primary' @click='row.item.showRequest=true'>Review Request</b-button>
                            <b-button class='micro-button' variant='primary' v-if='!row.item.singleApprove.includes(imm.id)' @click='singleApprove(imm, row.item, immId)'>Approve</b-button>
                            <b-button class='micro-button' variant='success' v-else @click='singleApproveRemove(imm, row.item, immId)'>Approved - Click to Undo</b-button>

                            <!--  REVIEW REQUEST MODAL -->
                            <b-modal
                            no-close-on-esc
                            no-close-on-backdrop
                            size='lg' v-model='row.item.showRequest' ok-only :title="'Immersion Requests for '+row.item.guestName">

                              <b-form-checkbox                   
                                v-for='(reqImm,reqImmId) in immersions.immersionData'
                                :key="'req-line-'+reqImmId+'-'+row.item.userId"
                                :value='reqImm.id'
                                v-model='row.item.reqData'   
                                                              
                              >
                                  <template v-if="row.item.stored.includes(reqImm.id)">
                                    <template v-if="row.item.singleApprove.includes(reqImm.id)">
                                      {{reqImm.titleNoHtml}} <br>{{reqImm.fTime}}
                                      <b-button class="micro-button" variant="danger" @click="singleApproveRemove(reqImm, row.item); row.item.showRequest=true">
                                        Remove
                                      </b-button>
                                    </template>
                                    <template v-else>
                                      {{reqImm.titleNoHtml}} <br>{{reqImm.fTime}}
                                      <b-button class="micro-button" variant="success" @click="singleApprove(reqImm, row.item, immId); row.item.showRequest=true">
                                        Approve                                  
                                      </b-button>
                                    </template>
                                  </template>
                                  <template v-else>
                                    {{reqImm.titleNoHtml}} <br>{{reqImm.fTime}}
                                  </template>
                    
                              <!-- <template v-else>
                                {{reqImm.titleNoHtml}} <br>{{reqImm.fTime}}
                                <template v-if="row.item.reqData.includes(reqImm.ids)">
                                   (All Approved)
                                </template>
                              </template> -->

                              </b-form-checkbox>
                              <!-- <b-row class='w-100' v-if="acl.userLevel!='LST'">
                                <b-col cols='4' class='pt-4 text-right'>Update Status:</b-col>
                                <b-col cols='8'>
                                  <b-form-select class='mt-3' v-model='row.item.reqStatus'>
                                    <b-form-select-option :value='1'>Keep As Pending</b-form-select-option>
                                    <b-form-select-option :value='2'>Approve Selected</b-form-select-option>
                                    <b-form-select-option :value='3'>Deny All</b-form-select-option>
                                  </b-form-select>

                                </b-col>
                              </b-row> -->

                              <template #modal-footer='{ok,cancel}'>
                              <b-row class='w-100'>
                                <b-col cols='6' class='text-left'>
                                  <b-button :disabled='row.item.agendaProc' variant='info' size='sm' @click='getAgenda(row)'>
                                    <b-spinner small v-if='row.item.agendaProc' class='mr-2'></b-spinner>
                                    {{row.item.firstName}}'s Agenda
                                  </b-button>
                                </b-col>
                                <b-col cols='6' class='text-right'>
                                  <b-button size='sm' variant='primary' :disabled='row.item.processing || row.item.reqData.length==0' @click='updateRequest(row.index, immId);'>
                                    <b-spinner small v-if='row.item.processing' class='mr-2'></b-spinner>
                                      Update
                                  </b-button>
                                  <b-button size='sm' variant='secondary' @click='ok'>Close</b-button>
                                </b-col>
                              </b-row>
                                
                              </template>
                            </b-modal>   
                            
                            
            <b-modal v-model='row.item.showAgenda' lazy size='lg' ok-only :title="'Full agenda for '+row.item.guestName">   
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
                    <!-- </small> -->
                    <hr v-if='agendaId<d.length-1'>
                  </div>
                </b-tab>
              </b-tabs>
            </b-modal>
                          </template>
                        </b-table>
                      </div>
        </b-collapse>
      </b-card>
    </div>

    <div v-if='showUnsched'>
        <hr v-if="acl.userLevel!='LST'">
        <!-- Uninvited -->
        <h4>Unscheduled Guests (No submitted requests)  <span v-if="acl.userLevel=='LST'">for {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}</span></h4>

        <b-row class='w-100'>
          <b-col cols='4'>
            <b-form-input placeholder='Filter by name or email' v-model='unFilter'></b-form-input>
          </b-col>
        </b-row>
        <b-table
          :items='unInvited'
          :fields='unFields'
          :filter='unFilter'
          striped 
          outlined 
          bordered
          show-empty
          no-border-collapse  
          hover
          head-variant='dark'
          class='my-2'
          ref='table'
          sticky-header='600px' 
          fixed        
          empty-filtered-html='<i>There are no guests for this immersion matching this filter. Try using a less-restrictive filter</i>'
          empty-html='<i>There are no guests scheduled for this immersion</i>'
        >

          <template #cell(guestName)='row'>
            {{row.item.guestName}}
          </template>

          <template #cell(email)='row'>
            <a :href="'mailto:'+row.item.email">{{row.item.email}}</a>
          </template>

          <template #cell(actions)='row'>
            <b-button
              class='micro-button'
              variant='primary'
              @click='row.item.showRequest=true'
            >
              {{(acl.userLevel=='LST'?'Create Request':'Book/Create Request')}}
            </b-button>

            <!-- UNSCHEDULED MODAL -->
            <b-modal size='lg' v-model='row.item.showRequest' ok-only :title="'Immersion Override for '+row.item.guestName">
              <b-form-checkbox                   
                v-for='(reqImm,reqImmId) in immersions.immersionData'
                :key="'req-line-'+reqImmId+'-'+row.item.userId"
                :value='reqImm.id'
                v-model='row.item.reqData'                                  
              >
                {{reqImm.titleNoHtml}}
              </b-form-checkbox>
              

              <template #modal-footer='{ok,cancel}'>
                <b-row class='w-100'>
                  <b-col cols='4' class='text-left'>
                    <b-button :disabled='row.item.agendaProc' variant='info' size='sm' @click='getAgenda(row)'>
                      <b-spinner small v-if='row.item.agendaProc' class='mr-2'></b-spinner>
                      {{row.item.firstName}}'s Agenda
                    </b-button>
                  </b-col>
                  <b-col cols='8' class='text-right'>
                    <b-button v-if="acl.userLevel!='LST'" size='sm' variant='primary' :disabled='row.item.processing || row.item.reqData.length==0' @click='createRequest(row, true);'>
                      <b-spinner small v-if='row.item.processing' class='mr-2'></b-spinner>
                      Book Immersion{{(row.item.reqData.length==1?'':'s')}}
                    </b-button>
                    <b-button size='sm' variant='primary' :disabled='row.item.processing || row.item.reqData.length==0' @click='createRequest(row, false);'>
                      <b-spinner small v-if='row.item.processing' class='mr-2'></b-spinner>
                      Create Request
                    </b-button>
                    <b-button size='sm' variant='secondary' @click='ok'>Cancel</b-button>
                  </b-col>
                </b-row>
                
              </template>
            </b-modal> 

            <b-modal v-model='row.item.showAgenda' lazy size='lg' ok-only :title="'Full agenda for '+row.item.guestName">   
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
                    <!-- </small> -->
                    <hr v-if='agendaId<d.length-1'>
                  </div>
                </b-tab>
              </b-tabs>
            </b-modal>
          </template>
        </b-table>
        </div>
      <!-- </b-tab>
    </b-tabs> -->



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