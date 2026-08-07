<?php

  function PageContent($Core, $urlParts=array()){
    $root=$Core->root;
    $router=$Core->router;
    $code="";

    $email="";
    if(isset($_GET['email'])){
      $email=$_GET['email'];      
    }else{
      $email=$Core->emailAddress;
    }
    $codeFail=false;
    if(isset($urlParts[0]) && $urlParts[0]!=""){
      $code=$urlParts[0];
    }
    if($code!=""){
      $codeFail=true;
      $sql="SELECT * FROM users WHERE forgottenPasswordToken=?";
      if($user=$Core->Prepared($sql,'s',array($code))->fetch_object()){
        $exp=$user->forgottenPasswordTokenExp;
        if($exp>=time()){
          $_SESSION['signedIn']=1;
          $_SESSION['mediaSignedIn']=1;
          $_SESSION['userId']=$user->userId;
          $_SESSION['passwordMode']=1;
          header("Location: $root/cms/account");
          return;
        }
      }      
    }
    $codeFail=json_encode($codeFail);
    $signedIn=json_encode($Core->emailAddress==""?false:true);

    $html=<<<HTML
      <div id='app' v-cloak class='p-5 short-container'>
        <h3>Password Recovery</h3>
        <b-alert variant='danger' class='my-2' show v-if='codeFail'>
          The recovery code you are attempting to use is either incorrect, or has expired.
        </b-alert>
        <template v-if='!linkSent'>          

          <b-row class='w-100 my-2'>
            <b-col cols='4'>
              <b-form-input @keypress.enter='recoverPassword' v-model='emailAddress' placeholder='Your email address'></b-form-input>
            </b-col>
          </b-row>
          <p>
            To recover your password, click the button below.  A one-time link will be sent to the address above.  This link will be valid for one hour,
            and will take you to a page where you can change your password.
          </p>
          <b-button variant='primary' :disabled='sending' @click='recoverPassword'>
            <b-spinner v-if='sending' class='mr-2' small></b-spinner>
            Send Recovery Link
          </b-button>
        </template>
        <template v-else>
          <p>
            A recovery link was successfully sent to <b>{$Core->emailAddress}</b>.  Please allow several minutes for the email to arrive.  Be sure to check your spam 
            folder if you don't see it in your inbox.  To ensure proper delivery, please add "toolbox@royalcaribbeanpresscenter.com" to your whitelist.
          </p>
          <p>
            You may now safely close or navigate away from this page.
          </p>
        </template>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            sending:false,
            linkSent:false,
            emailAddress:'$email',
            codeFail:$codeFail,
            signedIn:$signedIn
          },
          mounted(){

          },
          watch:{

          },
          methods:{
            recoverPassword(){
              if(!isEmail(this.emailAddress)){
              this.\$bvModal.msgBoxOk(
                'Please enter a valid email address'
                ,                  
                {
                  title:'Password Recovery',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }).then(value=>{
                  return;
                });
                
              }
              this.sending=true;
              axios.post('$router',{
                action:'RecoveryLink',
                route:'users',
                email:this.emailAddress
              }).then(response=>{
                this.sending=false;
                var data=response.data;
                if(data.result==1){
                  this.linkSent=true;
                }else{
                  this.\$bvModal.msgBoxOk(
                    data.msg
                ,                  
                {
                  title:'Password Recovery',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }).then(value=>{
                  return;
                });
                }
              })
            }
          },
          computed:{

          }
        });
      </script>
HTML;
    return $html;
  }