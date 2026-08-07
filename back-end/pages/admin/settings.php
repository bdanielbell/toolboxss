<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    
    $itemId=0;
    $action='';
    $url=$_GET['page'];
    $url=str_replace("cms/settings","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);

    if(isset($url[0])){
      $action=$url[0];
    }
    if(isset($url[1])){
      $itemId=intval($url[1]);
    }


    $checkinAcctName=$Core->GetSetting('checkinAcctName');
    $checkinPassword=$Core->GetSetting('checkinAcctPassword');
    $immersionAcctName=$Core->GetSetting('immersionAcctName');
    $immersionPassword=$Core->GetSetting('immersionPassword');
    

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Toolbox Settings</h3>

        <b-tabs class='admin-tabs'>
          <b-tab title='Ship Check-In Account'>
          <b-alert variant='primary' show>
          <div>
                <b>THERE IS NO CHECK-IN PAGE URL!</b>
              </div>
              To log in with the check-in account, simply visit the toolbox and enter the check-in login name (specified below)
              and the password box will automatically appear.  Enter the password (also specified below) to access the check-in page.
            </b-alert>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>
                Ship Check-In Account Login Name
              </b-col>
              <b-col cols='3'>
                <b-form-input v-model='checkinAcctName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>
              </b-col>
              <b-col cols='5'>
              <b-alert variant='info' show>
                  This is a special user account that only has access to the check-in front end module. This account does NOT have regular 
                  dashboard access, CMS access, and will be safe from toolbox cleanings.  While the Login Name can technically be any value,
                  it should be an email address to remain consistent with the rest of the system.  It does not need to be a working email address.
                </b-alert>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>
                Password
              </b-col>
              <b-col cols='3'>
                <b-form-input v-model='cpw'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>

              </b-col>
              <b-col cols='3'>
                <b-button variant='primary' size='sm' @click='changeCheckin'>Update</b-button>
              </b-col>
            </b-row>
          </b-tab>

          
          <b-tab title='Immersion Check-In Account'>
          <b-alert variant='primary' show>
              <div>
                <b>THERE IS NO CHECK-IN PAGE URL!</b>
              </div>
              To log in with the check-in account, simply visit the toolbox and enter the check-in login name (specified below)
              and the password box will automatically appear.  Enter the password (also specified below) to access the check-in page.
            </b-alert>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>
                Immersion Check-In Account Login Name
              </b-col>
              <b-col cols='3'>
                <b-form-input v-model='immrsionAcctName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>
              </b-col>
              <b-col cols='5'>
              <b-alert variant='info' show>
                  This is a special user account that only has access to the check-in front end module. This account does NOT have regular 
                  dashboard access, CMS access, and will be safe from toolbox cleanings.  While the Login Name can technically be any value,
                  it should be an email address to remain consistent with the rest of the system.  It does not need to be a working email address.
                </b-alert>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>
                Password
              </b-col>
              <b-col cols='3'>
                <b-form-input v-model='ipw'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 my-2'>
              <b-col cols='2' class='left-col'>

              </b-col>
              <b-col cols='3'>
                <b-button variant='primary' size='sm' @click='changeImmCheckin'>Update</b-button>
              </b-col>
            </b-row>
          </b-tab>

        </b-tabs>
        <b-alert :variant='msgVariant' show v-if='msgText.length>0' v-html='msgText' class='my-2'>
        </b-alert>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{            
            checkinAcctName:'$checkinAcctName',
            cpw:'$checkinPassword',
            immrsionAcctName:'$immersionAcctName',
            ipw:'$immersionPassword',
            action:'$action',
            itemId:$itemId,
            updating:false,
            msgText:'',
            msgVariant:'',
          },
          methods:{
            changeCheckin(){
              this.msgText='';
              axios.post('$router',{
                action:'UpdateCheckin',
                route:'acp',
                checkinAcctName:this.checkinAcctName,
                password:this.cpw
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                  'Check-In Account information successfully updated!'
                  ,                  
                  {
                    title:'Toolbox Settings',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }else{
                  this.msgVariant='warning';
                  this.msgText=data.msg
                }
              });
            },
            changeImmCheckin(){
              this.msgText='';
              axios.post('$router',{
                action:'UpdateImmCheckin',
                route:'acp',
                immAcctName:this.immrsionAcctName,
                immPassword:this.ipw
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.\$bvModal.msgBoxOk(
                  'Immersion Account information successfully updated!'
                  ,                  
                  {
                    title:'Toolbox Settings',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                }else{
                  this.msgVariant='warning';
                  this.msgText=data.msg
                }
              });
            }

          },
          mounted(){

          },
          watch:{
            
          },
          computed:{

          }
        });
      </script>
HTML;

    return $html;
  }