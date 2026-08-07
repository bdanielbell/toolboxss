<?php

  $templateTab=<<<HTML

    <b-tabs class='admin-tabs'>
      <b-tab title='Template Design'>
        <b-row class='w-100 my-2'>
          <b-col cols='2'>
            <b-form-select v-model='currentTemplate' :select-size='10'>
              <b-form-select-option
                v-for='(t,templateId) in templates'
                :key="'template-list-id-'+templateId"
                :value='templateId'
              >
                {{t.templateName}}
              </b-form-select-option>
            </b-form-select>
            <b-button 
              class='mt-2 micro-button' 
              variant='primary'
              @click="newTemplate"
            >
              New Template
            </b-button>
          </b-col>
          <b-col cols='10' v-if='currentTemplate>-1'>
            <div class='border rounded w-100 p-3'>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Template Name</b-col>
                <b-col cols='4'>
                  <b-form-input v-model='template.templateName'></b-form-input>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Template Type</b-col>
                <b-col cols='3'>
                  <b-form-select v-model='template.templateType'>
                    <b-form-select-option :value='0' disabled>Select Type...</b-form-select-option>
                    <b-form-select-option :value='1'>Header</b-form-select-option>
                    <b-form-select-option :value='2'>Body</b-form-select-option>
                    <b-form-select-option :value='3'>Footer</b-form-select-option>
                    <b-form-select-option :value='4'>Single Universal</b-form-select-option>
                  </b-form-select>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>Plain Text</b-col>
                <b-col cols='10'>
                  <b-form-textarea class='text-template' rows='15' v-model='template.templateDataText'></b-form-textarea>
                </b-col>
              </b-row>
              <b-row class='w-100 my-2'>
                <b-col cols='2' class='left-col'>HTML</b-col>
                <b-col cols='10'>
                  <b-form-textarea class='html-template' rows='15' v-model='template.templateDataHtml'></b-form-textarea>
                </b-col>
              </b-row>
              <b-alert :variant='tErrVariant' class='my-2' show v-if='tErrText.length>0' v-html='tErrText'></b-alert>
              <b-row class='my-2 w-100'>
                <b-col cols='2'></b-col>
                <b-col cols='10'>
                  <b-button variant='primary' @click='saveTemplate'>Save Template</b-button>
                  <b-button variant='danger' v-if='template.templateId'>Delete Template</b-button>                    
                </b-col>
              </b-row>
            </div>
          </b-col>
        </b-row>
      </b-tab>
      <b-tab title='Testing'>
        <div class='border rounded w-100 p-3'>

          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Select Single/Header</b-col>
            <b-col cols='5'>
              <b-form-select v-model='testHeader'>
                <b-form-select-option :value='0'>Select Template</b-form-select-option>
                <b-form-select-option
                  v-for='(t,tId) in templates'
                  :key="'test-header-id-'+tId"
                  :value='t.templateId'
                  v-if='t.templateType==1||t.templateType==4'
                >
                  {{t.templateName}}
                </b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2' v-if='testHeader==1'>
            <b-col cols='2' class='left-col'>Body</b-col>
            <b-col cols='5'>
              <b-form-select v-model='testBody'>
                <b-form-select-option :value='0'>Select Body</b-form-select-option>
                <b-form-select-option
                  v-for='(t,tId) in templates'
                  :key="'test-body-id-'+tId"
                  :value='t.templateId'
                  v-if='t.templateType==2'
                >
                  {{t.templateName}}
                </b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2' v-if='testHeader==1'>
            <b-col cols='2' class='left-col'>Footer</b-col>
            <b-col cols='5'>
              <b-form-select v-model='testFooter'>
                <b-form-select-option :value='0'>Select Footer</b-form-select-option>
                <b-form-select-option
                  v-for='(t,tId) in templates'
                  :key="'test-footer-id-'+tId"
                  :value='t.templateId'
                  v-if='t.templateType==3'
                >
                  {{t.templateName}}
                </b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>

          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Simulate List</b-col>
            <b-col cols='5'>
              <b-form-select v-model='testList'>
                <b-form-select-option :value='-1' disabled>Select List</b-form-select-option>
                <b-form-select-option
                  v-for='(list,listId) in lists'
                  :key="'list-header-id-'+listId"
                  :value='listId'
                >
                  {{list.listName}}
                </b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>

          <b-row class='w-100 my-2' v-if='testList>-1'>
            <b-col cols='2' class='left-col'>Simulate User</b-col>
            <b-col cols='5'>
              <b-alert variant='warning' show class='mb-2'>
                This is JUST for simulation! The test email will <b>NOT</b> be sent to this user, it will 
                simply use the data from this list/user to replace variables in the email template, allowing
                you to see what the actual email will look like.
              </b-alert>
              <b-form-select v-model='testUser'>
                <b-form-select-option :value='0' disabled>Select User</b-form-select-option>
                <b-form-select-option
                  v-for='(user,uId) in lists[testList].listUsers'
                  :key="'list-user-id-'+uId"
                  :value='user.userId'
                >
                  {{user.user.firstName}} {{user.user.lastName}}
                </b-form-select-option>
              </b-form-select>
            </b-col>
          </b-row>

          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'>Receiving Address</b-col>
            <b-col cols='5'>
              <b-form-input v-model='testEmail'></b-form-input>
              <small><i>This is the email address that will actually receive the mail.</i></small>
            </b-col>                      
          </b-row>

          <b-row class='w-100 my-2' v-if='testMsg.length>0'>
            <b-col cols='2' class='left-col'></b-col>
            <b-col cols='5'>
              <b-alert show :variant='testVariant' v-if='testMsg.length>0' v-html='testMsg'></b-alert>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2'>
            <b-col cols='2' class='left-col'></b-col>
            <b-col cols='5'>
              <b-button variant='primary' :disabled='sendingTest' size='sm' @click='sendTestMail'>
                <b-spinner v-if='sendingTest' small class='mr-2'></b-spinner>
                Send Test Email
              </b-button>
            </b-col>
          </b-row>
          
        </div>           
      </b-tab>
    </b-tabs>

HTML;