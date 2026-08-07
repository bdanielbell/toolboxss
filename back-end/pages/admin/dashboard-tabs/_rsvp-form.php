<?php 

  $rsvpForm=<<<HTML
    <b-tabs class='admin-tabs'>
      <b-tab title='Sailing Choice'>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col pt-3'>Sailing Choice</b-col>
          <b-col cols='9' class='pt-2'>
            <div 
              v-for='(ss,ssId) in sailings' 
              :key="'ss-guest-detail-id-'+ssId" 
              class='my-2'
              v-if='list.sailingId.includes(ss.sailingId)'
            >
              <template v-if='list.sailingId.length==1'>
                {{ss.sailingDateStartF}} to {{ss.sailingDateEndF}}
              </template>
              <template v-else>
                <template v-if='list.inviteType==1'>
                  <b-form-checkbox v-model='listUser.rsvp.rsvpData.sailingSelect' :value='ss.sailingId'>
                  {{ss.sailingDateStartF}} to {{ss.sailingDateEndF}}
                </template>
                <template v-else>
                  <b-form-radio name='sailingId' v-model='listUser.rsvp.rsvpData.sailingSelect' :value='ss.sailingId'>
                    {{ss.sailingDateStartF}} to {{ss.sailingDateEndF}}
                  </b-form-radio>
                </template>
                <!-- <b-form-checkbox v-model='listUser.rsvp.rsvpData.sailingSelect' :value='ss.sailingId'> -->
                
                </b-form-checkbox>
              </template>
            </div>
          </b-col>
        </b-row>


      </b-tab>
      <b-tab title='Contact & Social'>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col'>Loyalty Number</b-col>
          <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.loyaltyNumber'></b-form-input></b-col>
        </b-row>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col'>Email Address</b-col>
          <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.email'></b-form-input></b-col>
        </b-row>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col'>Alternate Email</b-col>
          <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.emailAlt'></b-form-input></b-col>
        </b-row>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col'>Mobile Number</b-col>
          <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.mobile'></b-form-input></b-col>
        </b-row>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col'>Work Number</b-col>
          <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.work'></b-form-input></b-col>
        </b-row>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col'>Instagram</b-col>
          <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.insta'></b-form-input></b-col>
        </b-row>
        <b-row class='w-100 my-2'>
          <b-col cols='3' class='left-col'>Twitter</b-col>
          <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.twitter'></b-form-input></b-col>
        </b-row>
      </b-tab>
      <b-tab title='Guest Information'>        
        Did this guest specify bringing an additional guest?
        <b-form-radio inline name="hasGuest[]" value='Yes' v-model='listUser.rsvp.rsvpData.guest'> Yes</b-form-radio>
        <b-form-radio inline name="hasGuest[]" value='No' v-model='listUser.rsvp.rsvpData.guest'> No</b-form-radio>
        <hr v-if="listUser.rsvp.rsvpData.guest && listUser.rsvp.rsvpData.guest=='Yes'">
        <template v-if="listUser.rsvp.rsvpData.guest && listUser.rsvp.rsvpData.guest.toLowerCase()=='yes'">
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>First Name</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.guestFirstName'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Middle Name</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.guestMiddleName'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Last Name</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.guestLastName'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Citizenship</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.guestCitizenship'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Passport</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.guestPassport'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>DOB</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.guestDob'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Gender</b-col>
            <b-col cols='9'>
              <b-form-select v-model='listUser.rsvp.rsvpData.guestGender'>
                <b-form-select-option value='M'>Male</b-form-select-option>
                <b-form-select-option value='F'>Female</b-form-select-option>
                <b-form-select-option value='unspecified'>Unspecified</b-form-select-option>
                <b-form-select-option value='undisclosed'>Undisclosed</b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Email</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.guestEmail'></b-form-input></b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Restrictions</b-col>
            <b-col cols='9'>
              <b-form-radio inline name="guestRestrictions[]" value='Yes' v-model='listUser.rsvp.rsvpData.guestRestrictions'> Yes</b-form-radio>
              <b-form-radio inline name="guestRestrictions[]" value='No' v-model='listUser.rsvp.rsvpData.guestRestrictions'> No</b-form-radio>                            
            </b-col>
          </b-row>
          <b-row class='w-100 my-2' v-if="listUser.rsvp.rsvpData.guestRestrictions=='Yes'">
            <b-col cols='3' class='left-col'>Restriction Details</b-col>
            <b-col cols='9'><b-form-textarea rows='3' v-model='listUser.rsvp.rsvpData.guestRestrictionDetail'></b-form-textarea></b-col>
          </b-row>
        </template>
      </b-tab>
      <b-tab title='Flight Request'>
        <b-form-checkbox inline v-model='listUser.rsvp.rsvpData.inboundFlight' value='Yes' unchecked-value='No'> Return Flight</b-form-checkbox>
        <b-form-checkbox inline v-model='listUser.rsvp.rsvpData.outboundFlight' value='Yes' unchecked-value='No'> Outbound Flight</b-form-checkbox>
        <hr v-if="listUser.rsvp.rsvpData.inboundFlight=='Yes' || listUser.rsvp.rsvpData.outboundFlight=='Yes'">
        <template v-if="listUser.rsvp.rsvpData.outboundFlight=='Yes'">
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Departure Airport</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.outboundAirport'></b-form-input></b-col>
          </b-row>
        </template>
        <template v-if="listUser.rsvp.rsvpData.inboundFlight=='Yes'">
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Arrival Airport</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.inboundAirport'></b-form-input></b-col>
          </b-row>
        </template>
        <div class='my-2' v-if="listUser.rsvp.rsvpData.inboundFlight=='Yes' || listUser.rsvp.rsvpData.outboundFlight=='Yes'">
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Seat Preference</b-col>
            <b-col cols='9'>
              <b-form-select v-model='listUser.rsvp.rsvpData.seatPreference'>
                <b-form-select-option value=''>No preference</b-form-select-option>
                <b-form-select-option value='Aisle'>Aisle Seat</b-form-select-option>
                <b-form-select-option value='Window'>Window Seat</b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Loyalty Number</b-col>
            <b-col cols='9'><b-form-input v-model='listUser.rsvp.rsvpData.loyaltyNumber'></b-form-input></b-col>
          </b-row>   
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>Other</b-col>
            <b-col cols='9'><b-form-textarea rows='3' v-model='listUser.rsvp.rsvpData.other'></b-form-textarea></b-col>
          </b-row>                     
        </div>
      </b-tab>

    </b-tabs>

HTML;