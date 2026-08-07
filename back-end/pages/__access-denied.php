<?php

  function PageContent($Core, $errors=array()){
    $errors=json_encode($errors);
    $root=$Core->root;

    $html=<<<HTML
      <div id='app' v-cloak class='w-100 p-5 error-body'>
        <div class='w-100 text-center mt-3'>
          <h1>Access Denied</h1>
        </div>
        <div class='w-50 mx-auto mb-auto mt-4'>
          You do not have permission to access this page. You are receiving this message for one or more of the following reasons:
          <ul>
            <li>You are not logged in to your account</li>
            <li>Your user account does not have permission to access this page</li>
            <li>You clicked/typed the wrong link</li>
          </ul>          
        </div>
        <div class='w-50 mx-auto my-2 text-center'>
          <b-button variant='primary' href='$root'>Log In</b-button>
        </div>
      </div>
      <script>
        new Vue({
          el:'#app',
          data:{
            errors: $errors    

          },
          methods:{

          }
        });
      </script>
HTML;
    return $html;
  }