<?php


  function PageContent($Core, $urlParts=array()){    
    $root=$Core->root;
    $router=$Core->router;
    $guestData=$Core->guestData;

    $showExp=false;
    if(isset($_GET['session'])){
      if($_GET['session']=='expired'){
        $showExp=true;
      }
    }

    $showExp=json_encode($showExp);

    if(isset($_SESSION['checkinMode']) && $_SESSION['checkinMode']==1){
      require('check-in.php');
      return $html;
    }
    $checkinName=$Core->GetSetting('checkinAcctName');

    if(isset($_SESSION['immCheckinMode']) && $_SESSION['immCheckinMode']==1){
      require('imm-check-in.php');
      return $html;
    }
    $immName=$Core->GetSetting('immersionAcctName');

    $getId=0;

    if(isset($_GET['shipId'])){
      $getId=$_GET['shipId'];
    }

    // var_dump($guestData->allShips);die();
    // if($Core->userId==1){
    //   $Core->pre_dump($guestData->rsvp);
    //   die();
    // }

    $tail="";
    if(isset($_GET['response'])){
      $tail="?response=".$_GET['response'];
    }
      
    if(sizeof($guestData->rsvp)==1){
      $r=$guestData->rsvp[0];
      $_SESSION['shipContext']=$r->shipId;
      if($r->rsvpStatus==1){

        header("Location: $root/rsvp/$tail");
        return;
      }
      if($r->rsvpStatus==5){
        header("Location: $root/dashboard/$tail");
        return;
      }
    }

    $shipContext=$guestData->shipContext;

    if($shipContext>0){
      foreach($guestData->allShips as $ship){
        if($ship->shipId==$shipContext){
          switch($ship->rsvp->rsvpStatus){
            case 5:              
              header("Location: $root/dashboard/$tail");
              return;
              break;
          }
        }
      }
    }


    // echo $ships;die();
    $Core->mediaSignedIn?$mediaSignedIn='true':$mediaSignedIn='false';
    $Core->signedIn?$signedIn='true':$signedIn='false';
    $Core->userContext?$userContext='true':$userContext='false';
    
    $isAdmin='false';
    if($Core->acl){
      if($Core->acl->userLevel!='USR'){
        $isAdmin='true';
      }
    }

    $sailRes=$Core->query("SELECT * FROM sailings");
    $sailings=array();
    while($sail=$sailRes->fetch_object()){
      $sailings[]=$sail;
    }
    
    $ships=$Core->guestData->allShips;

    foreach($ships as $key=>$ship){
      if($ship->hidden==1){
        unset($ships[$key]);
      }
    }
    foreach($ships as $key=>$ship){
      $ship->firstSail=0;
      foreach($sailings as $index=>$item){
        if($item->shipId==$ship->shipId){          
          $ts=strtotime($item->sailingDateStart);
          if($ship->firstSail==0 || $ship->firstSail>$ts){
            $ship->firstSail=$ts;
          }        
        }
      }
      $ships[$key]=$ship;
    }
    usort($ships,function($a,$b){
      return $a->firstSail <=> $b->firstSail;
    });

    
    $ships=json_encode($ships);
    // $ships=json_encode($guestData->allShips);
    $rsvp=json_encode($guestData->rsvp);    
    $guestData=json_encode($guestData);
    $acl=json_encode($Core->acl);
    $html=<<<HTML
      <div id='app' v-cloak class='page-container w-100 text-center p-5'>
        <div v-if='isAdmin && signedIn && validRsvp==0'>
          No ships to manage!
        </div>
        <div v-if='isAdmin && !signedIn'>        
         <b-alert style="background: #eee; color: #000; border: 1px solid #777;" show class='m-0' dismissible>
           Your user account has elevated privileges. To gain access to the CMS area, please enter your password, or you may 
           continue viewing the toolbox in the context of a user. If you sign in to your elevated account, you will still 
           be able to set your toolbox viewing context as a regular user.
           <div class='mx-auto mx-auto w-50 my-4 text-center'>
             <b-form-input type='password' v-model='adminPassword' @keypress.enter='adminSignIn' placeholder='Account Password'></b-form-input>
             <b-button style="background: #c9a252; border: none; color: #fff; font-weight: 700;" pill :disabled='adminProcessing' class='mt-3' @click='adminSignIn'>
               <b-spinner small v-if='adminProcessing' class='mr-3'></b-spinner>
              Admin Sign in
             </b-button>
            <div class='my-2'>
              <a href='$root/forgot-password' class='change-link'>Forgot Password</a>
            </div>
           </div>
         </b-alert>
         <b-alert class='my-3' v-if='adminHtml.length>0' v-html='adminHtml' :variant='adminVariant' show></b-alert>
        </div>

        <template v-if='ships.length==0'>
          <b-alert variant='warning' class='my-2' show>
            Access to the toolbox is not yet available.  Please wait for your invitation!
          </b-alert>
        </template>
        <template v-else>

          <template v-if='mediaSignedIn || (isAdmin && userContext)'>
            <div class='mt-5' v-if='validRsvp>0'>
              <h3>SELECT THE EVENT YOU WANT TO MANAGE:</h3>
              <b-row class='mt-5 mb-5'>
                <b-col 
                  cols='12' lg='4'
                  class='mx-auto px-auto w-100 text-center sailing-card'
                  v-for='(ship,shipId) in ships'
                  :key="'ship-id-'+shipId"    
                  v-if='ship.rsvp'     
                >
                  <b-card
                    overlay
                    :img-src="ship.shipData.icon==0?'$root/images/coming-soon-icon.jpg':'$root/images/ships/'+ship.shipData.folder+'/icons/'+ ship.shipData.icon"
                    :img-alt="ship.shipName"
                    text-variant="white"
                    class='sailing-img my-2'
                  >
                    <div style='margin-top: 80%'></div>
                      <b-button v-if='ship.rsvp.rsvpStatus==5' style="background: #c9a252; border: none; color: #fff; font-weight: 700;" pill  @click='setShipContext(ship.shipId)'>Manage</b-button>
                      <b-button v-if='ship.rsvp.rsvpStatus==1' style="background: #c9a252; border: none; color: #fff; font-weight: 700;" pill  @click='setShipContext(ship.shipId)'>RSVP</b-button>
                      <b-alert :variant="ship.rsvp.rsvpStatus==3?'warning':'danger'" class='mt-2' show v-if='ship.rsvp.rsvpStatus<5 && ship.rsvp.rsvpStatus>1'>
                        <template v-if='ship.rsvp.rsvpStatus==3'>
                          Your RSVP is pending approval.
                        </template>
                        <template v-else-if='ship.rsvp.rsvpStatus==2'>
                          You declined this invitation.
                        </template>
                        <template v-else>
                          You were not approved for this sailing.
                        </template>
                      </b-alert>
                  </b-card>
                </b-col>
              </b-row>
            </div>
            <div v-else>
              <b-alert show v-if="acl.userLevel=='USR'" variant='warning'>
              <p>Thank you for your reply.</p>
              <p>We've received your RSVP details and will provide additional information once we are able to confirm guests.</p>
              </b-alert>
            </div>
          </template>

          <template v-else>
            <h3 class='mt-5'>SIGN IN</h3>
            <b-alert variant='warning' show v-if='showExp'>
              You have been logged out due to inactivity or session expiration.
            </b-alert>
            <div class='w-100 my-2'>
              <b-form-input 
                inline class='email-box' 
                v-model='userEmail' 
                placeholder='Email address' 
                @keypress.enter="focusCpw()"
              ></b-form-input>
              <div inline class='mt-2 email-box text-left' v-if="userEmail.toLowerCase()=='$checkinName' || userEmail.toLowerCase()=='$immName'">
                <span v-if="userEmail.toLowerCase()=='$checkinName'">Ship</span><span v-else>Immersion</span> Check-in Account Password:
                <b-form-input id='cpw' type='password' @keypress.enter='signIn' v-model='cpw'></b-form-input>
              </div>
              <b-alert class='my-3 login-alert' :variant='msgVariant' v-html='msgHtml' show v-if='msgHtml.length>0'></b-alert>
              <div class='mt-4'>
                <b-button style="background: #c9a252; border: none; color: #fff; font-weight: 700;" pill :disabled='processing' @click='signIn()'>
                  <b-spinner small v-if='processing' class='mr-2'></b-spinner>
                  Sign in
                </b-button>                
              </div>

            </div>
          </template>
          

        </template>
      </div>
      <script>
        
        new Vue({
          el:'#app',
          data:{
            showExp:$showExp,
            acl:$acl,
            guestData:$guestData,
            rsvp:$rsvp,
            userEmail:'',
            shipId:$getId,
            userContext:$userContext,
            isAdmin:$isAdmin,
            mediaSignedIn:$mediaSignedIn,
            signedIn:$signedIn,
            shipContext:$shipContext,
            msgVariant:'',
            msgHtml:'',
            adminVariant:'',
            adminHtml:'',
            ships:$ships,
            processing:false,
            adminProcessing:false,
            adminPassword:'',
            cpw:'',
            response:{$_SESSION['response']}
          },
          mounted(){

          },
          watch:{

          },
          computed:{
            validRsvp(){
              var r=this.rsvp;
              var valid=0;
              for(var a=0;a<r.length;a++){
                if(r[a].rsvpStatus==5 || r[a].rsvpStatus==1){
                  valid++;
                }
              }
              return valid;
            },
            validShips(){
              var ships=this.ships;
              var ct=0;
              for(var a=0;a<ships.length;a++){
                if(ships[a].rsvp){
                  ct++;
                }
              }
              return ct;
            }
          },
          methods:{
            focusCpw(){
              if(this.userEmail.toLowerCase()=='$checkinName'){
                document.getElementById("cpw").focus();  
              }else{
                this.signIn();
              }
            },
            setShipContext(shipId){
              axios.post('$router',{
                route:'users',
                action:'SetShipContext',
                ship:shipId
              }).then(response=>{
                var data=response.data;                
                if(data.result==1){
                  var resp=""
                  switch(this.response){
                    case 1:
                      resp="?response=no";
                      break;
                    case 2:
                      resp="?response=reassign";
                      break;
                  }
                  window.open('$root/dashboard'+resp,'_self');
                }
              })
            },
            adminSignIn(){
              this.adminHtml="";
              this.adminVariant="";
              if(this.adminPassword.length==0){
                this.adminVariant="warning";
                this.adminHtml='Please enter a password.';
                return;
              }
              this.adminProcessing=true;
              axios.post('$router',{
                route:'login',
                action:'UserLogin',
                password:btoa(this.adminPassword),
                emailAddress:'{$Core->emailAddress}',
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open(data.acl.defaultPage,'_self');
                }else{
                  switch(data.result){
                    case -1: //Invalid email/pass
                      this.adminVariant='warning';
                      this.adminHtml='Invalid password! You have '+(3-data.attempts)+
                        ' attempt'+((3-data.attempts==1?'':'s'))+' remaining.';
                      this.adminProcessing=false;
                      this.adminPassword="";
                      break;
                    case -2: //Locked
                      this.adminVariant='warning';
                      var i=setInterval(function(){
                        this.adminHtml='User account locked for '+data.timeRemaining+
                        ' second'+(data.timeRemaining==1?'':'s')+'.';
                        data.timeRemaining--;
                        if(data.timeRemaining==0){
                          clearInterval(i);
                          this.adminProcessing=false;
                          this.adminHtml="";
                          this.adminVariant="";
                        }                        
                      }.bind(this),1000);
                      break;
                    case -3: //Acct disabled
                      break;
                  }
                }
                
              })
            },
            signIn(){
              this.msgVariant="";
              this.msgHtml="";
              if(!isEmail(this.userEmail) 
                && (this.userEmail.toLowerCase()!='$checkinName')
                && (this.userEmail.toLowerCase()!='$immName')
              ){
                this.msgVariant='warning';
                this.msgHtml='Please enter a valid email address!';
                return;
              }
              if(this.userEmail.toLowerCase()=='$checkinName'){
                if(this.cpw.length==0){
                  this.msgVariant='warning';
                  this.msgHtml='Password required for check-in account';
                  return;
                }
              }
              this.processing=true;
              axios.post('$router',{
                action:'MediaLogin',
                route:'login',
                email:this.userEmail,
                shipId:this.shipId,
                cpw:this.cpw
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.location.reload();
                }else{
                  this.msgVariant='warning';
                  this.msgHtml=data.msg;
                  this.processing=false;
                }
                
              }).catch(error=>{
                this.processing=false;
              });
            },
            userLogout(){
              axios({
                url:'$router',
                method:'post',
                data:{
                  action:'UserLogout',
                  route:'login',
                }
              }).then(response=>{
                var data=response.data;
                
              })
            }
          }
        });
      </script>
HTML;
    return $html;
  }