<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    $admCurrentShip=$adminData->ship;

    $editId=0;
    if(isset($_GET['listid'])){
      $editId=intval($_GET['listid']);
    }

    $admCurrentShip=json_encode($admCurrentShip);
    // var_dump($adminData->lists);
    // die();
    
    $listData=json_encode($adminData->lists);

    $sailings=$adminData->allSailings;
    if(sizeof($sailings)==0){
      return <<<HTML

        <i>There are no sailings for this ship!</i>
HTML;
    }
    $sailings=json_encode($sailings);




    // $allShips=$Core->shipData;
    $allShips=$adminData->allShips;

    foreach($allShips as $key=>$item){      
      foreach($item as $field=>$val){
        if (is_string($val)) {
          $item->$field = $val;
        }
      }
      $allShips[$key]=$item;
    }    
    
    foreach($allShips as $index=>$item){
      $sql="SELECT * FROM sailings WHERE shipId={$item->shipId}";
      $shipSailings=array();
      $sailRes=$Core->query($sql);
      while($sail=$sailRes->fetch_object()){
        $sail->sailingId=intval($sail->sailingId);
        $sail->shipId=intval($sail->shipId);
        $sail->sailingDateStartF=date('M. j, Y',strtotime($sail->sailingDateStart));
        $sail->sailingDateEndF=date('M. j, Y',strtotime($sail->sailingDateEnd));
        $shipSailings[]=$sail;
      }
      $allShips[$index]->sailingData=$shipSailings;      
    }

    if(isset($_GET['oag-dev'])){      
      echo "All Ships: <br><pre>";
      var_dump($allShips);
      echo "</pre>";
      die();
    }    

    $listSelected=-1;
    if($editId>0){
      foreach($adminData->lists as $key=>$list){
        if($editId==$list->listId){
          $listSelected=$key;
          break;
        }
      }
    }

    $imm=array();
    if($imm=$Core->query("SELECT immersionData FROM immersions WHERE shipId={$adminData->shipContext}")->fetch_object()){
      $imm=json_decode($imm->immersionData);
      foreach($imm as $key=>$item){
        $ts=strtotime($item->timeStart);
        $te=strtotime($item->timeEnd);
        $imm[$key]->dateF=date('n/j',$ts);
        $imm[$key]->timeStartF=date('g:ia',$ts);
        $imm[$key]->timeEndF=date('g:ia',$te);
      }       
    }
    $imm=json_encode($imm);
    $shipId=$adminData->ship->shipId;
    $locations=array();
    $locRes=$Core->query("SELECT * FROM locations WHERE shipId=$shipId");
    while($loc=$locRes->fetch_object()){
      $loc->locationId=intval($loc->locationId);
      $loc->locationName=base64_decode($loc->locationName);
      $locations[]=$loc;
    }
    usort($locations,function($a,$b){
      return $a->locationName<=>$b->locationName;
    });
    $locations=json_encode($locations);

    $allShips=json_encode($allShips, JSON_INVALID_UTF8_SUBSTITUTE);

    $templates=array();
    $tRes=$Core->query("SELECT * FROM templates WHERE shipId={$adminData->shipContext}");
    while($t=$tRes->fetch_object()){
      $t->templateId=intval($t->templateId);
      $t->templateType=intval($t->templateType);
      $t->shipId=intval($t->shipId);
      unset($t->templateDataHtml);
      unset($t->templateDataText);
      $templates[]=$t;
    }  
    $templates=json_encode($templates);
    $acl=json_encode($Core->acl);

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3 v-if='listSelected==-1'>Create List</h3>
        <h3 v-else>List Editor - {{list.listName}}</h3>
        <b-tabs class='admin-tabs'>
          <b-tab title='List Information'>
            <b-row class='w-100 my-2' v-if="acl.userLevel=='ADM'">
              <b-col cols='2' class='text-right pt-2'>List Name</b-col>
              <b-col cols='4'>
                <b-form-input :disabled="acl.userLevel!='ADM'" v-model='list.listName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2' v-if="acl.userLevel=='ADM'">
              <b-col cols='2' class='text-right pt-2'>Ship</b-col>
              <b-col cols='auto'>
                <b-form-select :disabled="acl.userLevel!='ADM'" v-model='list.shipId' @change='list.sailingId=-1'>
                  <b-form-select-option
                    v-for='(ship,shipIndex) in allShips'
                    :key="'allships-item-id-'+shipIndex"
                    :value='ship.shipId'
                  >
                    {{ship.shipName}}
                  </b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2' v-if="list.shipId!=-1 && acl.userLevel=='ADM'">
              <b-col cols='2' class='text-right pt-2'>Sailings</b-col>
              <b-col cols='4'>
                <b-form-radio
                  :disabled="acl.userLevel!='ADM'"
                  v-for='(sailing,sId) in sailings'
                  :key="'list-sailing-item-checkbox-id-'+sId"
                  :value='sailing.sailingId'    
                  v-model='list.sailingId[0]'     
                  v-if='list.shipId>0'         
                >
                  {{sailing.sailingLocation}}: {{sailing.sailingDateStartS}} to {{sailing.sailingDateEndS}}
                </b-form-radio>
                <!-- <b-form-select v-model='list.sailingId' v-if='currentShipByIndex>-1'>
                  <b-form-select-option :value='-1' disabled>Select a sailing....</b-form-select-option>
                  <b-form-select-option                    
                    v-for='(s,sId) in allShips[currentShipByIndex].sailingData'
                    :key="'list-sailing-item-id-'+sId"
                    :value='s.sailingId'
                  >
                    {{s.sailingLocation}}: {{s.sailingDateStartF}} to {{s.sailingDateEndF}}
                  </b-form-select-option>
                </b-form-select> -->
                
                <template v-if='list.sailingId.length>1'>
                 <hr>
                 <b-form-radio :disabled="acl.userLevel!='ADM'" v-model='list.inviteType' name='list-invite-type' :value='0'> Ask to choose desired sailings (allow multiple)</b-form-radio>
                 <b-form-radio :disabled="acl.userLevel!='ADM'" v-model='list.inviteType' name='list-invite-type' :value='1'> Ask to choose first sailing choice preference (select one only)</b-form-radio>
                </template>
                <div v-if='list.shipId==0' class='pt-2'><i>Please select a ship first!</i></div>
              </b-col>
            </b-row>

            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right pt-2'>Comments</b-col>
              <b-col cols='10'>
                <b-form-textarea :disabled="acl.userLevel!='ADM'" v-model='list.comments' rows='4' max-rows='8'></b-form-textarea>
              </b-col>              
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='text-right pt-2'>Test List</b-col>
              <b-col cols='10'>
                <b-form-checkbox :value='1' :unchecked-value='0' v-model='list.testList'></b-form-checkbox>
              </b-col>              
            </b-row>
            <!-- v-if='listShip.shipData.modules[mod.name].image.length>0' -->
            <b-row class='w-100 my-2' v-if="acl.userLevel=='ADM'">
              <b-col cols='2' class='text-right pt-2'>Dashboard Modules</b-col>
              <b-col cols='10'>
                <b-alert variant='warning' v-if='modsDisabled' show class='mb-2'>
                  Some of the dashboard modules are disabled on the ship level.  To enable these modules, please edit the ship's 
                  dashboard modules.
                </b-alert>
                <b-row 
                  class='w-100 my-2'
                  v-for='(mod,modId) in list.modules'
                  :key="'mod-item-id-'+modId"
                  
                >
                  <b-col cols='1' class='pt-2 left-col'>
                    <b-button 
                      :disabled='modId==0' 
                      class='micro-button' 
                      :variant="modId==0?'secondary':'primary'"
                      @click='moveModule(modId,true)'
                    >
                      <b-icon icon='arrow-up-circle'></b-icon>
                    </b-button>
                    <b-button 
                      :disabled='modId==list.modules.length-1' 
                      class='micro-button' 
                      :variant="(modId==list.modules.length-1)?'secondary':'primary'"
                      @click='moveModule(modId,false)'
                    >
                      <b-icon icon='arrow-down-circle'></b-icon>
                    </b-button>
                  </b-col>
                  <b-col cols='3' class='pt-1'><b-form-input :disabled='mod.disabled' v-model='mod.title'></b-form-input></b-col>
                  <b-col cols='1'>
                    <b-form-checkbox 
                      v-model='mod.active' 
                      :value='true' 
                      :unchecked-value='false'
                      :disabled='mod.disabled'
                    >
                      Active
                    </b-form-checkbox>
                  </b-col>
                  <b-col cols='1'><b-form-checkbox v-model='mod.highlight' :disabled='mod.disabled' :value='true' :unchecked-value='false'>New</b-form-checkbox></b-col>
                  <b-col cols='4'>
                    <b-form-input v-model='mod.buttonText' :disabled='mod.disabled' placeholder='Button Text'></b-form-input>
                  </b-col>
                </b-row>
              </b-col>              
            </b-row>

            <b-row class='w-100 my-2' v-if="acl.userLevel=='ADM'">
              <b-col cols='2' class='text-right pt-2'>Notifications</b-col>
              <b-col cols='10'>
                <b-row class='w-100'>
                  <b-col cols='4'>
                    <b-form-select v-model='notificationIndex' :select-size='10'>
                      <b-form-select-option
                        v-for='(n,nId) in list.notifications'
                        :key="'notification-entry-id-'+nId"
                        :value='nId'
                      >
                        {{n.email}} {{n.primary?'(Primary)':''}} {{n.secondary?'(Secondary)':''}}
                      </b-form-select-option>
                    </b-form-select>
                    <div class='mt-2'>
                      <b-button variant='primary' class='micro-button' @click='newNotification'>Add Entry</b-button>
                      <b-button variant='primary' class='micro-button' :disabled='notificationIndex==-1' @click='deleteNotification'>Delete Entry</b-button>
                    </div>
                  </b-col>
                  <b-col cols='8'>
                    <div v-if='notificationIndex>-1'>
                      <div class='mb-2'>
                        Email Address 
                        <b-form-input v-model='list.notifications[notificationIndex].email'></b-form-input>
                      </div>
                      <div class='mb-2'>
                        Name(s)
                        <b-form-input v-model='list.notifications[notificationIndex].name'></b-form-input>
                      </div>
                      <div class='mb-2'>
                        Phone (optional)
                        <b-form-input v-model='list.notifications[notificationIndex].phone'></b-form-input>
                      </div>
                      <b-row>
                        <b-col>
                          <b-row>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].primary' 
                                :disabled='(hasPrimary && !list.notifications[notificationIndex].primary) || list.notifications[notificationIndex].secondary' 
                                :value='true' 
                                :unchecked-value='false'
                                @change='primaryCheck(notificationIndex)'
                              >
                                Primary Contact
                                <i v-if='hasPrimary && !list.notifications[notificationIndex].primary'>
                                  (Already assigned to another entry. De-select that entry to change)
                                </i>

                              </b-form-checkbox>
                            </b-col>
                            <!-- <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].secondary' 
                                :disabled='(hasSecondary && !list.notifications[notificationIndex].secondary) || list.notifications[notificationIndex].primary' 
                                :value='true' 
                                :unchecked-value='false'
                                @change='secondaryCheck(notificationIndex)'
                              >
                                Secondary Contact
                                <i v-if='hasSecondary && !list.notifications[notificationIndex].secondary'>
                                  (Already assigned to another entry. De-select that entry to change)
                                </i>

                              </b-form-checkbox>
                            </b-col> -->
                          </b-row>
                          <!-- <b-alert variant='warning' show class='my-2'>
                            The PRIMARY contact will show up in the dashboard. The secondary contact will be used only for emails. Even if the 
                            secondary contact should be listed first in the email, do not set it as primary unless you want that name/email to 
                            appear in the dashboard and be used in the contact links.  The appearance order in emails can be set using variables.
                          </b-alert> -->
                          <hr>
                          <b-button :disabled='list.notifications[notificationIndex].primary' class='micro-button' variant='primary' @click='allNots(notificationIndex)'>Select All</b-button>
                          <b-row class='w-100'>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].rsvp' 
                                :value='true'
                                :unchecked-value='false'
                                :disabled='list.notifications[notificationIndex].primary'
                              >
                                RSVP     
                              </b-form-checkbox>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].immersion' 
                                :value='true'
                                :unchecked-value='false'
                                :disabled='list.notifications[notificationIndex].primary'
                              >
                                Immersion Requests     
                              </b-form-checkbox>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].photography' 
                                :value='true'
                                :unchecked-value='false'
                                :disabled='list.notifications[notificationIndex].primary'
                              >
                                Photography Requests     
                              </b-form-checkbox>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].dining' 
                                :value='true'
                                :unchecked-value='false'
                                :disabled='list.notifications[notificationIndex].primary'
                              >
                                Dining Requests     
                              </b-form-checkbox>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].requests' 
                                :value='true'
                                :unchecked-value='false'
                                :disabled='list.notifications[notificationIndex].primary'
                              >
                                Other Requests & Changes   
                              </b-form-checkbox>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].interview' 
                                :value='true'
                                :unchecked-value='false'
                                :disabled='list.notifications[notificationIndex].primary'
                              >
                                Interview Requests
                              </b-form-checkbox>
                            </b-col>
                            <b-col cols='3'>
                              <b-form-checkbox 
                                v-model='list.notifications[notificationIndex].content' 
                                :value='true'
                                :unchecked-value='false'
                                :disabled='list.notifications[notificationIndex].primary'
                              >
                                Content Creation    
                              </b-form-checkbox>
                            </b-col>
                          </b-row>
                          
                        </b-col>
                      </b-row>
                    </div>
                  </b-col>
                </b-row>
              </b-col>
            </b-row>            
          </b-tab>

          <b-tab title='List Settings'>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>Immersion Exceptions</b-col>
              <b-col cols='10'>
                <div class='border rounded p-2 mb-2' v-if='immersions && immersions.length>0'>
                  <b-alert variant='info' show class='mb-2'>
                    <b>IMPORTANT! Please Read</b>: This is an <u>exception</u> list! Checking a box will prevent the immersion 
                    from being displayed in the immersion module!
                  </b-alert>
                  <b-form-checkbox
                    v-for='(imm,immId) in immersions'
                    :key="'immersion-exception-id-'+immId"
                    :value='imm.id'
                    v-model='list.immExceptions'
                  >
                    <b>DO NOT SHOW</b> "<span v-html='imm.title'></span>" ({{locationById(imm.location)}} {{imm.dateF}} <i>{{imm.timeStartF}}-{{imm.timeEndF}}</i>)
                  </b-form-checkbox>
                </div>
                <div class='pt-2' v-else>
                  <i>There are no immersions for this ship. <a href='$root/cms/ship/edit/{$adminData->ship->shipId}/3'>Add Immersions</a></i>
                </div>
              </b-col>
            </b-row>
            <b-row class='w-100'>
              <b-col cols='2' class='left-col'>Options</b-col>
              <b-col cols='10'>
                <b-form-checkbox v-model='list.allowReassign' :disabled='list.allowRsvp==0' :value='1' :unchecked-value='0'> Allow guests to re-assign their invitation</b-form-checkbox>                
                <b-form-checkbox v-model='list.allowRsvp' :value='1' :unchecked-value='0' @change='setRsvp'> Allow Invitations & RSVP (as opposed to manual activations)</b-form-checkbox>
                <b-form-checkbox v-model='list.allowGuests' :disabled='list.allowRsvp==0' :value='1' :unchecked-value='0'> Allow Guests</b-form-checkbox>
                <b-form-checkbox v-model='list.allowToolbox' :value='1' :unchecked-value='0'> Allow Toolbox access</b-form-checkbox>                              
                <b-form-checkbox v-model='list.welcomeLetters' :value='1' :unchecked-value='0'> Welcome Letters</b-form-checkbox>                              
                <b-form-checkbox v-model='list.allowFlightPrefs' :disabled='list.allowRsvp==0' :value='1' :unchecked-value='0'> Allow Flight Preferences</b-form-checkbox>                              
              </b-col>
            </b-row>

          </b-tab>



          <b-tab title='Mail Templates' v-if="acl.userLevel=='ADM' && (list.allowRsvp==1 || list.allowToolbox==1 || list.welcomeLetters==1)">
            <b-tabs class='admin-tabs'>
              <b-tab title='Invitation' v-if='list.allowRsvp==1'>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Mail Subject</b-col>
                  <b-col cols='4'>
                    <b-form-input v-model='list.subjectInvite'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>
                    Select Template Type
                  </b-col>
                  <b-col cols='5'>
                    <b-form-select v-model='inviteType'>
                      <b-form-select-option :value='-1'>Unassigned</b-form-select-option>
                      <b-form-select-option :value='0'>Single Template</b-form-select-option>
                      <b-form-select-option :value='1'>Sectioned Templates</b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2' v-if='inviteType==0'>
                  <b-col cols='2' class='left-col'>
                    Single Template
                  </b-col>
                  <b-col cols='5'>
                    <b-form-select v-model='invite.singleId'>
                      <b-form-select-option :value='-1'>Select Template...</b-form-select-option>
                      <b-form-select-option
                        v-for='(t,tId) in templates'
                        :key="'invite-single-template-list-id-'+tId"
                        v-if='t.templateType==4'
                        :value='t.templateId'
                      >
                        {{t.templateName}}
                      </b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <template v-if='inviteType==1'>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Header Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='invite.headerId'>
                        <b-form-select-option :value='0'>Select Header...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'invite-header-template-list-id-'+tId"
                          v-if='t.templateType==1'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select>   
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Body Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='invite.bodyId'>
                        <b-form-select-option :value='0'>Select Body...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'invite-body-template-list-id-'+tId"
                          v-if='t.templateType==2'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select>  
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Footer Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='invite.footerId'>
                        <b-form-select-option :value='0'>Select Footer...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'invite-footer-template-list-id-'+tId"
                          v-if='t.templateType==3'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select> 
                    </b-col>
                  </b-row>
                </template>
              </b-tab>


              <b-tab title='Welcome Letter' v-if='list.welcomeLetters==1'>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Mail Subject</b-col>
                  <b-col cols='4'>
                    <b-form-input v-model='list.subjectWelcome'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>
                    Select Template Type
                  </b-col>
                  <b-col cols='5'>
                    <b-form-select v-model='welcomeType'>
                      <b-form-select-option :value='-1'>Unassigned</b-form-select-option>
                      <b-form-select-option :value='0'>Single Template</b-form-select-option>
                      <b-form-select-option :value='1'>Sectioned Templates</b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2' v-if='welcomeType==0'>
                  <b-col cols='2' class='left-col'>
                    Single Template
                  </b-col>
                  <b-col cols='5'>
                    <b-form-select v-model='welcome.singleId'>
                      <b-form-select-option :value='0'>Select Template...</b-form-select-option>
                      <b-form-select-option
                        v-for='(t,tId) in templates'
                        :key="'welcome-single-template-list-id-'+tId"
                        v-if='t.templateType==4'
                        :value='t.templateId'
                      >
                        {{t.templateName}}
                      </b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <template v-if='welcomeType==1'>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Header Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='welcome.headerId'>
                        <b-form-select-option :value='0'>Select Header...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'welcome-header-template-list-id-'+tId"
                          v-if='t.templateType==1'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select>   
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Body Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='welcome.bodyId'>
                        <b-form-select-option :value='0'>Select Body...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'welcome-body-template-list-id-'+tId"
                          v-if='t.templateType==2'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select>  
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Footer Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='welcome.footerId'>
                        <b-form-select-option :value='0'>Select Footer...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'welcome-footer-template-list-id-'+tId"
                          v-if='t.templateType==3'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select> 
                    </b-col>
                  </b-row>
                </template>               
              </b-tab>


              <b-tab title='Access Granted Letter' v-if='list.allowToolbox==1'>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>Mail Subject</b-col>
                  <b-col cols='4'>
                    <b-form-input v-model='list.subjectAccess'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='2' class='left-col'>
                    Select Template Type
                  </b-col>
                  <b-col cols='5'>
                    <b-form-select v-model='accessType'>
                      <b-form-select-option :value='-1'>Unassigned</b-form-select-option>
                      <b-form-select-option :value='0'>Single Template</b-form-select-option>
                      <b-form-select-option :value='1'>Sectioned Templates</b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2' v-if='accessType==0'>
                  <b-col cols='2' class='left-col'>
                    Single Template
                  </b-col>
                  <b-col cols='5'>
                    <b-form-select v-model='access.singleId'>
                      <b-form-select-option :value='0'>Select Template...</b-form-select-option>
                      <b-form-select-option
                        v-for='(t,tId) in templates'
                        :key="'access-single-template-list-id-'+tId"
                        v-if='t.templateType==4'
                        :value='t.templateId'
                      >
                        {{t.templateName}}
                      </b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <template v-if='accessType==1'>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Header Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='access.headerId'>
                        <b-form-select-option :value='0'>Select Header...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'access-header-template-list-id-'+tId"
                          v-if='t.templateType==1'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select>   
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Body Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='access.bodyId'>
                        <b-form-select-option :value='0'>Select Body...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'access-body-template-list-id-'+tId"
                          v-if='t.templateType==2'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select>  
                    </b-col>
                  </b-row>
                  <b-row class='w-100 my-2'>
                    <b-col cols='2' class='left-col'>Footer Template</b-col>
                    <b-col cols='5'>
                      <b-form-select v-model='access.footerId'>
                        <b-form-select-option :value='0'>Select Footer...</b-form-select-option>
                        <b-form-select-option
                          v-for='(t,tId) in templates'
                          :key="'access-footer-template-list-id-'+tId"
                          v-if='t.templateType==3'
                          :value='t.templateId'
                        >
                          {{t.templateName}}
                        </b-form-select-option>
                      </b-form-select> 
                    </b-col>
                  </b-row>
                </template>               
              </b-tab>
            </b-tabs>
          </b-tab>
          
        </b-tabs>
        <b-alert dismissible :variant='msgVariant' show v-if='msgText.length>0' v-html='msgText' class='my-3'></b-alert>
        <b-button variant='primary' :disabled='updating' class='mt-2' @click='saveList'>
          <b-spinner class='mr-2' small v-if='updating'></b-spinner>
          {{listSelected==-1?'Create List':'Update List'}}
        </b-button>
        <b-button v-if="acl.userLevel=='ADM'" variant='danger' v-if='listSelected>-1' class='mt-2' @click='deleteConfirm=true'>
          <b-spinner class='mr-2' small v-if='deleting'></b-spinner>
          Delete List
        </b-button>
        <b-alert variant='danger' show v-if='deleteConfirm' class='my-2'>
          <b>Warning!</b> Deleting this list will also have the following impact on the toolbox:
          <ul class='my-2'>
            <li>All RSVP data for all guests assigned to this list will be deleted.</li>
            <li>All list-specific agenda and immersion items for this list will also be removed</li>
          </ul>
          This is a permanent, irreversible action!  Are you sure you want to delete this list?
          <b-row class='w-100 my-2 p-2' v-if='!deleteSafe'>
            <b-col cols='2' class='left-col'>Your Password:</b-col>
            <b-col cols='4'>
              <b-form-input type='password' v-model='password'></b-form-input>
            </b-col>
            <b-col cols='2'>
              <b-button class='micro-button mt-1' variant='danger' @click='confirmPassword'>Confirm Password</b-button>
            </b-col>
            <b-col cols='4'>
              <b-alert v-if='passwordFailed' variant='warning' show>Incorrect password!</b-alert>
            </b-col>
          </b-row>
          <b-alert variant='light' class='my-2' show v-else>
            <b-icon icon='check-circle-fill' scale='2' class='mr-2' variant='primary'></b-icon> Password confirmed! You may delete this list by clicking
            the "Confirm Delete List" button below:
          </b-alert>
          <div class='mt-3'>
            <b-button class='micro-button' variant='success' @click='deleteConfirm=false'>Do not delete this list</b-button>
            <b-button class='micro-button' :disabled='deleting' variant='danger' v-if='deleteSafe' @click='deleteList'>
              <b-spinner small v-if='deleting' class='mr-2'></b-spinner>
              Confirm Delete List
            </b-button>
          </div>
        </b-alert>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            acl:$acl,
            importDefault:0,
            locations:$locations,
            exceptions:[],
            immersions:$imm,
            deleteConfirm:false,
            deleting:false,
            ship: $admCurrentShip,
            listData:$listData,
            listSelected:$listSelected,
            sailings:$sailings,
            allShips:$allShips,
            updating:false,
            modsDisabled:false,
            notificationIndex:-1,
            msgText:'',
            msgVariant:'',
            primaryContact:-1,
            secondaryContact:-1,
            templates:$templates,
            inviteType:-1,
            welcomeType:-1,  
            accessType:-1,  
            password:'',
            passwordFailed:false,  
            deleteSafe:false,
            welcome:{
              singleId:0,
              headerId:0,
              bodyId:0,
              footerId:0
            },
            access:{
              singleId:0,
              headerId:0,
              bodyId:0,
              footerId:0
            },
            invite:{
              singleId:0,
              headerId:0,
              bodyId:0,
              footerId:0
            },                
            list:{}
          },
          methods:{
            allNots(id){
              var items=this.list.notifications[id];
                items.rsvp=true;
                items.immersion=true;
                items.photography=true;
                items.requests=true;
                items.interview=true;
                items.content=true;
                items.dining=true;
            },
            setRsvp(){
              if(this.list.allowRsvp==0){
                this.list.allowGuests=0;
                this.list.welcomeLetters=0;
                this.list.allowReassign=0;
                this.list.allowFlightPrefs=0;
              }
            },
            primaryCheck(id){
              if(this.list.notifications[id].primary){
                var items=this.list.notifications[id];
                items.rsvp=false;
                items.immersion=false;
                items.photography=false;
                items.requests=false;
                items.interview=false;
                items.content=false;
                items.dining=false;
              }
            },
            secondaryCheck(id){
              if(this.list.notifications[id].secondary){
                
              }
            },
            locationById(id){
              for(var a=0;a<this.locations.length;a++){
                if(this.locations[a].locationId==id){
                  return this.locations[a].locationName;
                }
              }
            },
            confirmPassword(){
              // this.deleteSafe=true;
              axios.post('$router',{
                action:'VerifyPassword',
                route:'users',
                password:btoa(this.password)
              }).then(response=>{
                var data=response.data;
                this.passwordFailed=data.result==1?false:true;
                this.deleteSafe=data.result==1?true:false;
              })
            },
            deleteList(){
              this.deleting=true;              
              axios.post('$router',{
                action:'DeleteList',
                route:'lists',
                listId:this.listData[this.listSelected].listId
              }).then(response=>{
                var data=response.data;
                this.listSelected=-1;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                    'This list has been successfully deleted! You will now be returned to the CMS.'
                  ,                  
                  {
                    title:'List Delete',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(btn=>{
                    window.open('$root/cms','_self');
                  });
                }            
              })
            },
            moveModule(source,moveUp){
              var target=source;
              if(moveUp){
                target--;
              }else{
                target++;
              }
              var tmp=this.list.modules.splice(source, 1);
              this.list.modules.splice(target, 0, tmp[0]);
            },
            saveList(){
              this.msgText="";
              var errs=[];
              var list=this.list;

              list.templateInvite=[];
              list.templateWelcome=[];
              list.templateAccess=[];

              if(this.invite.singleId>0){
                list.templateInvite=[this.invite.singleId];
              }
              if(this.inviteType==1){
               list.templateInvite=[
                this.invite.headerId,
                this.invite.bodyId,
                this.invite.footerId
               ] 
               list.templateInvite=list.templateInvite.filter(function(val){
                return val!==0;
               });
              }

              if(this.welcome.singleId>0){
                list.templateWelcome=[this.welcome.singleId];
              }
              if(this.welcomeType==1){
               list.templateWelcome=[
                this.welcome.headerId,
                this.welcome.bodyId,
                this.welcome.footerId
               ] 
               list.templateWelcome=list.templateWelcome.filter(function(val){
                return val!==0;
               });
              }
              if(this.access.singleId>0){
                list.templateAccess=[this.access.singleId];
              }
              if(this.accessType==1){
               list.templateAccess=[
                this.access.headerId,
                this.access.bodyId,
                this.access.footerId
               ] 
               list.templateAccess=list.templateAccess.filter(function(val){
                return val!==0;
               });
              }

              if(list.listName.length==0){

                errs.push('List name required');
              }
              if(list.sailingId.length==0){
                errs.push('At least one sailing event is required');
              }
              if(list.notifications.length==0){
                errs.push('At least one notification contact must be set');
                errs.push('A primary contact is required');
              }else{
                var hasPrimary=false;
                for(var a=0;a<list.notifications.length;a++){
                  if(list.notifications[a].primary){
                    hasPrimary=true;                    
                  }
                  if(!isEmail(list.notifications[a].email)){
                    errs.push('Item #'+(a+1)+' in notification list (Name: '+list.notifications[a].name+') does not have a valid email address');
                  }
                  if(list.notifications[a].name.length==0){
                    errs.push('Item #'+(a+1)+' in notification list (Email: '+list.notifications[a].email+') is missing a name');
                  }
                  
                }
                if(!hasPrimary){
                  errs.push('A primary contact is required');
                }
              }

              if(this.inviteType==0){
                if(this.list.templateInvite.length!=1){
                  errs.push('Template required for Invitations');
                }
              }else if(this.inviteType==1){
                if(this.list.templateInvite.length!=3){
                  errs.push('Header, body, and footer templates required for Invitations');
                }
              }

              if(this.welcomeType==0){
                if(this.list.templateWelcome.length!=1){
                  errs.push('Template required for Welcome Letters');
                }
              }else if(this.welcomeType==1){
                if(this.list.templateWelcome.length!=3){
                  errs.push('Header, body, and footer templates required for Welcome Letters');
                }
              }

              if(this.accessType==0){
                if(this.list.templateAccess.length!=1){
                  errs.push('Template required for Access Granted Letters');
                }
              }else if(this.accessType==1){
                if(this.list.templateAccess.length!=3){
                  errs.push('Header, body, and footer templates required for Access Granted Letters');
                }
              }

              //Error Handling
              if(errs.length>0){
                this.msgText="List could not be "+(this.listSelected==-1?'created':'updated')+" due to the following error"+(errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  this.msgText+="<li>"+errs[a]+"</li>";
                }
                this.msgText+="</ul>Please correct the problem"+(errs.length==1?'':'s')+" listed above and try again.";                
                this.msgVariant='warning';
                return;
              }
              
              this.list.sailingId.splice(1,this.list.sailingId.length-1);
              this.updating=true;
              var listId=-1;
              var postData={
                action:'ListCreate',
                route:'lists',
                listData:this.list
              }
              if(this.listSelected>-1){
                listId=this.listData[this.listSelected].listId;
                postData={
                  action:'ListUpdate',
                  route:'lists',
                  listData:this.list,
                  listId:listId
                }
              }

              axios.post('$router',postData).
              then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open('$root/cms','_self');
                  // this.msgVariant='success';
                  // this.msgText="List successfully updated!";
                  // setTimeout(function(){
                  //   this.msgText="";
                  // }.bind(this),3000);
                }
                
                this.updating=false;
              });
            },
            deleteNotification(){
              
              this.list.notifications.splice(this.notificationIndex,1);
              this.notificationIndex=-1;
            },
            newNotification(){
              if(this.list.notifications==null){
                this.list.notifications=[];
              }
              this.list.notifications.push({                
                email:'',
                name:'',
                phone:'',
                rsvp:false,
                primary:false,
                secondary:false,
                immersion:false,
                photography:false,
                requests:false,
                interview:false,
                dining:false
              });
              this.notificationIndex=this.list.notifications.length-1;
            },
            listClear(){
              this.list={
                listName:'',
                shipId:this.ship.shipId,
                sailingId:[],
                comments:'',
                immExceptions:[],
                templateInvite:[],
                templateWelcome:[],
                templateAccess:[],
                subjectInvite:'',
                subjectWelcome:'',
                allowReassign:0,
                allowRsvp:1,
                allowGuests:1,
                allowToolbox:1,
                welcomeLetters:1,
                allowFlightPrefs:1,
                testList:0,
                modules:[
                  {
                    title:"Content Creation",
                    name:'content',
                    buttonText:'Request Now',
                    highlight:false,
                    active:true
                  }
                ],
                notifications:[]
              }
              var mods=this.ship.shipData.modules;
              Object.keys(mods).forEach(function(mod,index){
                this.list.modules.splice(mods[mod].position,1,{
                  title:mods[mod].label,
                  name:mod,
                  buttonText:mods[mod].buttonText,
                  highlight:mods[mod].new,
                  active:mods[mod].enabled
                })
              }.bind(this));
            },
            setListData(){
              this.listClear();
              var list=this.listData[this.listSelected];
              this.list.listName=list.listName;
              this.list.shipId=list.shipId;
              this.list.sailingId=list.sailingId;
              this.list.immExceptions=list.immExceptions;
              this.list.comments=list.comments;
              this.list.modules=list.modules;
              this.list.notifications=list.notifications
              this.list.inviteType=list.inviteType;
              this.list.templateInvite=list.templateInvite;
              this.list.templateWelcome=list.templateWelcome;
              this.list.templateAccess=list.templateAccess;
              this.list.subjectInvite=list.subjectInvite;
              this.list.subjectWelcome=list.subjectWelcome;
              this.list.subjectAccess=list.subjectAccess;
              this.list.allowReassign=list.allowReassign;
              this.list.allowFlightPrefs=list.allowFlightPrefs;
              this.list.allowRsvp=list.allowRsvp;
              this.list.allowGuests=list.allowGuests;
              this.list.allowToolbox=list.allowToolbox;
              this.list.welcomeLetters=list.welcomeLetters;
              this.list.testList=list.testList;
              this.inviteType=-1;
              this.welcomeType=-1;
              this.accessType=-1;
              if(list.templateInvite.length==1){
                this.inviteType=0;
                this.invite.singleId=list.templateInvite[0];
              }
              if(list.templateInvite.length==3){
                this.inviteType=1;
                this.invite.headerId=list.templateInvite[0];
                this.invite.bodyId=list.templateInvite[1];
                this.invite.footerId=list.templateInvite[2];
              }

              if(list.templateWelcome.length==1){
                this.welcomeType=0;
                this.welcome.singleId=list.templateWelcome[0];
              }
              if(list.templateWelcome.length==3){
                this.welcomeType=1;
                this.welcome.headerId=list.templateWelcome[0];
                this.welcome.bodyId=list.templateWelcome[1];
                this.welcome.footerId=list.templateWelcome[2];
              }

              if(list.templateAccess.length==1){
                this.accessType=0;
                this.access.singleId=list.templateAccess[0];
              }
              if(list.templateAccess.length==3){
                this.accessType=1;
                this.access.headerId=list.templateAccess[0];
                this.access.bodyId=list.templateAccess[1];
                this.access.footerId=list.templateAccess[2];
              }
            }
          },
          beforeMount(){
            this.list.sailingId=[];
          },
          mounted(){
            
            this.listClear();
            
            if(this.listSelected>-1){            
              this.setListData();
              
            }
            if(!this.list.inviteType || isNaN(this.list.inviteType) || this.list.inviteType== null || this.list.inviteType==undefined){
              this.list.inviteType=0;
            }
            var listMods=this.list.modules;
            var shipMods=this.ship.shipData.modules;
            for(var a=0;a<listMods.length;a++){
              listMods[a].disabled=false;              
            }
            var hasDisabled=false;
            Object.keys(shipMods).forEach(function(val){
              if(!shipMods[val].enabled){
                for(var a=0;a<listMods.length;a++){
                  if(listMods[a].name==val){
                    listMods[a].active=false;
                    listMods[a].disabled=true;
                    hasDisabled=true;
                    break;
                  }
                }
              }
            });
            this.modsDisabled=hasDisabled;
            
          },
          watch:{
            'this.list.sailingId'(){
              if(this.list.sailingId.length<2){
                this.list.inviteType=0;
              }
            }
          },
          computed:{
            listShip(){
              var list=this.list;
              for(var a=0;a<this.allShips.length;a++){
                if(this.allShips[a].shipId==list.shipId){
                  return this.allShips[a];
                }
              }              
            },
            hasPrimary(){
              for(var a=0;a<this.list.notifications.length;a++){
                if(this.list.notifications[a].primary){
                  return true;
                }
              }
              return false;
            },
            hasSecondary(){
              for(var a=0;a<this.list.notifications.length;a++){
                if(this.list.notifications[a].secondary){
                  return true;
                }
              }
              return false;
            },
            currentShipByIndex(){
              var ships=this.allShips;
              for(var a=0;a<ships.length;a++){
                if(ships[a].shipId==this.list.shipId){
                  return a;
                }
              }
              return -1;
            }
          }
        });
      </script>
HTML;

    return $html;
  }