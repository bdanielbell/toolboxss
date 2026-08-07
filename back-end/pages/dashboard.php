<?php 

  function PageContent($Core, $urlParts=array()){
    // ini_set('display_errors', 1);
    // ini_set('display_startup_errors', 1);
    // error_reporting(E_ALL);
    $root=$Core->root;
    $router=$Core->router;
    $guestData=$Core->guestData;

    $shipId=$guestData->shipContext;
    if($shipId<1){
      header("Location: $root",true);
    }

    $isAdmin='false';
    if($Core->acl->userLevel!='USR'){
      $isAdmin='true';
    }
    $signedIn=json_encode($Core->signedIn);
    $showNotApproved=false;
    $ship=$guestData->ship;
    
    $_SESSION['response']=0;
  
    $resp="";    
    if(isset($_GET["response"])){
      switch(strtolower($_GET["response"])){      
        case "no":                      
          $resp="?response=no";
          break;
        case "reassign":
          $resp="?response=reassign";
          break;
        default:
          $response=0;
          break;
      }
    }


    switch($ship->rsvp->rsvpStatus){      
      case 0: // Has not completed RSVP
      case 1:
        header("Location: $root/rsvp$resp",true);
        break;
      case 2: // Completed, not yet approved
      case 3: // Declined
        $showNotApproved=true;
        break;
      default: // Good to view dashboard, so do nothing!
        break;
    }
    $showNotApproved=json_encode($showNotApproved);


    if(isset($_SESSION['urlAttempt']) && $_SESSION['urlAttempt']!=""){
      $url=$_SESSION['urlAttempt'];
      $_SESSION['urlAttempt']="";
      unset($_SESSION['urlAttempt']);
      header("Location: $root/".$url);
      exit();
    }    

    $loginFail=CORE_LOGIN_FAIL_INVALID_USER_PW;
    $loginLocked=CORE_LOGIN_FAIL_LOCKED;
    $loginDisabled=CORE_LOGIN_FAIL_ACCT_DISABLED;
    $loginSuccess=CORE_LOGIN_SUCCESS;

    $sql="SELECT * FROM rsvp WHERE userId={$guestData->listUser->userId} AND shipId={$guestData->ship->shipId}";
    
    // if(isset($_GET['oag'])){
    //   echo $sql;
    //   die();
    // }

    $rsvp=$Core->query($sql)->fetch_object();
    $rsvp->rsvpData=json_decode($rsvp->rsvpData);
    $rData=$rsvp->rsvpData;
    // if(($rData->inboundAirport=="" && $rData->outboundAirport=="") && ($guestData->listUser->flightNumber=="")){
    //   foreach($guestData->list->modules as $id=>$item){
    //     if($item->name=="flight"){
    //       $guestData->list->modules[$id]->active=false;
    //     }
    //   }
    // }

    $rsvp=json_encode($rsvp);
    $ship->moduleRedirect=json_decode($ship->moduleRedirect ?? "{}");
    $ship=json_encode($ship);
    $list=json_encode($guestData->list);
    $listUser=json_encode($guestData->listUser);
    $sailings=json_encode($guestData->sailings);
    $multiSail=json_encode($guestData->multiSail);

    // if($Core->userId==1){
    //   $Core->pre_dump($guestData->list);
    //   die();
    // }

    if($guestData->list->allowToolbox==0){
      return <<<HTML
      <div id='app' v-cloak class='page-container w-100 p-5'>
        <b-alert variant='warning' class='w-50 mx-auto' show>
          Thank you for your submission.
        </b-alert>
      </div>

      <script>
        new Vue({
          el:'#app',
          data:{}
        });
      </script>
HTML;
    }

    return <<<HTML
      <div id='app' v-cloak class='page-container w-100 px-5 pt-5'>
        
        <template v-if='notApproved'>
          <b-alert variant='warning' show class='my-3 text-center'>
            <div v-if='list.allowToolbox==0'>
              <b-alert variant='warning' class='my-2' show>
                Sorry, access to the toolbox is not available at this time.
              </b-alert>
            </div>
            <div v-else>
            <template v-if='ship.rsvp.rsvpStatus==3'>
              <p>Thank you for your reply.</p>
                <p>We have received your RSVP submission. A Royal Caribbean representative will be in touch. Thank you!</p>           
              </template>
              <template v-else>
                <b>RSVP Declined by Guest</b>
                <p>
                  You have successfully declined this invitation.
                </p>
              </template>
            </b-alert>
            </div>
          <div class='w-100 text-center' v-if='multiSail'>
            <a class='change-link' @click='changeShip'>Manage another sailing</a>
          </div>
        </template>
        <template v-else>
        <div v-if='isAdmin && !signedIn'>        
         <b-alert variant='info' show class='m-0 mb-3' dismissible>
           Your user account has elevated privileges. To gain access to the CMS area, please enter your password, or you may 
           continue viewing the toolbox in the context of a user. If you sign in to your elevated account, you will still 
           be able to set your toolbox viewing context as a regular user.
           <div class='mx-auto mx-auto w-50 my-4 text-center'>
             <b-form-input type='password' v-model='adminPassword' :disabled='loginLocked' @keypress.enter='adminSignIn' placeholder='Account Password'></b-form-input>
             <b-button variant='primary' :disabled='adminProcessing || loginLocked' class='mt-3' @click='adminSignIn'>
               <b-spinner small v-if='adminProcessing'  class='mr-3'></b-spinner>
               Admin Sign in
              </b-button>
              <div class='my-2'>
                <a href="$root/forgot-password" class='change-link'>Forgot Password</a>
              </div>
           </div>
         </b-alert>
         <b-alert class='my-3' v-if='adminHtml.length>0' v-html='adminHtml' :variant='adminVariant' show></b-alert>
        </div>
          <h3>Welcome to the <i v-if="!ship.shipData.noItalics">{{ship.shipName}}</i><span v-else>{{ship.shipName}}</span> Toolbox</h3>
          
          <b-row class='w-100'>
            <b-col cols='12' lg='6'>
              <p>
                <span v-html='ship.dashboardHeaderHtml'></span>
              </p>
              <p v-if='listUser.reservationNo && listUser.reservationNo.length>0'>
                <span v-html='ship.dashboardHeaderReservation'></span>
              </p>
              <div class='w-100 text-left' v-if='multiSail'>
                <a class='change-link' @click='changeShip'>Manage another sailing</a>
              </div>
            </b-col>
            <b-col cols='2'></b-col>

            <b-col cols='12' lg='4' v-if="!ship.shipData.noPRRep">
              <b>QUESTIONS?</b><br>
              <b>Contact your PR Representative:</b>
              <p>
                {{prRep.repName}}<br>
                <a class='mail-link' :href="'mailto:'+prRep.email">{{prRep.email}}</a>
              </p>
            </b-col>
            <b-col cols='12' lg='4' v-else>
              <b>QUESTIONS?</b><br>              
              <p>                
                <a class='mail-link' :href="'mailto:'+prRep.email">{{prRep.email}}</a>
              </p>
              <b-button v-if="ship.shipData.showLegal" variant="warning" @click="showLegal=true">Legal</b-button>
            </b-col>

          </b-row>
          

          <b-row class='w-100 mt-3'>
            <b-col
              cols='12'
              lg='3'
              v-for='(mod,modId) in list.modules'
              :key="'module-id-'+modId"
              class='my-3'
              v-if='mod.active'
            >
              <div class='new-flag' v-if='mod.highlight && ship.shipData.modules[mod.name].image!=0'>
                <svg width="190px" height="45px" viewBox="0 0 112 35" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" xml:space="preserve" xmlns:serif="http://www.serif.com/" style="fill-rule:evenodd;clip-rule:evenodd;stroke-linejoin:round;stroke-miterlimit:2;">
                    <g transform="matrix(1,0,0,1,-56.1265,-63.2411)">
                        <g transform="matrix(0.326425,0,0,0.427184,8.25944,12.5868)">
                            <path d="M488.105,118.577L182.966,118.577L146.64,200L451.779,200L488.105,118.577Z" style="fill:rgb(246,0,150);"/>
                        </g>
                    </g>
                </svg>              
              </div>
              <b-card
                overlay
                class='mod-module'
                :img-src="ship.shipData.modules[mod.name].image==0?'$root/images/coming-soon-dashboard.jpg':'$root/images/ships/'+ship.shipData.folder+'/dashboard/'+ship.shipData.modules[mod.name].image"
                :img-alt='mod.title'
                text-variant="white"
              >
                <div class='module'>
                  <h2 class='mod-tool-text' v-html='mod.title'></h2>                
                </div>
                <b-button style="background: #c9a252; border: none; color: #fff; font-weight: 700;" pill class='dash-btn' @click='openModule(mod.name)'>{{mod.buttonText}}</b-button>
              </b-card>
            </b-col>
          </b-row>

          <!-- Tools -->
          <hr>
          <h2 class='tool-title' style='font-weight: 100 !important;'>Find Helpful tools and information to prepare for your trip</h2>
          <b-row class='w-100 mt-2'>
            <b-col
              cols='12'
              lg='3'
              v-for='(tool,toolId) in tools'
              :key="'tool-id-'+toolId"
              class='my-3'
            >
              <b-card
                overlay
                class='mod-module'
                
                :img-src="tool.img==0?'$root/images/coming-soon-dashboard.jpg':'$root/images/ships/'+ship.shipData.folder+'/dashboard/'+tool.img"
                :img-alt='tool.title'
                text-variant="white"
              >
                <div class='module'>
                  <h2 class='mod-tool-text' v-html='tool.title'></h2>                 
                </div>
                <b-button v-if='tool.isMail' class='dash-btn' style="background: #c9a252; border: none; color: #fff; font-weight: 700;" pill  @click='openToolMail(tool.link)'>{{tool.buttonText}}</b-button>
                <b-button v-else class='dash-btn' style="background: #c9a252; border: none; color: #fff; font-weight: 700;" pill  @click="openToolLink(tool.link, tool.newWindow?'_blank':'_self')">{{tool.buttonText}}</b-button>
              </b-card>
            </b-col>
          </b-row>
          
        </template>
        <b-modal lazy size='lg' ok-only title="Legal" v-model="showLegal">
          <div style="overflow-y: scroll; max-height: 70vh;" v-html="ship.legalText"></div>
        </b-modal>
      </div>

      <script>
        new Vue({
          el:'#app',
          data:{
            showLegal:false,
            rsvp:$rsvp,
            shipContext:$shipId,
            ship:$ship,
            sailing:$sailings,
            list:$list,
            listUser:$listUser,
            multiSail:$multiSail,          
            notApproved:$showNotApproved,
            isAdmin:$isAdmin,
            signedIn:$signedIn,
            adminPassword:'',
            adminProcessing:false,
            adminHtml:'',
            adminVariant:'',
            loginLocked:false,                    
          },
          mounted(){
           
          },
          methods:{
            adminSignIn(){
              this.adminProcessing=true;
              this.adminHtml='';
              axios.post('$router',{
                action:'UserLogin',
                route:'login',
                emailAddress:'{$Core->emailAddress}',
                password:btoa(this.adminPassword)
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.signedIn=true;    
                  window.location.reload();              
                }else{
                  this.adminVariant='warning';
                  this.adminPassword="";
                  switch(data.result){
                    case $loginFail:
                      this.adminHtml='Invalid password';
                      break;
                    case $loginDisabled:
                      this.adminHtml='This account has been disabled by the administrator.';
                      break;
                    case $loginLocked:
                      this.adminVariant='danger';            
                      var timeRemain=data.timeRemaining;          
                      this.adminHtml="Login disabled for "+timeRemain.toString()+
                        " second"+(timeRemain==1?'':'s')+'.';
                      
                      this.loginLocked=true;
                      var remaining=data.timeRemaining;

                      var x=setInterval(function(){

                        timeRemain--;
                        this.adminHtml="Login disabled for "+ timeRemain.toString() +
                        " second"+(this.timeRemaining==1?'':'s')+'.';
                        if(timeRemain==0){
                          clearInterval(x);
                          this.adminHtml='';
                          this.loginLocked=false;
                        }
                      }.bind(this),1000);
                      break;
                  }
                }
                this.adminProcessing=false;
              })
            }, 
            changeShip(){
              axios.post('$router',{
                action:'ChangeShip',
                route:'users'
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open('$root','_self');
                }
              })
            },
            openModule(mod){
              var dest=mod
              if(this.ship.moduleRedirect[mod]){
                dest=this.ship.moduleRedirect[mod]
              }
              window.open('$root/modules/'+dest,'_self');
            },
            openToolMail(tool){
              window.open('mailto:'+tool,'_self');
            },
            openToolLink(tool, target){
              window.open(tool,target);
            }
          },
          computed:{     
            prRep(){
              var email;
              var repName;
              var n=this.list.notifications;
              for(var a=0;a<n.length;a++){
                if(n[a].primary){
                  email=n[a].email;
                  repName=n[a].name;
                  break;
                }
              }
              return {
                email:email,
                repName:repName
              }
            },                
            tools(){

              var tools=[]
              // if(!this.ship.shipData.noDPK){
              //   tools.push(
              //     {
              //       title:'<br>The Cormorant at 55 South Digital Press Kit',
              //       img:this.ship.shipData.tools.dpk,
              //       link:this.ship.shipData.dpk,
              //       isMail:false,
              //       newWindow:true,
              //       buttonText:'View Now'
              //     }
              //   )
              // };
              tools.push(
                {
                  title:'The Cormorant at 55 South Digital Press Kit',
                  img:this.ship.shipData.tools.dpk,
                  link:this.ship.shipData.dpk,
                  isMail:false,
                  newWindow:true,
                  buttonText:'View Now'
                }
              )
              tools.push(
                {
                  title:'<i>Silver Endeavour</i> Digital Press Kit',
                  img:'26-sil_0013_toolbox_the_cormorant_thumbnails_300x300_silverendeavour_dpk.jpg',
                  link:'https://www.silversea.com/ships/silver-endeavour.html',
                  isMail:false,
                  newWindow:true,
                  buttonText:'View Now'
                }
              )
              tools.push({
                  title:'Contact Us',
                  img:this.ship.shipData.tools.contact,
                  link:this.prRep.email,
                  isMail:true,
                  newWindow:true,
                  buttonText:'Contact'
                }
              );
              if(!this.ship.shipData.noTechSupport){
                tools.push(
                  {
                    title:'Tech Support',
                    img:this.ship.shipData.tools.help,
                    link:'mailto:rci@optionagroup.com',
                    isMail:true,
                    newWindow:true,
                    buttonText:'Contact'
                  }
                );
              }
              if(this.ship.faqEnabled==1){
                tools.push({
                  title:'FAQs',
                  img:this.ship.faqImage,
                  link:'$root/modules/faq',
                  newWindow:false,
                  buttonText:'View Now'
                });
              }
              return tools;
            }
          }
        });
      </script>
HTML;
  }