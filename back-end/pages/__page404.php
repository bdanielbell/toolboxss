<?php

  function PageContent($Core, $errors=array()){
    
    if(sizeof($errors)==0){
      $errors=array(
        "The URL is not spelled correctly",
        "The link is no longer active and has been removed by the webmaster",
        "Something else."
      );
    }
    $root=$Core->root;
    $errors=json_encode($errors);

    $html=<<<HTML
      <div v-cloak id='app'>

        <div class='py-5 text-left mt-5'>
          <div class='text-center'>
            <h1>Error 404 - not Found</h1>
            The page you are trying to reach could not be found.  This may be for one or more of the following reasons:
          </div>
          <div class='w-100 p-md-5'>
            <ul>
              <li
                v-for='(e,eId) in errors'
                :key="'error-list-id-'+eId"
              >
                {{e}}
              </li>
            </ul>
          </div>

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