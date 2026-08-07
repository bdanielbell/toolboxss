<?php

  function PageContent($Core, $urlParts=array()){
    $root=$Core->root;
    $html=<<<HTML
      <div id='app' v-cloak class='p-5 short-container'>
        <h1>My Account</h1> 
        <b-tabs>
          <b-tab title='Password' class='p-3'>
            <b-row class='w-100' v-if='!recSuccess'>
              <b-col cols='12' lg='6' class='mb-3'>
                <b-row class='w-100 mt-3'>
                  <b-col cols='12' lg='3'>New Password</b-col>
                  <b-col cols='12' lg='9'>
                    <b-form-input type='password' v-model='recPassword'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 mt-3'>
                  <b-col cols='12' lg='3'>Confirm New Password</b-col>
                  <b-col cols='12' lg='9'>
                    <b-form-input type='password' v-model='recConfirm'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 mt-3'>
                  <b-col cols='12' lg='3'></b-col>
                  <b-col cols='12' lg='9'>
                    <b-button 
                      variant='primary'
                      :disabled='!pwAllowChange || changingPassword'
                      @click='changePassword'
                    >
                      <b-spinner small v-if='changingPassword' class='mr-2'></b-spinner>
                      Change Password
                    </b-button>
                    <b-alert class='mt-3' :variant='recVariant' v-if='recHtml.length>0' show v-html='recHtml'></b-alert>
                  </b-col>
                </b-row>
              </b-col>
              <b-col cols='12' lg='4'>
                <div class='border rounded w-100 p-3'>
                  <div>
                    <b-icon 
                      :icon="pwPolicyLength?'check-2-circle':'x-circle'"
                      :class="pwPolicyLength?'icon-success':'icon-fail'"
                    ></b-icon> At least 6 characters in length
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicyUpper?'check-2-circle':'x-circle'"
                      :class="pwPolicyUpper?'icon-success':'icon-fail'"
                    ></b-icon> Contains uppercase letters
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicyLower?'check-2-circle':'x-circle'"
                      :class="pwPolicyLower?'icon-success':'icon-fail'"
                    ></b-icon> Contains lowercase letters
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicyNum?'check-2-circle':'x-circle'"
                      :class="pwPolicyNum?'icon-success':'icon-fail'"
                    ></b-icon> Contains numbers
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicySpecial?'check-2-circle':'x-circle'"
                      :class="pwPolicySpecial?'icon-success':'icon-fail'"
                    ></b-icon> Contains special characters
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="(recPassword==recConfirm && pwPolicyLength)?'check-2-circle':'x-circle'"
                      :class="(recPassword==recConfirm && pwPolicyLength)?'icon-success':'icon-fail'"
                    ></b-icon> Password matches confirmation
                  </div>
                </div>
              </b-col>
            </b-row>
            <b-alert v-else show variant='success'>
              Your password has successfully been changed.  You may now log in with your new password.
            </b-alert>
          </b-tab>
          <b-tab title='Email' class='p-3'>
            You are currently logged in with <b>{{currentEmail}}</b>.  If you would like to change your email address, enter your new email below.
            A code will be sent to the new address to verify it is working correctly. Once verified, you will be able to log in using your new email 
            address, and your current (old) email address will no longer be valid.
            <b-alert v-if='emailHtml.length>0' :variant='emailVariant' class='mt-2' v-html='emailHtml' show></b-alert>
            <b-row class='my-4'>
              <b-col cols='12' lg='3'>
                <b-form-input v-model='recEmail' placeholder='New Email Address'></b-form-input>
              </b-col>
              <b-col cols='12' lg='2'>
                <b-button variant='primary' @click='setNewEmail' :disabled='emailVerificationSent'>Set Email</b-button>
              </b-col>
            </b-row>
            <template v-if='emailVerificationSent'>
              <h3>Enter Code Below</h3>
              <p class='my-2'>
                A code has been sent to your new email address.  Please enter the code below.  It may take up to 15 minutes for the email to arrive. 
                Please be sure to check your spam/junk folder for the verification code.
              </p>
              <b-row class='my-4'>
              <b-col cols='12' lg='3'>
                <b-form-input v-model='recEmailCode' placeholder='Verification Code'></b-form-input>
              </b-col>
              <b-col cols='12' lg='2'>
                <b-button variant='primary' @click='verifyEmail' :disabled='recEmailCode.length!=6'>Verify Email</b-button>
              </b-col>
            </b-row>
            </template>
            <b-alert v-if='emailSuccess' variant='success' show class='my-3'>
              Your email address has been successfully changed.  You may now begin using your new email address to log into this site.
            </b-alert>
          </b-tab>
        </b-tabs>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            currentEmail:'{$Core->emailAddress}',
            recEmail:'',
            recEmailCode:'',
            recPassword:'',
            recConfirm:'',
            recSuccess:false,
            recVariant:'',
            recHtml:'',
            changingPassword:false,
            emailVerificationSent:false,
            emailVariant:'',
            emailHtml:'',
            emailSuccess:false
          },
          mounted(){

          },
          watch:{

          },
          computed:{
            pwPolicyLength(){
              if(this.recPassword.length>=6){
                return true;
              }
              return false;
            },
            pwPolicyUpper(){
              var regex=/[A-Z]/g;
              if(regex.test(this.recPassword)){
                return true;
              }
              return false;
            },
            pwPolicyLower(){
              var regex=/[a-z]/g;
              if(regex.test(this.recPassword)){
                return true;
              }
              return false;
            },
            pwPolicyNum(){
              var regex=/[0-9]/g;
              if(regex.test(this.recPassword)){
                return true;
              }
              return false;
            },
            pwPolicySpecial(){
              regex=/\W|_/g;
              if(regex.test(this.recPassword)){
                regex=/\s/g;
                if(regex.test(this.recPassword)){
                  return false;
                }else{
                  return true;
                }                
              }
              return false;
            },
            pwAllowChange(){
              if(this.pwPolicyLength && this.pwPolicyUpper && this. pwPolicyLower && this.pwPolicyNum 
                && this.pwPolicySpecial && (this.recPassword==this.recConfirm)){
                  return true;
                }
              return false;
            }
          },
          methods:{
            verifyEmail(){
              this.emailVariant='';
              this.emailHtml='';
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'VerifyNewEmail',
                  route:'users',
                  code:this.recEmailCode
                }
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.recEmail='';
                  this.recEmailCode='';
                  this.emailVerificationSent=false;
                  this.currentEmail=data.email;
                  this.emailSuccess=true;
                }else{
                  this.emailVariant='danger';
                  this.emailHtml=data.msg;
                }
              })
            },
            setNewEmail(){
              this.emailHtml='';
              this.emailVariant='';
              if(!isEmail(this.recEmail)){
                this.emailHtml='That does not appear to be a valid email address.  Please enter a valid email.';
                this.emailVariant='warning';
                return;
              }
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'SendEmailVerification',
                  route:'users',
                  email:this.recEmail
                }
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.emailVerificationSent=true;
                }
              })
              
            },
            changePassword(){
              this.changingPassword=true;
              axios({
                url:'$root/router.php',
                method:'post',
                data:{
                  action:'ChangePassword',
                  route:'users',
                  password:btoa(this.recPassword)
                }
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.recVariant='success';
                  this.recSuccess=true;
                }else{
                  this.recVariant='danger';
                }
                this.recHtml=data.html;
                this.changingPassword=false;
              })
            },   
          }
        });
      </script>
HTML;
    return $html;
  }