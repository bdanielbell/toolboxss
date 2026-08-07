<?php 
header("Content-Type: text/html;charset=UTF-8");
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

    $lists=json_encode($adminData->lists);


    $html=<<<HTML
      <div id='app' v-cloak class='adm-page-container w-100 acp p-4'>
        <a href='$root/cms' class='mb-2'><b-icon icon='arrow-left-circle-fill' class='mr-1'></b-icon> Return to CMS</a>
        <b-badge variant='warning' v-if='sailing.sailingId' class='ml-5'>
          Sailing context set to <b>{{sailing.sailingLocation}}: {{sailing.sailingDateStartF}} 
          to {{sailing.sailingDateEndF}}</b>
        </b-badge>
        <hr>
        <h3>Import Guests</h3>
        <b-row class='w-100 my-2'>
          <b-col cols='2' class='text-right pt-2'>List Assignment</b-col>
          <b-col cols='4'>
            <b-form-select v-model='listData.listId' :disabled='processing||uploading'>
              <b-form-select-option :value='0' disabled>Select a list...</b-form-select-option>
              <b-form-select-option
                v-for='(list,lId) in lists'
                :key="'list-id-item-'+lId"
                :value='list.listId'
                v-if='!sailing.sailingId||list.sailingId.includes(sailing.sailingId)'
              >
                {{list.listName}}
              </b-form-select-option>
            </b-form-select>
          </b-col>
        </b-row>
        <b-row class='my-2 w-100'>
          <b-col cols='2' class='text-right pt-2'>Select File</b-col>
          <b-col cols='10'>
            <b-form-file 
              :disabled='processing||uploading'
              accept=".csv"
              placeholder="Drop file here or click to select... (*.csv)"
              drop-placeholder="Drop file here!"
              v-model='userFile'
              :disabled='uploading'
            ></b-form-file>
            <div class='my-3' v-if='uploading'>
              <b-spinner small class='mr-2'></b-spinner> Processing...  Please be patient!
            </div>
            <b-alert variant='danger' show v-if='importError && importError.length>0' class='my-2'>
              Guest list file cannot be processed.  The parser returned this error:<br>
              <br>
              {{importError}}<br>
              <br>
              Typically, this error will occur due to one or more of the following reasons:
              <ul class='my-2'>
                <li>Must be in valid .csv format</li>
                <li>A corrupt file: Please re-open and try to save it again</li>
                <li>File was created with a different program and/or exported incorrectly to CSV format</li>
                <li>The fields are incorrect, or contains incorrect data</li>
              </ul>
            </b-alert>
            <b-alert :variant='msgVariant' show v-if='msgText.length>0' v-html='msgText' class='my-2'></b-alert>
            <template v-if='guestData.length>0'>
              <div class='my-2'>
                <b-button class='micro-button' variant='primary' @click='selectItems(1)'>Select All</b-button>
                <b-button class='micro-button' variant='primary' @click='selectItems(2)'>Select All Valid</b-button>
                <b-button class='micro-button' variant='primary' @click='selectItems(3)'>Deselect All</b-button>                                
              </div>
              <b-table 
                striped 
                outlined 
                bordered 
                fixed 
                :fields='fields' 
                :items='guestData' 
                hover
                head-variant='dark'
                class='my-2'
                ref='table'
                :tbody-tr-class='rowClass'
                sort-by='lastName'
              >
                <template #cell(import)="data">
                  <b-row class='w-100' v-if='data.item.importResults.length==0'>
                    <b-col cols='2' class='pt-2'>
                      {{data.index+1}}.
                    </b-col>
                    <b-col cols='10'>
                      <b-form-checkbox :disabled='processing||uploading' v-model='data.item.import' :value='1' :unchecked-value='0'>
                        <b-badge variant='danger' v-if='data.item.hasError'>
                          Email address not valid
                        </b-badge>
                        <b-badge variant='secondary' v-if='data.item.hasError && data.index==0'>
                          Likely a header row
                        </b-badge>
                        <b-badge variant='warning' v-if='data.item.hasWarning'>Fields are missing</b-badge>
                        <b-badge variant='info' v-if='data.item.hasDupe'>Duplicate Email Detected</b-badge>
                      </b-form-checkbox>
                    </b-col>
                  </b-row>
                  <b-row class='w-100' variant='primary' v-else>
                    <b-col cols='2'>
                      <b-icon 
                        icon='patch-check-fill' 
                        variant='success' 
                        v-if='data.item.importResults.assignedToList && data.item.importResults.imported'
                      ></b-icon>
                      <b-icon 
                        icon='patch-check' 
                        variant='success' 
                        v-if='data.item.importResults.assignedToList ^ data.item.importResults.imported'
                      ></b-icon>
                      <b-icon 
                        icon='exclamation-octagon-fill' 
                        variant='danger' 
                        v-if='!data.item.importResults.assignedToList && !data.item.importResults.imported'
                      ></b-icon>
                    </b-col>
                    <b-col cols='10'>
                      <template v-if='data.item.importResults.assignedToList && data.item.importResults.imported'>
                        <b>Success!</b> This guest was imported and added to the list successfully.
                      </template>
                      <template v-if='data.item.importResults.assignedToList ^ data.item.importResults.imported'>
                        <b>Success!</b> This guest already exists in the guest user database, but was added 
                        to this list successfully.
                      </template>
                      <template v-if='!data.item.importResults.assignedToList && !data.item.importResults.imported'>
                        <b>Failed</b> This guest already exists on a list related to this ship.
                      </template>
                    </b-col>
                  </b-row>
                </template>

                <template #cell(firstName)="data">
                  <div v-if='!data.item.editMode.firstName' @dblclick="setEdit(data.index,'firstName')">
                    {{data.item.firstName}}
                    <b-button v-if='data.item.firstName.length==0' variant='primary' class='micro-button' @click="setEdit(data.index,'firstName')">Field Empty: Add Text</b-button>
                  </div>
                  <template v-else>
                    <b-form-input v-model='data.item.firstName' @blur="setEdit(data.index,'firstName')" @keypress.enter="setEdit(data.index,'firstName')"></b-form-input>
                  </template>                  
                </template>

                <template #cell(lastName)="data">
                  <div v-if='!data.item.editMode.lastName' @dblclick="setEdit(data.index,'lastName')">
                    {{data.item.lastName}}
                    <b-button v-if='data.item.lastName.length==0' variant='primary' class='micro-button' @click="setEdit(data.index,'lastName')">Field Empty: Add Text</b-button>
                  </div>
                  <template v-else>
                    <b-form-input v-model='data.item.lastName' @blur="setEdit(data.index,'lastName')" @keypress.enter="setEdit(data.index,'lastName')"></b-form-input>
                  </template>                  
                </template>

                <template #cell(emailAddress)="data">
                  <div v-if='!data.item.editMode.emailAddress' @dblclick="setEdit(data.index,'emailAddress')">
                    {{data.item.emailAddress}}
                    <b-button v-if='data.item.emailAddress.length==0' variant='primary' class='micro-button' @click="setEdit(data.index,'emailAddress')">Field Empty: Add Text</b-button>
                  </div>
                  <template v-else>
                    <b-form-input v-model='data.item.emailAddress' @blur="setEdit(data.index,'emailAddress')" @keypress.enter="setEdit(data.index,'emailAddress')"></b-form-input>
                  </template>                  
                </template>
                <template #cell(outlet)="data">
                  <div v-if='!data.item.editMode.outlet' @dblclick="setEdit(data.index,'outlet')">
                    {{data.item.outlet}}
                    <b-button v-if='data.item.outlet.length==0' variant='primary' class='micro-button' @click="setEdit(data.index,'outlet')">Field Empty: Add Text</b-button>
                  </div>
                  <template v-else>
                    <b-form-input v-model='data.item.outlet' @blur="setEdit(data.index,'outlet')" @keypress.enter="setEdit(data.index,'outlet')"></b-form-input>
                  </template>                  
                </template>
              </b-table>
              <b-button :disabled='processing||uploading' v-if='importResults.length==0' variant='primary' :disabled='!canSubmit' class='my-2' @click='importGuests'>
                <b-spinner small v-if='processing' class='mr-2'></b-spinner>
                Import Guests
              </b-button>
            </template>
            <template v-if='importResults.length>0'>
              <b-button variant='primary' @click='openLink'>View List</b-button>
            </template>
          </b-col>
        </b-row>
      </div>

      <script>
        
        new Vue({
          el:'#app',
          data:{
            ship: $admCurrentShip,
            sailingContext:{$adminData->sailingContext},
            sailing:$sailing,
            updating:false,
            msgText:'',
            msgVariant:'',
            lists:$lists,            
            userFile:[],
            guestData:[],
            uploading:false,
            processing:false,
            importError:'',
            importResults:[],
            listData:{
              listId:$listId
            },
            fields:[
              {key: 'import', label:'Import'},
              {key: 'firstName', label:'First Name'},
              {key: 'lastName', label:'Last Name', sortable:true},
              {key: 'emailAddress', label:'Email Address'},
              {key: 'outlet', label:"Outlet"}
            ]
          },
          methods:{
            openLink(){
              axios.post('$router',{
                action:'SetLastList',
                route:'acp',
                listId:this.listData.listId,
                returnData:1
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open('$root/cms','_self');
                }
              });
            },
            selectItems(v){
              var data=this.guestData;
              console.log('Here');
              for(var a=0;a<data.length;a++){
                switch(v){
                  case 1:
                    data[a].import=1;
                    break;
                  case 2:
                    data[a].import=0;
                    if(!data[a].hasError && !data[a].hasWarning && !data[a].hasDupe){
                      data[a].import=1;
                    }
                    break;
                  case 3:
                    data[a].import=0;
                    break;
                }
              }
              // this.guestData=data;
            },
            importGuests(){
              var errs=[];
              this.msgText="";

              if(this.listData.listId<1){
                errs.push("List assignment is required");
              }
              if(this.guestData.length==0){
                errs.push("Guest import data is required");
              }else{
                var hasSelected=false;
                var dupes=[];
                for(var a=0;a<this.guestData.length;a++){
                  if(this.guestData[a].import==1){
                    hasSelected=true;                    
                    if(!isEmail(this.guestData[a].emailAddress)){
                      var errEmail="Line item "+(a+1)+": ";
                      if(this.guestData[a].emailAddress.length==0){
                        errEmail+="No email address";
                      }else{
                        errEmail+="'"+this.guestData[a].emailAddress+"' is not a valid address";
                      }
                      errs.push(errEmail);
                    }
                    if(this.guestData[a].firstName.length==0){
                      errs.push("Line item "+(a+1)+": First name is missing");
                    }
                    // if(this.guestData[a].lastName.length==0){
                    //   errs.push("Line item "+(a+1)+": Last name is missing");
                    // }
                    if(this.guestData[a].hasDupe && this.guestData[a].emailAddress.length>0){
                      var dupeMsg="Line item "+(a+1)+": List contains a duplicate email address ("+this.guestData[a].emailAddress+") with line item ";
                      var dupeErr=false;                   
                      for(var b=0;b<this.guestData.length;b++){
                        if(b!=a && this.guestData[b].emailAddress==this.guestData[a].emailAddress && this.guestData[b].import==1 && !dupes.includes(b)){
                          dupeMsg+=(b+1);
                          dupeErr=true;
                          dupes.push(a);
                          dupes.push(b);
                          break;
                        }
                      }
                      if(dupeErr){
                        errs.push(dupeMsg);
                      }
                    }
                  }
                }
                if(!hasSelected){
                  errs.push("No entries have been selected for import");
                }
              }

              if(errs.length>0){
                var msg="Guest import could not be processed due to the following reason"+
                  (errs.length==1?'':'s')+":<ul class='my-2'>";
                for(var a=0;a<errs.length;a++){
                  msg+="<li>"+errs[a]+"</li>";
                }
                msg+="</ul>Please correct the error"+(errs.length==1?'':'s')+" and try again.";
                this.msgText=msg;
                this.msgVariant='warning';
                return;
              }
              this.processing=true;
              var guestData=[];
              var sailingId=[];
              var inviteType=0;
              for(var a=0;a<this.lists.length;a++){
                if(this.lists[a].listId==this.listData.listId){                  
                  sailingId=this.lists[a].sailingId;
                  inviteType=this.lists[a].inviteType;
                  break;
                }
              }              
              for(var a=0;a<this.guestData.length;a++){
                if(this.guestData[a].import==1){
                  guestData.push({
                    firstName:this.guestData[a].firstName,
                    lastName:this.guestData[a].lastName,
                    emailAddress:this.guestData[a].emailAddress,
                    outlet:this.guestData[a].outlet
                  });
                }
              }

              axios.post('$router',{
                action:'ImportBatchData',
                route:'guests',
                guestData:guestData,
                listId:this.listData.listId,
                shipId:this.ship.shipId,
                sailingId:sailingId,
                inviteType:inviteType
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  this.importResults=data.importResults;
                  var msgText;
                  var warnings=0;
                  var success=0;
                  var errors=0;
                  for(var a=0;a<data.importResults.length;a++){
                    var imp=data.importResults[a];
                    if(imp.assignedToList && imp.imported){
                      success++;
                    }
                    if(imp.assignedToList && !imp.imported){
                      warnings++;
                      success++;
                    }
                    if(!imp.assignedToList && !imp.imported){
                      errors++;
                    }
                  }

                  msgText="Import operation completed with "+
                    success + " successful import" + (success==1?', ':'s, ') +
 
                    errors + " error" + (errors==1?'':'s');

                  if(errors>0){
                    msgText+=" You can review the error details in the list.";
                  }
                  this.\$bvModal.msgBoxOk(
                    msgText
                  ,                  
                  {
                    title:'Guest Import',
                    headerClass: 'p-2 border-bottom-0',
                    footerClass: 'p-2 border-top-0',
                    buttonSize:'sm'
                  }).then(val=>{
                    if(errors==0){
                      window.open('$root/cms','_self');
                    }
                  });                
                  
                }
                this.processing=false;
              })
            },
            rowClass(item,type){
              if(item.importResults.length!=0){
                var assignedToList=item.importResults.assignedToList;
                var imported=item.importResults.imported;
                if(imported && assignedToList){
                  return 'table-success';
                }
                if(imported ^ assignedToList){
                  return 'table-success';
                }
                if(!imported && !assignedToList){
                  return 'table-danger';
                }
              }

            },
            setEdit(index,field){
              this.guestData[index].hasDupe=false;
              for(var a=0;a<this.guestData.length;a++){
                if(a!=index){
                  this.guestData[a].editMode['firstName']=false;
                  this.guestData[a].editMode['lastName']=false;
                  this.guestData[a].editMode['emailAddress']=false;
                  this.guestData[a].editMode['outlet']=false;
                  this.guestData[a].hasDupe=false;                  
                  // if(this.guestData[a].emailAddress.toLowerCase()==this.guestData[index].emailAddress.toLowerCase()){
                  //   this.guestData[a].hasDupe=true;
                  //   this.guestData[index].hasDupe=true;
                  // }
                }
              }
              this.guestData[index].hasWarning=false; 
              this.guestData[index].hasError=false; 
              this.guestData[index].editMode[field]=!this.guestData[index].editMode[field];    
              if(this.guestData[index].firstName.length==0) this.guestData[index].hasWarning=true;      
              // if(this.guestData[index].lastName.length==0) this.guestData[index].hasWarning=true;      
              if(!isEmail(this.guestData[index].emailAddress)){ 
                this.guestData[index].hasError=true;                     
              }
              this.guestData[index].import=1;
              if(this.guestData[index].hasWarning || this.guestData[index].hasError || this.guestData[index].hasDupe){
                this.guestData[index].import=0;
              }

              for(var a=0;a<this.guestData.length;a++){
                var guest=this.guestData[a];
                for(var b=0;b<this.guestData.length;b++){
                  var target=this.guestData[b];
                  if(b!=a){
                    if(target.emailAddress.toLowerCase()==guest.emailAddress.toLowerCase()){
                      guest.hasDupe=true;
                      target.hasDupe=true;
                      
                    }
                  }
                }
                if(!guest.hasWarning && !guest.hasError &!guest.hasDupe){
                  guest.import=1;
                }
              }
            }
          },
          mounted(){

          },
          watch:{
            importResults(){
              var guestData=this.guestData;
              var importResults=this.importResults;
              if(importResults.length==0){
                return [];
              }              
              for(var a=0;a<guestData.length;a++){
                guestData[a].importResults=[];
                if(guestData[a].import==1){
                  for(var b=0;b<importResults.length;b++){
                    if(importResults[b].emailAddress==guestData[a].emailAddress){
                      guestData[a].importResults=importResults[b];
                    }
                  }
                }
              } 
            },
            userFile(){

              if(this.userFile){
                this.uploading=true;
                this.importError="";                
                if(this.userFile.length==0){                
                  return;
                }
                var formData=new FormData();
                var userFile=this.userFile;

                if(userFile!=null){
                  if(userFile.name){               
                    formData.append('file[]',userFile);
                  }
                }
                formData.append('action','BatchAddGuests');
                formData.append('route','guests');

                axios.post('$router',formData,{
                  headers: { 
                    'content-type': 'application/x-www-form-urlencoded',
                    'content-Encoding':'UTF-8',
                  }
                }).then(response=>{
                  var data=response.data;                  
                  if(data.result==1){
                    this.guestData=data.guestData;
                    
                  }else{
                    this.importError=data.msg;
                  }
                  this.uploading=false;
                });              
              }
            }
          },
          computed:{
            canSubmit(){              
              for(var a=0;a<this.guestData.length;a++){
                if(this.guestData[a].import==1){
                  return true;
                }
              }
              return false;
            }
          }
        });
      </script>
HTML;

    return $html;
  }