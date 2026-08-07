<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $pwMode=json_encode($Core->passwordMode);

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a v-if='!pwMode' href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr v-if='!pwMode'>
        <!-- <h3 v-if='pwMode'>Set your new password</h3> -->
        <h3>Set your new password</h3>
        <b-tabs class='admin-tabs mt-3'>
          <b-tab title='Password'>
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
                    <b-form-input type='password' @keydown.enter='changePassword' v-model='recConfirm'></b-form-input>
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
                      Update Password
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
                      :variant="pwPolicyLength?'success':'danger'"
                    ></b-icon> At least 6 characters in length
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicyUpper?'check-2-circle':'x-circle'"
                      :variant="pwPolicyUpper?'success':'danger'"
                    ></b-icon> Contains uppercase letters
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicyLower?'check-2-circle':'x-circle'"
                      :variant="pwPolicyLower?'success':'danger'"
                    ></b-icon> Contains lowercase letters
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicyNum?'check-2-circle':'x-circle'"
                      :variant="pwPolicyNum?'success':'danger'"
                    ></b-icon> Contains numbers
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="pwPolicySpecial?'check-2-circle':'x-circle'"
                      :variant="pwPolicySpecial?'success':'danger'"
                    ></b-icon> Contains special characters
                  </div>
                  <div class='mt-2'>
                    <b-icon 
                      :icon="(recPassword==recConfirm && pwPolicyLength)?'check-2-circle':'x-circle'"
                      :variant="(recPassword==recConfirm && pwPolicyLength)?'success':'danger'"
                    ></b-icon> Password matches confirmation
                  </div>
                </div>
              </b-col>
            </b-row>
            <b-alert v-else show variant='success'>
              Your password has successfully been changed.  You may now log in with your new password. <span v-if='pwMode'><a href='{$Core->root}/cms'>Click here</a> to go to the CMS main page.</span>
            </b-alert>
          </b-tab>
        </b-tabs>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            msgVariant:'',
            msgHtml:'',
            processing:false,
            success:false,
            recEmail:'',
            recPassword:'',
            recConfirm:'',
            recSuccess:false,
            recVariant:'',
            recHtml:'',
            changingPassword:false,
            pwMode:$pwMode
          },
          methods:{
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
            }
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
          }
        });
      </script>
HTML;

    return $html;
  }