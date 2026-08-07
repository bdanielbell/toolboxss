<?php 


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

  function AdminSection($Core){

    if($Core->acl->userLevel!='ADM'){
      $errs=array(
        "Only super administrators may access the super admin panel."
      );      
      return $Core->AccessDeniedCMS($errs);
    }
    $root=$Core->root;
    $router=$Core->router;
    
    $itemId=0;
    $action='';
    $url=$_GET['page'];
    $url=str_replace("cms/admin","",strtolower($url));
    $url=trim($url,'/');
    $url=explode("/",$url);

    if(isset($url[0])){
      $action=$url[0];
    }
    if(isset($url[1])){
      $itemId=intval($url[1]);
    }

    $sql="SELECT * FROM users ORDER BY lastName ASC";
    $users=array();
    $uRes=$Core->query($sql);
    while($user=$uRes->fetch_object()){
      // if($Core->userId==1){
      //   echo $user->acl."<br>";
      // }

      $user->acl=json_decode($user->acl ?? "{\"userLevel\":\"\"}");      
      if($user->acl->userLevel!='USR'){
        

        if(!isset($user->acl->permissions)){
          $user->acl->permissions=[];
        }
        $user->acl->permissions=(Object) $user->acl->permissions;
        $user->userId=intval($user->userId);
        $user->userActive=intval($user->userActive);   
        $user->firstName=legacy_utf8($user->firstName);
        $user->lastName=legacy_utf8($user->lastName);

        if(!isset($user->acl->permissions->immersions)){
          $user->acl->permissions->immersions=false;
        }    
        if(!isset($user->acl->permissions->interviews)){
          $user->acl->permissions->interviews=false;
        }    
        if(!isset($user->acl->permissions->dining)){
          $user->acl->permissions->dining=false;
        }    
        if(!isset($user->acl->permissions->export)){
          $user->acl->permissions->export=false;
        }    
        if(!isset($user->acl->ships)){
          $user->acl->ships=array();
        }
        unset($user->hashedPw);
        $users[]=$user;
      }
      if(!isset($user->acl->listAssignments)){
        $user->acl->listAssignments=array();
      }
    }

    $adminData=$Core->adminData;
    $lists=array();

    foreach($adminData->allShips as $ship){
      $sql="SELECT listId, listName FROM lists WHERE shipId={$ship->shipId}";
      $listRes=$Core->query($sql);
      $tList=array();
      while($l=$listRes->fetch_object()){
        $l->listId=intval($l->listId);
        $tList[]=$l;
      }
      $lists[]=array(
        'shipId'=>$ship->shipId,
        'shipName'=>$ship->shipName,
        'lists'=>$tList
      );
    }

    $lists=json_encode($lists);
    $users=json_encode($users);
    $ships=json_encode($Core->adminData->allShips);

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <hr>
        <h3>Super-Admin Control Panel</h3>
        <b-tabs class='admin-tabs'>
          <b-tab title='User Manager'>
            <b-row class='w-100 my-2'>
              <b-col cols='2'>
                <b-form-select :select-size='15' :disabled='addNew || selectedUser>-1' v-model='selectedUser'>
                  <b-form-select-option
                    v-for='(user,uId) in users'
                    :key="'user-list-id-'+uId"
                    :value='uId'
                  >
                    {{user.lastName}}, {{user.firstName}}
                  </b-form-select-option>
                </b-form-select>
                <b-button class='mt-2' variant='primary' size='sm' :disabled='addNew || selectedUser>-1' @click='addNewUser'>Add New User</b-button>
              </b-col>
              <b-col cols='10'>
                <div v-if='selectedUser>-1 || addNew'>
                  <h4 v-if='selectedUser>-1'>{{currentUser.firstName}} {{currentUser.lastName}}</h4>
                  <h4 v-else-if='addNew'>Create New User</h4>
                  <b-tabs class='admin-tabs'>
                    <b-tab title='User Information'>
                      <b-row class='w-100 my-2'>
                        <b-col cols='2' class='left-col'>User Name</b-col>
                        <b-col cols='3'>
                          <b-form-input placeholder='First Name' v-model='currentUser.firstName'></b-form-input>
                        </b-col>
                        <b-col cols='3'>
                          <b-form-input placeholder='Last Name' v-model='currentUser.lastName'></b-form-input>
                        </b-col>
                      </b-row>
                      <b-row class='w-100 my-2'>
                        <b-col cols='2' class='left-col'>Email Address</b-col>
                        <b-col cols='4'>
                          <b-form-input v-model='currentUser.emailAddress' @change='checkEmail'></b-form-input>
                        </b-col>
                        <b-col cols='6'>
                          <b-badge 
                            class='mt-2' 
                            variant='danger'
                            v-if='!currentUser.emailValid'                            
                          >
                            Email address is already an admin!
                          </b-badge>
                          
                          <b-badge 
                            class='mt-2' 
                            variant='info'
                            v-if='currentUser.promotable'                            
                          >
                            Exists as user, continue to promote to admin
                          </b-badge>

                        </b-col>
                      </b-row>
                      <b-row class='w-100 my-2'>
                        <b-col cols='2' class='left-col'>Active</b-col>
                        <b-col cols='10'>
                          <b-form-checkbox v-model='currentUser.userActive' :value='1' :unchecked-value='0'>
                            {{(currentUser.userActive==1?'User is currently active':'User is currently not active')}}
                          </b-form-checkbox>
                        </b-col>
                      </b-row>
                      <b-row class='w-100 my-2' v-if='currentUser.userActive==1'>
                        <b-col cols='2' class='left-col'>Password</b-col>
                        <b-col cols='5'>
                          <b-alert v-if='currentUser.userId>0' variant='info' class='mb-2' show>
                            Leave blank to keep existing password
                          </b-alert>
                          <div class='my-2'>
                            New Password
                            <b-form-input type='password' v-model='currentUser.newPassword'></b-form-input>  
                          </div>
                          <div class='my-2'>
                            Confirm
                            <b-form-input type='password' v-model='currentUser.confirmPassword'></b-form-input>  
                          </div>                          
                        </b-col>
                        <b-col cols='5'>
                          <div class='mt-2'>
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
                              :icon="(currentUser.newPassword==currentUser.confirmPassword && pwPolicyLength)?'check-2-circle':'x-circle'"
                              :variant="(currentUser.newPassword==currentUser.confirmPassword && pwPolicyLength)?'success':'danger'"
                            ></b-icon> Password matches confirmation
                          </div>
                        </b-col>
                      </b-row>
                    </b-tab>
                    <b-tab title='Permissions' v-if='currentUser.userActive==1'>
                      <b-row class='w-100 my-2'>
                        <b-col cols='2' class='left-col'>User Level</b-col>
                        <b-col cols='3'>
                          <b-form-select v-model='currentUser.acl.userLevel'>
                            <b-form-select-option value='ADM'>Super Administrator</b-form-select-option>
                            <b-form-select-option value='EXE'>Executive Administrator</b-form-select-option>
                            <b-form-select-option value='LST'>List Administrator</b-form-select-option>
                          </b-form-select>
                        </b-col>
                      </b-row>
                      <template v-if="currentUser.acl.userLevel=='EXE'">
                        <b-row class='w-100 my-2'>
                          <b-col cols='2' class='left-col'>Permissions</b-col>
                          <b-col cols='3'>
                            <div class='border p-1 perm-box'>
                              <b-form-checkbox v-model='currentUser.acl.permissions.immersions' :value='true' :unchecked-value='false'> Immersion Dashboard</b-form-checkbox>
                              <b-form-checkbox v-model='currentUser.acl.permissions.interviews' :value='true' :unchecked-value='false'> Interview Dashboard</b-form-checkbox>
                              <b-form-checkbox v-model='currentUser.acl.permissions.dining' :value='true' :unchecked-value='false'> Dining Agenda</b-form-checkbox>
                              <b-form-checkbox v-model='currentUser.acl.permissions.export' :value='true' :unchecked-value='false'> Export All List Info</b-form-checkbox>
                            </div>                          
                          </b-col>
                        </b-row>
                      </template>
                      <b-row class='w-100 my-2' v-if="currentUser.acl.userLevel=='EXE'">
                          <b-col cols='2' class='left-col'>Ship Assignments</b-col>
                          <b-col cols='3'>
                            <div class='border p-1 perm-box'>
                              <b-form-checkbox
                                v-for='(ship,sId) in ships'
                                :key="'ship-id-'+sId"
                                v-model='currentUser.acl.ships' 
                                :value='ship.shipId'                                 
                              >
                                {{ship.shipName}}
                              </b-form-checkbox>
                            </div> 

                          </b-col>
                        </b-row>
                    </b-tab>
                    <b-tab v-if="currentUser.acl.userLevel=='LST'" title='List Assignment'>
                      <b-tabs class='admin-tabs'>
                        <b-tab
                          v-for='(list,listId) in lists'
                          :key="'list-tab-id-'+listId"
                          :title='list.shipName'
                        >
                          <div class='p-2' style='max-height: 500px; overflow-y: scroll;'>
                            <b-form-checkbox
                              v-for='(listItem,liId) in list.lists'
                              :key="'lists-item-id-'+liId"
                              :value='listItem.listId'
                              :name="'list-assign-'+listId"
                              v-model='currentUser.acl.listAssignments'
                            >
                              {{listItem.listName}}
                            </b-form-checkbox>
                            <i v-if='list.lists.length==0'>There are no lists for this ship yet!</i>
                          </div>

                        </b-tab>
                      </b-tabs>
                    </b-tab>
                  </b-tabs>
                  <b-alert :variant='msgVariant' v-html='msgText' v-if='msgText.length>0' class='my-2' show></b-alert>
                  <div class='my-2'>
                    
                    <b-button :disabled='updating' size='sm' variant='primary' @click='updateUser'>
                      <b-spinner small v-if='updating' class='mr-2'></b-spinner>
                      {{(addNew?'Create':'Update')}} User
                    </b-button>
                    <b-button size='sm' variant='secondary' @click='cancelEdit'>Cancel</b-button>
                    <b-button size='sm' variant='danger' v-if='currentUser.userId>0 && currentUser.userId!={$Core->userId}' @click='deleteUser'>Delete User</b-button>
                  </div>
                </div>
              </b-col>
            </b-row>
          </b-tab>        
        </b-tabs>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            ships:$ships,
            action:'$action',
            itemId:$itemId,
            updating:false,
            msgText:'',
            msgVariant:'',
            users:$users,
            selectedUser:-1,
            success:false,
            recEmail:'',
            recPassword:'',
            recConfirm:'',
            recSuccess:false,
            recVariant:'',
            recHtml:'',
            changingPassword:false,
            newUser:{},
            addNew:false, 
            lists:$lists,
            updating:false,
            currentUser:{},
          },
          methods:{

            deleteUser(){
              this.\$bvModal.msgBoxConfirm(
                'Are you absolute sure you want to delete this user? This cannot be undone!',
                {
                  title:'User Manager',
                  okVariant:'warning',
                  okTitle:'Yes',
                  cancelVariant:'secondary',
                  cancelTitle:'No',
                  headerClass: 'p-2 border-bottom-0',
                  footerClass: 'p-2 border-top-0',
                  buttonSize:'sm'
                }
              ).then(value=>{
                if(value){
                  var user=this.currentUser;
                  axios.post('$router',{
                    action:'DeleteAdminUser',
                    route:'acp',
                    userId:user.userId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      var id=this.selectedUser;
                      this.cancelEdit(true);
                      this.users.splice(id,1);
                    }
                    this.\$bvModal.msgBoxOk(
                      data.msg
                      ,                  
                      {
                        title:'User Manager',
                        headerClass: 'p-2 border-bottom-0',
                        footerClass: 'p-2 border-top-0',
                        buttonSize:'sm'
                      });
                  });
                }
              });
            },
            newUserElement(){
              return {
                lastName:'',
                firstName:'',
                emailAddress:'',
                emailAlt:'',
                acl:{
                  userLevel:'LST',
                  listAssignments:[],
                  defaultPage:'/cms',
                  ships:[],
                  permissions:{                    
                  }
                },
                emailValid:false,
                emailVerified:false,
                promotable:false,
                userActive:1,
                userId:0
              }
            },
            addNewUser(){
              this.selectedUser=-1;
              this.newUser=this.newUserElement();
              this.addNew=true;
            },
            cancelEdit(hideWarning=false){
              if(hideWarning===true){
                this.newUser={};
                this.currentUser={};
                this.addNew=false;
                this.selectedUser=-1;
                return;
              }
              if(this.addNew){
                this.\$bvModal.msgBoxConfirm(
                  'You have not saved this user. If you cancel now, the user will not be created. Are you sure?',
                  {
                    title:'User Manager',
                    okVariant:'warning',
                    okTitle:'Yes',
                    cancelVariant:'secondary',
                    cancelTitle:'No',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }
                ).then(value=>{
                  if(value){
                    this.newUser={};
                    this.currentUser={};
                    this.addNew=false;
                  }
                });
              }else{
                this.selectedUser=-1;
              }
            },
            checkEmail(){
              axios.post('$router',{
                action:'CheckEmail',
                route:'acp',
                userId:this.currentUser.userId,
                email:this.currentUser.emailAddress
              }).then(response=>{
                var data=response.data;       
                var isValid=false;
                
                switch(data.result){
                  case 0: // Admin already exists
                    break;
                  case 1: // Does not exist
                    isValid=true;
                    break;
                  case 2: // Exists, can be promoted
                    isValid=true;
                    this.currentUser.promotable=true;
                    break;
                }
                this.currentUser.emailVerified=true;
                this.currentUser.emailValid=isValid;        
              })
            },
            updateUser(){
              var errs=[];
              var user=this.currentUser;
              this.msgText='';

              if(user.firstName.length==0){
                errs.push('First name is required');
              }
              if(user.lastName.length==0){
                errs.push('Last name is required');
              }
              if(!isEmail(user.emailAddress)){
                errs.push('Email address does not appear to be valid');
              }else{
                if(!user.emailValid){
                  errs.push('Email address is already in use by another user or guest account.');
                }
              }
              if(this.addNew){
                if(!this.pwAllowChange){
                  errs.push('Passwords are required for new users, and must meet all criteria');
                }
              }else{
                if(user.newPassword && user.newPassword.length>0){
                  if(!this.pwAllowChange){
                    errs.push('Password must either be blank, or meet all criteria');
                  }
                }              
              }
              if(errs.length>0){
                var msg="User could not be "+(user.userId==0?'creat':'updat')+"ed due to the following error"+
                (errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+="<li>"+errs[a]+"</li>";
                }
                msg+="</ul>Please correct the error"+(errs.length==1?'':'s')+" above and try again.";
                this.msgVariant='danger';
                this.msgText=msg;
                return;
              }
              this.updating=true;
              var password="";
              if(user.confirmPassword){
                password=btoa(user.confirmPassword);
              }
              axios.post('$router',{
                action:'UpdateAdminUser',
                route:'acp',
                userId:user.userId,
                firstName:user.firstName,
                lastName:user.lastName,
                userActive:user.userActive,
                emailAddress:user.emailAddress,
                acl:user.acl,
                password:password
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.updating=false;
                  if(user.userId==0){
                    user.userId=data.userId;
                    user.promotable=false;
                    this.users.push(user);
                  }else{
                    
                    this.users[this.selectedUser]=user;
                    
                  }          
                  this.users.sort((a,b)=>{
                    let fa=a.lastName.toLowerCase();
                    let fb=b.lastName.toLowerCase();
                    if(fa<fb){return -1};
                    if(fa>fb){return 1};
                    return 0;
                  });          
                  this.\$bvModal.msgBoxOk(
                  'User successfully '+(user.userId==0?'created':'updated')+'!'
                  ,                  
                  {
                    title:'User Manager',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  });
                  this.cancelEdit(true);
                }
              })
            }
          },
          mounted(){

          },
          watch:{
            addNew(){
              this.currentUser=Object.assign({},this.newUserElement());
              this.msgText="";
            },
            selectedUser(){
              if(this.selectedUser>-1){
                var user=Object.assign({},this.users[this.selectedUser]);                
                user.emailValid=true;
                this.currentUser=user;
                this.msgText="";
              }
            }
          },
          computed:{

            pwPolicyLength(){
              
              if(this.currentUser && this.currentUser.newPassword && this.currentUser.newPassword.length>=6){
                return true;
              }
              return false;
            },
            pwPolicyUpper(){
              if(!this.currentUser || !this.currentUser.newPassword){
                return false;
              }
              var regex=/[A-Z]/g;
              if(regex.test(this.currentUser.newPassword)){
                return true;
              }
              return false;
            },
            pwPolicyLower(){
              if(!this.currentUser || !this.currentUser.newPassword){
                return false;
              }              
              var regex=/[a-z]/g;
              if(regex.test(this.currentUser.newPassword)){
                return true;
              }
              return false;
            },
            pwPolicyNum(){
              if(!this.currentUser || !this.currentUser.newPassword){
                return false;
              }
              var regex=/[0-9]/g;
              if(regex.test(this.currentUser.newPassword)){
                return true;
              }
              return false;
            },
            pwPolicySpecial(){
              if(!this.currentUser || !this.currentUser.newPassword){
                return false;
              }
              regex=/\W|_/g;
              if(regex.test(this.currentUser.newPassword)){
                regex=/\s/g;
                if(regex.test(this.currentUser.newPassword)){
                  return false;
                }else{
                  return true;
                }                
              }
              return false;
            },
            pwAllowChange(){
              if(!this.currentUser || !this.currentUser.newPassword || !this.currentUser.confirmPassword){
                return false;
              }
              if(this.pwPolicyLength && this.pwPolicyUpper && this. pwPolicyLower && this.pwPolicyNum 
                && this.pwPolicySpecial && (this.currentUser.newPassword==this.currentUser.confirmPassword)){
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