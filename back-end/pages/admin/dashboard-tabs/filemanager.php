<?php 

  $fileManager=<<<HTML
    <b-row class='w-100 my-2'>
      <b-col cols='3'>
        <b-form-select v-model='fileSelected' :select-size='30'>
          <b-form-select-option
            v-for='(f,fId) in files'
            :key="'file-list-id-'+fId"
            :value='fId'
          >
            {{f.fileTitle}} ({{fileTypeTitle[f.fileType]}}) {{f.fileId==0?'*UNSAVED*':''}}
          </b-form-select-option>
        </b-form-select>
        <b-button class='mt-2' variant='primary' size='sm' @click='newFile()'>Add File</b-button>
      </b-col>
      <b-col cols='9'>   
        <b-alert variant='success' v-if='fileSaveSuccess' dismissible show>
          File successfully saved!
        </b-alert>         
        <div v-if='fileSelected>-1' class='border rounded w-100 p-3'>
          <b-row class='w-100 my-2'>
            <b-col cols='3' class='left-col'>File Type</b-col>
            <b-col cols='7'>
              <b-form-select @change='checkTypeChange' v-model='files[fileSelected].fileType'>
                <b-form-select-option value=''>Select a file type...</b-form-select-option>
                <b-form-select-option value='dashboard'>Dashboard Module Icon</b-form-select-option>
                <b-form-select-option value='headers'>Header Image</b-form-select-option>
                <b-form-select-option value='icons'>Ship Icon</b-form-select-option>
                <b-form-select-option value='logos'>Header Logo</b-form-select-option>
                <b-form-select-option value='email'>Email Image</b-form-select-option>
                <b-form-select-option value='system'>System Image</b-form-select-option>
              </b-form-select>
              <b-alert variant='warning' class='my-2' v-if='fileTypeCheckError.length>0' v-html='fileTypeCheckError' show>                      
              </b-alert>
              <b-alert show variant='info' class='my-2' v-if='files[fileSelected].fileType.length>0'>
                <template v-if="files[fileSelected].fileType=='dashboard'">
                  These are images used on the dashboard page to represent module icons, such as Agenda, Content
                  Creation, Immersions, and so on. This may be either a PNG or a JPG, and must be 
                  300px by 300px.
                </template>
                <template v-if="files[fileSelected].fileType=='headers'">
                  Header images appear at the top of every page for the dashboard and every module 
                  for the selected ship. For best results, these images should be JPG files, and must 
                  be 1700px wide by 610px tall.
                </template>
                <template v-if="files[fileSelected].fileType=='icons'">
                  Ship icons are images used to represent the ship on the front end welcome page (when 
                  a guest has multiple sailings and needs to choose a ship's dashboard) as well as in 
                  the CMS for selecting ship context. These images should be JPGs, and must be 
                  450px by 450px.
                </template>
                <template v-if="files[fileSelected].fileType=='logos'">
                  Header logos are overlayed on the header image, and usually displays the ship's name,
                  home port, and sailing date.  These images must be PNGs with a transparent background,
                  and must be 800px wide by 302px tall.
                </template>
                <template v-if="files[fileSelected].fileType=='email'">
                  These are images used for email templates. They may be either PNG or JPG images of 
                  any size, but the usual header image size is 768px wide by 879px tall.
                </template>
                <template v-if="files[fileSelected].fileType=='system'">
                  System images are not ship-specific like the other image types. These are used for non-ship related items, such as 
                  the default header that is displayed on the toolbox before a ship is selected.  These images are NOT available for use 
                  as dashboard icons, ship-specific headers, header logos, etc. Also, when ships are removed from the toolbox, these images 
                  will not be deleted.
                </template>
              </b-alert>
            </b-col>
          </b-row>

          <b-row class='w-100 my-2' v-if='files[fileSelected].fileType.length>0'>
            <b-col cols='3' class='left-col'>File Upload</b-col>
            <b-col cols='9'>
              <div v-if='files[fileSelected].fileId>0' class='border rounded my-2 p-2'> 
                Current file: <b>{{files[fileSelected].filePathName}}</b>
                <div class='my-2'>
                  <b-img :src="'$root/'+files[fileSelected].fileFullPath" style="max-height: 300px; max-width: 100%;"></b-img>
                </div>
                To replace this image, upload a new one. Otherwise, leave the file upload field below blank to keep this image.
              </div>
              
              <b-form-file
                v-model='fileUpload'
                accept=".jpg, .png"
                placeholder="Drop file here or click to select... (*.png, *.jpg)"
                drop-placeholder="Drop file here!"
                :disabled='uploading'
              ></b-form-file>
              <b-spinner small class='my-2' v-if='uploading'></b-spinner>
              <b-alert variant='danger' show v-if='fileError' class='my-2'>
                A file with this file name already exists for this file type.  If you continue, it will be overwritten.  Are you 
                sure you want to override <b>{{files[fileSelected].fileType}}/{{fileConflict}}</b>? This will be a permanent,
                irreversible action. <a href="#" @click='previewConflict=true'>Preview Existing Image</a> 
                <b-button class='micro-button ml-3' variant='danger' @click='fileError=false;'>Overwrite Existing Image</b-button>
              </b-alert>
              <b-alert variant='success' show v-if='fileSuccess' class='my-2'>
                <b-icon variant='success' icon='folder-check' scale='1.5' class='mr-3'></b-icon> File selected does not conflict with any 
                existing files of this type! You may continue and use this image.
              </b-alert>
              <b-modal v-model='previewConflict' title='Preview Existing Image' size='lg' ok-only>
                <div>
                  <b-img style='max-width: 100% !important;' :src="'$root'+fileConflictPath"></b-img>
                  <b-row class='my-2 w-100 '>
                    <b-col cols='3' class='left-col'>Path:</b-col>
                    <b-col cols='9'>
                      <b-form-input disabled :value="'$root'+fileConflictPath"></b-form-input>
                    </b-col>
                  </b-row>
                </div>                      
              </b-modal>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2' v-if='files[fileSelected].fileType.length>0'>
            <b-col cols='3' class='left-col'>File Title</b-col>
            <b-col cols='9'>
              <b-form-input @focus="\$event.target.select()" class='mb-2' v-model='files[fileSelected].fileTitle'></b-form-input>
              <small><i>This is just a reference name. It should be a meaningful title to help you find it later. It
                must be a unique name, regardless of file type. You cannot use the default name "New File".
              </i></small>
              <b-alert variant='danger' v-if='fileTitleError' class='my-2' show>
                This file title already exists!  You will need to select a unique title for this file.
              </b-alert>
            </b-col>
          </b-row>
          <b-row class='w-100 my-2' v-if='files[fileSelected].fileType.length>0'>
            <b-col cols='3'></b-col>
            <b-col cols='9'>
              <b-button variant='primary' :disabled='!filePass || fileSaving' size='sm' class='my-2' @click='saveFile'>
                <b-spinner small class='mr-2' v-if='fileSaving'></b-spinner>
                <template v-if='files[fileSelected].fileId==0'>Create File</template>
                <template v-else>Update File</template>
              </b-button>
              <b-button variant='danger' v-if='files[fileSelected].fileId>0' size='sm' @click='fileDeleteConfirm=true'>Delete File</b-button>
              <b-alert variant='danger' show v-model='fileDeleteConfirm' class='my-2'>
                Deleting files is a risky business! Are you absolutely SURE you want to delete this file? If it is 
                being referenced anywhere, it will result in broken image links. This action is not reversible!!
                <div class='mt-2'>
                  <b-button class='micro-button' variant='danger' @click='deleteFile'>Yes, I am Sure: DELETE FILE</b-button>
                  <b-button class='micro-button' variant='primary' @click='fileDeleteConfirm=false'>No, Keep File</b-button>
                </div>
              </b-alert>
            </b-col>
          </b-row>
        </div>
        <b-alert :variant='fileVariant' show v-if='fileMsg.length>0' class='my-2' v-html='fileMsg'></b-alert>
      </b-col>
    </b-row>
HTML;