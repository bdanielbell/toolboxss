<?php

  function PageContent($Core, $urlParts=array()){
    $root=$Core->root;
    $signedIn='false';

    if(isset($_SESSION['signedIn'])){
      if($_SESSION['signedIn']){
        $signedIn='true';
      }
    }

    // Check to see if they've hit the speed bump
    $loginLocked='false'; // Must be in quotes, for use in JS
    $loginLockTime=0;
    $loginAttempts=0;
    if(isset($_SESSION['passwordLockTime'])){
      $loginLockTime=$_SESSION['passwordLockTime'];
      if($loginLockTime>time()){
        $loginLockTime=floor($loginLockTime-time());
        $loginLocked='true';
      }
    }
    if(isset($_SESSION['failedLoginAttempts'])){
      $loginAttempts=$_SESSION['failedLoginAttempts'];
    }

    $CORE_LOGIN_SUCCESS=CORE_LOGIN_SUCCESS;
    $CORE_LOGIN_FAIL_LOCKED=CORE_LOGIN_FAIL_LOCKED;
    $CORE_LOGIN_FAIL_INVALID_USER_PW=CORE_LOGIN_FAIL_INVALID_USER_PW;
    $CORE_LOGIN_FAIL_ACCT_DISABLED=CORE_LOGIN_FAIL_ACCT_DISABLED;

    $redirectUrl=$Core->root;
    if(isset($_SESSION['redirectUrl'])){
      $redirectUrl=$_SESSION['redirectUrl'];
      unset($_SESSION['redirectUrl']);
    }
    echo $redirectUrl;die();
    $signedIn='false';
    if($Core->signedIn){
      $signedIn='true';
    }

    $html=<<<HTML
      <div id='app' v-cloak class='p-5 m-5'>
        <template v-if='signedIn'>
          <p>You are already signed in!</p>
          <b-button class='mt-2' variant='primary' @click='userLogout'>Log Out</b-button>
          
        </template>
        <template v-else>
          <h1>User Login</h1>
          <b-alert class='my-2' variant='success' show v-if='logBackIn' dismissible>
            You have successfully logged out.  You may log back in if you choose to.
          </b-alert>
          Username: 
          <b-form-input v-model='userName' :disabled='loginLocked'></b-form-input><br>
          <br>
          Password: 
          <b-form-input type='password' v-model='password' :disabled='loginLocked' @keyup.enter='userLogin'></b-form-input>

          <b-alert variant='danger' v-if='loginLocked' show>
            Login disabled for {{loginLockTime}} second{{loginLockTime!=1?'s':''}}.
          </b-alert>

          <b-alert variant='warning' v-if='failedAttempts>0' show>
            Invalid username/password.  You have {{3-failedAttempts}} attempt{{((3-failedAttempts)==1)?'':'s'}} remaining.
          </b-alert>
          <b-alert variant='primary' v-if='acctDisabled' show>
            Your account has been disabled by the administrator. If you feel this is in error, please contact support.
          </b-alert>
          
          <b-button variant='primary' class='mt-3' @click='userLogin' :disabled='processing || loginLocked'>
            <b-spinner class='mr-2' v-if='processing' small></b-spinner>
            Login
          </b-button>
        </template>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{            
            userName:'',
            password:'',
            processing:false,
            signedIn:$signedIn,
            loginLocked:$loginLocked,
            loginLockTime:$loginLockTime,
            failedAttempts:$loginAttempts,
            loginTimer:null,
            redirectUrl:'$redirectUrl',
            logBackIn:false,
            acctDisabled:false,
          },
          mounted(){
            if(this.loginLocked){
              this.initTimer();
            }
          },
          methods:{
            initTimer(){
              this.loginTimer=setInterval(function(){
                if(this.loginLockTime==1){
                  this.loginLocked=false;
                  clearInterval(this.loginTimer);
                  return;
                }
                this.loginLockTime--;
              }.bind(this),1000);
            },
            userLogout(){
              this.processing=true;
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'UserLogout',
                  route:'login'
                }
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.signedIn=false;
                  this.logBackIn=true;
                }
                this.processing=false;
              });
            },
            userLogin(){
              // this.processing=true;
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'UserLogin',
                  route:'login',
                  userName:this.userName,
                  password:btoa(this.password)
                }
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  // Logged in, redirect
                  window.open(this.redirectUrl,'_self');
                }else{
                  if(data.result==$CORE_LOGIN_FAIL_INVALID_USER_PW){
                    this.failedAttempts=data.attempts;
                  }
                  if(data.result==$CORE_LOGIN_FAIL_ACCT_DISABLED){
                    this.acctDisabled=true;
                    this.userName="";
                    this.password="";
                  }
                  if(data.result==$CORE_LOGIN_FAIL_LOCKED){
                    this.failedAttempts=0;
                    this.loginLockTime=data.timeRemaining;
                    this.loginLocked=true;
                    this.initTimer();
                    this.userName="";
                    this.password="";
                  }
                  this.processing=false;
                }
                
              })
            }
          }
        });
      </script>
HTML;
    return $html;
  }