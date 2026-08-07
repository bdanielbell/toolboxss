<?php 

  header("Content-Type: text/html; charset=ISO-8859-1");
  $admCurrentSailing=json_encode($adminData->sailing);
  $admCurrentShip=json_encode($adminData->ship);
  $admShipContext=$adminData->shipContext ?? 0;
  $admSailingContext=$adminData->sailingContext;
  $shipId=0;
  if(isset($adminData->ship->shipId)){
    $shipId=$adminData->ship->shipId;
  }

//   if(isset($_GET['oagupdate']) && $Core->userId==1){
//     // CC Update 
//     $sql="SELECT refId, items, shipId, items_new FROM content_creation WHERE items_new IS NULL";
//     // $sql="SELECT refId, items FROM content_creation WHERE shipId=$shipId AND items <> ''";
    
//     $res=$Core->query($sql);
//     if($res->num_rows>0){
//       while($cc=$res->fetch_object()){
//         $refId=$cc->refId;      
//         $items=$cc->items;
//         $items=json_decode($items);
//         $shipId=intval($cc->shipId);
//         $ccData=$Core->query("SELECT contentCreationItems FROM ships WHERE shipId=$shipId")
//           ->fetch_object()
//           ->contentCreationItems;        
//         $ccData=json_decode($ccData);      
//         $ccList=[];
//         foreach($ccData as $value){
//           $ccList[]=$value->label;
//         }
//         $newList=[];
//         foreach($items as $item){
//           if($pos=in_array($item, $ccList)){
//             $pos=array_search($item, $ccList);          
//             $newList[]=$pos;
//           }else{
//             $newList[]=$item;
//           }
//         }
//         $newList=json_encode($newList);
//         $sql=<<<SQL
//           UPDATE content_creation 
//           SET items_new=? 
//           WHERE refId=$refId
// SQL;
//         $Core->Prepared($sql,'s',[$newList]);
//       }  
//     }
//   }


  $acl=json_encode($Core->acl);
  foreach($adminData->allShips as $index=>$ship){
    unset($adminData->allShips[$index]->agendaNotes);
    unset($adminData->allShips[$index]->agendaNotesPdf);
    unset($adminData->allShips[$index]->contentCreationHeader);
    unset($adminData->allShips[$index]->dashboardHeaderReservation);
    unset($adminData->allShips[$index]->dashboardHeaderHtml);
    unset($adminData->allShips[$index]->irData);
    unset($adminData->allShips[$index]->irHeader);
    unset($adminData->allShips[$index]->irNoProdText);
    unset($adminData->allShips[$index]->faqEnabled);
    unset($adminData->allShips[$index]->faqHtml);
    unset($adminData->allShips[$index]->faqImage);
    unset($adminData->allShips[$index]->faqPdf);
    unset($adminData->allShips[$index]->hidden);
    unset($adminData->allShips[$index]->irCutoffDate);
    unset($adminData->allShips[$index]->irProdSupport);
    unset($adminData->allShips[$index]->irProdText);
    unset($adminData->allShips[$index]->irProdText);
    unset($adminData->allShips[$index]->irTopicLimit);
    unset($adminData->allShips[$index]->photographyHeader);
    unset($adminData->allShips[$index]->shipData->dpk);
    unset($adminData->allShips[$index]->shipData->tools);
  }
  $ships=json_encode($adminData->allShips);
  $sailings=json_encode($adminData->allSailings);
  $lists=$adminData->lists;
  $listFilter=0;
  $listSelected=-1;
  if(isset($_SESSION['lastList'])){
    $listFilter=intval($_SESSION['lastList']); 
    // $listSelected=$listFilter;    
  }
  $selectedListId=-1;
  $ldId=-1;
  if(isset($_SESSION['currentListDrop'])){
    $ldId=$_SESSION['currentListDrop'];   
    
  }
  foreach($lists as $listKey=>$listItem){  

    unset($lists[$listKey]->comments);
    unset($lists[$listKey]->immExceptions);
    unset($lists[$listKey]->immersions);
    unset($lists[$listKey]->notifications);
    unset($lists[$listKey]->subjectAccess);
    unset($lists[$listKey]->subjectInvite);
    unset($lists[$listKey]->subjectWelcome);

    $listItem->rsvpYes=0;
    $listItem->rsvpNo=0;
    $listItem->rsvpNR=0;
    $listItem->rsvpTotal=0;
    if($listItem->listId==$ldId){
      $selectedListId=$listItem->listId;      
    }

    foreach($listItem->listUsers as $luKey=>$lu){
      $lu->immersions=array(
        'reqData'=>array(),
        'reqStatus'=>0
      );    
      $lu->interview=array();
      if($ir=$Core->query("SELECT reqData, reqStatus FROM immersion_requests WHERE shipId={$listItem->shipId} AND userId={$lu->userId}")->fetch_object()){
        $ir->reqData=json_decode($ir->reqData);
        $ir->reqStatus=intval($ir->reqStatus);
        $lu->immersions=$ir;          
      }
      $lu->hasPhotog=0;
      if($phr=$Core->query("SELECT COUNT(refId) AS hasRequest FROM photography WHERE listId={$listItem->listId} AND userId={$lu->userId}")->fetch_object()->hasRequest){
        if(intval($phr)>0){
          $lu->hasPhotog=1;
        }
      }
      $sql="SELECT agendaType FROM agenda_items WHERE shipContext={$listItem->shipId} AND userId={$lu->userId}";
      $agRes=$Core->query($sql);
      $lu->agendaPhoto=0;
      $lu->agendaMedia=0;
      $lu->agendaInterview=0;

      $lu->ccRequest=$Core->query("SELECT * FROM content_creation WHERE userId={$lu->userId} AND listId={$listItem->listId}")->fetch_object()?true:false;
      $lu->intRequest=$Core->query("SELECT * FROM interview_requests WHERE userId={$lu->userId} AND listId={$listItem->listId}")->fetch_object()?true:false;
      if(isset($lu->rsvp->rsvpStatus)){
        switch($lu->rsvp->rsvpStatus){

          case 0:
          case 1:
            $listItem->rsvpNR++;
            $listItem->rsvpTotal++;
            break;
          case 3:
          case 5:
            $listItem->rsvpYes++;
            $listItem->rsvpTotal++;
            break;
          case 2:
          case 4:
            $listItem->rsvpNo++;
            $listItem->rsvpTotal++;
            break;
        }
  
      }
      
      while($ag=$agRes->fetch_object()){
        switch(intval($ag->agendaType)){
          case 3: //Media
            $lu->agendaMedia++;
            break;
          case 4: //Photo
            $lu->agendaPhoto++;
            break;
          case 5: //Int
            $lu->agendaInterview++;
            break;
        }
      }
      // unset($lu->rsvp->rsvpData);
      // unset($lu->agendaPhoto);
      // unset($lu->agendaMedia);
      // unset($lu->agendaInterview);
      // unset($lu->linkedGuest);
      // unset($lu->sailingId);
      if(isset($lu->user->lastName)){
        $lu->nameFormat=$lu->user->lastName.", ".$lu->user->firstName;
      }else{
        $lu->nameFormat=$lu->user->firstName;
      }
      if($Core->userId==1){
        if(!isset($lu->user->firstName)){
          echo "BAD USER: ".$lu->userId."<br>";         
        }
      }
      // if($listKey==7 && $luKey==0){
      //  var_dump($lu);die();
      // }
      $lists[$listKey]->listUsers[$luKey]=$lu;
      $lists[$listKey]->rsvpYes=$listItem->rsvpYes;
      $lists[$listKey]->rsvpNo=$listItem->rsvpNo;
      $lists[$listKey]->rsvpNR=$listItem->rsvpNR;
      $lists[$listKey]->rsvpTotal=$listItem->rsvpTotal;
      
    }

    usort($lists[$listKey]->listUsers, function($a,$b){
      if ($a->nameFormat == $b->nameFormat) {
        return 0;
      }
      return ($a->nameFormat < $b->nameFormat) ? -1 : 1;
    });
  }
  
  //New method
  
  foreach($lists as $key=>$list){
    $lists[$key]->guestCount=sizeof($list->listUsers);
    // unset($lists[$key]->listUsers);
    if($list->listId!=$selectedListId){
      $lists[$key]->listUsers=array();
    }    
  }

  $sailingId=0;
  if(isset($adminData->sailing->sailingId)){
    //$sailingId=$adminData->sailing->sailingId;
  }

  $myPerms=json_encode($Core->acl);

  if(isset($_SESSION['admShipContext'])){
    $shipId=$_SESSION['admShipContext'];
  }
  
  $perPage=array();
  $pageOptions=array();
  $currentPage=array();
  $totalRows=array();

  foreach($adminData->lists as $key=>$list){
    $perPage[]=100;
    $pageOptions[]=array(5,10,15,25,20,50,75,100,125,150,200);
    $currentPage[]=1;
    $totalRows[]=0;
    // $totalRows[]=sizeof($list->listUsers);
  }

  $perPage=json_encode($perPage);
  $pageOptions=json_encode($pageOptions);
  $totalRows=json_encode($totalRows);
  $currentPage=json_encode($currentPage);
  // require '_rsvp-form.php';
  require 'dashboard-tabs/ships-events.php';
  require 'dashboard-tabs/guests.php';
  // require 'dashboard-tabs/templates.php';
  // require 'dashboard-tabs/filemanager.php';
  require 'dashboard-tabs/listdata.php';

  $noShipWarning=false;
  if(isset($_SESSION['noShipContext']) && $_SESSION['noShipContext']){
    unset($_SESSION['noShipContext']);
    $noShipWarning=true;
  }

  $noShipWarning=json_encode($noShipWarning);

  $lastTab=0;
  if(isset($_SESSION['acpLastTab'])){
    $lastTab=intval($_SESSION['acpLastTab']);
  }else{
    if(sizeof($adminData->allShips)==1 || $admShipContext > 0){
      $lastTab=1;

      if($Core->acl->userLevel=='EXE'){
        $lastTab=0;
      }      
    } 
  }


  // if(isset($_GET['bdb'])){
    // echo "<pre>";
    // var_dump($lists);
    // echo "</pre>";
    // die();
  // }
  // var_dump($lists);die();
  $lists=json_encode($lists);
  
  // if(isset($_GET['bdb'])){
    
  //   echo $lists;
    
  //    die();
  // }

  // if($Core->userId==1){
  //   echo "PHP Loaded";
  //   die();
  // }

  $signedInHtml=<<<HTML
  <div v-cloak id='app' class= 'adm-page-container w-100 acp p-4'>     
    <b-alert variant='warning' v-if='noShipWarning' show class='my-2' dismissible>
      The module you are trying to access requires a ship context. Set your ship context below, and then try again.<br><i>Closing in {{shipWarnClosing}} second{{(shipWarnClosing==1?'':'s')}}...</i>
    </b-alert> 
    <!-- <div class='mb-3 w-25' v-if='admCurrentShip.length!=0'>
      <b-form-select v-model='currentSailing'>
        <b-form-select-option :value='0'>All Sailings for {{admCurrentShip.shipName}}</b-form-select-option>
        <b-form-select-option
          v-for='(sailing,sailingId) in sailings'
          :key="'top-sailing-filter-item-id-'+sailingId"
          :value='sailing.sailingId'
        >
          {{sailing.sailingLocation}}: {{sailing.sailingDateStartF}} to {{sailing.sailingDateEndF}}
        </b-form-select-option>
      </b-form-select>
    </div>   -->
    <b-modal lazy v-model='showEgg' ok-only title='God Save the Queen'>
      <div class='w-100 text-center'>
        <b-img src="$root/images/cms/hmqe.png"></b-img>
      </div>
    </b-modal>
    <b-tabs v-if="showTabs" v-model='adminTab' class='admin-tabs'>
      <b-tab title='Ships & Sailings'>
        $shipsEvents
      </b-tab>
      <template v-if='admShipContext>0'>
        <b-tab title='Lists'>
          $listTab
        </b-tab>
        <b-tab title='Guests'>
          $guestTable
        </b-tab>
        <b-tab v-if="acl.userLevel=='ADM'" class='admin-super' title='User Manager' @click='goToSap'></b-tab>
      </template>
    </b-tabs>
    <b-alert show v-if="!showTabs" variant="warning">
      Sorry, you do not have access to this yet.
    </b-alert>

  </div>
  <script src="$root/include/ckeditor.js"></script>      
  <script src="$root/include/vue/ckeditor.js"></script>
  <script>
    const MAIL_INVITE=1;
    new Vue({
      el:'#app', 
      data:{
        ldId:$ldId,
        searching:false,
        searchRes:[],
        searchTerm:'',
        loadingList:false,
        listSelected:$listSelected,
        acl:$acl,        
        shipWarnClosing:10,
        noShipWarning:$noShipWarning,
        showEgg:false,
        adminTab:$lastTab,
        guestApprove:false,
        listFilter:$listFilter,
        admShipContext:$admShipContext,
        admCurrentShip:$admCurrentShip,
        admSailingContext:$admSailingContext,
        admCurrentSailing:$admCurrentSailing,      
        userFile:[],
        currentList:0,
        currentSailing:$admSailingContext,
        shipContext:$shipId,
        ships:$ships,
        lists:$lists,
        sailings:$sailings || [],
        sailingId:$sailingId,
        cmsAcl:$cmsAcl,
        myPerms:$myPerms,
        showSidebar:false,
        currentRsvpData:{},
        users:[],
        currentUser:-1,
        inviteConfirm:false,
        sendingTest:false,
        tErrText:'',
        showRsvp:false,
        lastTab:$lastTab,
        tErrVariant:'',
        listTitles:[],
        listIds:[],
        showTabs:true,
        filter:null,     
        perPage:$perPage,
        currentPage:$currentPage,      
        pageOptions:$pageOptions,
        detailsTab:[],
        filteredItems:[],
        fields:[],
        filteredCt:0
      },      
      mounted(){ 

        if(this.noShipWarning){
          var sw=setInterval(function(){
            this.shipWarnClosing--;
            if(this.shipWarnClosing==0){
              clearInterval(sw);
              this.noShipWarning=false;
            }            
          }.bind(this),1000);
        }

        // this.loadFields();
        if(this.listSelected==-1){
          if(this.listFilter>0){
            for(var a=0;a<this.visibleLists.length;a++){
              if(this.visibleLists[a].listId==this.listFilter){
                this.listSelected=a;
                break;
              }
            }
          }
        }

        if(this.ldId>-1){
          for(var a=0;a<this.visibleLists.length;a++){
            if(this.visibleLists[a].listId==this.ldId){
              this.listSelected=a;
              break;
            }
          }
        }
        
        if(this.acl.userLevel=='LST'){
          var hasRights=false 
          this.acl.listAssignments.forEach(item=>{
            var x=this.lists.findIndex(x=>x.listId==item)
            if(x>-1){
              hasRights=true 
            }
          })
          if(!hasRights){
            this.showTabs=false;
            // console.log("NO RIGHTS")
          }
        }
        
      },
      watch:{
        listSelected(){
          if(this.listSelected>-1){
            this.loadListGuests();
          }
        },
        adminTab(){
          if(this.adminTab==3){
            this.adminTab=this.lastTab;
            return;
          }
          this.lastTab=this.adminTab;
          axios.post('$router',{
            route:'acp',
            action:'SetLastTab',
            tab:this.adminTab
          });
        },
        filter(){
          if(this.filter=='Queen Elizabeth II'){
            // console.log('Here');
            this.showEgg=true;
          }
        },
        currentSailing(){
          axios.post('$router',{
            action:'SetSailingContext',
            route:'acp',
            sailing:this.currentSailing
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
             // window.location.reload();
            }
          })
        },
        currentList(){
          if(this.currentList==-1){
            return;
          }
          axios.post('$router',{
            action:'UsersByList',
            route:'acp',
            listId:this.filterList[this.currentList].listId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              this.users=data.users
            }
          });
        }
      },
      computed:{
        listTotals(){
          var lists=this.visibleLists;
          var data=[];
          for(var a=0;a<lists.length;a++){
            var listUsers=lists[a].listUsers;
            var totalYes=0;
            var totalNo=0;
            var totalNr=0;
            var totalInv=0;
            for(var b=0;b<listUsers.length;b++){
              var lu=listUsers[b];
              switch(lu.rsvp.rsvpStatus){
                case 0:
                  
                  break;
                case 4:
                case 2: // Decline
                  totalInv++;
                  totalNo++;
                  break;
                case 3: // Accepted
                case 5: // Accepted
                  totalYes++;
                  totalInv++;
                  break;
                case 1: // NR
                  totalNr++;
                  totalInv++;
                  break;
                default:
                  break;
              }
            }
            var listTotal
            data.push({
              listYes:totalYes,
              listNo:totalNo,
              listNr:totalNr,
              listInv:totalInv
            });
          }
          return data;
        },
        visibleLists(){
          var lists=[];
          for(var a=0;a<this.lists.length;a++){
            var addList=false;
            if(a==7){
              // console.log(this.lists[7])
            }
            if(this.lists[a].modules==null){
              this.lists[a].modules={
                immersion:false,
                flight:false,
                interview:false,
                content:false,
                photography:false
              }
            }
            if(this.acl.userLevel=='LST'){
              if(this.acl.listAssignments.includes(this.lists[a].listId)){
                // console.log('LST');
                addList=true;                
              }
            }else{
              // console.log('ADM');
              addList=true;
            }          
            if(addList){
              lists.push(this.lists[a]);
              // console.log(this.lists[a].listId);
            }
            
          }          
          return lists;
        },
        guestData(){
          var data=[];          
          var lists=this.visibleLists;        
          this.listTitles=[];
          this.listIds=[];
          var dataKey=0;
          for(var a=0;a<lists.length;a++){
            if(this.listSelected!=a){
              continue;
            }
            if(this.acl.userLevel=="LST"){
              if(!this.acl.listAssignments.includes(lists[a].listId)){
                continue;
              }
            }

            if((this.currentSailing==0 || lists[a].sailingId.includes(this.currentSailing))){
              this.listTitles.push(lists[a].listName);
              this.listIds.push(lists[a].listId);
              var listUsers=lists[a].listUsers;    
              // data[a]=[];
            
              data[dataKey]=[];
              
              for(var b=0;b<listUsers.length;b++){
                
                var cv={
                  invite:'warning'                
                };

                // if(g[a].user.lastName=='Bell'){
                //   cv={guestName:'success'};
                // }
                var lu=listUsers[b];
                var list=lists[a];
                var rsvp={
                  rsvpStatus:0
                }            
                
              
                if(lu.rsvp){
                  rsvp.rsvpStatus=lu.rsvp.rsvpStatus;
                  if(rsvp.rsvpStatus>2){
                    cv.approved='warning';
                  }
                  if(rsvp.rsvpStatus==5){
                    cv.booking='secondary';
                    if((lu.reservationNo && lu.reservationNo.length>0)&&(lu.stateroom && lu.stateroom.length>0)){
                      cv.booking='success';
                    }else if((lu.reservationNo && lu.reservationNo.length>0)^(lu.stateroom && lu.stateroom.length>0)){
                      cv.booking='warning';
                    }else{
                      lu.reservationNo="";
                      lu.stateroom="";
                    }
                  }

                  
                  switch(rsvp.rsvpStatus){
                    case 0: //Not invited
                      break;
                    case 1: //Invited, no response
                      cv.rsvp='warning';
                      cv.invite='success';
                      break;
                    case 2: //Guest Declined
                      cv.invite='success';
                      cv.rsvp='danger';
                      break;
                    case 3: //RSVP Yes
                      cv.invite='success';
                      cv.rsvp='success';
                      break;
                    case 4: //Admin declined
                      cv.invite='success';
                      cv.rsvp='success';
                      cv.approved='danger';
                      break;
                    case 5: //Admin approved 
                      cv.invite='success';
                      cv.rsvp='success';
                      cv.approved='success';

                      switch(lu.flightStatus){
                        case 0:
                          cv.flight='secondary';
                          break;
                        case 1:
                          cv.flight='warning';
                          break;
                        case 2:
                          cv.flight='success';
                          break;
                      } 
                      if(list.allowFlightPrefs!=1){
                        cv.flight='secondary';
                      }
                      
                      switch(lu.immersions.reqStatus){
                        case 0:                        
                          cv.bImmersion='secondary';
                          break;
                        case 1:
                          cv.bImmersion='warning';
                          break;
                        case 2:
                          cv.bImmersion='success';
                          break;
                      }

                      if(lu.intRequest){
                        if(lu.agendaInterview==0){
                          cv.bInterview='warning';                      
                        }else{
                          cv.bInterview='success';
                        }
                      }else{
                        cv.bInterview='secondary'
                      }

                      if(lu.agendaPhoto==0){
                        if(lu.hasPhotog==1){
                          cv.bPhoto='warning';                      
                        }else{
                          cv.bPhoto='secondary';
                        }
                        
                      }else{
                        cv.bPhoto='success';
                      }

                      if(lu.ccRequest){
                        if(lu.agendaMedia==0){
                          cv.bMedia='warning';                      
                        }else{
                          cv.bMedia='success';
                        }
                      }else{
                        cv.bMedia='secondary';
                      }
                      break;
                  }
                }                

                var noTemplates=false;
                if(list.templateInvite && list.templateInvite.length==0){
                  noTemplates=true;
                  cv.invite='secondary';
                }

                var reservationNo=lu.reservationNo?lu.reservationNo:'';
                var reservationNo2=lu.reservationNo2?lu.reservationNo2:'';
                var stateroom=lu.stateroom?lu.stateroom:'';

                data[dataKey].push({
                  gId: a,
                  reqCC:lu.ccRequest,
                  reqInt:lu.intRequest,
                  linkedGuest:lu.linkedGuest,
                  hasPhotog:(lu.hasPhotog==1?true:false),
                  rsvpWaiting:false,
                  guestIndex:b,
                  showBooking:false,
                  inviteEnabled:(list.allowRsvp==1?true:false),
                  noTemplates:noTemplates,
                  updating:false,
                  approveModal:false,
                  listId:list.listId,
                  userId:lu.userId,
                  inviteSuccess:false,
                  listIndex:a,                
                  luIndex:b,                  
                  confirmSend:false,         
                  approved:true,  
                  sendWelcome:false,  
                  rsvp:{rsvpStatus:rsvp.rsvpStatus},  
                  rsvpSort:rsvp.rsvpStatus,
                  rsvpStatus:rsvp.rsvpStatus,
                  inviteType:list.inviteType,                  
                  rsvpLoading:false,
                  reservationNo:reservationNo,
                  reservationNo2:reservationNo2,
                  stateroom:stateroom,
                  allowFlight:list.allowFlightPrefs==1?true:false,
                  allowWelcome:list.welcomeLetters==1?true:false,
                  sailingId:list.sailingId,
                  agendaMedia:lu.agendaMedia,
                  agendaInterview:lu.agendaInterview,
                  agendaPhoto:lu.agendaPhoto,
                  irStatus:lu.immersions.reqStatus,
                  irCount:lu.immersions.reqData.length,
                  flightStatus:lu.flightStatus,       
                  guestNameSort:lu.user.lastName+', '+lu.user.firstName,     
                  guestNamePlain:lu.user.firstName+' '+lu.user.lastName,
                  guestName:(lu.user.lastName.length>0?lu.user.lastName+', ':'')+lu.user.firstName+" (<a href='$root/cms/guest-details/"+list.listId+"/"+lu.userId+"' target='_self'>Details</a> | <a href='mailto:"+
                    lu.user.emailAddress+"'>Email</a>",
                  mailCount:{
                    invite:lu.inviteCount,
                    welcome:lu.welcomeCount
                  },
                  agenda:[],
                  mailLog:lu.mailings,
                  showAgenda:false,
                  agendaProc:false,
                  _cellVariants:cv
                });
                
              }
              data[dataKey].sort((a,b)=>{
                return a.guestNameSort>b.guestNameSort?1:-1;
              });
              dataKey++;
            }
          }          
          return data;
        },
        inviteEligible(){
          var results=[];
          for(var a=0;a<this.visibleLists.length;a++){            
            var eCt=0;         
            for(var b=0;b<this.visibleLists[a].listUsers.length;b++){
              if(this.visibleLists[a].listUsers[b].rsvp.rsvpStatus==0){
                eCt++;
              }
            }
            if(this.visibleLists[a].templateInvite.length==0){
              eCt=0;
            }
            if(a==this.listSelected){
              results.push(eCt);
            }
            
          }
          return results;
        },
        reInviteEligible(){
          var results=[];
          for(var a=0;a<this.visibleLists.length;a++){
            var eCt=0;          
            for(var b=0;b<this.visibleLists[a].listUsers.length;b++){
              if(this.visibleLists[a].listUsers[b].rsvp.rsvpStatus==1){
                eCt++;
              }
            }
            if(this.visibleLists[a].templateInvite.length==0){
              eCt=0;
            }
            if(a==this.listSelected){
              results.push(eCt);
            }          
          }
          return results;
        },
        filterList(){
          var shipId=this.shipContext;
          var sailingId=this.sailingId;
          var list={};
          var ship={};

          Object.assign(list, this.visibleLists);
          Object.assign(ship, this.ships);
          if(shipId==-1 && sailingId==-1){
            return list;
          }

          if(sailingId>-1){
            sailingId=this.sailings[sailingId].sailingId;
            Object.entries(list).forEach(([key,item])=>{
              if(item.sailingId!=sailingId){
                delete list[key];
              }
            });
          }
          
          if(shipId>-1){
            //shipId=this.ships[shipId].shipId;
            Object.entries(list).forEach(([key,item])=>{              
              if(item.shipId!=shipId){
                delete list[key];
              }
            });   
          }           
          return list;
        }
      },
      methods:{  
        loadFields(){
          if(this.admShipContext>0){
          var ship;
          for(var a=0;a<this.ships.length;a++){
            if(this.ships[a].shipId==this.admShipContext){
              ship=this.ships[a];
              break;
            }
          }
          this.fields=[];
          for(var a=0;a<this.visibleLists.length;a++){
            var modules={
              immersion:false,
              flight:false,
              interview:false,
              content:false,
              photography:false
            }
            for(var b=0;b<this.visibleLists[a].modules.length;b++){
              var m=this.visibleLists[a].modules[b];            
              modules[m.name]=m.active;              
            }
            if(this.listSelected==a){
              break;
            }
          }
            // console.log(modules);
            this.fields.push([
              {
                  key:'guestName',
                  label:'Guest Name',
                  sortable:true
                },
                {
                  key:'invite',
                  label:'Invited'
                },
                {
                  key:'rsvp',
                  label:'RSVP Yes',
                  sortable:true
                },
                {
                  key:'approved',
                  label:'Approved'
                },
                {
                  key:'booking',
                  label:'Booking Number'
                }
            ]);
            if(modules.flight && this.visibleLists[a].allowFlightPrefs==1){
              this.fields[this.fields.length-1].push(
                {
                  key:'flight',
                  label:'Flight Details'
                },
              );
            }
            if(modules.immersion){
              this.fields[this.fields.length-1].push(
                {
                  key:'bImmersion',
                  label:'Immersions'
                },
              );
            }
            if(modules.interview){
              this.fields[this.fields.length-1].push(
                {
                  key:'bInterview',
                  label:'Interviews'
                },
              );
            }
            if(modules.photography){
              this.fields[this.fields.length-1].push(
                {
                  key:'bPhoto',
                  label:'Photography'
                },
              );
            }
            this.fields[this.fields.length-1].push(
              {
                key:'bMedia',
                label:'Media'
              },
            );   

        }
        },
        contextChanged(ctx){
          // console.log(ctx);
        },
        openList(listId){
          for(var a=0;a<this.lists.length;a++){
            if(this.lists[a].listId==listId){
              this.listSelected=a;
              this.focusNewList(listId);
              this.searchRes=[];
              this.searchTerm="";
              break;
            }
          }
          
        },
        guestSearch(){
          var term=this.searchTerm;
          this.searchRes=[];
          if(term.length<2){
            this.searchRes=[];            
            return;
          }
          this.searching=true;
          axios.post('$router',{
            action:'GuestSearchFull',
            route:'acp',
            term:term,
            shipId:this.admShipContext
          }).then(response=>{
            var data=response.data;
            this.searching=false;
            if(data.result==1){
              this.searchRes=data.searchRes;
              if(term.length<2){
                this.searchRes=[];
              }
            }
          })
        },
        getFilterData(filteredData){
          if(filteredData){
            this.filteredCt=filteredData.length;
          }
        },
        focusNewList(listId){
          this.adminTab=2;
          this.listFilter=listId;
          for(var a=0;a<this.visibleLists.length;a++){
            if(this.visibleLists[a].listId==listId){
              this.listSelected=a;
              this.loadListGuests();
              
              break;
            }
          }
          this.setLastList(listId);
        },
        loadListGuests(){
          this.loadingList=true;
          var list={};
          for(var a=0;a<this.visibleLists.length;a++){
            this.visibleLists[a].listUsers=[];
            if(a==this.listSelected){
              list=this.visibleLists[a];
            }
          }

          
          axios.post('$router',{
            action:'LoadListGuests',
            route:'acp',
            listId:list.listId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              list.listUsers=data.listUsers;
              this.loadFields();
              // console.log(list.listUsers);
            }else if(data.result==-999){
              window.open('$root/cms?session=expired','_self');
              return;
            }
            this.loadingList=false;
          });
        },
        clearListFilter(){
          this.listFilter=0;
          axios.post('$router',{
            action:'ClearListFilter',
            route:'acp'
          });
        },
        filterData(data){      
          this.filteredItems=[];
          for(var a=0;a<data.length;a++){             
            var gId=data[a].gId;            
            if(!this.filteredItems.includes(gId)){
              this.filteredItems.push(gId);
            }
          }
        },
        setLastList(listId){
          axios.post('$router',{
            action:'SetLastList',
            route:'acp',
            listId:listId
          })
        },
        goToSap(){
          window.open('$root/cms/admin','_self');
          return;
        },
        sortCompare(aRow, bRow, key, sortDesc, formatter, compareOptions, compareLocale) {
          var a;
          var b;
          if(key=='guestName'){
            //return a.guestNamePlain < b.guestNamePlain ? -1 : a.guestNamePlain > b.guestNamePlain ? 1 : 0;
            a = aRow.guestNameSort;
            b = bRow.guestNameSort;            
          }
          if(key=='rsvp'){
            a = aRow.rsvpSort;
            b = bRow.rsvpSort;
            switch(a){
              case 0:
                a=sortDesc?a:9;
                break;
              case 1:
                a=sortDesc?a:8;
                break;
            }
            switch(b){
              case 0:
                b=sortDesc?b:9;
                break;
              case 1:
                b=sortDesc?b:8;
                break;
            }
          }
          
          return a < b ? -1 : a > b ? 1 : 0
          
        },
        exportAllImmReq(ship){
          axios.post('$router',{
            action:'DownloadAllRequests',
            route:'ship',
            shipId:ship.shipId,
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.fileId;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }else{
              this.\$bvModal.msgBoxOk(
              'There are no immersion requests to export for this ship!'
              ,                  
              {
                title:'Export',
                headerClass: 'p-2 border-bottom-0',
                footerClass: 'p-2 border-top-0',
                buttonSize:'sm'
              });
            }
          });
        }, 
        exportAllShip(ship){
          // console.log("HERE")
          axios.post('$router',{
            action:'ExportByShip',
            route:'lists',
            shipId:ship.shipId,
            shipName:ship.shipName,            
            fullShip:1
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.fileId;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }else{
              this.\$bvModal.msgBoxOk(
              'There are no guests to export for this ship!'
              ,                  
              {
                title:'Export',
                headerClass: 'p-2 border-bottom-0',
                footerClass: 'p-2 border-top-0',
                buttonSize:'sm'
              });
            }
          });
        },          
        exportEmmaShip(ship){
          axios.post('$router',{
            action:'ExportEmmaShip',
            route:'lists',
            shipId:ship.shipId,
            shipName:ship.shipName,            
            fullShip:1
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.fileId;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }else{
              this.\$bvModal.msgBoxOk(
              'There are no guests to export for this ship!'
              ,                  
              {
                title:'Export',
                headerClass: 'p-2 border-bottom-0',
                footerClass: 'p-2 border-top-0',
                buttonSize:'sm'
              });
            }
          });
        },
        exportPSS(ship){
          axios.post('$router',{
            action:'ExportPSS',
            route:'lists',
            shipId:ship.shipId,
            shipName:ship.shipName
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.fileId;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }else{
              this.\$bvModal.msgBoxOk(
              'There are no guests to export for this ship!'
              ,                  
              {
                title:'Export',
                headerClass: 'p-2 border-bottom-0',
                footerClass: 'p-2 border-top-0',
                buttonSize:'sm'
              });
            }
          });
        },
        exportAllSailing(sailing){
          axios.post('$router',{
            action:'ExportByShip',
            route:'lists',
            sailId:sailing.sailingId,
            shipId:sailing.shipId,
            sailName:sailing.sailingLocation+": "+sailing.sailingDateStartF+" to "+sailing.sailingDateEndF,
            fullShip:0
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.fileId;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }else{
              this.\$bvModal.msgBoxOk(
              'There are no guests to export for this sailing!'
              ,                  
              {
                title:'Export',
                headerClass: 'p-2 border-bottom-0',
                footerClass: 'p-2 border-top-0',
                buttonSize:'sm'
              });
            }
          });
        },
        updateBooking(item){
          
          axios.post('$router',{
            action:'UpdateBooking',
            route:'guests',
            listUser:{
              listId:item.listId,
              userId:item.userId,
              reservationNo:item.reservationNo,
              reservationNo2:item.reservationNo2,
              stateroom:item.stateroom
            },
            shipId:this.shipContext,
            sendWelcome:item.sendWelcome?1:0
          }).then(response=>{
            var data=response.data;
            if(data.result==1){       
              var lu=this.visibleLists[item.listIndex].listUsers[item.luIndex];
              lu.reservationNo=item.reservationNo;   
              lu.reservationNo2=item.reservationNo2;      
              lu.stateroom=item.stateroom;   
              
                this.\$bvModal.msgBoxOk(
                'Booking information updated!'
                ,                  
                {
                  title:'Guest Booking',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                });
              
            }
          });
        },
        inviteAll(id,reinvite=false){
          var status=0
          if(reinvite){
            status=1;
          }
          var counter=0;
          this.\$bvModal.msgBoxConfirm(
            'You are about to send invitations to all eligible guests on this list. Are you sure you want to do this?',
            {
              title:'List Eligible Invite',
              okVariant:'warning',
              okTitle:'Yes',
              cancelVariant:'secondary',
              cancelTitle:'No',
              headerClass: 'p-2 border-bottom-0',
              footerClass: 'p-2 border-top-0',
              buttonSize:'sm'
            }
          ).then(value=>{
            if(value){
              var list=this.lists[this.listSelected];
              var users=[];
              for(var a=0;a<list.listUsers.length;a++){
                var lu=list.listUsers[a];
                if(lu.rsvp.rsvpStatus==status){
                  users.push(lu.userId);
                  counter++;
                }
              }

              axios.post('$router',{
                action:'MultiGuestInvite',
                route:'acp',
                listId:list.listId,
                userIds:users,
                templateIds:list.templateInvite,
                shipId:this.admShipContext
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  for(var a=0;a<list.listUsers.length;a++){
                    if(users.includes(list.listUsers[a].userId)){
                      list.listUsers[a].rsvp.rsvpStatus=1;
                    }
                  }
                  this.\$bvModal.msgBoxOk(
                    counter.toString()+' eligible guest'+(counter==1?' has':'s have')+' been '+(status==1?'re-':'')+'invited!'
                  ,                  
                  {
                    title:'List Eligible Invite',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }); 
                }
              });
            }
          });
        },
        getSailingDates(sailingId){
          if(sailingId.length==0){
            return "Not approved for any sailings yet";
          }
          var sailingText="";
          for(var a=0;a<this.sailings.length;a++){
            if(sailingId.includes(this.sailings[a].sailingId)){
              sailingText+=this.sailings[a].sailingDateStartF+" to "+
                this.sailings[a].sailingDateEndF+", ";
            }
          }
          sailingText=sailingText.substring(0,sailingText.length-2);
          return sailingText;
        },
        getSailingDate(sailingId){              
          var sailingText="";
          for(var a=0;a<this.sailings.length;a++){
            if(sailingId==this.sailings[a].sailingId){
              sailingText+=this.sailings[a].sailingDateStartF+" to "+
                this.sailings[a].sailingDateEndF+", ";
            }
          }
          sailingText=sailingText.substring(0,sailingText.length-2);
          return sailingText;
        },

        downloadAgenda(row){
          axios.post('$router',{
            action:'PrintAgendas',
            route:'pdf',
            listId:row.item.listId,
            userId:row.item.userId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.file;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }
          });

        },
        getAgenda(row){
          row.item.agendaProc=true;
          axios.post('$router',{
            action:'GetFullAgenda',
            route:'guests',
            userId:row.item.userId,
            shipId:this.shipContext,
            listId:row.item.listId,
            sailId:row.item.sailingId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              row.item.agenda=data.agenda;
            }
            row.item.agendaProc=false;
            row.item.showAgenda=true;
          })
        },
        exportList(listId){
          axios.post('$router',{
            action:'ExportFullList',
            route:'lists',
            listId:listId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.fileId;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }
          });
        },
        exportEmma(listId){
          axios.post('$router',{
            action:'ExportEmmaList',
            route:'lists',
            listId:listId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.fileId;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }
          });
        },
        aclFilter(item){
          switch(this.acl.userLevel){
            case 'ADM':
              return true;
              break;
            case 'EXE':
              return(this.acl.permissions[item]);
              break;            
            default:
              return false;
          }          
        },
        clearCurrentPage(){
          for(var a=0;a<this.currentPage.length;a++){
            this.currentPage[a]=1;
          }
        }, 
 
        printAgendas(listId){
          axios.post('$router',{
            action:'PrintAgendas',
            route:'pdf',
            listId:listId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              var file=data.file;
              window.open('$root/get-temp-file.php?fileId='+file, '_self');
            }
          });
        },
        openAgenda(userId){
          window.open('$root/cms/agenda/guest/'+userId);
        },
        openDetails(listId, userId, tabSelected){
          window.open('$root/cms/guest-details/'+listId+'/'+userId+'/'+tabSelected, '_self');
        },
        agendaShip(){
          window.open('$root/cms/agenda/ship','_self');
        },
        approveGuest(gId,key){          
          var guestData=this.guestData[gId][key];
          guestData._cellVariants.approved=(guestData.approved?'success':'danger');
          guestData.rsvpStatus=(guestData.approved?5:4);

          axios.post('$router',{
            action:'ApproveGuest',
            route:'lists',
            listId:guestData.listId,
            userId:guestData.userId,
            reservationNo:guestData.reservationNo,
            stateroom:guestData.stateroom,
            approve:guestData.approved?1:0,
            shipId:this.admShipContext
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              this.\$bvModal.msgBoxOk(
                'Guest has been successfully '+(guestData?'approved':'denied')+data.mailResult+'!'
              ,                  
              {
                title:'Guest Status',
                headerClass: 'p-2 border-bottom-0',
                footerClass: 'p-2 border-top-0',
                buttonSize:'sm'
              }); 
            }
          });
        },
        editEvent(eId){
          window.open('$root/cms/event/edit/'+eId,'_self');
        },
        manageEvent(eId){
          window.open('$root/cms/event/manage/'+eId,'_self');
        },
        addEvent(){
          window.open('$root/cms/event/','_self');
        },
        addShip(){
          window.open('$root/cms/ship','_self');
        },
        editShip(shipId){
          window.open('$root/cms/ship/edit/'+shipId,'_self');
        },
        manageShip(shipId){
          window.open('$root/cms/ship/manage/'+shipId,'_self');
        },
        singleInvite(row){
          var list=this.visibleLists[this.listSelected];
          var lu={};
          for(var a=0;a<list.listUsers.length;a++){
            if(list.listUsers[a].userId==row.item.userId){
              lu=list.listUsers[a];
            }
          }
          // console.log('done');
          // return;
          // var lu=list.listUsers[row.item.luIndex];
          // console.log(list.listId, lu.userId, list.templateInvite);
          // return;
          axios.post('$router',{
            action:'SingleGuestInvite',
            route:'acp',
            listId:list.listId,
            userId:lu.userId,
            shipId:this.admShipContext,
            templateIds:list.templateInvite
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              if(lu.rsvp.rsvpStatus==0){
                lu.rsvp.rsvpStatus=1;
              }
              row.item.inviteSuccess=true;
              row.item.mailCount.invite++;
              setTimeout(function(){
                row.item.inviteSuccess=false;
              }.bind(this),3000);
            }
          });
        },
        updateStatus(row, gId){
          var data=row.item;
          var luItem=this.lists[this.listSelected].listUsers[data.luIndex];
          // var luItem=this.visibleLists[data.listIndex].listUsers[data.luIndex];
          luItem.reservationNo=data.reservationNo;
          luItem.rsvp.rsvpStatus=data.rsvpStatus;
          data.updating=true;
          axios.post('$router',{
            action:'StatusOverride',
            route:'lists',
            listId:data.listId,
            userId:data.userId,
            rsvpStatus:data.rsvpStatus
          }).then(response=>{
            var data=response.data; 
                      
            row.item.updating=false;
          })
          row.toggleDetails();
        },
        openToTab(row,tabId){                            
          if(!row.detailsShowing){
            row.toggleDetails();
          }
          row.item.detailsTab=tabId;
        },
        manageGuests(listId){
          this.listFilter=listId;
          this.adminTab=2;
        },
        openLink(url){
          window.open(url,'_self');
        },
        addGuest(){
          window.open('$root/cms/add-guest','_self');
        },
        newList(){
          window.open('$root/cms/lists','_self');
        },
        setShipContext(shipId){
          axios.post('$router',{
            route:'acp',
            action:'SetShipContext',
            ship:shipId
          }).then(response=>{
            var data=response.data;
            if(data.result==1){
              window.location.reload();
            }
          })
        },
        testImport(){

          if(this.userFile.length==0){

            return;
          }
          var formData=new FormData();
          var userFile=this.userFile;

          if(userFile!=null){
            if(userFile.name){               
              formData.append('file[]',userFile);
            }
          }
          formData.append('action','BatchImportUsers');
          formData.append('route','users');

          axios.post('$router',formData,{
            header:{
              'Content-type':'mutipart/form-data'
            }  
          })
        },
        updateList(){
          var list=this.filterList[this.currentList];
          axios.post('$router',{
            action:'UpdateList',
            route:'acp',
            list:list
          }).then(response=>{
            var data=response.data;
            if(data.result==1){

            }
          })
        },
        testInvite(){
          axios.post('$router',{
            action:'TestInvite',
            route:'acp',
            list:this.filterList[this.currentList]
          })
        }
      }
    });
  </script>
HTML;
