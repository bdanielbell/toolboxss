<?php


  function PageContent($Core, $urlParts=array()){

    //This will produce sub-pages of the admin CMS or return a simple error if the page
    //cannot be found.

    $adminData=$Core->adminData;

    

    $nonAdmin='false';
    if($Core->signedIn && $Core->acl->userLevel=='USR'){
      $nonAdmin='true';
    }

    $root=$Core->root;
    $router=$Core->router;
    $signedIn='false';
    if(isset($_SESSION['signedIn'])){
      if($_SESSION['signedIn']){
        $signedIn='true';
      }
    }
    $cmsAcl=$Core->acl;
    $cmsAcl=json_encode($cmsAcl);
    
    $acctDisabled=CORE_LOGIN_FAIL_ACCT_DISABLED;
    $invalidPass=CORE_LOGIN_FAIL_INVALID_USER_PW;
    $loginLocked=CORE_LOGIN_FAIL_LOCKED;

    $lockTime=0;
    if(isset($_SESSION['passwordLockTime'])){
      $lockTime=intval($_SESSION['passwordLockTime'])-time();
      if($lockTime<0){
        $lockTime=0;
      }
    }

    if($Core->passwordMode){
      
      if(!isset($urlParts[0])||$urlParts[0]!='account'){
        header("Location: $root/cms/account");
      }
    }

    // Admin Modules
    
    if(isset($urlParts[0])&& $Core->signedIn && $Core->acl->userLevel!="USR"){
      if($urlParts[0]!=""){
        $exemptions=array(
          'admin',
          'ship',
          'account',
          'settings'
        );
        if($adminData->shipContext==0 && !in_array($urlParts[0],$exemptions)){
          $_SESSION['noShipContext']=true;
          header("Location: $root/cms");
          return;
        }
        $adminPage=CORE_DOC_ROOT.'pages/admin/'.$urlParts[0].'.php';
        if(!file_exists($adminPage)){
          return <<<HTML
            <div class='short-container p-5'>
              <h1>Admin Module Not Found</h1>
              The admin module that you are trying to reach cannot be found.  This could 
              be due to a misspelled link.  Please contact support if you feel this is in error.
            </div>
HTML;
        }        
        require $adminPage;
        $modHtml=AdminSection($Core);
        $modHtml=<<<HTML
        <br>

          $modHtml
HTML;
        return $modHtml;
      }
    }

    $showExp=false;
    if(isset($_GET['session'])){
      if($_GET['session']=='expired'){
        $showExp=true;
      }
    }

    $showExp=json_encode($showExp);
    

    $html=<<<HTML

    <div id='app' v-cloak class='w-100 p-4 page-container text-center'>
      <h3>Administrative Login</h3>
      You must be signed in to access this resource.
      <b-alert variant='danger' class='my-3' v-if='nonAdmin' show>
        You do not have the necessary permissions to access this area.
      </b-alert>

      <div class='cms-login-box'>
        <b-alert variant='warning' show v-if='showExp'>
          You have been logged out due to inactivity or session expiration.
        </b-alert>
        <b-form-input :disabled='lockTime>0' v-model='email' class='mb-3' placeholder='Email address'></b-form-input>
        <b-form-input :disabled='lockTime>0' v-model='password' type='password' class='mb-3' placeholder='Password' @keypress.enter='signIn()'></b-form-input>
        <b-alert dismissible show v-if='msgHtml.length>0' v-html='msgHtml' :variant='msgVariant' class='my-2 text-left'></b-alert>
        <b-alert show v-if='lockTime>0' variant='danger' class='mb-3'>
          Too many failed login attempts!  Login has been disabled for <b>{{lockTime}}</b>
          second{{lockTime==1?'':'s'}}.
        </b-alert>

        <b-button variant='primary' :disabled='processing || lockTime>0' @click='signIn()'>
          <b-spinner small v-if='processing' class='mr-2'></b-spinner>
          Sign in
        </b-button>
        <div class='my-2'>
          <a :href="'$root/forgot-password?email='+email" class='change-link'>Forgot Password</a>
        </div>
      </div>
    </div>

    <script>

      new Vue({
        el:'#app',
        data:{
          showExp:$showExp,
          msgHtml:'',
          msgVariant:'',
          processing:false,
          email:'',
          password:'',
          lockTime:$lockTime,
          nonAdmin:$nonAdmin,
          countdownTimer:null
        },
        mounted(){
          if(this.lockTime>0){
            this.lockLogin();
          }
        },
        watch:{
          lockTime(){

          }
        },
        methods:{
          lockLogin(){
            this.msgVariant='danger';

            this.countdownTimer=setInterval(function(){
              this.lockTime--;
              if(this.lockTime==0){
                clearInterval(this.countdownTimer);
              }              
            }.bind(this),1000);
          },
          signIn(){
            var errs=[];
            this.msgVariant='';
            this.msgHtml='';
            if(!isEmail(this.email)){
              errs.push('Email address does not appear to be valid.');
            }
            if(this.password.length==0){
              errs.push('Password cannot be blank.');
            }
            if(errs.length>0){
              this.msgVariant='warning';
              this.msgHtml="Please correct the following error"+
                (errs.length==1?'':'s')+':<ul>';
              for(var a=0;a<errs.length;a++){
                this.msgHtml+='<li>'+errs[a]+'</li>';
              }
              this.msgHtml+='</ul>';
              return;
            }

            //Send the vals
            this.processing=true;
            axios.post('$router',{
              route:'login',
              action:'UserLogin',
              emailAddress:this.email,
              password:btoa(this.password)
            }).then(response=>{
              var data=response.data;
              if(data.result==1){
                window.location.reload();
              }else{
                this.msgVariant='danger';
                this.password="";
                switch(parseInt(data.result)){
                  case $loginLocked:
                    this.lockTime=parseInt(data.timeRemaining);
                    this.lockLogin();
                    break;
                  case $acctDisabled:
                    this.msgHtml='This user account has been disabled by an administrator. Please contact support for assistance.'
                    break;
                  case $invalidPass:
                    this.msgHtml='Invalid email/password combination. Please try again!';
                    break;
                }                
              }
              this.processing=false;
            });

          }
        }
      });
    </script>

HTML;
    /*

        SIGNED IN CMS

    */

    if($Core->signedIn && $Core->acl->userLevel!='USR'){
      $_SESSION['sailingContext']=-1;
      $_SESSION['shipContext']=-1;
      
      require CORE_DOC_ROOT."pages/admin/acp-dashboard.php";
      return $signedInHtml;
    }else{
      return $html;
    }
    
  }