<?php 

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');

header('Content-type: text/html; charset=utf-8');
setlocale(LC_ALL,"US");
  // if(session_status()==PHP_SESSION_NONE){
  ini_set('session.gc_maxlifetime', (3600 * 8));
  session_set_cookie_params(3600 * 8);
  session_start();
  // }
  mb_internal_encoding('UTF-8');
  mb_http_output('UTF-8');
  mb_internal_encoding('UTF-8');
mb_http_output('UTF-8');
header('Content-Type: text/html; charset=UTF-8');

  //session_destroy();

  $host=strtolower($_SERVER['HTTP_HOST']);
  $hostParts=explode('.',$host);
  if($hostParts[0]=='www'){
    unset($hostParts[0]);
    $host=implode('.',$hostParts);
    header('Location: https://'.$host,true);
    die();
  }

  require($_SERVER['DOCUMENT_ROOT'].'/../config/config.php');

  // Set the error level reporting
  if($Core->hostType==CORE_HOST_TYPE_LIVE){
    // ini_set('display_errors',0);
    // error_reporting(E_ALL|E_STRICT);
  }else{
    //This will display all errors and notices
    // ini_set('display_errors',1);
    // error_reporting(E_ALL|E_STRICT);
  }

  if($Core->userId==1){
    // ini_set('display_errors', 1);
    // ini_set('display_startup_errors', 1);
    // error_reporting(E_ALL);
  }
  error_reporting(error_reporting() & ~E_NOTICE);
  // ini_set("display_errors", 1);
  
  //Remove any lingering www subs
  $root=$Core->root;

  $_SESSION['response']=0;
  
  if(isset($_GET["response"])){
    $response=0;
    switch(strtolower($_GET["response"])){      
      case "no":                      
        $response=1;
        break;
      case "reassign":
        $response=2;
        break;
      default:
        $response=0;
        break;
    }
    $_SESSION['response']=$response;
  }
  
  // Set the correct script level (for debugging) for Vue  
  $vueScript=<<<HTML
    <script src="$root/include/vue.dev.js"></script>
    <script src="$root/include/bootstrap.vue.dev.js"></script>

HTML;
  if($Core->hostType==CORE_HOST_TYPE_LIVE){
//     $vueScript=<<<HTML
//       <script src="$root/include/vue.prod.js"></script>
//       <script src="$root/include/bootstrap.vue.prod.js"></script>
// HTML;
  }
setlocale(LC_ALL,"US");
  // Parse the URL
  $url="/";
  if(isset($_GET['page'])){
    $url.=$_GET['page'];
  }

  // Sanitize the URL
  $url=preg_replace("/[^A-Za-z0-9\-_.\/?=%]/",'',$url);  


  // Break down URL into parts
  $urlRoot=explode("/",$url);
  $urlParts=array();
  for($a=2;$a<count($urlRoot);$a++){
    // This contains all subpages beyond the root. This will be passed off to individual content pages
    $urlParts[]=$urlRoot[$a]; 
  }
  
  // This gets the first part of the URL.  We need this to look up page data in the DB.
  $urlRoot=$urlRoot[1]; 

  // Get the page's headers, footers, and content
  $pageHeader="";
  $pageContent="";
  $pageFooter="";

  // The page title may be amended to add a subpage title along with a pipe symbol.
  $pageTitle=CORE_SITE_TITLE;

  // Get the content page data  
  $sql="SELECT * FROM pages WHERE pageUrl=? OR pageUrl=?";  
  $params=array("/$urlRoot$", "/$urlRoot");
  $pageRes=$Core->Prepared($sql,'ss',$params);
  $hasError=false;
  $errorContent="";
  $styles=array(
    'styles',
    'header',
    'nav',
    'footer'
  );
  $customStyles=array();
  $pageStyle="";

  $accessGranted=array(
    'result'=>false,
    'errors'=>array()
  );
  
  if($pageRes->num_rows==1){
    //Page is found, process it.
    $page=$pageRes->fetch_assoc();

    //Check ACL
    $acl=json_decode($page['acl'], true);
    $accessGranted=$Core->CheckPermissions($acl);
    $title=$page['pageTitle'];
    $titleArray=json_decode($title,true);
    if(is_array($titleArray)){
      $title=$titleArray[$urlParts[0]];
    }
    $Core->pageTitle=$title;
    if($accessGranted['result']){
      //See if being signed out is required
      if(isset($accessGranted['signedOut']) && $accessGranted['signedOut']){
        $errorContent="__signed-in";
        $hasError=true;
      }

      if(!$hasError){
        // Set the header image
        $Core->headerImage=$page['headerImage'];
        
        // Get the page header HTML

        $headerComponent=$page['pageHeader'];
        $loggedInAlt=$page['loggedInHeader'];
        $loggedOutAlt=$page['loggedOutHeader'];                    

        if($Core->signedIn){
          $nonAdmin=$page['nonAdminHeader'];
          if($loggedInAlt!=""){
            $headerComponent=$loggedInAlt;            
          }
          if($Core->acl->userLevel=='USR'){
            if($nonAdmin!=""){
              $headerComponent=$nonAdmin;
            }
          }
        }else{
          if($loggedOutAlt!=""){
            $headerComponent=$loggedOutAlt;
          }
        }

        if($headerComponent!=""){
          
          require CORE_DOC_ROOT."components/$headerComponent.php";
          
          $menuData=$page['menuData'];
          if($menuData==""){
            switch($headerComponent){
              case 'standard.header':
                $menuData='public';
                break;
              case 'admin.header':
                $menuData='admin';
                break;
              default:
                
                break;
            }
          }          
          
          $pageHeader=HeaderHTML($Core, $menuData);              
        }

        // Amend the page title, if necessary;
        if($title!=""){
          $pageTitle.=" | ".$title;
        }

        // Get page content
        require CORE_DOC_ROOT."/pages/{$page['module']}.php";
        $pageContent=PageContent($Core, $urlParts);

        // Load any page-specific style sheets.
        if($page['styleSheet']!=""){
          $pageStyle=$page['styleSheet'];
          // $customStyles[]=$pageStyle;
          //$styles[]=$pageStyle;
          $sourceStyle=CORE_DOC_ROOT."style-builder/$pageStyle.less";
          $targetStyle=CORE_DOC_ROOT."site-root/styles/$pageStyle.less";
          $styleData=file_get_contents($sourceStyle);
          $styleData=$Core->ReplaceLessVariables($styleData);
          $styleData=str_replace("@import 'vars.less';","",$styleData);
          file_put_contents($targetStyle, $styleData);          
          $pageStyle="<link rel='stylesheet/less' type='text/css' href='$root/styles/$pageStyle.less'/>";
        }

        // Get the page footer HTML
        $footerComponent=$page['pageFooter'];
        if($footerComponent!=""){
          require CORE_DOC_ROOT."/components/$footerComponent.php";
          $pageFooter=FooterHTML($Core);    
        }
      }
    }else{
      // $errorContent="__access-denied";
      $_SESSION['urlAttempt']=$_GET['page'];
      header("Location: $root");
      exit();
    }
  }else{
    // 404 it
    $hasError=true;
    $errorContent="__page404";    
  }

  // Styles for header and footer if included

  if($hasError || !$accessGranted['result']){
    // An error of some sort is being triggered, and it will display a system error page (404, Access denied, etc.).  This
    // will load the correct header and content information based on what was determined prior to this.
    
    require CORE_DOC_ROOT."/components/standard.header.php";
    require CORE_DOC_ROOT."/pages/$errorContent.php";
    require CORE_DOC_ROOT."/components/standard.footer.php";
    $pageHeader=HeaderHTML($Core, 'public');    
    if(!isset($accessGranted['errors'])){
      $accessGranted['errors']="Undefined errors";
    }
    $pageContent=PageContent($Core, $accessGranted['errors']);
    $pageFooter=FooterHTML($Core); 
  }

  $siteIndicator="";

  switch($Core->hostType){
    case CORE_HOST_TYPE_LIVE:
      //do nothing!
      break;
    case CORE_HOST_TYPE_STAGING:
      $siteIndicator=<<<HTML
        <div class='site-indicator site-staging'>STAGING</div>
HTML;
      break;
    case CORE_HOST_TYPE_LOCAL:
      $siteIndicator=<<<HTML
      <div class='site-indicator site-local'>
        <img src='$root/images/crown-and-anchor-bk.svg' class='crown-anchor'/>
        LOCAL
      </div>
HTML;
    break;

  }

  if(REVEAL_MODE && $Core->host!=CORE_HOST_LOCAL){
    if(strtotime(REVEAL_TIME)>time()){
      require 'reveal.php';
      if(ShowReveal()){
        $pageHeader='';    
        $pageFooter=''; 
        $pageContent=RevealContent($Core); 
      }  
    }
  }

  $Core->WriteStyles($styles, $customStyles);
  $styleVersion=$Core->styleVersion;
  if($styleVersion!=""){
    $styleVersion="?version=".$styleVersion;
  }

  $pageProofer="";
  if(isset($Core->acl->userLevel) && $Core->acl->userLevel=='ADM'){
    $pageProofer=<<<HTML
      <script type="text/javascript">
      (function (d, t) {
      var pp = d.createElement(t), s = d.getElementsByTagName(t)[0];
      pp.src = '//app.pageproofer.com/embed/ce8911d4-dd13-50cd-8866-9038ad332381';
      pp.type = 'text/javascript';
      pp.async = true;
      s.parentNode.insertBefore(pp, s);
      })(document, 'script');
      </script>
HTML;
  }

  $pageTitle=strip_tags($pageTitle);

  
  // Echo out the final HTML of the page
  echo <<<HTML
    <!DOCTYPE html>
    <!--[if lt IE 7]>      <html class="no-js lt-ie9 lt-ie8 lt-ie7"> <![endif]-->
    <!--[if IE 7]>         <html class="no-js lt-ie9 lt-ie8"> <![endif]-->
    <!--[if IE 8]>         <html class="no-js lt-ie9"> <![endif]-->
    <!--[if gt IE 8]>      <html class="no-js"> <![endif]-->
    
    <html>
      <head>
        <meta charset="utf-8">
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
        <title>$pageTitle</title>
        <link rel="icon" type="image/x-icon" href="favicon.ico">
        <meta name="description" content="">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=Overpass:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet"> 
        <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&display=swap" rel="stylesheet"> 
        <!-- <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:ital,wght@0,300;0,400;0,700;1,300;1,400;1,700&display=swap" rel="stylesheet">  -->
        <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,300;1,400;1,500;1,600;1,700;1,800&family=Roboto+Condensed:ital,wght@0,300;0,400;0,700;1,300;1,400;1,700&display=swap" rel="stylesheet"> 
        <link rel="stylesheet" href="https://use.typekit.net/ewa6asn.css">
        
        <!-- Load required Bootstrap and BootstrapVue CSS -->
        <link type="text/css" rel="stylesheet" href="$root/styles/bootstrap.css" />
        <link type="text/css" rel="stylesheet" href="$root/styles/bootstrap.vue.css" />

        <!-- Load polyfills to support older browsers -->
        <script src="//polyfill-fastly.io/v3/polyfill.min.js" crossorigin="anonymous"></script>
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-LDH03028P4"></script>
        <script>
          window.dataLayer = window.dataLayer || [];
          function gtag(){window.dataLayer.push(arguments);}
          gtag('js', new Date());

          gtag('config', 'G-LDH03028P4');
        </script>

        <!-- Load Vue followed by BootstrapVue -->
        $vueScript

        <!-- Load the following for BootstrapVueIcons support -->
        <script src="$root/include/bootstrap.vue.icons.js"></script>

        <!-- Axios -->
        <script src="$root/include/axios.js"></script>

        <!-- Portal Vue-->
        <script src="$root/include/portal-vue.js"></script>

        <!-- GSAP -->
        <script src="$root/include/gsap.js"></script>
        <script src="$root/include/gsap.scrollto.js"></script>

        <!-- Popper-->
        <script src="$root/include/popper.js"></script>

        <!-- Global Functions -->
        <script src="$root/include/global.functions.js"></script>

        <!-- Less CSS -->              
        <link rel="stylesheet/less" type="text/css" href="$root/styles/style.less" />        
        $pageStyle
        <script src="$root/include/less/less.min.js"></script>  
        $pageProofer



        <script>
           less.refreshStyles();

        </script>
        <noscript>
        This site requires java be enabled!
        <style>
          .showbody{display: none;}
        </style>
        
        </noscript>
      </head>
      <body>
        <div class='showbody'>
        $siteIndicator
        $pageHeader
        $pageContent
        $pageFooter        
        </div>    
      </body>
    </html>
HTML;
