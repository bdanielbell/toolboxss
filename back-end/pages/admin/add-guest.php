<?php 

  function AdminSection($Core){
    $root=$Core->root;
    $router=$Core->router;
    $adminData=$Core->adminData;
    $admCurrentShip=json_encode($adminData->ship);
    $sailing=json_encode($adminData->sailing);

    $listId=0;
    if(isset($_GET['listId'])){
      $listId=intval($_GET['listId']);
    }

    if(isset($_GET['bdb2'])){
      echo "<pre>";
      var_dump($adminData->lists);
      echo "</pre>";
      // echo $lists;
      die();
    }

    $lists=json_encode($adminData->lists);  

    
  //     if(isset($_GET['bdb'])){
  //   echo "<pre>";
  //   var_dump($adminData->lists);
  //   echo "</pre>";
  //   // echo $lists;
  //   die();
  // }

    $acl=json_encode($Core->acl);

    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        
        <b-badge variant='warning' v-if='sailing.sailingId' class='ml-5'>
          Sailing context set to <b>{{sailing.sailingLocation}}: {{sailing.sailingDateStartF}} 
          to {{sailing.sailingDateEndF}}</b>
        </b-badge>
        <hr>
        <h3>Add Guest</h3> 
        <b-tabs class='admin-tabs'>
          <b-tab title='Basic Info'>
            <b-row class='w-100'>
              <b-col cols='2' class='text-right pt-2'>
                List Assignment
              </b-col>
              <b-col cols='3'>
                <b-form-select v-model='listId'>
                  <b-form-select-option :value='0' disabled>Select a list</b-form-select-option>
                  <b-form-select-option 
                    v-for='(list,lKey) in lists'
                    :key="'list-item-id-'+lKey"
                    :value='list.listId'
                    v-if='!sailing.sailingId || list.sailingId.includes(sailing.sailingId)'
                  >
                    {{list.listName}}
                  </b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
            <b-row class='w-100 mt-2'>
              <b-col cols='2' class='text-right pt-2'>First Name</b-col>
              <b-col cols='4'>
                <b-form-input v-model='guest.firstName'></b-form-input>
              </b-col>
            </b-row>                
            <b-row class='w-100 mt-2'>
              <b-col cols='2' class='text-right pt-2'>Middle Name</b-col>
              <b-col cols='4'>
                <b-form-input v-model='guest.middleName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 mt-2'>
              <b-col cols='2' class='text-right pt-2'>Last Name</b-col>
              <b-col cols='4'>
                <b-form-input v-model='guest.lastName'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 mt-2'>
              <b-col cols='2' class='text-right pt-2'>Email</b-col>
              <b-col cols='4'>
                <b-form-input v-model='guest.emailAddress'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 mt-2'>
              <b-col cols='2' class='text-right pt-2'>Alternate Email</b-col>
              <b-col cols='4'>
                <b-form-input v-model='guest.emailAlt'></b-form-input>
              </b-col>
            </b-row>
            <b-row class='w-100 mt-2' v-if="acl.userLevel=='ADM' || acl.userLevel=='LST'">
              <b-col cols='2' class='text-right pt-2'>
                Initial Status
              </b-col>
              <b-col cols='3'>
                <b-form-select v-model='guest.listStatus'>
                  <b-form-select-option :value='0' disabled>Pending invitation (default)</b-form-select-option>
                  <b-form-select-option :value='1'>Invited</b-form-select-option>
                  <b-form-select-option :value='2'>Guest Declined RSVP</b-form-select-option>
                  <b-form-select-option :value='3'>Guest Accepted RSVP</b-form-select-option>
                  <b-form-select-option :value='4'>Admin Denied</b-form-select-option>
                  <b-form-select-option :value='5'>Admin Approved</b-form-select-option>
                </b-form-select>
              </b-col>
            </b-row>
          </b-tab>
        </b-tabs>
        <b-alert :variant='msgVariant' show v-if='msgText.length>0' v-html='msgText' class='mt-2'></b-alert>
        <b-button size='sm' class='mt-2' variant='primary' @click='addGuest' :disabled='updating'>
          <b-spinner small v-if='updating' class='mr-2'></b-spinner>
          Add Guest
        </b-button>

        <b-modal v-model='addSuccess' title='Guest Added'>
          Guest has been successfully added!
          <template #modal-footer='{ok,cancel}'>
            <b-button size='sm' variant='primary' @click='returnToCms()'>Return to CMS</b-button>
            <b-button size='sm' variant='success' @click='cancel()'>Add Another Guest</b-button>            
          </template>
        </b-modal>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            acl:$acl,
            ship: $admCurrentShip,
            sailingContext:{$adminData->sailingContext},
            sailing:$sailing,
            updating:false,
            lists:$lists,
            msgText:'',
            msgVariant:'',
            addSuccess:false,
            listId:$listId,
            guest:{              
              firstName:'',
              lastName:'',
              middleName:'',
              emailAddress:'',
              emailAlt:'',
              listStatus:0
            }
          },
          methods:{
            returnToCms(){
              window.open('$root/cms','_self');
            },
            addGuest(){

              var errs=[];
              this.msgText="";
              var guest=this.guest;

              if(guest.listId==0){
                errs.push("List is required");
              }
              if(guest.firstName.length==0){
                errs.push("First name is required");
              }
              // if(guest.lastName.length==0){
              //   errs.push("Last name is required");
              // }
              if(!isEmail(guest.emailAddress)){
                errs.push("A valid email address is required");
              }

              if(errs.length>0){
                this.msgVariant="warning";
                this.msgText="Guest could not be added due to the following reason"+
                  (errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  this.msgText+="<li>"+errs[a]+"</li>";
                }
                this.msgText+="</ul>Please correct the error"+
                  (errs.length==1?'':'s') + " listed above and try again.";
                return;
              }

              
              var sailingId=[];              
              this.updating=true;
              axios.post('$router',{
                action:'SingleAddGuest',
                route:'guests',
                guestData:this.guest,
                shipId:this.ship.shipId,
                listId:this.listId,
                sailingId:sailingId
              }).then(response=>{
                var data=response.data;
                
                this.guest={
                  firstName:'',
                  middleName:'',
                  lastName:'',
                  emailAddress:'',                  
                  emailAlt:'',
                  listStatus:0
                }
                if(data.result==1){
                  this.addSuccess=true;
                  
                  // this.\$bvModal.msgBoxConfirm(
                  //   'Guest was successfully added! Add another?',
                  //   {
                  //     title:'Guest Manager',
                  //     okVariant:'success',
                  //     okTitle:'Yes',
                  //     cancelVariant:'primary',
                  //     cancelTitle:'No, Return to CMS',
                  //     headerClass: 'p-2 border-bottom-0',
                  //     footerClass: 'p-2 border-top-0',
                  //     buttonSize:'sm'
                  //   }
                  // ).then(value=>{
                  //   if(value){
                  //     this.returnToCms();
                  //   }
                  // });
                }else{
                  this.msgVariant='danger';
                  this.msgText=data.msg;
                }
                this.updating=false;
              });
            }
          },
          mounted(){
            if(this.lists.length==1){
              //Set the list if there's only 1...
              this.guest.listId=this.lists[0].listId;
            }
          },
          watch:{
            
          },
          computed:{
            // currentShipByIndex(){
            //   var ships=this.allShips;
            //   for(var a=0;a<ships.length;a++){
            //     if(ships[a].shipId==this.list.shipId){
            //       return a;
            //     }
            //   }
            //   return -1;
            // }
          }
        });
      </script>
HTML;

    return $html;
  }