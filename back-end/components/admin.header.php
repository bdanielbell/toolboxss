<?php 

  function HeaderHTML($Core, $menu){
    $root=$Core->root;
    $router=$Core->router;
    $Core->LoadAdminData();
    $adminData=$Core->adminData;
    $pwMode=json_encode($Core->passwordMode);
    require CORE_DOC_ROOT.'components/menudata/'.$menu.'.php';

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
    
    $menuData=MenuData($Core);
    $shipId=0;
    if(isset($adminData->ship->shipId)){
      $shipId=$adminData->ship->shipId;
    }

    if(isset($adminData->ship->shipData)){
      $bgColor=$adminData->ship->shipData->adminColor;
      $adminData->ship->shipData->adminText=GetContrastColor($bgColor);
    }

    $admCurrentShip=0;
    $admCurrentSailing=0;

    // $url=strtolower($_SERVER['REQUEST_URI']);
    // if(strpos($url,"/cms/ship/")===false){
    //   if(isset($_SESSION['immLock'])){
    //     //Clear the immersion lock
    //     $Core->query("UPDATE settings SET settingValue='' WHERE settingName='immersionLock'");
    //     unset($_SESSION['immLock']);
    //   }
    // }

  //   $lists=$adminData->lists;
  //   foreach($lists as $key=>$list){
  //     foreach($list->listUsers as $id=>$lu){
  //       unset($lu->rsvp->rsvpData);
  //       $list->listUsers[$id]=$lu;
  //     }
  //     $lists[$key]=$list;
  //   }

  //     if(isset($_GET['bdb'])){
  //   echo "<pre>";
  //   var_dump($lists);
  //   echo "</pre>";
  //   die();
  // }

  //   $lists=json_encode($lists);

    foreach($adminData->allSailings as $key=>$item){
      foreach($item as $field=>$val){
        $item->$field=legacy_utf8($val);
      }
      $adminData->allSailings[$key]=$item;
    }

    if(isset($_GET['oagdev'])){      
      echo "<pre>";
      var_dump($adminData->allSailings);
      echo "</pre>";
      die();
    }

    $sailings=json_encode($adminData->allSailings);
    $ships=json_encode($adminData->allShips);
    $admShipContext=$adminData->shipContext ?? 0;
    $admSailingContext=$adminData->sailingContext;
    $admCurrentShip=json_encode($adminData->ship);
    $admCurrentSailing=json_encode($adminData->sailing);
    
    $alertCount=0;
    
    $alerts=array(
      ALERT_RSVP_ACCEPT=>array(),
      ALERT_RSVP_DECLINE=>array(),
      ALERT_RSVP_REASSIGN=>array(),
      ALERT_CONTENT=>array(),
      ALERT_PHOTO=>array(),
      ALERT_INTERVIEW=>array(),
      ALERT_IMMERSION=>array(),
      ALERT_REQUESTCHANGE=>array()      
    );
    
    if($admShipContext>0){
      $context="";
      if($Core->acl->userLevel=='LST'){
        $myLists=$Core->acl->listAssignments;
        $context=" AND ";
        foreach($myLists as $id){
          $context.="listId=$id OR ";
        }
        $context=substr($context,0,-4);
      }
    

//       $notRes=$Core->query("SELECT * FROM alert_not WHERE userId={$Core->userId} AND shipId={$adminData->ship->shipId}");
//       $alertNot=array();
//       if($notRes->num_rows>0){
//         $context.=" AND (";
//       }

//       while($aNot=$notRes->fetch_object()){
//         $alertId=$aNot->alertId;
//         unset($aNot->alertId);
//         $alertNot[$alertId]=$aNot;
//       }
//       $alertCount=0;
      
//       $sql=<<<SQL
//         SELECT * FROM alerts WHERE shipId=$admShipContext
// SQL;

//       $alertRes=$Core->query($sql);

//       while($alert=$alertRes->fetch_object()){
        
//         $alert->timeSubmitted=date('D M j, Y \a\t g:ia',strtotime($alert->timeSubmitted));
//         $addAlert=true;
//         if($Core->acl->userLevel=='LST'){
//           if(!in_array($alert->listId, $Core->acl->listAssignments)){
//             $addAlert=false;
//           }
//         }
//         if(isset($alertNot[$alert->alertId])){
//           if($alertNot[$alert->alertId]->status>0){
//             $addAlert=false;
//           }
//         }
//         if($addAlert){
//           $alertCount++;
//           $alerts[$alert->category][]=$alert;
//         }
//       }
    }

    // if($Core->userId==3){
    //   $Core->pre_dump($alerts);            
    // }

    // $alerts=json_encode($alerts);
    $acl=json_encode($Core->acl);
    
    $shipCount=sizeof($adminData->allShips);

    return <<<HTML
      <div v-cloak
        class="w-100 px-md-5 header-admin" id='nav'
        :style="'background-color: '+headerColor+';' "
      >

        <div v-if='!pwMode'  :class="showSidebar?'adm-sidebar menu-hidden':'adm-sidemenu'" @click='showSidebar=true' style='cursor: pointer !important;'>          
          <div v-if='!showSidebar' class='menu-dots'>
          &#8226;&#8226;&#8226;
          </div>
          <!-- <div class='side-alerts' v-if='alertCount>0 && !showSidebar && shipContext>0'>$alertCount</div> -->
        </div>
        <b-sidebar v-if='!pwMode' shadow v-model='showSidebar'>
          <div class='py-2'>
            <b-row class='w-100 mb-2 px-5'>
              <b-col cols='3' class='pt-2'>
                <b-icon icon='person-circle' scale='2'></b-icon>
                <div style='cursor:pointer;' @click='changePassword'>
                  <b-icon variant='primary' scale='2' shift-v='-21' icon='circle'></b-icon>
                  <b-icon variant='primary' title='Manage account' scale='1.25' icon='key-fill'></b-icon>
                </div>
                <div v-if="acl.userLevel=='ADM'" style='cursor:pointer;' class='pt-4' @click='openSettings'>
                  <b-icon variant='primary' scale='2' shift-v='-21' icon='circle'></b-icon>
                  <b-icon variant='primary' title='Toolbox Settings' scale='1.25' icon='wrench'></b-icon>
                </div>
                <!-- <div v-if="acl.userLevel=='ADM'" style='cursor:pointer;' class='pt-2' @click='openAdmin'>
                  <b-icon variant='danger' scale='2' shift-v='-21' icon='circle'></b-icon>
                  <b-icon variant='danger' title='Admin Panel' scale='1.25' icon='three-dots'></b-icon>
                </div> -->
              </b-col>
              <b-col cols='9'>
                <h4 class='mt-0 pt-0 mb-1 pb-0'>Welcome, {$Core->firstName}!</h4>
                <small>{$Core->emailAddress}</small>
                <hr>
                <div v-if="acl.userLevel=='ADM'" class='pt-0'>Toolbox Settings</div>
                <!-- <div v-if="acl.userLevel=='ADM'" class='pt-4'>Super Admin Panel</div> -->
              </b-col>
            </b-row>
            <!-- Alerts -->
            <!-- <div class='alert-box text-center'>
              <div
                v-for='(alert,alertId) in alerts'
                :key="'alert-row-'+alertId"
                v-if="alert.length>0"
                class='p-1 my-2 notification-card' 
                style='cursor: pointer;' 
                @click="alertDeck(alertId)"
              >                          
                <b-row class='w-100'>
                  <b-col cols='1' class='mx-0 px-0 pl-4'>
                    <b-icon 
                      class='pl-2 mt-3'
                      :icon='alertCats[alertId].icon' 
                      :variant='alertCats[alertId].iconVariant'
                      scale='3.4'
                    ></b-icon>
                  </b-col>
                  <b-col cols='8' class='text-left mx-0 px-0'>               
                    <b>{{alertCats[alertId].title}}</b>                    
                  </b-col>
                  <b-col cols='2' class='mx-0 px-0 pt-1 text-right'>
                    <b-avatar variant="danger" class='mx-auto' size='sm' :text='alert.length.toString()'></b-avatar>                  
                  </b-col>
                </b-row>                      
              </div>
              <div
                class='p-1 my-2 text-center notification-card' 
                style='cursor: pointer;' 
                @click="alertDeck('')"
              >                          
                <b-row class='w-100'>
                  <b-col cols='1'>
                    <b-icon 
                      class='ml-2 mt-3'
                      icon='card-list' 
                      variant='primary'
                      scale='1.4'
                    ></b-icon>
                  </b-col>
                  <b-col cols='10'>
                    <div class='w-100 m-0 p-0'>                      
                      <b>Alert Deck</b>
                    </div>
                    <div class='w-100 m-0 p-0'>                      
                      <i>Show all alert categories</i>
                    </div>    
                  </b-col>
                </b-row>                      
              </div>

            </div> -->
          </div>
        </b-sidebar>
        
        <b-navbar 
          type='dark' 
          toggleable="lg" 
          class='navbar-admin'
          :style="'background-color: '+headerColor+';'"
        >
          <b-navbar-brand href="$root/cms">
            <img src='$root/images/cms-admin-logo.png'  height='50px'>
          </b-navbar-brand>
          <b-navbar-toggle class='ml-auto mr-2' class='ml-auto mr-2 ' target="nav-collapse"></b-navbar-toggle>
          
          <b-collapse  id="nav-collapse" is-nav>
            <!-- Ship Context -->
            <div v-if='!pwMode' inline class='w-auto adm-ship-info' :style="admCurrentShip.length!=[]?'color: '+admCurrentShip.shipData.adminText+' !important;':'color: #fff;'">
              Current Ship: <a v-if="acl.userLevel=='ADM'"  :href="admCurrentShip.shipId>0?'$root/cms/ship/edit/'+admCurrentShip.shipId:'#'" target="_self" :class="admCurrentShip.length==0?'adm-unset':'adm-active-name'">{{currentShip}}</a> 
              <template v-else>{{currentShip}}</template>
                <b-button v-if='shipCount>1' class='adm-text-link ml-1' v-if='admCurrentShip.length!=0' @click='clearShip'>X</b-button><br>
            </div>

            <!-- Left aligned items -->
            <b-navbar-nav class='ml-auto'>
              <template
                v-for='(m, mId) in menu'
              >
                <!-- Menu item without children -->
                <b-nav-item right
                  v-if='m.children==undefined && (m.visible==undefined || (m.visible))'
                  :key="'menu-item-'+mId"
                  @click='m.menuAction'   
                  class='menu-item'          
                >
                  <span :class="(m.class==undefined||m.class.length==0?'':m.class)">
                    {{m.title}}
                  </span>
                </b-nav-item>
                
                <!-- Menu item with children  -->
                <b-nav-item-dropdown
                  v-else-if='m.children!=undefined'
                  :text="m.title"
                  variant='info'
                  :key="'menu-item-'+mId"
                  :class="'menu-item '+ (m.class==undefined||m.class.length==0?'':m.class)"
                >
                  <b-dropdown-item 
                    v-for='(c,cId) in m.children'
                    :key="'menu-item-child-'+cId"       
                    :class="'menu-item-sub '+ (c.class==undefined||c.class.length==0?'':c.class)"    
                    @click="c.menuAction"            
                  >
                    {{c.title}}
                  </b-dropdown-item>
                </b-nav-item-dropdown>
                 
              </template>
            </b-navbar-nav>
          </b-collapse>
        </b-navbar>
    
      </div>
      <script>

        var navData=new Vue({
          el: '#nav',
          data:{
            shipCount:$shipCount,
            pwMode:$pwMode,
            acl:$acl,
            // alertCount:$alertCount,
            // alert:\$alerts,
            currentList:-1,
            
            sailings:$sailings,
            processing:false,
            timeoutCheck:0,
            timeoutTimer:null,
            showSidebar:false,
            ships:$ships,
            shipContext:$shipId,      
            admShipContext:$admShipContext, //   
            admCurrentShip:$admCurrentShip,
            admCurrentSailing:$admCurrentSailing,          
            $menuData
            alertCats:{
              rsvpaccept:{
                title:'RSVP Accepts',
                icon:'mailbox',
                iconVariant:'success'
              },
              rsvpdecline:{
                title:'RSVP Declines',
                icon:'mailbox',
                iconVariant:'danger'
              },
              rsvpreassign:{
                title:'RSVP Reassignments',
                icon:'mailbox',
                iconVariant:'info'
              },
              content:{
                title:'Content Creation',
                icon:'film',
                iconVariant:'dark'
              },
              photo:{
                title:'Photography Requests',
                icon:'camera',
                iconVariant:'dark'
              },
              interview:{
                title:'Interview Requests',
                icon:'mic',
                iconVariant:'dark'
              },
              immersion:{
                title:'Immersion Sessions',
                icon:'calendar-week',
                iconVariant:'dark'
              },
              request:{
                title:'Requests & Changes',
                icon:'pencil-square',
                iconVariant:'dark'
              }
            }
          },
          mounted(){

            this.timeoutTimer=setInterval(function(){
              if(this.timeoutCheck==300){
                this.timeoutCheck=0;
                axios({
                  url:'$router',
                  method:'post',
                  data:{
                    action:'IsLoggedIn',
                    route:'login'
                  }
                }).then(response=>{
                  let data=response.data;
                  if(data.result==0){
                    clearInterval(this.timeoutTimer);
                    window.open('$root?session-expired','_self');
                  }
                });
              }else{
                this.timeoutCheck++;
              }
            }.bind(this),1000);
            
          },
          watch:{

            admShipContext(){
              var ship=-1;
              if(this.admShipContext>-1){
                ship=this.ships[this.admShipContext].shipId;
              }
              axios.post('$router',{
                route:'acp',
                action:'SetShipContext',
                ship:ship
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.location.reload();
                }
              })
            },
            loginLocked(){
              if(this.loginLocked){
                this.lockTimer=setInterval(function(){
                  this.lockTime--;
                  if(this.lockTime==0){
                    clearInterval(this.lockTimer);
                    this.loginFail=false;
                    this.loginLocked=false;
                    this.attemptsRemaining=3;
                    this.userPassword="";
                  }
                }.bind(this),1000);
              }
            }
          },
          computed:{
            currentShip(){
              if(this.admCurrentShip.length==0){
                return "No ship selected";
              }
              return this.admCurrentShip.shipName;
            },
            currentSailing(){
              if(this.admCurrentSailing.length==0){
                if(this.admCurrentShip.length==0){
                  return "N/A";
                }
                return "All Sailings";
              }
              return this.admCurrentSailing.sailingLocation + ": "+ this.admCurrentSailing.sailingDateStartF;
            },
            headerColor(){
              var color="";
              color="#343A40";
              if(this.admShipContext>0){
                color=this.admCurrentShip.shipData.adminColor;
              }            
              return color;
            }
          },
          methods:{    
            openAdmin(){
              window.open('$root/cms/admin','_self');
            },
            openSettings(){
              window.open('$root/cms/settings','_self');
            },
            alertDeck(item){
              window.open('$root/cms/alert-deck/'+item,'_self');
            }, 
            changePassword(){
              window.open('$root/cms/account','_self');
            },
            clearSailing(){
              if(this.admCurrentSailing.length==0){
                return;
              }
              axios.post('$router',{
                route:'acp',
                action:'ClearSailingContext'
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.location.reload();
                }
              })
            },
            clearShip(){
              if(this.admCurrentShip.length==0){
                return;
              }
              axios.post('$router',{
                route:'acp',
                action:'ClearShipContext'
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open('$root/cms','_self');
                }
              })
            },
            logOut(){
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'UserLogout',
                  route:'login'                
                }
              }).then(response=>{
                //Logout procedure
                this.signedIn=false;
                window.open('/?loggedOut','_self');
              });
            },
            openLink(url,newTab){
              var target='_self';
              if(newTab){
                target='_blank';
              }
              window.open(url,target);
            },
            setFocus(elId){
              document.getElementById(elId).focus();
            }
          }
        });
      </script>

HTML;


  }

  function GetContrastColor($hexColor){
        // hexColor RGB
        $R1 = hexdec(substr($hexColor, 1, 2));
        $G1 = hexdec(substr($hexColor, 3, 2));
        $B1 = hexdec(substr($hexColor, 5, 2));

        // Black RGB
        $blackColor = "#000000";
        $R2BlackColor = hexdec(substr($blackColor, 1, 2));
        $G2BlackColor = hexdec(substr($blackColor, 3, 2));
        $B2BlackColor = hexdec(substr($blackColor, 5, 2));

         // Calc contrast ratio
         $L1 = 0.2126 * pow($R1 / 255, 2.2) +
               0.7152 * pow($G1 / 255, 2.2) +
               0.0722 * pow($B1 / 255, 2.2);

        $L2 = 0.2126 * pow($R2BlackColor / 255, 2.2) +
              0.7152 * pow($G2BlackColor / 255, 2.2) +
              0.0722 * pow($B2BlackColor / 255, 2.2);

        $contrastRatio = 0;
        if ($L1 > $L2) {
            $contrastRatio = (int)(($L1 + 0.05) / ($L2 + 0.05));
        } else {
            $contrastRatio = (int)(($L2 + 0.05) / ($L1 + 0.05));
        }

        // If contrast is more than 5, return black color
        if ($contrastRatio > 5) {
            return '#000000';
        } else { 
            // if not, return white color.
            return '#FFFFFF';
        }
  }