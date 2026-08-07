<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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

  function PageContent($Core, $urlParts=array()){
    // header('Content-type: text/plain; charset=utf-8');
    
    $root=$Core->root;
    $router=$Core->router;
    $Core->LoadGuestData();
    $guestData=$Core->guestData;
    if($Core->userId==1){
      // $Core->pre_dump($guestData);die();
    }
    
    if($guestData->shipContext<1){
      header("Location: $root",true);
      return;
    }
    
    
    foreach($guestData->rsvp as $key=>$r){
    
      if($r->shipId==$guestData->shipContext){
        // if($Core->emailAddress=="pris016+3@gmail.com"){
        // $Core->pre_dump($r);die();
        // }
        $guestData->rsvp=$r;
        break;
      }
    }

    

    if(isset($guestData->rsvp->rsvpStatus) && $guestData->rsvp->rsvpStatus!=1){
      header("Location: $root",true);
      return;
    }
    // echo "Here";die();
    $guest=$Core->query("SELECT firstName, middleName, lastName, emailAddress, emailAlt, emailUpdatedByGuest FROM users WHERE userId={$Core->userId}")->fetch_object();

    $emailSet=$guest->emailAddress;
    if($guest->emailAlt!='' && intval($guest->emailUpdatedByGuest)==0){
      $emailSet="";
    }
 
    $guest->firstName=addslashes(legacy_utf8($guest->firstName));
    $guest->middleName=addslashes(legacy_utf8($guest->middleName));
    $guest->lastName=addslashes(legacy_utf8($guest->lastName));
    $first=$guest->firstName;
    $middle=$guest->middleName;
    $last=$guest->lastName;   
    
    $guest=json_encode($guest,JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $multiSail=json_encode($guestData->multiSail);
    $ship=json_encode($guestData->ship);
    $sailings=json_encode($guestData->sailings);
    $list=json_encode($guestData->list);
    $listUser=json_encode($guestData->listUser);    
    $rsvp=json_encode($guestData->rsvp);

    $response=$_SESSION['response'];



    if($Core->emailAddress=='pris016+1@gmail.com'){
      // echo "Guest: ". $guest;die();
    }
    

    // $Core->pre_dump($guestData->list);
    $html=<<<HTML
      <div id='app' v-cloak class='p-2 p-lg-5 pt-4 short-container'>        
        <h2 class='text-center'><i>{{ship.shipName}}</i></h2>
        <div class='w-100 text-center' v-if='multiSail'>
          <a class='change-link' @click='changeShip'>Manage another sailing</a>
        </div>
        <div v-if='emailSet.length==0'class='fieldbox border rounded mx-auto p-4 mt-4 mb-4'>
          Please select your preferred email address. From this point forward, this will be used to log in and for all communication with the Toolbox.
          <div class='w-100 my-2 text-center'>
            <b-button variant='secondary' @click='emailSet=guest.emailAddress' style='text-transform: none !important;'>{{guest.emailAddress}}</b-button>            
          </div>
          <div class='w-100 my-2 text-center'>
            <b-button variant='secondary' @click='emailSet=guest.emailAlt' style='text-transform: none !important;'>{{guest.emailAlt}}</b-button>            
          </div>
        </div>
        <template v-else>
          <div class='w-100 text-right'>
            <b>*Denotes required fields</b>
          </div>
          <div class='fieldbox border rounded mx-auto p-4 mt-4 mb-4'>
            Please RSVP:
            <div class='my-1'>
              <b-form-radio name='rsvp' :value='0' v-model='rsvpStatus'>
                <div>Yes, I can attend.</div>
              </b-form-radio>
            </div>
            <div class='my-1' v-if='list.allowReassign==1'>
              <b-form-radio name='rsvp' :value='2' v-model='rsvpStatus'>
                <div>No, but I have assigned a journalist to attend in my place.</div>
              </b-form-radio>
            </div>
            <div class='my-1'>
              <b-form-radio name='rsvp' :value='1' v-model='rsvpStatus'>
                <div>No, I am unable to attend.</div>
              </b-form-radio>
            </div>
            <div class='mt-3' v-if='rsvpStatus==1'>
              <div class='mt-2 w-100'>
                <b-form-checkbox name='declineOption' v-model='declineOption' :value='1' :unchecked-value='0'>I would like more information about <i>{{ship.shipName}}</i></b-form-checkbox>
              </div>
              <div class='my-3 w-100' v-if='declineOption==1'>
                
                <b-row class='w-100'>
                  <b-col cols='12' lg='6' class='mb-2'>
                    <h5>*First Name</h5>
                    <b-form-input v-model='decline.firstName' :class="(errFields.includes('decline.firstName')?'err-field':'')" placeholder=''></b-form-input>
                  </b-col>
                  <b-col cols='12' lg='6' class='mb-2'>
                    <h5>*Last Name</h5>
                    <b-form-input v-model='decline.lastName' :class="(errFields.includes('decline.lastName')?'err-field':'')"  placeholder=''></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='12' lg='5'>
                    <h5>*Media outlet</h5>
                    <b-form-input v-model='decline.media' :class="(errFields.includes('decline.media')?'err-field':'')"  placeholder='' style='width: 400px;'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='12' lg='5'>
                    <h5>*Position</h5>
                    <b-form-input v-model='decline.position' :class="(errFields.includes('decline.position')?'err-field':'')"  placeholder='' style='width: 400px;'></b-form-input>
                  </b-col>
                </b-row>
              </div>
              <b-row class='w-100 my-2'>
                <b-col cols='12'>
                  <h5>Optional Notes/Comments</h5>
                  <b-form-textarea v-model='decline.notes' rows='4' max-rows='10'></b-form-textarea>
                </b-col>
              </b-row>
            </div>
            <div class='mt-3' v-if='rsvpStatus==2'>
              <h4>Please provide the following information about the assigned journalist.</h4>
              <b-row class='w-100'>
                <b-col cols='12' lg='6' class='mb-2'>
                  <h5>*First Name</h5>
                  <b-form-input v-model='reassign.firstName' :class="(errFields.includes('reassign.firstName')?'err-field':'')"  placeholder=''></b-form-input>
                </b-col>
                <b-col cols='12' lg='6' class='mb-2'>
                  <h5>*Last Name</h5>
                  <b-form-input v-model='reassign.lastName' :class="(errFields.includes('reassign.lastName')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                  <h5>*Outlet</h5>
                  <b-form-input v-model='reassign.media' :class="(errFields.includes('reassign.media')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>  
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                  <h5>*Position</h5>
                  <b-form-input v-model='reassign.position' :class="(errFields.includes('reassign.position')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='5'>
                  <h5>*Email address</h5>
                  <b-form-input v-model='reassign.email' :class="(errFields.includes('reassign.email')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='5'>
                  <h5>*Mobile phone number</h5>
                  <b-form-input v-model='reassign.phone' :class="(errFields.includes('reassign.phone')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                  <h5>X handle (formerly known as Twitter)</h5>
                  <b-form-input v-model='reassign.twitter' placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                  <h5>Instagram handle</h5>
                  <b-form-input v-model='reassign.insta' placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12'>
                  <h5>Other social media accounts (TikTok, YouTube, etc.)</h5>
                  <b-form-textarea v-model='reassign.otherSocial' rows='4' max-rows='10'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12'>
                  <h5>Notes/Special requests</h5>
                  <b-form-textarea v-model='reassign.notesSpecial' rows='4' max-rows='10'></b-form-textarea>
                </b-col>
              </b-row>
            </div>
          </div>
          <template v-if='rsvpStatus==0'>
            <!-- <div class='fieldbox border rounded mx-auto p-4 mt-4 mb-4' v-if='list.sailingId.length>1'>
              <template v-if='list.inviteType==1'>
                *Please choose your first choice for sailing preference:
                <b-form-radio
                  style='display: block !important;'
                  :class="'my-1 '+(errFields.includes('rsvp.sailingSelect')?'err-field':'')"
                  v-model='rsvp.sailingSelect'
                  v-for='(s,sId) in sailings'
                  :key="'sailing-pref-id-'+sId"
                  :value='s.sailingId'
                >

                  {{s.sailingDateStartFD}} to {{s.sailingDateEndFD}} from {{s.sailingLocation}}
                </b-form-radio>
              </template>
              <template v-if='list.inviteType==0'>
                Please choose which sailing(s) you would like to attend:
                <b-form-checkbox
                  :class="'my-1 '+(errFields.includes('rsvp.sailingSelect')?'err-field':'')"
                  v-model='rsvp.sailingSelect'
                  v-for='(s,sId) in sailings'
                  :key="'sailing-pref-id-'+sId"
                  :value='s.sailingId'
                >
                  <div class='pt-1'>
                  {{s.sailingDateStartFD}} to {{s.sailingDateEndFD}} from {{s.sailingLocation}}
                  </div>
                </b-form-checkbox>
              </template>
            </div>
            <div class='fieldbox border rounded p-4 mx-auto mt-4 mb-4' v-else>
              Sailing from <b>{{sailings[0].sailingLocation}}</b> on
              {{sailings[0].sailingDateStartFD}}
            </div> -->
            
            <div class='fieldbox border rounded mx-auto p-4 mt-4'>
              <h4>Please provide the following information about yourself.</h4>
              <h5 class='pt-4 pt-lg-1'>Your legal name</h4>
              <!-- <b-form-input v-model='rsvp.legalName' placeholder='(First Middle Last)' style='width:600px;'></b-form-input> -->
              <b-row class='w-100 mt-2 mb-0'>
                <b-col cols='12' lg='4' class='mb-2'>
                  <h5>*First</h5>
                  <b-form-input v-model='rsvp.firstName' :class="(errFields.includes('rsvp.firstName')?'err-field':'')" placeholder='' style='width:600px;'></b-form-input>
                </b-col>
                <b-col cols='12' lg='4' class='mb-2'>
                  <h5>Middle</h5>
                  <b-form-input v-model='rsvp.middleName' placeholder='' style='width:600px;'></b-form-input>
                </b-col>
                <b-col cols='12' lg='4' class='mb-2'>
                  <h5>*Last</h5>
                  <b-form-input v-model='rsvp.lastName' :class="(errFields.includes('rsvp.lastName')?'err-field':'')" placeholder='' style='width:600px;'></b-form-input>
                </b-col>
              </b-row>
              <div>
                <i class='undernote mt-0'>*Please provide exactly as it appears on your government-issued identification.</i>
              </div>              

              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='6'>
                <h5>Preferred name</h5>
                <b-form-input v-model='rsvp.prefName' placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='5'>
                <h5>*Country of citizenship</h5>
                <b-form-input v-model='rsvp.citizenship' :class="(errFields.includes('rsvp.citizenship')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                <h5>*Passport number</h5>
                <b-form-input placeholder='' :class="(errFields.includes('rsvp.passport')?'err-field':'')" v-model='rsvp.passport'></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='3'>
                <h5>*Date of birth</h5>
                <b-form-input placeholder='MM/DD/YYYY' :class="(errFields.includes('rsvp.dob')?'err-field':'')" v-model='rsvp.dob'></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 mt-2'>
                <b-col cols='12' lg='4'>
                <h5>*Gender</h5>
                <b-form-select v-model='rsvp.gender' :class="(errFields.includes('rsvp.gender')?'err-field':'')">
                  <b-form-select-option value='' disabled>(Please select one)</b-form-select-option>
                  <b-form-select-option value='M'>Male</b-form-select-option>
                  <b-form-select-option value='F'>Female</b-form-select-option>
                  <b-form-select-option value='Unspecified'>Unspecified</b-form-select-option>
                  <b-form-select-option value='Undisclosed'>Undisclosed</b-form-select-option>
                </b-form-select>                
                </b-col>
              </b-row>
              <b-row class='w-100 mb-2'>
                <b-col cols='12'>
                <i class='undernote'>*As listed on your passport, requested for travel arrangements.</i>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                <h5>*Outlet</h5>
                <b-form-input v-model='rsvp.media' :class="(errFields.includes('rsvp.media')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='5'>
                <h5>Position</h5>
                <b-form-input v-model='rsvp.position' placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='5'>
                <h5>Email address</h5>
                <b-form-input v-model='rsvp.email' disabled placeholder=''></b-form-input>
                <small><i></i></small>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='5'>
                <h5>*Mobile phone number</h5>
                <b-form-input v-model='rsvp.mobile' :class="(errFields.includes('rsvp.mobile')?'err-field':'')" placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='5'>
                <h5>Work phone number</h5>
                <b-form-input v-model='rsvp.work' placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                <h5>X handle (formerly known as Twitter)</h5>
                <b-form-input v-model='rsvp.twitter' placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' lg='4'>
                <h5>Instagram handle</h5>
                <b-form-input v-model='rsvp.insta' placeholder=''></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12' >
                <h5>Other social media accounts (TikTok, YouTube, etc.)</h5>
                <b-form-textarea v-model='rsvp.otherSocial' rows='3'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12'>
                <h5>*Should we be aware of any allergies, health needs or dietary restrictions?</h5>
                <div class='mt-1'>
                  
                  <b-form-radio v-model='rsvp.restrictions' :class="(errFields.includes('rsvp.restrictions')?'err-field':'')" value='No'>No</b-form-radio>
                  <b-form-radio v-model='rsvp.restrictions' :class="(errFields.includes('rsvp.restrictions')?'err-field':'')" value='Yes'>Yes</b-form-radio>
                  <div v-if="rsvp.restrictions=='Yes'">
                    <i class='mr-3 undernote'>*Please specify below:</i> 
                  </div>
                </div>
                <b-form-textarea v-if="rsvp.restrictions=='Yes'" :class="(errFields.includes('rsvp.restrictionDetail')?'err-field':'')" v-model='rsvp.restrictionDetail' placeholder='Your details here...' class='mt-1' rows='4'></b-form-textarea>
                </b-col>
              </b-row>
            </div>
            <div class='fieldbox border rounded mx-auto px-4 pt-0 mt-4' v-if='list.allowGuests==1'>
              <b-row class='w-100 my-2' >
                <b-col cols='12'>
                <h4>*Are you bringing a guest?</h4>
                <i class='undernote'>This can be changed after you have RSVP'd. Please notify your Royal Caribbean contact.</i>
                <div class='mt-1 mb-3'>
                  <b-form-radio v-model='rsvp.guest' :class="(errFields.includes('rsvp.guest')?'err-field':'')" name='rsvpguest' value='No'>No</b-form-radio>
                  <b-form-radio v-model='rsvp.guest' :class="(errFields.includes('rsvp.guest')?'err-field':'')" name='rsvpguest' value='Yes'>Yes</b-form-radio>
                </div>
                </b-col>
              </b-row>
              <template v-if="rsvp.guest=='Yes'">

                  <!-- <div class='my-3 p-1 p-lg-4 border rounded'> -->
                    <h4>Please provide the following information about your guest.</h4>
                    <i class='undernote mt-2'>
                      If you are bringing more than one guest (including children), please
                      include their full name and date of birth in the notes section at the bottom of this page.
                    </i>
                    <h5 class='pt-4 pt-lg-1 mb-0'>Your guest's legal name</h4>
                    <b-row class='w-100 my-0'>
                      <b-col cols='12' lg='4' class='mb-2'>
                        <h5>*First</h5>
                        <b-form-input v-model='rsvp.guestFirstName' :class="(errFields.includes('rsvp.guestFirstName')?'err-field':'')" placeholder='' style='width:600px;'></b-form-input>
                      </b-col>
                      <b-col cols='12' lg='4' class='mb-2'>
                        <h5>Middle</h5>
                        <b-form-input v-model='rsvp.guestMiddleName' placeholder='' style='width:600px;'></b-form-input>
                      </b-col>
                      <b-col cols='12' lg='4' class='mb-2'>
                        <h5>*Last</h5>
                        <b-form-input v-model='rsvp.guestLastName' :class="(errFields.includes('rsvp.guestLastName')?'err-field':'')" placeholder='' style='width:600px;'></b-form-input>
                      </b-col>
                    </b-row>
                    <div>
                      <i class='undernote mt-0'>*Please provide exactly as it appears on their government-issued identification.</i>
                    </div>  

                    <b-row class='w-100 mb-2 mt-2'>
                      <b-col cols='12' lg='6'>
                        <h5>*Guest country of citizenship</h5>
                        <b-form-input v-model='rsvp.guestCitizenship' :class="(errFields.includes('rsvp.guestCitizenship')?'err-field':'')" placeholder='' style='width: 300px;'></b-form-input>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='12' lg='5'>
                        <h5>*Guest passport number</h5>
                        <b-form-input v-model='rsvp.guestPassport' :class="(errFields.includes('rsvp.guestPassport')?'err-field':'')" placeholder='' style='width: 350px;'></b-form-input>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='12' lg='4'>
                        <h5>*Guest date of birth</h5>
                        <b-form-input v-model='rsvp.guestDob' :class="(errFields.includes('rsvp.guestDob')?'err-field':'')" placeholder='MM/DD/YYYY' style='width: 400px;'></b-form-input>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 mt-2 mb-0'>
                      <b-col cols='12' lg='4'>
                        <h5>*Guest gender</h5>
                        <b-form-select v-model='rsvp.guestGender' :class="(errFields.includes('rsvp.guestGender')?'err-field':'')" style='width: 300px;'>
                          <b-form-select-option value='' disabled>(Please select one)</b-form-select-option>
                          <b-form-select-option value='M'>Male</b-form-select-option>
                          <b-form-select-option value='F'>Female</b-form-select-option>
                          <b-form-select-option value='Unspecified'>Unspecified</b-form-select-option>
                          <b-form-select-option value='Undisclosed'>Undisclosed</b-form-select-option>
                        </b-form-select>                        
                      </b-col>
                    </b-row>
                    <b-row class='w-100 mb-2 mt-0'>
                      <b-col cols='12'>
                        <i class='undernote'>*As listed on their passport, requested for travel arrangements.</i>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='12' lg='4'>
                        <h5>Guest email address</h5>
                        <b-form-input v-model='rsvp.guestEmail' placeholder='' style='width: 400px;'></b-form-input>
                      </b-col>
                    </b-row>
                    <b-row class='w-100 my-2'>
                      <b-col cols='12'>
                        <h5>*Should we be aware of any allergies, health needs or dietary restrictions of your guest?</h5>
                        <div class='mt-1'>
                          
                          <b-form-radio v-model='rsvp.guestRestrictions' :class="(errFields.includes('rsvp.guestRestrictions')?'err-field':'')" value='No'>No</b-form-radio>
                          <b-form-radio v-model='rsvp.guestRestrictions' :class="(errFields.includes('rsvp.guestRestrictions')?'err-field':'')" value='Yes'>Yes</b-form-radio>
                          <div v-if="rsvp.guestRestrictions=='Yes'">
                            <i class='mr-3 undernote'>*Please specify below:</i> 
                          </div>
                        </div>
                        <b-form-textarea v-model='rsvp.guestRestrictionDetail' :class="(errFields.includes('rsvp.guestRestrictionDetail')?'err-field':'')" v-if="rsvp.guestRestrictions=='Yes'" placeholder='Your guest’s details here...' class='mt-1 mb-3' rows='4'></b-form-textarea>
                      </b-col>
                    </b-row>
                  <!-- </div> -->
                
              </template>
            </div>
            <div v-if='list.allowFlightPrefs==1' class='fieldbox border rounded mx-auto p-4 mt-4'>
                <h4>Please provide your flight preferences.</h4>
                <p>
                  <i class='undernote'>
                    Royal Caribbean will cover flight arrangements on behalf of the journalist or influencer. The Royal Caribbean travel 
                    department will do its best to accommodate all requests, but please note that arrangements will primarily be based on availability provided to the 
                    cruise line.
                  </i>
                  <!-- <i class='undernote'>
                    Royal Caribbean will handle flight arrangements on behalf of the assigned journalist ONLY; guests are responsible for their individual travel arrangements. The Royal Caribbean travel 
                    department will do its best to accommodate all requests, but please note that arrangements will primarily be based on availability made available to the cruise line.
                  </i> -->
                </p>
                <!-- <p>
                  <i class='undernote'>
                    You will arrive in time to join the ship on boarding day. If you prefer to extend your trip before or after the cruise, please know you will be responsible for arranging your accommodations 
                    and transportation to and from the ship or airport.
                  </i>
                </p> -->
                  <!-- <i class='undernote'>
                  Please reach out to your PR representative about transportation to and from the ship and airport on boarding day and departure day.
                  </i> -->
                  <!-- <i class='undernote'>
                  Please reach out to your PR representative about transportation to and from.
                  </i> -->
                </p>
     
              <b-row class='w-100 my-2'>
                <b-col cols='12'>
                  <h5>*Outbound flight</h5>
                  <i class='undernote'>Do you require a flight to the event?</i>
                  <b-form-radio v-model='rsvp.outboundFlight' :class="(errFields.includes('rsvp.outboundFlight')?'err-field':'')" value='No'>No</b-form-radio>
                  <b-form-radio v-model='rsvp.outboundFlight' :class="(errFields.includes('rsvp.outboundFlight')?'err-field':'')" value='Yes'>Yes</b-form-radio>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2' v-if="rsvp.outboundFlight=='Yes'">
                <b-col cols='12'>
                  <h5>*Departure airport (from)</h5>
                  <b-form-input placeholder='' v-model='rsvp.outboundAirport' :class="(errFields.includes('rsvp.outboundAirport')?'err-field':'')" style='width: 400px;'></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='12'>
                  <h5>*Return flight</h5>
                  <i class='undernote'>Do you require a return flight?</i>
                  <b-form-radio v-model='rsvp.inboundFlight' :class="(errFields.includes('rsvp.inboundFlight')?'err-field':'')" value='No'>No</b-form-radio>
                  <b-form-radio v-model='rsvp.inboundFlight' :class="(errFields.includes('rsvp.inboundFlight')?'err-field':'')" value='Yes'>Yes</b-form-radio>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2' v-if="rsvp.inboundFlight=='Yes'">
                <b-col cols='12'>
                  <h5>*Arrival airport (to)</h5>
                  <b-form-input v-model='rsvp.inboundAirport' :class="(errFields.includes('rsvp.inboundAirport')?'err-field':'')" placeholder='' style='width: 400px;'></b-form-input>
                </b-col>
              </b-row>
              <template v-if="rsvp.inboundFlight=='Yes' || rsvp.outboundFlight=='Yes'">
                <h4 class='mt-4'>Special Flight Requests</h4>
                <b-row class='w-100 my-2'>
                  <b-col cols='12' lg='3'>
                    <h5>Seat preference</h5>
                    <b-form-select v-model='rsvp.seatPreference'>
                      <b-form-select-option value=''>No preference</b-form-select-option>
                      <b-form-select-option value='Aisle'>Aisle seat</b-form-select-option>
                      <b-form-select-option value='Window'>Window seat</b-form-select-option>
                    </b-form-select>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='12' lg='3'>
                    <h5>Loyalty number</h5>
                    <b-form-input placeholder='' v-model='rsvp.loyaltyNumber'></b-form-input>
                  </b-col>
                </b-row>
                <b-row class='w-100 my-2'>
                  <b-col cols='12'>
                    <h5>Other (e.g. special date request)</h5>
                    <b-form-textarea rows='3' placeholder='' v-model='rsvp.other' class='mt-1'></b-form-textarea>
                    <i class='undernote'>Please indicate any needs the airline or Royal Caribbean should be aware of for the flight.</i>
                  </b-col>
                </b-row>
              </template>
          </div>
           
            <div class='fieldbox border rounded mx-auto px-4 pt-1 mt-4'>
              <b-row class='w-100 my-2'>
                <b-col cols='12'>
                  <h4 class='mb-2'>Please provide other notes/special requests.</h4>
                  <b-form-textarea rows='3' placeholder='' v-model='rsvp.specialNeeds'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 mb-2 mt-4'>
                <b-col cols='12'>
                  <b-form-checkbox v-model='rsvp.accept'  :class="(errFields.includes('rsvp.accept')?'err-field':'')" :value='true' :unchecked-value='false' class='pr-3'>
                    *<b style='font-size: 14px;'>I acknowledge by choosing to attend the event that I'm on assignment and have every 
                    intention to produce coverage for an established media outlet and/or influential social media account within a reasonable time frame.</b>
                  </b-form-checkbox>
                </b-col>
              </b-row>
              <b-row class='w-100 mb-2 mt-4'>
                <b-col cols='12'>
                <b-form-checkbox v-model='rsvp.accept2'  :class="(errFields.includes('rsvp.accept2')?'err-field':'')" :value='true' :unchecked-value='false' class='pr-3'>
                    *<b style='font-size: 14px;'>I have read and agree to the <a class="change-link" href="https://www.royalcaribbean.com/guest-terms/" target="_blank">Cruise Ticket Contract</a>. 
                    By embarking on the cruise, all guests acknowledge they have read and agree to the applicable terms and conditions.</b>
                  </b-form-checkbox>

                </b-col>
              </b-row>
            </div>
          </template>
        
          <div class='fieldbox mx-auto p-4 mt-4 mb-4'>
            <b-alert variant='warning' v-model='showErrs' show class='my-3' dismissible>
              Please correct the following error{{errs.length>1?'s':''}}:
              <ul class='mt-2'>
                <li
                  v-for='(e,eId) in errs'
                  :key="'error-list-item-id-'+eId"                
                >
                  {{e}}
                </li>
              </ul>
            </b-alert>
            <b-button variant='primary' :disabled='processing' @click='submitData'>
              <b-spinner small class='mr-2' v-if='processing'></b-spinner>
              <template v-if='rsvpStatus==0'>Submit RSVP</template>
              <template v-else-if='rsvpStatus==1'>Decline Invitation</template>
              <template v-else>Submit Reassignment Request</template>
            </b-button>
          </div>
        </template>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            newStyle:false,
            list:$list,
            listUsers: $listUser,
            ship:$ship,
            sailings:$sailings,
            errs:[],
            errFields:[],
            showErrs:false,
            processing:false,
            multiSail:$multiSail,
            rsvpData:$rsvp,
            rsvpStatus:$response, 
            declineReason:'',
            guest:$guest,
            emailSet:'$emailSet',
            rsvp:{              
              // firstName:'',
              // middleName:'',
              // lastName:'',
              firstName:'$first',
              middleName:'$middle',
              lastName:'$last',
              prefName:'',
              citizenship:'',
              passport:'',
              dob:'',
              sailingSelect:[],
              gender:'',
              guest:'No',
              restrictions:'No',
              restrictionDetail:'',
              guestFirstName:'',
              guestMiddleName:'',
              guestLastName:'',
              guestCitizenship:'',
              guestPassport:'',
              guestDob:'',
              guestGender:'',
              guestEmail:'',
              guestGender:'',
              guestRestrictions:'No',
              guestRestrictionDetail:'',
              outboundFlight:'No',
              inboundFlight:'No',
              outboundAirport:'',
              inboundAirport:'',
              seatPreference:'',
              loyaltyNumber:'',
              other:'',
              specialNeeds:'',
              accept:false,
              media:'',
              position:'',
              // email:'',
              email:'{$Core->emailAddress}',
              emailAlt:'',
              mobile:'',
              work:'',
              twitter:'',
              insta:'',
              otherSocial:'',
              shoeSize:'',
              sizeRegion:'',
              shoeStyle:'',
              jacketSize:'',
              ownShoes:false
            },
            shoeRegions:[
              'US','UK','EU'
            ],
            jacketSizes:[
              'XXS','XS','S','M','L','XL','2XL','3XL','4XL'
            ],
            declineOption:0,
            decline:{
              firstName:'$first',
              lastName:'$last',
              media:'',
              position:'',
              notes:''
            },
            reassign:{
              firstName:'',              
              lastName:'',
              media:'',
              position:'',
              email:'',
              phone:'',
              twitter:'',
              insta:'',
              otherSocial:'',
              notesSpecial:''
            }

          },
          mounted(){
            console.log('Response ',{$_SESSION['response']})
            for(var a=0;a<this.listUsers.length;a++){
              Object.keys(this.listUsers[a]).forEach(key=>{
                var val=this.listUsers[a][key];
                if(!isNaN(val)){
                  this.listUsers[a][key]=parseInt(val);
                }
              })
            }
            // console.log(this.rsvpData.rsvpData);
            var rData=this.rsvpData.rsvpData;
            Object.keys(rData).forEach(function(key){
              if(this.rsvp[key]!=undefined){
                if(key!='email'){
                  this.rsvp[key]=rData[key]
                }
              }
              if(this.decline[key]!=undefined){
                this.decline[key]=rData[key]
              }
            }.bind(this));
          },
          watch:{
            emailSet(){
              this.rsvp.email=this.emailSet;
              axios.post('$router',{
                action:'SetPrimaryEmail',
                route:'users',
                email:this.emailSet
              }).then(response=>{
                var data=response.data;
                if(data.result==1){

                }
              })
            }
          },
          methods:{
            changeShip(){
              axios.post('$router',{
                action:'ChangeShip',
                route:'users'
              }).then(response=>{
                var data=response.data;
                if(data.result==1){
                  window.open('$root','_self');
                }
              })
            },
            submitData(){
              this.showErrs=false;
              var errs=[];
              this.errs=[];
              this.errFields=[];
              
              // var dobReg=/^(?:\d{1,2}\.\d{1,2}\.\d{4}|\d{1,2}\/[0-3][0-9]{2}\/\d{4}|\d{1,2}-\d{1,2}-\d{4})$/;
              // var dobReg=/^(?:\d{1,2}\.\d{1,2}\.\d{4}|\d{1,2}\/\d{1,2}\/\d{4}|\d{1,2}-\d{1,2}-\d{4})$/;
              var phoneReg=/^[+]*[(]{0,1}[0-9]{1,3}[)]{0,1}[-\s\./0-9]*$/g;
              switch(this.rsvpStatus){
                case 0:
                  var data=this.rsvp;
                  if(this.listUsers.sailingId.length>1){
                    if(this.list.inviteType==0){
                      if(data.sailingSelect.length==0){
                        errs.push("Select at least one sailing.");
                        this.errFields.push('rsvp.sailingSelect');
                      }
                    }
                    if(this.list.inviteType==1){
                      if(data.sailingSelect.length==0){
                        errs.push("Choose a preferred sailing.");
                        this.errFields.push('rsvp.sailingSelect');
                      }
                    }
                  }
                  if(data.firstName.length==0){
                    errs.push("First name cannot be blank.");
                    this.errFields.push('rsvp.firstName');
                  }
                  if(data.lastName.length==0){
                    errs.push("Last name cannot be blank.");
                    this.errFields.push('rsvp.lastName');
                  }
                  if(data.citizenship.length==0){
                    errs.push("Country of citizenship is required.");
                    this.errFields.push('rsvp.citizenship');
                  }
                  if(data.passport.length==0){
                    errs.push("Passport number is required.");
                    this.errFields.push('rsvp.passport');
                  }
                  
                  if(!this.isDate(data.dob)){
                    errs.push("Valid date of birth is required.");
                    this.errFields.push('rsvp.dob');
                  }
                  if(data.gender==''){
                    errs.push("Gender is required.");
                    this.errFields.push('rsvp.gender');
                  }
                  if(data.media.length==0){
                    errs.push("Media outlet is required.");
                    this.errFields.push('rsvp.media');
                  }
                  
                  if(!phoneReg.test(data.mobile) || data.mobile.length<10){
                    errs.push("Mobile number does not appear to be valid.");
                    this.errFields.push('rsvp.mobile');
                  }
                  if(data.restrictions=="Yes"){
                    if(data.restrictionDetail.length==0){
                      errs.push("Provide details about your allergies, health needs, or dietary restrictions.");
                      this.errFields.push('rsvp.restrictionDetail');
                    }
                  }
                  if(data.guest=="Yes"){
                    if(data.guestFirstName.length==0){
                      errs.push("The first name of your guest is required.");
                      this.errFields.push('rsvp.guestFirstName');
                    }
                    if(data.guestLastName.length==0){
                      errs.push("The first name of your guest is required.");
                      this.errFields.push('rsvp.guestLastName');
                    }
                    if(data.guestCitizenship.length==0){
                      errs.push("Your guest's country of citizenship is required.");
                      this.errFields.push('rsvp.guestCitizenship');
                    }
                    if(data.guestPassport.length==0){
                      errs.push("Your guest's passport number is required.");
                      this.errFields.push('rsvp.guestPassport');
                    }
                    if(!this.isDate(data.guestDob)){
                      errs.push("Your guest's date of birth is required.");
                      this.errFields.push('rsvp.guestDob');
                    }
                    if(data.guestGender==''){
                      errs.push("Your guest's gender is required.");
                      this.errFields.push('rsvp.guestGender');
                    }
                    if(data.guestRestrictions=="Yes"){
                      if(data.guestRestrictionDetail.length==0){
                        errs.push("Provide details about your guest's allergies, health needs, or dietary restrictions.");
                        this.errFields.push('rsvp.guestRestrictionDetail');
                      }
                    }
                  }
                  if(data.outboundFlight=="Yes"){
                    if(data.outboundAirport.length==0){
                      errs.push("Departure airport required.");
                      this.errFields.push('rsvp.outboundAirport');
                    }
                  }                  
                  if(data.inboundFlight=="Yes"){
                    if(data.inboundAirport.length==0){
                      errs.push("Arrival airport required.");
                      this.errFields.push('rsvp.inboundAirport');
                    }
                  }
                  // if(!data.ownShoes){
                  //   if(data.shoeSize.length==0){
                  //     errs.push("Shoe size is required");
                  //     this.errFields.push('rsvp.shoeSize');
                  //   }else{
                  //     if(!/^\d+(\.\d{1,2})?$/.test(data.shoeSize)){
                  //       errs.push("Shoe size must be numeric only.");
                  //       this.errFields.push('rsvp.Shoesize');
                  //     }
                  //   }
                  //   if(data.shoeStyle.length==0){
                  //     errs.push("Shoe size style is required");
                  //     this.errFields.push('rsvp.shoeStyle');
                  //   }
                  //   if(data.sizeRegion.length==0){
                  //     errs.push("Shoe size region is required");
                  //     this.errFields.push('rsvp.sizeRegion');
                  //   }
                  // }
                  // if(data.jacketSize.length==0){
                  //   errs.push("Jacket size is required");
                  //   this.errFields.push('rsvp.jacketSize');
                  // }
                  if(!data.accept){
                    errs.push("You must check the box next to the acknowledgement to accept the terms of your travel arrangements.");
                    this.errFields.push('rsvp.accept');
                  }     
                  if(!data.accept2){
                    errs.push("You must check the box next to the Cruise Ticket Contract agreement to accept the terms of your Cruise Ticket Contract.");
                    this.errFields.push('rsvp.accept2');
                  }     

                  if(errs.length>0){
                    this.errs=errs;
                    this.showErrs=true;
                    return;            
                  }
                  this.processing=true;

                  var rsvp=this.rsvp;
                  Object.keys(rsvp).forEach(function(key){
                    if(isNaN(rsvp[key])){
                      // rsvp[key]=cleanString(rsvp[key]);
                    }
                  });

                  axios.post('$router',{
                    action:'SubmitRsvp',
                    route:'users',
                    data:rsvp,
                    listUsers:this.listUsers,
                    shipId:this.ship.shipId
                  }).then(response=>{
                    var data=response.data;
                    if(data.result==1){
                      window.open('$root/dashboard','_self');
                    }else{
                      this.processing=false;
                    }
                  });
                  break;


                case 1:// Decline
                  var decline=this.decline;
                  if(this.declineOption==1){
                    if(decline.firstName.length==0){
                      errs.push('First name is required');
                      this.errFields.push('decline.firstName');
                    }
                    if(decline.lastName.length==0){
                      errs.push('Last name is required');
                      this.errFields.push('decline.lastName');
                    }
                    if(decline.media.length==0){
                      errs.push('Media outlet is required');
                      this.errFields.push('decline.media');
                    }
                    if(decline.position.length==0){
                      errs.push('Position is required');
                      this.errFields.push('decline.position');
                    }
                  }

                  if(errs.length>0){
                    this.errs=errs;
                    this.showErrs=true;
                    return;            
                  }
                  this.processing=true;
                  axios.post('$router',{
                    action:'DeclineRsvp',
                    route:'users',
                    data:decline,
                    declineOption:this.declineOption,
                    listUsers:this.listUsers,
                    shipId:this.ship.shipId,
                    listId:this.list.listId,
                  }).then(response=>{
                    this.processing=false;
                    var data=response.data;
                    if(data.result==1){
                      window.open('$root/dashboard','_self');
                    }
                  });
                  break;


                case 2: // Reassign
                  var r=this.reassign;
                  if(r.firstName.length==0){
                    errs.push('First name is required');
                    this.errFields.push('reassign.firstName');
                  }
                  if(r.lastName.length==0){
                    errs.push('Last name is required');
                    this.errFields.push('reassign.lastName');
                  }
                  if(!isEmail(r.email)){
                    errs.push('Email address does not appear to be valid');
                    this.errFields.push('reassign.email');
                  }
                  if(r.email.toLowerCase()=='{$Core->emailAddress}'){
                    errs.push('The email address provided belongs to you. Please provide the email address of the person you wish to assign this invitation to.');
                    this.errFields.push('reassign.email');
                  }
                  if(r.media.length==0){
                    errs.push('Media is required');
                    this.errFields.push('reassign.media');
                  }
                  if(r.position.length==0){
                    errs.push('Position is required');
                    this.errFields.push('reassign.position');
                  }
                  if(r.phone.length==0){
                    errs.push('Office phone is required');
                    this.errFields.push('reassign.phone');
                  }

                  if(errs.length>0){
                    this.errs=errs;
                    this.showErrs=true;
                    return;            
                  }
                  this.processing=true;
                  axios.post('$router',{
                    action:'ReassignRsvp',
                    route:'users',
                    listUsers:this.listUsers,
                    data:this.reassign,
                    shipId:this.ship.shipId
                  }).then(response=>{
                    this.processing=false;
                    var data=response.data;
                    if(data.result==1){
                      window.open('$root/dashboard','_self');
                    }
                  });
                  break;
              }
            },
            isDate(d){
              var date=new Date(d);
              return (date instanceof Date && !isNaN(date.valueOf()));
            }
          },
          computed:{

          }
        });


      </script>
HTML;
    return $html;
  }
