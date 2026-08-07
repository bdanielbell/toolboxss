<?php 

  function HeaderHTML($Core, $menu){
    $root=$Core->root;
    $router=$Core->router;
    
    $Core->LoadGuestData();
    $guestData=$Core->guestData;

    $Core->mediaSignedIn?$mediaSignedIn='true':$mediaSignedIn='false';
    $Core->signedIn?$signedIn='true':$signedIn='false';
    $Core->userContext?$userContext='true':$userContext='false';

    require CORE_DOC_ROOT.'components/menudata/'.$menu.'.php';
    $menuData=MenuData($Core);
    $pageTitle=$Core->pageTitle;
    
    $loginSuccess=CORE_LOGIN_SUCCESS;
    $loginInvalid=CORE_LOGIN_FAIL_INVALID_USER_PW;
    $loginLocked=CORE_LOGIN_FAIL_LOCKED;
    $loginDisabled=CORE_LOGIN_FAIL_ACCT_DISABLED;

    $currentSailing=$Core->sailingContext;
    $shipId=$Core->shipIdJson;

    $ships=json_encode($Core->shipData);
    $lists=json_encode($Core->listData);
    // $lists=$Core->TextSafe($lists);
    $sailings=json_encode($Core->sailingData);
    $shipData="{}";
    if(isset($guestData) && isset($guestData->ship) && isset($guestData->ship->shipData)){
      $shipData=json_encode($guestData->ship->shipData);
    }
    

    $checkinMode=false;
    if(isset($_SESSION['checkinMode'])&&$_SESSION['checkinMode']==1){
      $checkinMode=true;
      $currentDate=date('Y-m-d',time());
      $currentDate=date('Y-m-d',strtotime('December 7, 2022'));
    
      if($sailing=$Core
        ->query("SELECT * FROM sailings WHERE '$currentDate' BETWEEN sailingDateStart AND sailingDateEnd")
        ->fetch_object()
      ){
        $shipId=$sailing->shipId;
        $guestData->shipContext=$shipId;
        foreach($guestData->allShips as $item){
          if($item->shipId==$shipId){
            $guestData->ship=$item;
            break;
          }
        }
      }
    }

    $ship=$guestData->shipContext;

    $logoHtml="";
    $headerLogo="";
    $url=$_SERVER["REQUEST_URI"];
    $url=trim($url,'/');
    $headerLogo=$Core->GetSetting("defaultBackground");
    $headerLogo=$Core->root."/images/assets/$headerLogo"; 
    if($ship>0 && ($url!="" || $checkinMode)){      
      $headerLogo=$Core->root."/images/coming-soon-header.jpg";
      
      if(!$checkinMode && $guestData->ship->shipData->background!='0'){
        $headerLogo=$Core->root."/images/ships/".$guestData->ship->shipData->folder.
          "/headers/".$guestData->ship->shipData->background;
      }

      if($checkinMode){
        $Core->LoadAdminData();
        $adminData=$Core->adminData;
        $headerLogo=$Core->GetSetting("defaultBackground");
        $headerLogo=$Core->root."/images/assets/$headerLogo"; 

        if($adminData->shipContext>0){
          $headerLogo=$Core->root."/images/coming-soon-header.jpg";
        }
        
        if(isset($adminData->ship->shipData->background) && strlen($adminData->ship->shipData->background)>2){
          $headerLogo=$Core->root."/images/ships/".$adminData->ship->shipData->folder.
            "/headers/".$adminData->ship->shipData->background;
        }
      }

      $logoHtml=<<<HTML
        <!-- <img class='header-logo' src='$headerLogo'> -->
HTML;
    }

    
      $logoHtml=<<<HTML
        <a href='$root'><img class='header-logo' src='$headerLogo'></a>
HTML;
    

    return <<<HTML
      <div 
      v-cloak
        class='w-100 px-md-5 header' id='nav'        
      >        
        <b-navbar 
          type='dark' 
          toggleable="lg" 
          id='topNav'
        >

          <b-navbar-brand>
           <!-- <a href='$root'><img class='toplogo' src='$root/images/rci-logo.svg'  height='75px'></a> -->
          </b-navbar-brand>

          <b-navbar-toggle class='ml-auto mr-2' data-toggle='collapse' id='burger' class='ml-auto mr-2' target="nav-collapse"></b-navbar-toggle>
          
          <b-collapse  id="nav-collapse" is-nav>
            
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
        <div class='nav-title nav-shadow' v-if="!shipData.noModuleTitles">$pageTitle</div>
        $logoHtml
      </div>
      <script>
window.onload = function () {
    document.addEventListener("click", function (event) {
        // if the clicked element isn't child of the navbar, you must close it if is open
        if (!event.target.closest("#topNav") && document.getElementById("nav-collapse").classList.contains("show")) {
            document.getElementById("burger").click();
        }
    });
}
        var navData=new Vue({
          el: '#nav',
          data:{
            navToggle:null,
            currentSailing:$currentSailing,
            currentList:-1,
            lists:$lists,
            sailings:$sailings,
            processing:false,
            timeoutCheck:0,
            timeoutTimer:null,
            ships:$ships,
            shipContext:$shipId,         
            $menuData,
            shipData:$shipData
          },
          mounted(){

            if(!this.signedIn){
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'GetLoginStatus',
                  route:'login'
                }
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.loginLocked=data.loginLocked;
                  if(this.loginLocked){
                    this.loginFail=true;
                    this.lockTime=data.lockTime;
                    this.attemptsRemaining=data.attempts;
                  }
                }
              });
            }else{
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
            }
          },
          watch:{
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
            headerImage(){
              if(this.signedIn || this.mediaSignedIn){
                var url=window.location.href;
                var header="";
                if(url.includes("/dashboard")){
                  header=" background-image: url('$root/images/assets/dashboard/"+
                    this.ships[this.shipContext].shipData.folder +
                    "/header.jpg') !important; background-position: bottom center;"
                }
                return header;
              }
            },
            buttonClass(){
              //' logout-form '+ (showLogin?'login-reveal login-form':'')
              var bClass='logout-form ';
              if(this.signedIn){
                bClass+='logged-in-form';
              }else{
                bClass+='login-form';
              }
              if(this.showLogin){
                bClass+=' login-reveal';
              }
              return bClass;
            },
            lbClassDescriptor(){
              if(this.isAdmin){
                return 'login-box lb-admin';
              }
              if(this.signedIn){
                return 'login-box lb-user';
              }
              return 'login-box';
            }
          },
          methods:{      
            signInRemote(){
              console.log('Sign In');
            },
            logIn(){
              var errs=false;
              this.errEmail=false;
              this.errPassword=false;
              if(!isEmail(this.userEmail)){
                this.errEmail=true;
                errs=true;
              }
              if(this.userPassword.length<3){
                this.errPassword=true;
                errs=true;
              }
              if(errs){
                return;
              }
              this.processing=true;
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'UserLogin',
                  route:'login',
                  emailAddress:this.userEmail,
                  password:btoa(this.userPassword)
                }
              }).then(response=>{
                this.processing=false;
                var data=response.data;
                if(data.result==$loginSuccess){
                  this.signedIn=true;
                  this.showLogin=false;
                  this.userEmail='';
                  this.userPassword='';
                  var acl=data.acl;
                  if(acl.userLevel=='ADM'){
                    this.isAdmin=true;
                  }
                  var defaultPage='/';
                  if(acl.defaultPage!=undefined){
                    defaultPage=acl.defaultPage;
                  }
                  window.open(defaultPage, '_self');
                }else{
                  this.loginFail=true;
                  switch(data.result){
                    case $loginInvalid:
                      this.attemptsRemaining=(3-data.attempts);
                      this.userPassword="";
                      document.getElementById("password-field").focus();
                      break;
                    case $loginLocked:
                      this.loginLocked=true;
                      this.lockTime=data.timeRemaining;
                      break;
                    case $loginDisabled:
                      this.acctDisabled=true;
                      break;
                  }
                }
              });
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